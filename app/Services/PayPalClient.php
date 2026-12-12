<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use RuntimeException;

class PayPalClient
{
    private function baseUrl(): string
    {
        return config('paypal.mode') === 'live'
            ? 'https://api-m.paypal.com'
            : 'https://api-m.sandbox.paypal.com';
    }

    private function accessToken(): string
    {
        $response = Http::asForm()
            ->withBasicAuth(config('paypal.client_id'), config('paypal.client_secret'))
            ->timeout(20)
            ->post($this->baseUrl().'/v1/oauth2/token', ['grant_type' => 'client_credentials']);

        if (! $response->successful() || empty($response['access_token'])) {
            throw new RuntimeException('PayPal authentication failed (HTTP '.$response->status().').');
        }

        return $response['access_token'];
    }

    public function createOrder(string $amount, string $customId, string $returnUrl, string $cancelUrl): array
    {
        return $this->request('post', '/v2/checkout/orders', [
            'intent' => 'CAPTURE',
            'purchase_units' => [[
                'custom_id' => $customId,
                'amount' => ['currency_code' => config('paypal.currency'), 'value' => $amount],
            ]],
            'payment_source' => ['paypal' => ['experience_context' => [
                'user_action' => 'PAY_NOW',
                'return_url' => $returnUrl,
                'cancel_url' => $cancelUrl,
            ]]],
        ]);
    }

    /** Read the order before capturing, so the amount can be checked first. */
    public function getOrder(string $paypalOrderId): array
    {
        return $this->request('get', '/v2/checkout/orders/'.rawurlencode($paypalOrderId));
    }

    public function capture(string $paypalOrderId): array
    {
        return $this->request('post', '/v2/checkout/orders/'.rawurlencode($paypalOrderId).'/capture', (object) []);
    }

    private function request(string $method, string $path, array|object|null $payload = null): array
    {
        $http = Http::withToken($this->accessToken())
            ->acceptJson()
            ->timeout(30)
            ->withHeaders(['Prefer' => 'return=representation']);

        $response = match (strtolower($method)) {
            'get' => $http->get($this->baseUrl().$path),
            default => $http->post($this->baseUrl().$path, $payload),
        };

        if (! $response->successful()) {
            throw new RuntimeException('PayPal could not complete the request (HTTP '.$response->status().').');
        }

        return $response->json();
    }
}
