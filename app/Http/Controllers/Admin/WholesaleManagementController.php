<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\WholesaleCategory;
use App\Models\WholesaleOrder;
use App\Models\WholesaleProduct;
use App\Models\WholesaleRequest as WholesaleInquiry;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class WholesaleManagementController extends Controller
{
    public function requests()
    {
        $requests = WholesaleInquiry::with('user')->latest()->paginate(20);

        return view('admin.wholesale.requests', compact('requests'));
    }

    public function updateRequest(Request $request, WholesaleInquiry $inquiry)
    {
        $data = $request->validate([
            'status' => ['required', Rule::in(['pending', 'approved', 'rejected'])],
            'admin_notes' => ['nullable', 'string', 'max:2000'],
        ]);

        DB::transaction(function () use ($inquiry, $data) {
            $inquiry->update($data);
            $user = $inquiry->user;
            if ($data['status'] === 'approved' && $user && $user->role === 'customer') {
                $user->update(['role' => 'wholesale_seller']);
                $user->wholesaleProfile()->firstOrCreate([], [
                    'store_name' => $inquiry->business_name,
                    'store_address' => $inquiry->delivery_location,
                ]);
            }
        });

        return back()->with('status', 'Wholesale request reviewed.');
    }

    public function categories()
    {
        $categories = WholesaleCategory::withCount('products')->orderBy('name')->get();

        return view('admin.wholesale.categories', compact('categories'));
    }

    public function storeCategory(Request $request)
    {
        $data = $request->validate(['name' => ['required', 'string', 'max:100', 'unique:wholesale_categories,name']]);
        WholesaleCategory::create([
            'name' => $data['name'],
            'slug' => $this->uniqueSlug(WholesaleCategory::class, $data['name']),
            'status' => true,
        ]);

        return back()->with('status', 'Wholesale category created.');
    }

    public function updateCategory(Request $request, WholesaleCategory $category)
    {
        $data = $request->validate(['name' => ['required', 'string', 'max:100', 'unique:wholesale_categories,name,'.$category->id]]);
        $category->update([
            'name' => $data['name'],
            'slug' => $category->name === $data['name'] ? $category->slug : $this->uniqueSlug(WholesaleCategory::class, $data['name']),
            // The rename form has no status field: keep the current status unless one is sent.
            'status' => $request->has('status') ? $request->boolean('status') : $category->status,
        ]);

        return back()->with('status', 'Wholesale category updated.');
    }

    public function destroyCategory(WholesaleCategory $category)
    {
        $category->delete();

        return back()->with('status', 'Wholesale category removed.');
    }

    public function products()
    {
        $products = WholesaleProduct::with(['category', 'sellers', 'pricingTiers'])->latest()->paginate(20);

        return view('admin.wholesale.products', compact('products'));
    }

    public function createProduct()
    {
        return view('admin.wholesale.product-form', $this->productFormData(new WholesaleProduct()));
    }

    public function storeProduct(Request $request)
    {
        $data = $this->validateProduct($request);
        $product = DB::transaction(function () use ($request, $data) {
            $product = WholesaleProduct::create($this->productAttributes($request, $data));
            $this->syncProductDetails($request, $product, $data);

            return $product;
        });

        return redirect()->route('admin.wholesale.products')->with('status', 'Wholesale product created.');
    }

    public function updateProduct(Request $request, WholesaleProduct $product)
    {
        $data = $this->validateProduct($request, $product);
        DB::transaction(function () use ($request, $product, $data) {
            $product->update($this->productAttributes($request, $data, $product));
            $this->syncProductDetails($request, $product, $data);
        });

        return back()->with('status', 'Wholesale product updated.');
    }

    public function editProduct(WholesaleProduct $product)
    {
        $product->load(['images', 'pricingTiers', 'sellers']);

        return view('admin.wholesale.product-form', $this->productFormData($product));
    }

    public function destroyProduct(WholesaleProduct $product)
    {
        $product->update(['status' => false]);

        return back()->with('status', 'Wholesale product deactivated.');
    }

    public function orders()
    {
        $orders = WholesaleOrder::with(['seller', 'items'])->latest()->paginate(20);
        $sellers = User::where('role', 'wholesale_seller')->where('is_active', true)->orderBy('name')->get();
        $products = WholesaleProduct::where('status', true)->with('sellers')->orderBy('name')->get();

        return view('admin.wholesale.orders', compact('orders', 'sellers', 'products'));
    }

    public function storeOrder(Request $request)
    {
        $data = $request->validate([
            'seller_id' => ['required', 'integer', Rule::exists('users', 'id')->where('role', 'wholesale_seller')->where('is_active', true)],
            'customer_name' => ['required', 'string', 'max:255'],
            'customer_email' => ['nullable', 'email', 'max:255'],
            'customer_phone' => ['nullable', 'string', 'max:30'],
            'customer_address' => ['nullable', 'string', 'max:3000'],
            'items' => ['required', 'array', 'min:1', 'max:50'],
            'items.*.product_id' => ['required', 'integer', 'distinct', 'exists:wholesale_products,id'],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:100000'],
        ]);

        DB::transaction(function () use ($data) {
            $seller = User::where('role', 'wholesale_seller')->findOrFail($data['seller_id']);
            $order = WholesaleOrder::create([
                'seller_id' => $seller->id,
                'order_number' => 'WH-'.now()->format('YmdHis').'-'.Str::upper(Str::random(4)),
                'customer_name' => $data['customer_name'],
                'customer_email' => $data['customer_email'] ?? null,
                'customer_phone' => $data['customer_phone'] ?? null,
                'customer_address' => $data['customer_address'] ?? null,
                'subtotal' => 0,
            ]);
            $subtotal = 0;

            foreach ($data['items'] as $line) {
                $product = WholesaleProduct::query()->lockForUpdate()->findOrFail($line['product_id']);
                if (! $product->status || ! $seller->wholesaleProducts()->whereKey($product->id)->exists()) {
                    throw ValidationException::withMessages(['items' => 'Each selected product must be active and assigned to this seller.']);
                }
                if ($line['quantity'] < $product->minimum_order_quantity || $line['quantity'] > $product->stock) {
                    throw ValidationException::withMessages(['items' => "Quantity for {$product->name} must be at least {$product->minimum_order_quantity} and no more than available stock."]);
                }
                $tier = $product->pricingTiers()
                    ->where('min_quantity', '<=', $line['quantity'])
                    ->where(fn ($query) => $query->whereNull('max_quantity')->orWhere('max_quantity', '>=', $line['quantity']))
                    ->orderByDesc('min_quantity')
                    ->first();
                $unitPrice = (float) ($tier?->unit_price ?? $product->wholesale_price);
                $lineTotal = round($unitPrice * $line['quantity'], 2);
                $order->items()->create([
                    'product_id' => $product->id,
                    'product_name' => $product->name,
                    'sku' => $product->sku,
                    'quantity' => $line['quantity'],
                    'unit_price' => $unitPrice,
                    'line_total' => $lineTotal,
                ]);
                $product->decrement('stock', $line['quantity']);
                $subtotal += $lineTotal;
            }

            $order->update(['subtotal' => $subtotal]);
        });

        return back()->with('status', 'Wholesale order created and inventory reserved.');
    }

    public function updateOrder(Request $request, WholesaleOrder $order)
    {
        $data = $request->validate(['status' => ['required', Rule::in(['pending', 'processing', 'shipped', 'delivered', 'cancelled'])]]);
        DB::transaction(function () use ($order, $data) {
            $lockedOrder = WholesaleOrder::with('items')->lockForUpdate()->findOrFail($order->id);
            if ($lockedOrder->status === 'cancelled' && $data['status'] !== 'cancelled') {
                throw ValidationException::withMessages(['status' => 'Cancelled orders cannot be reopened.']);
            }
            if ($lockedOrder->status === 'delivered' && $data['status'] === 'cancelled') {
                throw ValidationException::withMessages(['status' => 'Delivered orders cannot be cancelled; their stock has already left.']);
            }
            if ($data['status'] === 'cancelled' && $lockedOrder->status !== 'cancelled') {
                foreach ($lockedOrder->items as $item) {
                    if ($item->product_id) {
                        WholesaleProduct::whereKey($item->product_id)->increment('stock', $item->quantity);
                    }
                }
            }
            $lockedOrder->update(['status' => $data['status']]);
        });

        return back()->with('status', 'Wholesale order status updated.');
    }

    private function validateProduct(Request $request, ?WholesaleProduct $product = null): array
    {
        $skuRule = Rule::unique('wholesale_products', 'sku');
        if ($product) {
            $skuRule->ignore($product->id);
        }

        $data = $request->validate([
            'category_id' => ['nullable', 'exists:wholesale_categories,id'],
            'name' => ['required', 'string', 'max:255'],
            'sku' => ['required', 'string', 'max:100', $skuRule],
            'description' => ['nullable', 'string', 'max:10000'],
            'wholesale_price' => ['required', 'numeric', 'min:0'],
            'minimum_order_quantity' => ['required', 'integer', 'min:1'],
            'stock' => ['required', 'integer', 'min:0'],
            'status' => ['sometimes', 'boolean'],
            'seller_ids' => ['nullable', 'array'],
            'seller_ids.*' => ['integer', 'distinct', 'exists:users,id'],
            'image' => ['nullable', 'image', 'max:5120'],
            'images' => ['nullable', 'array', 'max:8'],
            'images.*' => ['image', 'max:5120'],
            'tiers' => ['nullable', 'array', 'max:20'],
            'tiers.*.min_quantity' => ['nullable', 'integer', 'min:1'],
            'tiers.*.max_quantity' => ['nullable', 'integer', 'min:1'],
            'tiers.*.unit_price' => ['nullable', 'numeric', 'min:0'],
        ]);
        $sellerIds = collect($data['seller_ids'] ?? [])->unique()->values();
        if ($sellerIds->count() !== User::whereIn('id', $sellerIds)
            ->where('role', 'wholesale_seller')
            ->where('is_active', true)
            ->count()) {
            throw ValidationException::withMessages(['seller_ids' => 'Select only active wholesale seller accounts.']);
        }

        foreach ($data['tiers'] ?? [] as $tier) {
            if (filled($tier['min_quantity'] ?? null) && filled($tier['unit_price'] ?? null)
                && filled($tier['max_quantity'] ?? null) && $tier['max_quantity'] < $tier['min_quantity']) {
                throw ValidationException::withMessages(['tiers' => 'A price tier maximum must not be less than its minimum.']);
            }
        }

        return $data;
    }

    private function productAttributes(Request $request, array $data, ?WholesaleProduct $product = null): array
    {
        $attributes = [
            'category_id' => $data['category_id'] ?? null,
            'name' => $data['name'],
            'sku' => $data['sku'],
            'description' => $data['description'] ?? null,
            'wholesale_price' => $data['wholesale_price'],
            'minimum_order_quantity' => $data['minimum_order_quantity'],
            'stock' => $data['stock'],
            'status' => $request->boolean('status'),
        ];

        return $attributes;
    }

    private function productFormData(WholesaleProduct $product): array
    {
        return [
            'product' => $product,
            'categories' => WholesaleCategory::orderBy('name')->get(),
            'sellers' => User::where('role', 'wholesale_seller')->where('is_active', true)->orderBy('name')->get(),
        ];
    }

    private function syncProductDetails(Request $request, WholesaleProduct $product, array $data): void
    {
        $product->sellers()->sync($data['seller_ids'] ?? []);
        $product->pricingTiers()->delete();
        foreach ($data['tiers'] ?? [] as $tier) {
            if (! filled($tier['min_quantity'] ?? null) || ! filled($tier['unit_price'] ?? null)) {
                continue;
            }
            $product->pricingTiers()->create([
                'min_quantity' => $tier['min_quantity'],
                'max_quantity' => $tier['max_quantity'] ?? null,
                'unit_price' => $tier['unit_price'],
            ]);
        }
        foreach ($request->file('images', []) as $index => $image) {
            $product->images()->create([
                'image_path' => $image->store('wholesale/products', 'public'),
                'is_primary' => $index === 0 && ! $product->images()->exists(),
            ]);
        }
        if ($request->hasFile('image')) {
            $primaryImage = $product->images()->where('is_primary', true)->first();
            $path = $request->file('image')->store('wholesale/products', 'public');
            if ($primaryImage) {
                Storage::disk('public')->delete($primaryImage->image_path);
                $primaryImage->update(['image_path' => $path]);
            } else {
                $product->images()->create(['image_path' => $path, 'is_primary' => true]);
            }
        }
    }

    private function uniqueSlug(string $model, string $value): string
    {
        $base = Str::slug($value) ?: 'category';
        $slug = $base;
        $suffix = 2;
        while ($model::where('slug', $slug)->exists()) {
            $slug = $base.'-'.$suffix++;
        }

        return $slug;
    }
}
