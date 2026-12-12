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
        $items = $request->user()->cartItems()->with(['product.images', 'variant'])->get();

        return view('shop.cart', compact('items'));
    }

    public function add(Request $request)
    {
        $data = $request->validate([
            'product_id' => ['required', 'integer', 'exists:products,id'],
            'variant_id' => ['nullable', 'integer', 'exists:product_variants,id'],
            'qty' => ['nullable', 'integer', 'min:1', 'max:50'],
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
        $quantity = ($item->exists ? $item->qty : 0) + ($data['qty'] ?? 1);
        if ($quantity > ($variant?->qty ?? $product->qty)) {
            return back()->withErrors(['qty' => 'The requested quantity is not available in stock.']);
        }
        $item->qty = $quantity;
        $item->save();

        return back()->with('status', 'Added to cart.');
    }

    public function update(Request $request, CartItem $item)
    {
        abort_unless($item->user_id === $request->user()->id, 403);
        $data = $request->validate(['qty' => ['required', 'integer', 'min:1', 'max:50']]);
        $item->load(['product', 'variant']);
        $stock = $item->variant_id === null ? $item->product?->qty : $item->variant?->qty;
        if ($stock === null || $data['qty'] > $stock) {
            return back()->withErrors(['qty' => 'The requested quantity is not available in stock.']);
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
