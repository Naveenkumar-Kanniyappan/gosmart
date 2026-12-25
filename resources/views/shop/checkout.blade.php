@extends('layouts.app')
@section('title', 'Checkout')
@push('styles')
<link rel="stylesheet" href="{{ asset('assets/css/checkout.css') }}">
@endpush
@php
    $money = fn ($amount) => '$'.number_format((float) $amount, 2);
    $imageUrl = function ($product) {
        return $product?->photo() ?: asset('assets/assets/products/placeholder.svg');
    };
    $canPay = ! $deliveryProblem && $slots;
    $paypalReady = $canPay && filled($paypalClientId);
    $paymentReady = $paypalReady || ($canPay && $razorpayEnabled);
@endphp
@section('content')
<section class="checkout-page">
    <div class="container">
        <header class="checkout-header">
            <h1 class="checkout-title">Checkout</h1>
            <a class="checkout-back" href="{{ route('cart') }}"><i class="fas fa-arrow-left" aria-hidden="true"></i> Back to cart</a>
        </header>

        <div class="row g-4">
            <div class="col-lg-7">
                {{-- 1. Address --}}
                <section class="checkout-step" aria-labelledby="step-address">
                    <div class="checkout-step__head">
                        <h2 class="checkout-step__title" id="step-address"><span class="checkout-step__num">1</span> Delivery address</h2>
                        <a class="checkout-step__action" href="{{ route('account.addresses.index', ['continue' => 'checkout']) }}">Change</a>
                    </div>
                    <p class="checkout-address">
                        {{ $address->address_line1 }}{{ $address->address_line2 ? ', '.$address->address_line2 : '' }}<br>
                        Singapore {{ $address->postal_code }}
                    </p>
                    @if($deliveryProblem)
                        <p class="checkout-problem" role="alert"><i class="fas fa-circle-exclamation" aria-hidden="true"></i> {{ $deliveryProblem }} <a href="{{ route('account.addresses.index', ['continue' => 'checkout']) }}">Update address</a></p>
                    @endif
                </section>

                {{-- 2. Delivery slot --}}
                <section class="checkout-step" aria-labelledby="step-slot">
                    <div class="checkout-step__head">
                        <h2 class="checkout-step__title" id="step-slot"><span class="checkout-step__num">2</span> Delivery time</h2>
                        @if($calc['zone'])
                            <span class="checkout-step__hint">{{ $calc['zone']->zone_type }} · arrives in {{ $calc['zone']->delivery_days }} {{ Str::plural('day', $calc['zone']->delivery_days) }}</span>
                        @endif
                    </div>
                    @if($deliveryProblem)
                        <p class="checkout-muted">Available once we can deliver to your address.</p>
                    @elseif(! $slots)
                        <p class="checkout-problem" role="alert">No delivery slots are available for your area right now. Please contact the store.</p>
                    @else
                        <fieldset class="checkout-slots">
                            <legend class="visually-hidden">Choose a delivery time slot</legend>
                            @foreach($slots as $slot)
                                <label class="checkout-slot">
                                    <input type="radio" name="slot" value="{{ $slot }}" @checked($loop->first && count($slots) === 1)>
                                    <span class="checkout-slot__box"><i class="far fa-clock" aria-hidden="true"></i> {{ $slot }}</span>
                                </label>
                            @endforeach
                        </fieldset>
                    @endif
                </section>

                {{-- 3. Payment --}}
                <section class="checkout-step" aria-labelledby="step-pay">
                    <div class="checkout-step__head">
                        <h2 class="checkout-step__title" id="step-pay"><span class="checkout-step__num">3</span> Payment</h2>
                    </div>
                    @if(! $canPay)
                        <p class="checkout-muted">Complete the steps above to pay.</p>
                    @elseif(! $paymentReady)
                        <p class="checkout-problem" role="alert">Online payment is not available right now. Please try again later or contact the store.</p>
                    @else
                        <fieldset class="mb-3 border-0 p-0">
                            <legend class="visually-hidden">Choose payment method</legend>
                            @if($paypalReady)
                                <label class="me-3"><input type="radio" name="payment_method" value="paypal" checked> PayPal</label>
                            @endif
                            @if($razorpayEnabled)
                                <label><input type="radio" name="payment_method" value="razorpay" @checked(! $paypalReady)> Razorpay</label>
                            @endif
                        </fieldset>
                        @if($paypalReady)<div id="paypal-button-container" class="payment-provider-panel"></div>@endif
                        @if($razorpayEnabled)
                            <div id="razorpay-payment-panel" class="payment-provider-panel" @if($paypalReady) hidden @endif>
                                <p class="small text-muted mb-2">Pay securely using the payment methods enabled for your Razorpay account.</p>
                                <button type="button" id="razorpay-pay-button" class="btn btn-primary">Pay with Razorpay</button>
                            </div>
                        @endif
                        <noscript><p class="checkout-problem">Please enable JavaScript to complete payment.</p></noscript>
                    @endif
                    <div id="checkout-error" class="checkout-problem d-none" role="alert"></div>
                </section>
            </div>

            <div class="col-lg-5">
                <aside class="checkout-summary" aria-label="Order summary">
                    <h2 class="checkout-summary__title">Order summary</h2>
                    <ul class="checkout-items">
                        @foreach($calc['items'] as $item)
                            @php($price = $item->variant ? $item->variant->price : $item->product->offer_price)
                            <li class="checkout-item">
                                <span class="checkout-item__image">
                                    <img src="{{ $imageUrl($item->product) }}" alt="" loading="lazy">
                                    <span class="checkout-item__qty" aria-label="Quantity {{ $item->qty }}">{{ $item->qty }}</span>
                                </span>
                                <span class="checkout-item__name">
                                    {{ $item->product->name }}
                                    <small>{{ $item->variant ? $item->variant->label : rtrim(rtrim(number_format((float) $item->product->unit_amount, 2), '0'), '.').' '.$item->product->unit }}</small>
                                </span>
                                <span class="checkout-item__total">{{ $money($price * $item->qty) }}</span>
                            </li>
                        @endforeach
                    </ul>
                    <dl class="checkout-totals">
                        <div><dt>Subtotal</dt><dd>{{ $money($calc['subtotal']) }}</dd></div>
                        <div><dt>Delivery</dt><dd>{{ $calc['zone'] ? ($calc['shipping'] > 0 ? $money($calc['shipping']) : 'Free') : '—' }}</dd></div>
                        <div><dt>GST (9%)</dt><dd>{{ $money($calc['gst']) }}</dd></div>
                        <div class="checkout-totals__grand"><dt>Total <small>{{ $currency }}</small></dt><dd>{{ $money($calc['total']) }}</dd></div>
                    </dl>
                    <p class="checkout-secure"><i class="fas fa-lock" aria-hidden="true"></i> Payments are processed securely by PayPal or Razorpay</p>
                </aside>
            </div>
        </div>
    </div>
</section>
@endsection

@if($paymentReady)
@push('scripts')
@if($paypalReady)
<script src="https://www.paypal.com/sdk/js?client-id={{ urlencode($paypalClientId) }}&currency={{ urlencode($currency) }}" onerror="window.paypalLoadFailed = true"></script>
@endif
@if($razorpayEnabled)
<script src="https://checkout.razorpay.com/v1/checkout.js"></script>
@endif
<script>
(() => {
    const csrf = document.querySelector('meta[name="csrf-token"]').content;
    const errBox = document.getElementById('checkout-error');
    const showError = (message) => { errBox.textContent = message; errBox.classList.remove('d-none'); };
    const hideError = () => errBox.classList.add('d-none');
    const selectedSlot = () => document.querySelector('input[name="slot"]:checked')?.value || '';
    const post = async (url, payload) => {
        let response;
        try {
            response = await fetch(url, {
                method: 'POST',
                headers: {'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json'},
                body: JSON.stringify(payload),
            });
        } catch (e) {
            throw new Error('Network problem. Please check your connection and try again.');
        }
        const body = await response.json().catch(() => ({}));
        if (response.status === 419) throw new Error('Your session expired. Please refresh the page and try again.');
        if (!response.ok) throw new Error(body.message || 'Something went wrong. Please try again.');
        return body;
    };

    const methodInputs = document.querySelectorAll('input[name="payment_method"]');
    const paypalPanel = document.getElementById('paypal-button-container');
    const razorpayPanel = document.getElementById('razorpay-payment-panel');
    const currentMethod = () => document.querySelector('input[name="payment_method"]:checked')?.value;
    methodInputs.forEach(input => input.addEventListener('change', () => {
        if (paypalPanel) paypalPanel.hidden = currentMethod() !== 'paypal';
        if (razorpayPanel) razorpayPanel.hidden = currentMethod() !== 'razorpay';
        hideError();
    }));

    @if($paypalReady)
    if (window.paypalLoadFailed || typeof window.paypal === 'undefined') {
        showError('PayPal could not be loaded. Please refresh and try again.');
    } else {
        paypal.Buttons({
            onClick(data, actions) {
                if (!selectedSlot()) { showError('Please choose a delivery time slot first.'); return actions.reject(); }
                hideError(); return actions.resolve();
            },
            async createOrder() {
                try { return (await post(@json(route('paypal.create')), {delivery_slot: selectedSlot()})).id; }
                catch (error) { showError(error.message); throw error; }
            },
            async onApprove(data) {
                try {
                    const body = await post(@json(route('paypal.capture')), {paypal_order_id: data.orderID});
                    window.location = body.redirect;
                } catch (error) { showError(error.message); }
            },
            onError() { showError('PayPal payment could not be completed. Please try again.'); },
        }).render('#paypal-button-container');
    }
    @endif

    @if($razorpayEnabled)
    const razorpayButton = document.getElementById('razorpay-pay-button');
    razorpayButton?.addEventListener('click', async () => {
        if (!selectedSlot()) { showError('Please choose a delivery time slot first.'); return; }
        if (typeof window.Razorpay === 'undefined') { showError('Razorpay checkout could not be loaded. Please refresh and try again.'); return; }
        razorpayButton.disabled = true;
        hideError();
        try {
            const order = await post(@json(route('razorpay.create')), {delivery_slot: selectedSlot()});
            const checkout = new Razorpay({
                key: order.key,
                amount: order.amount,
                currency: order.currency,
                name: order.name,
                description: order.description,
                order_id: order.id,
                prefill: order.prefill,
                theme: {color: '#2563eb'},
                handler: async (response) => {
                    try {
                        const result = await post(@json(route('razorpay.verify')), {
                            razorpay_order_id: response.razorpay_order_id,
                            razorpay_payment_id: response.razorpay_payment_id,
                            razorpay_signature: response.razorpay_signature
                        });
                        window.location = result.redirect;
                    } catch (error) { showError(error.message); razorpayButton.disabled = false; }
                },
                modal: { ondismiss: () => { razorpayButton.disabled = false; } }
            });
            checkout.on('payment.failed', (response) => {
                showError(response.error?.description || 'Razorpay payment failed. Please try again.');
                razorpayButton.disabled = false;
            });
            checkout.open();
        } catch (error) {
            showError(error.message);
            razorpayButton.disabled = false;
        }
    });
    @endif
})();
</script>
@endpush
@endif
