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
            // activeVariants: stock / "choose option" state on each card without a query per card.
            ->with(['product.images', 'product.category', 'product.activeVariants'])
            ->whereHas('product', fn ($query) => $query->where('status', true))
            ->latest()
            ->get();

        return view('shop.wishlist', compact('items'));
    }

    /**
     * Forms send the intended action ("add" or "remove") so a double click or a stale page
     * cannot flip the item back. Requests without it keep the old toggle behaviour.
     */
    public function toggle(Request $request, Product $product)
    {
        $data = $request->validate(['action' => ['nullable', 'in:add,remove']]);
        $wishlist = $request->user()->wishlistItems();
        $action = $data['action']
            ?? ((clone $wishlist)->where('product_id', $product->id)->exists() ? 'remove' : 'add');

        if ($action === 'remove') {
            // Removing is allowed even if the product was disabled since it was saved.
            $wishlist->where('product_id', $product->id)->delete();

            return back()->with('status', 'Removed from your wishlist.');
        }

        abort_unless($product->status, 404);
        // createOrFirst absorbs the unique-key race when two adds arrive together.
        $wishlist->createOrFirst(['product_id' => $product->id]);

        return back()->with('status', 'Added to your wishlist.');
    }
}
