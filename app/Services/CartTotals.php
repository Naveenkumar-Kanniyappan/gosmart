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
    /** Most units of one product (or option) a cart may hold. */
    public const MAX_QTY_PER_ITEM = 50;

    /** Checkout messages per line issue; checkout stops at the first problem line. */
    private const CHECKOUT_MESSAGES = [
        'unavailable' => 'A product in your cart is no longer available.',
        'needs_option' => 'Please choose a product option before checkout.',
        'option_unavailable' => 'A selected product option is unavailable in the requested quantity.',
        'insufficient_option' => 'A selected product option is unavailable in the requested quantity.',
        'insufficient' => 'A product is unavailable in the requested quantity.',
    ];

    public function __construct(private float $gstRate = 0.09) {}

    /**
     * For checkout and payment: throws when the cart is empty or any line cannot be bought.
     *
     * @return array{items: Collection, subtotal: float, shipping: float, gst: float, total: float, zone: ?PincodeZone}
     */
    public function forUser(User $user, ?string $pincode = null): array
    {
        $items = $user->cartItems()->with(['product.activeVariants', 'variant'])->get();
        if ($items->isEmpty()) {
            throw new CheckoutException('Your cart is empty.');
        }

        $lines = $this->lines($items);
        foreach ($items as $item) {
            if ($issue = $lines[$item->id]['issue']) {
                throw new CheckoutException(self::CHECKOUT_MESSAGES[$issue]);
            }
        }

        return $this->totals($items, $lines, $pincode);
    }

    /**
     * For the cart page: never throws. Adds per-line price, stock and issue so the page can
     * show problems next to the item instead of failing later at checkout. Shipping depends on
     * the delivery address, so it is left out here and added at checkout.
     */
    public function summary(User $user): array
    {
        $items = $user->cartItems()->with(['product.activeVariants', 'product.images', 'variant'])->get();
        $lines = $this->lines($items);

        return $this->totals($items, $lines, null) + [
            'lines' => $lines,
            'count' => $items->count(), // products (lines), matching the header badge
            'has_issues' => collect($lines)->contains(fn ($line) => $line['issue'] !== null),
        ];
    }

    /** @return array<int, array{unit_price: float, line_total: float, stock: int, issue: ?string}> keyed by cart item id */
    private function lines(Collection $items): array
    {
        $lines = [];
        foreach ($items as $item) {
            $product = $item->product;
            $price = 0.0;
            $stock = 0;
            $issue = null;

            if (! $product || ! $product->status) {
                $issue = 'unavailable';
            } elseif ($item->variant_id === null && $product->hasVariants()) {
                $issue = 'needs_option';
            } elseif ($item->variant_id !== null) {
                $variant = $item->variant;
                if (! $variant || ! $variant->status) {
                    $issue = 'option_unavailable';
                } else {
                    $price = (float) $variant->price;
                    $stock = (int) $variant->qty;
                    $issue = $stock < $item->qty ? 'insufficient_option' : null;
                }
            } else {
                $price = (float) $product->offer_price;
                $stock = (int) $product->qty;
                $issue = $stock < $item->qty ? 'insufficient' : null;
            }

            $lines[$item->id] = [
                'unit_price' => $price,
                'line_total' => round($price * $item->qty, 2),
                'stock' => $stock,
                'issue' => $issue,
            ];
        }

        return $lines;
    }

    private function totals(Collection $items, array $lines, ?string $pincode): array
    {
        // Sum unrounded line amounts, then round once (same arithmetic as before the refactor).
        $subtotal = 0.0;
        foreach ($items as $item) {
            $subtotal += $lines[$item->id]['unit_price'] * $item->qty;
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
