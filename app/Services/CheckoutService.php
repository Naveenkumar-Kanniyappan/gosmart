<?php

namespace App\Services;

use App\Exceptions\CheckoutException;
use App\Models\PincodeZone;
use App\Models\User;
use App\Models\UserAddress;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Builds the server-side checkout snapshot. The browser never supplies prices
 * or totals; it only supplies the chosen delivery slot.
 */
class CheckoutService
{
    public function __construct(private CartTotals $totals) {}

    public function defaultAddress(User $user): ?UserAddress
    {
        return $user->addresses()->orderByDesc('is_default')->orderByDesc('created_at')->first();
    }

    /**
     * Why this address cannot be delivered to, or null when it can. Shared by the checkout
     * page (to warn before payment) and snapshot() (to refuse payment), so they always agree.
     */
    public function deliveryProblem(?UserAddress $address, ?PincodeZone $zone): ?string
    {
        return $this->addressProblem($address) ?? ($zone ? null : 'We do not deliver to this postal code yet.');
    }

    public function addressProblem(?UserAddress $address): ?string
    {
        return ! $address || ! preg_match('/^\d{6}$/', $address->postal_code)
            ? 'Add a delivery address with a 6-digit Singapore postal code first.'
            : null;
    }

    /** Snapshot stored in cache for the duration of one PayPal checkout. */
    public function snapshot(User $user, ?string $chosenSlot): array
    {
        $address = $this->defaultAddress($user);
        if ($problem = $this->addressProblem($address)) {
            throw new CheckoutException($problem);
        }

        $calc = $this->totals->forUser($user, $address->postal_code);
        $zone = $calc['zone'];
        if ($problem = $this->deliveryProblem($address, $zone)) {
            throw new CheckoutException($problem);
        }
        if (! $chosenSlot || ! in_array($chosenSlot, $zone->slotList(), true)) {
            throw new CheckoutException('Please select an available delivery time slot.');
        }

        $lines = [];
        foreach ($calc['items'] as $item) {
            $lines[] = [
                'product_id' => $item->product_id,
                'variant_id' => $item->variant_id,
                'product_name' => $item->product->name,
                'variant_label' => $item->variant?->label,
                'qty' => $item->qty,
                'price' => $item->variant_id ? $item->variant->price : $item->product->offer_price,
            ];
        }

        return [
            'user_id' => $user->id,
            'subtotal' => $calc['subtotal'],
            'shipping' => $calc['shipping'],
            'gst' => $calc['gst'],
            'total' => $calc['total'],
            'address' => $address->address_line1.($address->address_line2 ? ', '.$address->address_line2 : '').' - '.$address->postal_code.', Singapore',
            'pincode' => $address->postal_code,
            'zone_type' => $zone->zone_type,
            'delivery_slot' => $chosenSlot,
            'estimated_delivery_date' => Carbon::now()->addDays($zone->delivery_days)->toDateString(),
            'phone' => $user->phone ?? '',
            'lines' => $lines,
        ];
    }

    public function remember(string $paypalOrderId, array $snapshot): void
    {
        Cache::put('checkout:'.$paypalOrderId, $snapshot, now()->addHour());
    }

    public function recall(string $paypalOrderId, User $user): array
    {
        $snapshot = Cache::pull('checkout:'.$paypalOrderId);
        if (! $snapshot || (int) $snapshot['user_id'] !== (int) $user->id) {
            throw new CheckoutException('Checkout expired or could not be verified. Please try again.');
        }

        return $snapshot;
    }

    /**
     * Stock can sell out while the buyer is on PayPal. Checked right before capture so a
     * sold-out cart stops with no charge instead of being charged and then failing.
     */
    public function assertStillInStock(array $snapshot): void
    {
        foreach ($snapshot['lines'] as $line) {
            $available = $line['variant_id']
                ? DB::table('product_variants')->where('id', $line['variant_id'])->where('status', true)->value('qty')
                : DB::table('products')->where('id', $line['product_id'])->where('status', true)->value('qty');
            if ((int) $available < $line['qty']) {
                throw new CheckoutException('An item in your cart sold out while you were paying. No charge was made; please review your cart.');
            }
        }
    }
}
