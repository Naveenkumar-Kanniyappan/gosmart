<?php

namespace App\Http\Controllers\Shop;

use App\Exceptions\CheckoutException;
use App\Http\Controllers\Controller;
use App\Models\PaymentIncident;
use App\Services\CheckoutService;
use App\Services\OrderPlacer;
use App\Services\PayPalClient;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use RuntimeException;

class PayPalController extends Controller
{
    public function __construct(
        private PayPalClient $paypal,
        private CheckoutService $checkout,
        private OrderPlacer $placer,
    ) {}

    /** Step 1: server computes the total and creates the PayPal order. */
    public function createOrder(Request $request)
    {
        $data = $request->validate(['delivery_slot' => ['required', 'string', 'max:50']]);

        try {
            $snapshot = $this->checkout->snapshot($request->user(), $data['delivery_slot']);
            $amount = number_format($snapshot['total'], 2, '.', '');

            $order = $this->paypal->createOrder(
                $amount,
                (string) $request->user()->id,
                route('checkout'),
                route('checkout'),
            );

            $this->checkout->remember($order['id'], $snapshot);

            return response()->json(['id' => $order['id']]);
        } catch (CheckoutException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        } catch (RuntimeException $e) {
            Log::error('PayPal create failed: '.$e->getMessage());

            return response()->json(['message' => 'Payment could not be started. Please try again.'], 502);
        }
    }

    /**
     * Step 2: after the buyer approves, verify the PayPal order matches what we
     * stored, capture it, and only then write the order. The browser sends
     * only the PayPal order id.
     */
    public function captureAndPlace(Request $request)
    {
        $data = $request->validate(['paypal_order_id' => ['required', 'string', 'regex:/^[A-Z0-9-]{10,}$/i']]);
        $paypalOrderId = $data['paypal_order_id'];

        try {
            $snapshot = $this->checkout->recall($paypalOrderId, $request->user());

            // Check the PayPal order BEFORE capturing, so a mismatch never moves money.
            $remote = $this->paypal->getOrder($paypalOrderId);
            $unit = $remote['purchase_units'][0] ?? [];
            $remoteAmount = $unit['amount'] ?? [];
            if (($unit['custom_id'] ?? '') !== (string) $request->user()->id
                || ($remoteAmount['currency_code'] ?? '') !== config('paypal.currency')
                || number_format((float) ($remoteAmount['value'] ?? -1), 2, '.', '') !== number_format($snapshot['total'], 2, '.', '')) {
                throw new CheckoutException('Payment details did not match your cart. No charge was made.');
            }
            $this->checkout->assertStillInStock($snapshot);

            $captureStarted = true;
            $capture = $this->paypal->capture($paypalOrderId);
            $captureId = $capture['purchase_units'][0]['payments']['captures'][0]['id'] ?? null;
            if (($capture['status'] ?? '') !== 'COMPLETED' || ! $captureId) {
                throw new CheckoutException('PayPal did not complete the payment. Please try again.');
            }

            $order = $this->placer->place($request->user(), $snapshot, $paypalOrderId, $captureId);

            return response()->json(['redirect' => route('orders.show', $order)]);
        } catch (CheckoutException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        } catch (RuntimeException $e) {
            Log::error('PayPal capture failed: '.$e->getMessage(), ['paypal_order_id' => $paypalOrderId]);
            // The capture may have gone through at PayPal even though the call failed (timeout, 5xx).
            // OrderPlacer records its own failures, so only an unanswered capture call is logged here.
            if (($captureStarted ?? false) && ! isset($capture)) {
                PaymentIncident::create([
                    'user_id' => $request->user()->id,
                    'paypal_order_id' => $paypalOrderId,
                    'amount' => $snapshot['total'] ?? null,
                    'reason' => 'Capture call failed; check PayPal for this order: '.$e->getMessage(),
                ]);
            }

            return response()->json(['message' => 'We could not confirm your payment. If you were charged, contact support with this reference: '.$paypalOrderId], 502);
        }
    }
}
