<?php

namespace App\Http\Controllers\Shop;

use App\Exceptions\CheckoutException;
use App\Http\Controllers\Controller;
use App\Services\CartTotals;
use App\Services\CheckoutService;
use Illuminate\Http\Request;

class CheckoutController extends Controller
{
    public function __construct(private CartTotals $totals, private CheckoutService $checkout) {}

    public function show(Request $request)
    {
        $user = $request->user();
        $address = $this->checkout->defaultAddress($user);

        if (! $address) {
            return redirect()->route('account.addresses.index', ['continue' => 'checkout'])->with('status', 'Save a delivery address to continue to checkout.');
        }

        try {
            $calc = $this->totals->forUser($user, $address->postal_code);
        } catch (CheckoutException $e) {
            return redirect()->route('cart')->withErrors(['checkout' => $e->getMessage()]);
        }

        // Same rule the payment step enforces, shown up front instead of after clicking PayPal.
        $deliveryProblem = $this->checkout->deliveryProblem($address, $calc['zone']);
        $calc['items']->loadMissing('product.images'); // thumbnails only; products are already loaded

        return view('shop.checkout', [
            'address' => $address,
            'calc' => $calc,
            'slots' => $calc['zone']?->slotList() ?? [],
            'deliveryProblem' => $deliveryProblem,
            'paypalClientId' => config('paypal.client_id'),
            'razorpayKeyId' => config('razorpay.key_id'),
            'razorpayEnabled' => config('razorpay.enabled') && filled(config('razorpay.key_id')) && filled(config('razorpay.key_secret')),
            'currency' => config('paypal.currency'),
            'razorpayCurrency' => config('razorpay.currency'),
        ]);
    }
}
