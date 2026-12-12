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
            return redirect()->route('cart')->withErrors(['checkout' => 'Add a delivery address before checkout.']);
        }

        try {
            $calc = $this->totals->forUser($user, $address->postal_code);
        } catch (CheckoutException $e) {
            return redirect()->route('cart')->withErrors(['checkout' => $e->getMessage()]);
        }

        $slots = $calc['zone']?->slotList() ?? [];

        return view('shop.checkout', [
            'address' => $address,
            'calc' => $calc,
            'slots' => $slots,
            'paypalClientId' => config('paypal.client_id'),
        ]);
    }
}
