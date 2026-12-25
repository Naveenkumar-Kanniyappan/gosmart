<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use RuntimeException;

class RazorpayClient
{
    private function http()
    {
        $key = config('razorpay.key_id');
        $secret = config('razorpay.key_secret');
        if (! $key || ! $secret) {
            throw new RuntimeException('Razorpay credentials are not configured.');
        }

        return Http::withBasicAuth($key, $secret)->acceptJson()->asJson()->timeout(25);
    }

    private function request(string $method, string $path, array $payload = []): array
    {
        $url = rtrim(config('razorpay.base_url'), '/').$path;
        $response = $method === 'get'
            ? $this->http()->get($url)
            : $this->http()->post($url, $payload);

        if (! $response->successful()) {
            throw new RuntimeException('Razorpay API request failed (HTTP '.$response->status().').');
        }

        return $response->json() ?? [];
    }

    public function createOrder(int $amount, string $currency, string $receipt, array $notes = []): array
    {
        return $this->request('post', '/orders', [
            'amount' => $amount,
            'currency' => $currency,
            'receipt' => substr($receipt, 0, 40),
            'notes' => $notes,
        ]);
    }

    public function fetchPayment(string $paymentId): array
    {
        return $this->request('get', '/payments/'.rawurlencode($paymentId));
    }

    public function refund(string $paymentId, ?int $amount = null): array
    {
        return $this->request('post', '/payments/'.rawurlencode($paymentId).'/refund',
            $amount === null ? [] : ['amount' => $amount]);
    }

    public function verifyPaymentSignature(string $orderId, string $paymentId, string $signature): bool
    {
        $expected = hash_hmac('sha256', $orderId.'|'.$paymentId, (string) config('razorpay.key_secret'));
        return hash_equals($expected, $signature);
    }

    public function verifyWebhookSignature(string $body, string $signature): bool
    {
        $expected = hash_hmac('sha256', $body, (string) config('razorpay.webhook_secret'));
        return hash_equals($expected, $signature);
    }
}
