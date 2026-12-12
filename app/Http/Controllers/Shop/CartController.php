<?php

namespace App\Http\Controllers\Shop;

use App\Http\Controllers\Controller;
use App\Models\CartItem;
use App\Models\Product;
use App\Services\CartTotals;
use Illuminate\Http\Request;

class CartController extends Controller
{
    public function __construct(private CartTotals $totals) {}

    public function index(Request $request)
    {
        return view('shop.cart', $this->totals->summary($request->user()));
    }

    public function add(Request $request)
    {
        $data = $request->validate([
            'product_id' => ['required', 'integer', 'exists:products,id'],
            'variant_id' => ['nullable', 'integer', 'exists:product_variants,id'],
            'qty' => ['nullable', 'integer', 'min:1', 'max:'.CartTotals::MAX_QTY_PER_ITEM],
        ]);

        $product = Product::active()->findOrFail($data['product_id']);
        $variantId = $data['variant_id'] ?? null;

        if ($variantId === null && $product->hasVariants()) {
            return back()->withErrors(['variant_id' => 'Please choose an option first.']);
        }
        $variant = $variantId === null
            ? null
            : $product->variants()->where('id', $variantId)->where('status', true)->first();
        if ($variantId !== null && ! $variant) {
            return back()->withErrors(['variant_id' => 'That option is not available.']);
        }

        $item = CartItem::firstOrNew([
            'user_id' => $request->user()->id,
            'product_id' => $product->id,
            'variant_id' => $variantId,
        ]);
        $inCart = $item->exists ? $item->qty : 0;
        $quantity = $inCart + ($data['qty'] ?? 1);
        // Cap the cart line, not just this request, so the cart page can always update it.
        if ($quantity > CartTotals::MAX_QTY_PER_ITEM) {
            return back()->withErrors(['qty' => 'You can have up to '.CartTotals::MAX_QTY_PER_ITEM.' of this item in your cart'
                .($inCart ? " (you already have {$inCart})." : '.')]);
        }
        $stock = $variant?->qty ?? $product->qty;
        if ($quantity > $stock) {
            return back()->withErrors(['qty' => $stock < 1 ? 'This item is out of stock.' : "Only {$stock} left in stock"
                .($inCart ? " and you already have {$inCart} in your cart." : '.')]);
        }
        $item->qty = $quantity;
        $item->save();

        return back()->with('status', 'Added to cart.');
    }

    public function update(Request $request, CartItem $item)
    {
        abort_unless($item->user_id === $request->user()->id, 403);
        // Errors are keyed per cart line so the cart page shows them next to that item.
        $field = 'item_'.$item->id;
        $validator = validator($request->all(), ['qty' => ['required', 'integer', 'min:1', 'max:'.CartTotals::MAX_QTY_PER_ITEM]], [
            'qty.max' => 'You can have up to '.CartTotals::MAX_QTY_PER_ITEM.' of this item in your cart.',
            'qty.*' => 'Enter a quantity of at least 1.',
        ]);
        if ($validator->fails()) {
            return back()->withErrors([$field => $validator->errors()->first('qty')]);
        }
        $data = $validator->validated();
        $item->load(['product', 'variant']);
        $stock = $item->variant_id === null ? $item->product?->qty : $item->variant?->qty;
        if ($stock === null || $data['qty'] > $stock) {
            return back()->withErrors([$field => $stock ? "Only {$stock} left in stock." : 'This item is out of stock.']);
        }
        $item->update(['qty' => $data['qty']]);

        return back();
    }

    public function remove(Request $request, CartItem $item)
    {
        abort_unless($item->user_id === $request->user()->id, 403);
        $item->delete();

        return back()->with('status', 'Item removed.');
    }
}
