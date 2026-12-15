<?php

namespace App\Http\Controllers\Shop;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ShopController extends Controller
{
    public function home()
    {
        $navigationCategories = Category::where('status', true)
            ->orderBy('name')
            ->get(['name', 'slug']);

        $bestSellerIds = DB::table('order_items')
            ->select('product_id')
            ->selectRaw('SUM(qty) as sold_qty')
            ->groupBy('product_id')
            ->orderByDesc('sold_qty')
            ->limit(5)
            ->pluck('product_id');

        $featured = Product::active()
            ->with(['images', 'category'])
            ->whereIn('id', $bestSellerIds)
            ->get()
            ->sortBy(fn ($product) => $bestSellerIds->search($product->id))
            ->values();

        if ($featured->isEmpty()) {
            $featured = Product::active()->with(['images', 'category'])->latest()->take(5)->get();
        }

        $deals = Product::active()
            ->with(['images', 'category'])
            ->whereColumn('original_price', '>', 'offer_price')
            ->orderByRaw('(original_price - offer_price) DESC')
            ->take(5)
            ->get();
        $recommendations = Product::active()->with(['images', 'category'])->latest()->orderByDesc('id')->paginate(35, ['*'], 'products')->fragment('recommendations');
        $banners = DB::table('banners')
            ->where('status', true)
            ->orderBy('id')
            ->take(4)
            ->get();
        if ($banners->isEmpty()) {
            $banners = collect([1, 2, 3])->map(fn ($n) => (object) [
                'image' => "assets/assets/banner $n.png", 'link' => null, 'title' => "Gosgmart offers $n",
            ]);
        }
        $testimonials = DB::table('testimonials')
            ->where('status', true)
            ->orderByDesc('id')
            ->take(6)
            ->get();

        return view('shop.home', compact('banners', 'deals', 'featured', 'recommendations', 'testimonials', 'navigationCategories'));
    }

    public function index(Request $request)
    {
        $query = Product::active()->with(['images', 'category']);

        if ($request->filled('category')) {
            $query->whereHas('category', fn ($q) => $q->where('slug', $request->string('category')));
        }
        if ($request->filled('q')) {
            $query->where('name', 'like', '%'.$request->string('q')->limit(100).'%');
        }
        // The slider tops out at 2000; at the top (or untouched) it means "any price", so dearer products still show.
        $maxPrice = max(100, min(2000, (int) $request->input('max_price', 2000)));
        if ($maxPrice < 2000) {
            $query->where('offer_price', '<=', $maxPrice);
        }
        if ($request->boolean('deals')) {
            $query->whereColumn('original_price', '>', 'offer_price');
        }
        if ($request->boolean('in_stock')) {
            $query->where(function ($stockQuery) {
                $stockQuery->where('qty', '>', 0)
                    ->orWhereHas('activeVariants', fn ($variantQuery) => $variantQuery->where('qty', '>', 0));
            });
        }

        $products = $query->latest()->orderByDesc('id')->paginate(24)->withQueryString();
        $categories = Category::where('status', true)
            ->withCount(['products' => fn ($productQuery) => $productQuery->where('status', true)])
            ->orderBy('name')
            ->get();

        return view('shop.index', compact('products', 'categories'));
    }

    public function show(Product $product)
    {
        abort_unless($product->status, 404);
        $product->load(['images', 'activeVariants']);
        $navigationCategories = Category::where('status', true)
            ->orderBy('name')
            ->get(['name', 'slug']);

        return view('shop.product', compact('product', 'navigationCategories'));
    }
}
