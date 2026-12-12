@extends('layouts.app')
@section('title', 'Customer ' . $user->name)
@section('content')
<section class="container py-5">
    @include('admin._nav')
    <div class="d-flex justify-content-between align-items-center mb-4"><div><h1 class="h3 fw-bold mb-1">{{ $user->name }}</h1><p class="text-muted mb-0">{{ $user->email }} · {{ $user->phone ?: 'No phone' }}</p></div><a class="btn btn-outline-secondary" href="{{ route('admin.customers.index') }}">Back to customers</a></div>
    <div class="row g-4">
        <div class="col-lg-5"><div class="card border-0 shadow-sm"><div class="card-body p-4"><h2 class="h5 fw-bold">Saved addresses</h2>@forelse($user->addresses as $address)<div class="border-bottom py-2">{{ $address->address_line1 }}{{ $address->address_line2 ? ', '.$address->address_line2 : '' }}, {{ $address->postal_code }} @if($address->is_default)<span class="badge text-bg-primary">Default</span>@endif</div>@empty<p class="text-muted">No saved addresses.</p>@endforelse</div></div></div>
        <div class="col-lg-7"><div class="card border-0 shadow-sm"><div class="card-body p-4"><h2 class="h5 fw-bold">Recent orders</h2>@forelse($user->orders as $order)<div class="d-flex justify-content-between border-bottom py-2"><span>Order #{{ $order->id }} · {{ ucfirst($order->status) }}</span><span>{{ $order->currency }} {{ number_format($order->grand_total, 2) }}</span></div>@empty<p class="text-muted">No orders.</p>@endforelse</div></div></div>
    </div>
</section>
@endsection
