@extends('layouts.app')
@section('title', $pay ? 'Wholesale checkout' : 'Wholesale cart')
@section('content')
<section class="container py-5">
    <a href="{{ route('wholesale') }}">Continue wholesale shopping</a>
    <h1 class="h2 my-4">{{ $pay ? 'Wholesale checkout' : 'Wholesale cart' }}</h1>
    @foreach($invalid as $id => $name)
        <form class="alert alert-warning" method="POST" action="{{ route('wholesale.change', $id) }}">
            @csrf {{ $name }} is unavailable in this quantity.
            <button class="btn btn-link" name="quantity" value="0">Remove</button>
        </form>
    @endforeach
    @forelse($lines as $line)
        <div class="d-flex flex-wrap align-items-center gap-3 py-3 border-bottom">
            <div class="me-auto"><strong>{{ $line['product_name'] }}</strong>
                <div>{{ $line['quantity'] }} × {{ $currency }} {{ number_format($line['unit_price'], 2) }}</div>
            </div>
            @unless($pay)
                <form class="d-flex gap-2" method="POST" action="{{ route('wholesale.change', $line['product_id']) }}">
                    @csrf
                    <input aria-label="Quantity" class="form-control" style="max-width:7em" type="number" min="1" required name="quantity" value="{{ $line['quantity'] }}">
                    <button class="btn btn-outline-primary">Update</button>
                </form>
                <form method="POST" action="{{ route('wholesale.change', $line['product_id']) }}">
                    @csrf <button class="btn btn-link text-danger" name="quantity" value="0">Remove</button>
                </form>
            @endunless
            <strong>{{ $currency }} {{ number_format($line['line_total'], 2) }}</strong>
        </div>
    @empty
        <p>No available items in your wholesale cart.</p>
    @endforelse
    @if($lines && !$invalid)
        <div class="row mt-4 g-4">
            <div class="col-md-7">
                @if($pay)
                    <h2 class="h5">Delivery address</h2>
                    <p>{{ $address->address_line1 }} {{ $address->address_line2 }}, {{ $address->postal_code }}</p>
                    <a href="{{ route('account.addresses.index', ['continue' => 'wholesale.checkout']) }}">Manage addresses</a>
                    <a class="ms-3" href="{{ route('wholesale.cart') }}">Edit cart</a>
                @endif
            </div>
            <div class="col-md-5">
                <h2 class="h4 mb-3">Total {{ $currency }} {{ $amount }}</h2>
                @if(!$pay)
                    <a class="btn btn-primary-custom rounded-pill w-100" href="{{ route('wholesale.checkout') }}">Proceed to checkout</a>
                @elseif(config('paypal.client_id') && config('paypal.client_secret'))
                    <div id="payment-error" role="alert" class="text-danger"></div>
                    <div id="paypal-buttons"></div>
                    @push('scripts')
                    <script src="https://www.paypal.com/sdk/js?client-id={{ urlencode(config('paypal.client_id')) }}&amp;currency={{ $currency }}"></script>
                    <script>
                    (() => {
                        const error = document.getElementById('payment-error');
                        async function post(url, body) {
                            const response = await fetch(url, {
                                method: 'POST',
                                headers: {'Content-Type':'application/json', Accept:'application/json', 'X-CSRF-TOKEN': @json(csrf_token())},
                                body: JSON.stringify(body)
                            });
                            const result = await response.json();
                            if (!response.ok) throw new Error(result.message || 'Payment unavailable.');
                            return result;
                        }
                        if (!window.paypal) {
                            error.textContent = 'PayPal could not load. Refresh this page to retry.';
                            return;
                        }
                        paypal.Buttons({
                            createOrder: async () => (await post(@json(route('wholesale.create')), {})).id,
                            onApprove: async data => {
                                const result = await post(@json(route('wholesale.capture')), {id:data.orderID});
                                location.assign(result.redirect);
                            },
                            onError: err => { error.textContent = err.message || 'Payment could not be confirmed. Contact support.'; }
                        }).render('#paypal-buttons');
                    })();
                    </script>
                    @endpush
                @else
                    <p class="alert alert-warning">PayPal is not configured. Your cart is saved for this session.</p>
                @endif
            </div>
        </div>
    @endif
</section>
@endsection
