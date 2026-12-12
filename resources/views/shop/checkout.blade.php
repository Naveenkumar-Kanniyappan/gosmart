@extends('layouts.app')
@section('title', 'Checkout')
@section('content')
<div class="row g-4">
    <div class="col-md-7">
        <h4>Delivery</h4>
        <p class="mb-2">{{ $address->address_line1 }}{{ $address->address_line2 ? ', '.$address->address_line2 : '' }} — {{ $address->postal_code }}, Singapore</p>
        <label class="form-label">Delivery time slot</label>
        <select id="slot" class="form-select mb-3" required>
            <option value="">Choose a slot</option>
            @foreach($slots as $slot)<option value="{{ $slot }}">{{ $slot }}</option>@endforeach
        </select>
        <div id="paypal-button-container"></div>
        <div id="checkout-error" class="alert alert-danger d-none mt-3"></div>
    </div>
    <div class="col-md-5">
        <h5>Order summary</h5>
        <table class="table table-sm">
            <tr><td>Subtotal</td><td class="text-end">${{ number_format($calc['subtotal'], 2) }}</td></tr>
            <tr><td>Shipping</td><td class="text-end">${{ number_format($calc['shipping'], 2) }}</td></tr>
            <tr><td>GST (9%)</td><td class="text-end">${{ number_format($calc['gst'], 2) }}</td></tr>
            <tr class="fw-bold"><td>Total</td><td class="text-end">${{ number_format($calc['total'], 2) }}</td></tr>
        </table>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://www.paypal.com/sdk/js?client-id={{ $paypalClientId }}&currency=USD"></script>
<script>
const csrf = document.querySelector('meta[name="csrf-token"]').content;
const errBox = document.getElementById('checkout-error');

function showError(msg) { errBox.textContent = msg; errBox.classList.remove('d-none'); }

paypal.Buttons({
    onClick(data, actions) {
        if (!document.getElementById('slot').value) {
            showError('Please choose a delivery time slot first.');
            return actions.reject();
        }
        errBox.classList.add('d-none');
        return actions.resolve();
    },
    async createOrder() {
        const res = await fetch('{{ route('paypal.create') }}', {
            method: 'POST',
            headers: {'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json'},
            body: JSON.stringify({delivery_slot: document.getElementById('slot').value}),
        });
        const body = await res.json();
        if (!res.ok) { showError(body.message); throw new Error(body.message); }
        return body.id;
    },
    async onApprove(data) {
        const res = await fetch('{{ route('paypal.capture') }}', {
            method: 'POST',
            headers: {'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json'},
            body: JSON.stringify({paypal_order_id: data.orderID}),
        });
        const body = await res.json();
        if (!res.ok) { showError(body.message); return; }
        window.location = body.redirect;
    },
}).render('#paypal-button-container');
</script>
@endpush
