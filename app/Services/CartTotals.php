<?php

namespace App\Services;

use App\Exceptions\CheckoutException;
use App\Models\PincodeZone;
use App\Models\User;
use Illuminate\Support\Collection;

/**
 * Single source of truth for cart totals. Used by the cart page, the PayPal
 * order creation, and the capture check, so they can never disagree.
 */
class CartTotals
{
    public function __construct(private float $gstRate = 0.09) {}

    /**
     * @return array{items: Collection, subtotal: float, shipping: float, gst: float, total: float, zone: ?PincodeZone}
     */
    public function forUser(User $user, ?string $pincode = null): array
    {
        $items = $user->cartItems()->with(['product', 'variant'])->get();
        if ($items->isEmpty()) {
            throw new CheckoutException('Your cart is empty.');
        }

        $subtotal = 0.0;
        foreach ($items as $item) {
            $product = $item->product;
            if (! $product || ! $product->status) {
                throw new CheckoutException('A product in your cart is no longer available.');
            }
            if ($item->variant_id === null && $product->hasVariants()) {
                throw new CheckoutException('Please choose a product option before checkout.');
            }
            if ($item->variant_id !== null) {
                $variant = $item->variant;
                if (! $variant || ! $variant->status || $variant->qty < $item->qty) {
                    throw new CheckoutException('A selected product option is unavailable in the requested quantity.');
                }
                $price = (float) $variant->price;
            } else {
                if ($product->qty < $item->qty) {
                    throw new CheckoutException('A product is unavailable in the requested quantity.');
                }
                $price = (float) $product->offer_price;
            }
            $subtotal += $price * $item->qty;
        }

        $zone = $pincode ? PincodeZone::find($pincode) : null;
        $shipping = $zone ? (float) $zone->shipping_charge : 0.0;
        $gst = round($subtotal * $this->gstRate, 2);

        return [
            'items' => $items,
            'subtotal' => round($subtotal, 2),
            'shipping' => round($shipping, 2),
            'gst' => $gst,
            'total' => round($subtotal + $shipping + $gst, 2),
            'zone' => $zone,
        ];
    }
}
