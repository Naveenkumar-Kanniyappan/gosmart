<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductImage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class CatalogController extends Controller
{
    public function products(Request $request)
    {
        $products = Product::query()
            ->with(['category', 'brand'])
            ->when($request->filled('q'), fn ($query) => $query->where('name', 'like', '%'.$request->string('q').'%'))
            ->latest()
            ->paginate(20)
            ->withQueryString();

        return view('admin.catalog.products.index', compact('products'));
    }

    public function createProduct()
    {
        return view('admin.catalog.products.form', $this->productFormData(new Product()));
    }

    public function storeProduct(Request $request)
    {
        $data = $this->validatedProduct($request);
        $product = Product::create($this->productAttributes($request, $data));
        $this->saveProductMedia($request, $product);
        $this->syncVariants($product, $data['variants'] ?? []);

        return redirect()->route('admin.products.index')->with('status', 'Product created.');
    }

    public function editProduct(Product $product)
    {
        $product->load(['images', 'variants']);

        return view('admin.catalog.products.form', $this->productFormData($product));
    }

    public function updateProduct(Request $request, Product $product)
    {
        $data = $this->validatedProduct($request, $product);
        $product->update($this->productAttributes($request, $data, $product));
        $this->saveProductMedia($request, $product);
        $this->syncVariants($product, $data['variants'] ?? []);

        return redirect()->route('admin.products.index')->with('status', 'Product updated.');
    }

    public function destroyProduct(Product $product)
    {
        $product->update(['status' => false]);

        return back()->with('status', 'Product deactivated; existing order history was kept.');
    }

    public function destroyProductImage(Product $product, ProductImage $image)
    {
        abort_unless($image->product_id === $product->id, 404);
        Storage::disk('public')->delete($image->path);
        $image->delete();

        return back()->with('status', 'Product image removed.');
    }

    public function categories()
    {
        $categories = Category::query()->withCount('products')->orderBy('name')->get();

        return view('admin.catalog.categories', compact('categories'));
    }

    public function storeCategory(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100', 'unique:categories,name'],
            'image' => ['nullable', 'image', 'max:5120'],
            'status' => ['sometimes', 'boolean'],
        ]);

        $category = Category::create([
            'name' => $data['name'],
            'slug' => $this->uniqueSlug(Category::class, $data['name']),
            'image' => $request->file('image')?->store('categories', 'public'),
            'status' => $request->boolean('status'),
        ]);

        return back()->with('status', 'Category created.');
    }

    public function updateCategory(Request $request, Category $category)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100', 'unique:categories,name,'.$category->id],
            'image' => ['nullable', 'image', 'max:5120'],
            'status' => ['sometimes', 'boolean'],
        ]);
        $attributes = [
            'name' => $data['name'],
            'status' => $request->boolean('status'),
        ];

        if ($request->hasFile('image')) {
            if ($category->image) {
                Storage::disk('public')->delete($category->image);
            }
            $attributes['image'] = $request->file('image')->store('categories', 'public');
        }

        $category->update($attributes);

        return back()->with('status', 'Category updated.');
    }

    public function destroyCategory(Category $category)
    {
        $category->delete();

        return back()->with('status', 'Category removed. Products were retained without a category.');
    }

    public function brands()
    {
        $brands = Brand::query()->withCount('products')->orderBy('name')->get();

        return view('admin.catalog.brands', compact('brands'));
    }

    public function storeBrand(Request $request)
    {
        $data = $request->validate(['name' => ['required', 'string', 'max:100', 'unique:brands,name']]);
        Brand::create($data);

        return back()->with('status', 'Brand created.');
    }

    public function updateBrand(Request $request, Brand $brand)
    {
        $data = $request->validate(['name' => ['required', 'string', 'max:100', 'unique:brands,name,'.$brand->id]]);
        $brand->update($data);

        return back()->with('status', 'Brand updated.');
    }

    public function destroyBrand(Brand $brand)
    {
        $brand->delete();

        return back()->with('status', 'Brand removed. Linked products were retained.');
    }

    private function validatedProduct(Request $request, ?Product $product = null): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:10000'],
            'category_id' => ['nullable', 'exists:categories,id'],
            'brand_id' => ['nullable', 'exists:brands,id'],
            'original_price' => ['required', 'numeric', 'min:0'],
            'offer_price' => ['required', 'numeric', 'min:0', 'lte:original_price'],
            'unit_amount' => ['required', 'numeric', 'gt:0'],
            'unit' => ['required', 'string', 'max:20'],
            'qty' => ['required', 'integer', 'min:0'],
            'image' => ['nullable', 'image', 'max:5120'],
            'images' => ['nullable', 'array', 'max:8'],
            'images.*' => ['image', 'max:5120'],
            'variants' => ['nullable', 'array', 'max:20'],
            'variants.*.id' => ['nullable', 'integer'],
            'variants.*.label' => ['nullable', 'string', 'max:100'],
            'variants.*.price' => ['nullable', 'numeric', 'min:0'],
            'variants.*.qty' => ['nullable', 'integer', 'min:0'],
            'status' => ['sometimes', 'boolean'],
        ]);

        if ($product) {
            $variantIds = collect($data['variants'] ?? [])->pluck('id')->filter()->unique();
            if ($variantIds->count() !== $product->variants()->whereIn('id', $variantIds)->count()) {
                abort(404);
            }
        } elseif (collect($data['variants'] ?? [])->contains(fn ($variant) => ! empty($variant['id']))) {
            abort(404);
        }

        return $data;
    }

    private function productAttributes(Request $request, array $data, ?Product $product = null): array
    {
        $slug = $product?->slug ?: $this->uniqueSlug(Product::class, $data['name']);
        $attributes = [
            'category_id' => $data['category_id'] ?? null,
            'brand_id' => $data['brand_id'] ?? null,
            'name' => $data['name'],
            'slug' => $slug,
            'description' => $data['description'] ?? null,
            'original_price' => $data['original_price'],
            'offer_price' => $data['offer_price'],
            'unit_amount' => $data['unit_amount'],
            'unit' => $data['unit'],
            'qty' => $data['qty'],
            'status' => $request->boolean('status'),
        ];

        if ($request->hasFile('image')) {
            if ($product?->image) {
                Storage::disk('public')->delete($product->image);
            }
            $attributes['image'] = $request->file('image')->store('products', 'public');
        } elseif (! $product) {
            $attributes['image'] = null;
        }

        return $attributes;
    }

    private function saveProductMedia(Request $request, Product $product): void
    {
        foreach ($request->file('images', []) as $index => $image) {
            $product->images()->create([
                'path' => $image->store('products/gallery', 'public'),
                'sort_order' => $product->images()->count() + $index,
            ]);
        }
    }

    private function syncVariants(Product $product, array $variants): void
    {
        DB::transaction(function () use ($product, $variants) {
            $keptIds = [];

            foreach ($variants as $variantData) {
                if (! filled($variantData['label'] ?? null)) {
                    continue;
                }

                $attributes = [
                    'label' => $variantData['label'],
                    'price' => $variantData['price'] ?? 0,
                    'qty' => $variantData['qty'] ?? 0,
                    'status' => true,
                ];

                if (! empty($variantData['id'])) {
                    $variant = $product->variants()->findOrFail($variantData['id']);
                    $variant->update($attributes);
                    $keptIds[] = $variant->id;
                } else {
                    $keptIds[] = $product->variants()->create($attributes)->id;
                }
            }

            $product->variants()->whereNotIn('id', $keptIds ?: [0])->update(['status' => false]);
        });
    }

    private function productFormData(Product $product): array
    {
        return [
            'product' => $product,
            'categories' => Category::orderBy('name')->get(),
            'brands' => Brand::orderBy('name')->get(),
        ];
    }

    private function uniqueSlug(string $model, string $value): string
    {
        $base = Str::slug($value) ?: 'item';
        $slug = $base;
        $suffix = 2;

        while ($model::where('slug', $slug)->exists()) {
            $slug = $base.'-'.$suffix++;
        }

        return $slug;
    }
}
