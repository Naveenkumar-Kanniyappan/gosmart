<?php

namespace App\Services;

use App\Models\Order;
use App\Models\PaymentIncident;
use App\Models\PincodeZone;
use App\Models\User;
use App\Models\UserAddress;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Writes an order from a cart snapshot taken after PayPal has been captured.
 * If the database write fails after the money has moved, a PaymentIncident is
 * recorded so the capture can be refunded or re-issued. Nothing is silently lost.
 */
class OrderPlacer
{
    public function __construct(private CartTotals $totals) {}

    public function place(User $user, array $snapshot, string $paypalOrderId, string $captureId): Order
    {
        try {
            return DB::transaction(function () use ($user, $snapshot, $paypalOrderId, $captureId) {
                $order = Order::create([
                    'user_id' => $user->id,
                    'subtotal' => $snapshot['subtotal'],
                    'shipping_charge' => $snapshot['shipping'],
                    'gst' => $snapshot['gst'],
                    'grand_total' => $snapshot['total'],
                    'currency' => config('paypal.currency'),
                    'status' => 'pending',
                    'payment_method' => 'paypal',
                    'payment_status' => 'completed',
                    'paypal_order_id' => $paypalOrderId,
                    'paypal_capture_id' => $captureId,
                    'shipping_address' => $snapshot['address'],
                    'pincode' => $snapshot['pincode'],
                    'delivery_zone' => $snapshot['zone_type'],
                    'delivery_slot' => $snapshot['delivery_slot'],
                    'estimated_delivery_date' => $snapshot['estimated_delivery_date'],
                    'customer_phone' => $snapshot['phone'],
                ]);

                $order->trackingEvents()->create([
                    'updated_by' => null,
                    'status' => 'pending',
                    'notes' => 'Order placed successfully.',
                ]);

                foreach ($snapshot['lines'] as $line) {
                    $order->items()->create($line);
                    if ($line['variant_id']) {
                        $updated = DB::table('product_variants')
                            ->where('id', $line['variant_id'])
                            ->where('qty', '>=', $line['qty'])
                            ->decrement('qty', $line['qty']);
                        if ($updated !== 1) {
                            throw new \RuntimeException('Stock changed while placing the order.');
                        }
                    } else {
                        $updated = DB::table('products')
                            ->where('id', $line['product_id'])
                            ->where('qty', '>=', $line['qty'])
                            ->decrement('qty', $line['qty']);
                        if ($updated !== 1) {
                            throw new \RuntimeException('Stock changed while placing the order.');
                        }
                    }
                }

                // Remove only what was ordered: items added in another tab after payment started stay in the cart.
                foreach ($snapshot['lines'] as $line) {
                    $cartLine = $user->cartItems()
                        ->where('product_id', $line['product_id'])
                        ->where('variant_id', $line['variant_id']) // null-safe: where(col, null) is "IS NULL"
                        ->lockForUpdate()
                        ->first();
                    if ($cartLine && $cartLine->qty > $line['qty']) {
                        $cartLine->decrement('qty', $line['qty']);
                    } elseif ($cartLine) {
                        $cartLine->delete();
                    }
                }

                return $order;
            });
        } catch (Throwable $e) {
            PaymentIncident::create([
                'user_id' => $user->id,
                'paypal_order_id' => $paypalOrderId,
                'paypal_capture_id' => $captureId,
                'amount' => $snapshot['total'],
                'reason' => $e->getMessage(),
            ]);
            Log::critical('Captured PayPal payment without an order', [
                'paypal_order_id' => $paypalOrderId, 'capture_id' => $captureId, 'error' => $e->getMessage(),
            ]);
            throw $e;
        }
    }

    /**
     * Places an order after Razorpay has been independently verified as captured.
     * Kept separate from place() so the existing PayPal flow remains unchanged.
     */
    public function placeRazorpay(User $user, array $snapshot, string $razorpayOrderId, string $paymentId, ?string $signature): Order
    {
        return DB::transaction(function () use ($user, $snapshot, $razorpayOrderId, $paymentId, $signature) {
            $existing = Order::where('razorpay_payment_id', $paymentId)->first();
            if ($existing) {
                return $existing;
            }

            $order = Order::create([
                'user_id' => $user->id,
                'subtotal' => $snapshot['subtotal'],
                'shipping_charge' => $snapshot['shipping'],
                'gst' => $snapshot['gst'],
                'grand_total' => $snapshot['total'],
                'currency' => config('razorpay.currency'),
                'status' => 'pending',
                'payment_method' => 'razorpay',
                'payment_status' => 'completed',
                'razorpay_order_id' => $razorpayOrderId,
                'razorpay_payment_id' => $paymentId,
                'razorpay_signature' => $signature,
                'shipping_address' => $snapshot['address'],
                'pincode' => $snapshot['pincode'],
                'delivery_zone' => $snapshot['zone_type'],
                'delivery_slot' => $snapshot['delivery_slot'],
                'estimated_delivery_date' => $snapshot['estimated_delivery_date'],
                'customer_phone' => $snapshot['phone'],
            ]);

            $order->trackingEvents()->create([
                'updated_by' => null,
                'status' => 'pending',
                'notes' => 'Order placed successfully.',
            ]);

            foreach ($snapshot['lines'] as $line) {
                $order->items()->create($line);
                $updated = $line['variant_id']
                    ? DB::table('product_variants')->where('id', $line['variant_id'])->where('qty', '>=', $line['qty'])->decrement('qty', $line['qty'])
                    : DB::table('products')->where('id', $line['product_id'])->where('qty', '>=', $line['qty'])->decrement('qty', $line['qty']);
                if ($updated !== 1) {
                    throw new \\RuntimeException('Stock changed while placing the order.');
                }
            }

            foreach ($snapshot['lines'] as $line) {
                $cartLine = $user->cartItems()->where('product_id', $line['product_id'])
                    ->where('variant_id', $line['variant_id'])->lockForUpdate()->first();
                if ($cartLine && $cartLine->qty > $line['qty']) {
                    $cartLine->decrement('qty', $line['qty']);
                } elseif ($cartLine) {
                    $cartLine->delete();
                }
            }

            return $order;
        });
    }

}
