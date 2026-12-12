<?php

namespace App\Http\Controllers\Shop;

use App\Http\Controllers\Controller;
use App\Models\Product;
use Illuminate\Http\Request;

class WishlistController extends Controller
{
    public function index(Request $request)
    {
        $items = $request->user()
            ->wishlistItems()
            ->with(['product.images', 'product.category'])
            ->whereHas('product', fn ($query) => $query->where('status', true))
            ->latest()
            ->get();

        return view('shop.wishlist', compact('items'));
    }

    public function toggle(Request $request, Product $product)
    {
        abort_unless($product->status, 404);

        $wishlistItems = $request->user()->wishlistItems();
        $item = $wishlistItems->where('product_id', $product->id)->first();

        if ($item) {
            $item->delete();
            $message = 'Removed from your wishlist.';
        } else {
            $wishlistItems->create(['product_id' => $product->id]);
            $message = 'Added to your wishlist.';
        }

        return back()->with('status', $message);
    }
}
