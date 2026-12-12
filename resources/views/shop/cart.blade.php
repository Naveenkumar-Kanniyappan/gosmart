@extends('layouts.app')
@section('title', 'Cart')
@section('content')
<h3 class="mb-3">Your cart</h3>
@if($items->isEmpty())
    <p class="text-muted">Your cart is empty.</p>
@else
<table class="table align-middle">
    <thead><tr><th>Item</th><th>Qty</th><th class="text-end">Price</th><th></th></tr></thead>
    <tbody>
    @foreach($items as $item)
        <tr>
            <td>{{ $item->product->name }}@if($item->variant) <small class="text-muted">({{ $item->variant->label }})</small>@endif</td>
            <td>
                <form method="POST" action="{{ route('cart.update', $item) }}" class="d-flex gap-1">@csrf @method('PATCH')
                    <input class="form-control form-control-sm w-auto" type="number" name="qty" min="1" max="50" value="{{ $item->qty }}">
                    <button class="btn btn-sm btn-outline-secondary">Update</button>
                </form>
            </td>
            <td class="text-end">${{ number_format(($item->variant?->price ?? $item->product->offer_price) * $item->qty, 2) }}</td>
            <td>
                <form method="POST" action="{{ route('cart.remove', $item) }}">@csrf @method('DELETE')
                    <button class="btn btn-sm btn-link text-danger">Remove</button>
                </form>
            </td>
        </tr>
    @endforeach
    </tbody>
</table>
<a class="btn btn-primary" href="{{ route('checkout') }}">Proceed to checkout</a>
@endif
@endsection
