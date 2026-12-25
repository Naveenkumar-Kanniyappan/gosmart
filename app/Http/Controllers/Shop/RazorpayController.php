<?php

namespace App\Http\Controllers\Shop;

use App\Exceptions\CheckoutException;
use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\RazorpayPayment;
use App\Services\CheckoutService;
use App\Services\OrderPlacer;
use App\Services\RazorpayClient;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use RuntimeException;

class RazorpayController extends Controller
{
    public function __construct(
        private RazorpayClient $razorpay,
        private CheckoutService $checkout,
        private OrderPlacer $placer,
    ) {}

    public function createOrder(Request $request)
    {
        $data = $request->validate(['delivery_slot' => ['required', 'string', 'max:50']]);
        try {
            $snapshot = $this->checkout->snapshot($request->user(), $data['delivery_slot']);
            $currency = config('razorpay.currency');
            $amount = $this->minorUnits((float) $snapshot['total'], $currency);
            $remote = $this->razorpay->createOrder(
                $amount,
                $currency,
                'gosg-'.$request->user()->id.'-'.bin2hex(random_bytes(6)),
                ['user_id' => (string) $request->user()->id]
            );
            $attempt = RazorpayPayment::create([
                'user_id' => $request->user()->id,
                'razorpay_order_id' => $remote['id'],
                'amount' => $amount,
                'currency' => $currency,
                'snapshot' => $snapshot,
                'status' => 'created',
            ]);

            return response()->json([
                'id' => $remote['id'],
                'amount' => $amount,
                'currency' => $currency,
                'key' => config('razorpay.key_id'),
                'name' => config('app.name', 'Gosgmart'),
                'description' => 'Gosgmart order payment',
                'prefill' => ['name' => $request->user()->name, 'email' => $request->user()->email],
            ]);
        } catch (CheckoutException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        } catch (RuntimeException $e) {
            Log::error('Razorpay order creation failed: '.$e->getMessage());
            return response()->json(['message' => 'Razorpay payment could not be started. Please try again.'], 502);
        }
    }

    public function verify(Request $request)
    {
        $data = $request->validate([
            'razorpay_order_id' => ['required', 'string', 'max:64'],
            'razorpay_payment_id' => ['required', 'string', 'max:64'],
            'razorpay_signature' => ['required', 'string', 'size:64'],
        ]);

        try {
            $attempt = RazorpayPayment::where('razorpay_order_id', $data['razorpay_order_id'])
                ->where('user_id', $request->user()->id)->firstOrFail();

            if (! $this->razorpay->verifyPaymentSignature(
                $data['razorpay_order_id'], $data['razorpay_payment_id'], $data['razorpay_signature']
            )) {
                return response()->json(['message' => 'Payment signature verification failed.'], 422);
            }

            $this->completePayment($attempt, $data['razorpay_payment_id'], $data['razorpay_signature']);
            $order = $attempt->fresh()->order_id ? Order::findOrFail($attempt->fresh()->order_id) : null;

            return response()->json(['redirect' => $order ? route('orders.show', $order) : route('orders.index')]);
        } catch (CheckoutException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        } catch (RuntimeException $e) {
            Log::error('Razorpay verification failed: '.$e->getMessage());
            return response()->json(['message' => 'We could not confirm your payment. Please contact support before retrying.'], 502);
        }
    }

    public function webhook(Request $request)
    {
        $body = $request->getContent();
        $signature = (string) $request->header('X-Razorpay-Signature');
        if (! $signature || ! $this->razorpay->verifyWebhookSignature($body, $signature)) {
            return response('Invalid signature', 400);
        }

        $event = json_decode($body, true) ?: [];
        $eventName = $event['event'] ?? '';
        $payment = $event['payload']['payment']['entity'] ?? [];

        if ($eventName === 'payment.failed') {
            $failedOrderId = $payment['order_id'] ?? null;
            if ($failedOrderId) {
                RazorpayPayment::where('razorpay_order_id', $failedOrderId)
                    ->whereNull('order_id')->update(['status' => 'failed']);
            }
            return response()->json(['status' => 'failure recorded']);
        }

        if ($eventName !== 'payment.captured') {
            return response()->json(['status' => 'ignored']);
        }
        $orderId = $payment['order_id'] ?? null;
        $paymentId = $payment['id'] ?? null;
        if (! $orderId || ! $paymentId) {
            return response('Invalid payment event', 400);
        }

        $attempt = RazorpayPayment::where('razorpay_order_id', $orderId)->first();
        if (! $attempt) {
            Log::warning('Razorpay webhook has no matching checkout attempt', ['order_id' => $orderId]);
            return response()->json(['status' => 'unmatched'], 202);
        }

        try {
            $this->completePayment($attempt, $paymentId, null, true);
            return response()->json(['status' => 'processed']);
        } catch (\Throwable $e) {
            Log::critical('Razorpay webhook could not place order', ['order_id' => $orderId, 'error' => $e->getMessage()]);
            return response('Payment received but order needs support review', 500);
        }
    }

    private function completePayment(RazorpayPayment $attempt, string $paymentId, ?string $signature, bool $fromWebhook = false): void
    {
        DB::transaction(function () use ($attempt, $paymentId, $signature, $fromWebhook) {
            $locked = RazorpayPayment::whereKey($attempt->id)->lockForUpdate()->firstOrFail();
            if ($locked->order_id) {
                return;
            }

            $remote = $this->razorpay->fetchPayment($paymentId);
            $expectedAmount = (int) $locked->amount;
            if (($remote['order_id'] ?? null) !== $locked->razorpay_order_id
                || ($remote['status'] ?? null) !== 'captured'
                || (int) ($remote['amount'] ?? -1) !== $expectedAmount
                || strtoupper((string) ($remote['currency'] ?? '')) !== $locked->currency) {
                throw new CheckoutException('Razorpay payment details did not match this checkout.');
            }

            $snapshot = $locked->snapshot;
            $this->checkout->assertStillInStock($snapshot);
            $order = $this->placer->placeRazorpay(
                \App\Models\User::findOrFail($locked->user_id),
                $snapshot,
                $locked->razorpay_order_id,
                $paymentId,
                $signature
            );
            $locked->update([
                'razorpay_payment_id' => $paymentId,
                'razorpay_signature' => $signature,
                'status' => 'captured',
                'order_id' => $order->id,
            ]);
        });
    }

    private function minorUnits(float $amount, string $currency): int
    {
        $zeroDecimal = ['BIF','CLP','DJF','GNF','JPY','KMF','KRW','MGA','PYG','RWF','UGX','VND','VUV','XAF','XOF','XPF'];
        $threeDecimal = ['BHD','JOD','KWD','OMR','TND'];
        $exponent = in_array($currency, $zeroDecimal, true) ? 0 : (in_array($currency, $threeDecimal, true) ? 3 : 2);
        return (int) round($amount * (10 ** $exponent));
    }
}
