@extends('layouts.app')
@section('title', 'Order #' . $order->id)
@section('content')
<section class="container py-5">
    <div class="d-flex flex-wrap justify-content-between align-items-start mb-4">
        <div>
            <h1 class="h3 fw-bold mb-1">Order #{{ $order->id }}</h1>
            <p class="text-muted mb-0">Placed {{ $order->created_at->format('d M Y, h:i A') }}</p>
        </div>
        <span class="badge text-bg-primary fs-6">{{ ucfirst($order->status) }}</span>
    </div>

    <div class="row g-4">
        <div class="col-lg-8">
            <div class="card border-0 shadow-sm mb-4">
                <div class="card-body p-4">
                    <h2 class="h5 fw-bold mb-3">Items</h2>
                    @foreach($order->items as $item)
                        <div class="d-flex justify-content-between align-items-start border-bottom py-3">
                            <div>
                                <strong>{{ $item->product?->name ?? $item->product_name }}</strong>
                                @if($item->variant_label)<div class="small text-muted">{{ $item->variant_label }}</div>@endif
                                <div class="small text-muted">Quantity: {{ $item->qty }}</div>
                            </div>
                            <span>{{ $order->currency }} ${{ number_format($item->price * $item->qty, 2) }}</span>
                        </div>
                    @endforeach
                </div>
            </div>
            <div class="card border-0 shadow-sm">
                <div class="card-body p-4">
                    <h2 class="h5 fw-bold mb-3">Delivery</h2>
                    <p class="mb-1">{{ $order->shipping_address }}</p>
                    <p class="text-muted mb-1">Postal code: {{ $order->pincode }}</p>
                    <p class="text-muted mb-1">Time slot: {{ $order->delivery_slot ?: 'Not selected' }}</p>
                    <p class="text-muted mb-0">Estimated delivery: {{ $order->estimated_delivery_date->format('d M Y') }}</p>
                </div>
            </div>
            <div class="card border-0 shadow-sm mt-4">
                <div class="card-body p-4">
                    <h2 class="h5 fw-bold mb-3">Tracking history</h2>
                    @forelse($order->trackingEvents as $event)
                        <div class="border-start border-3 ps-3 pb-3 mb-2">
                            <strong>{{ ucfirst(str_replace('_', ' ', $event->status)) }}</strong>
                            <div class="small text-muted">{{ $event->tracked_at->format('d M Y, h:i A') }}@if($event->current_location) · {{ $event->current_location }}@endif</div>
                            @if($event->notes)<p class="mb-0">{{ $event->notes }}</p>@endif
                        </div>
                    @empty
                        <p class="text-muted mb-0">Tracking updates will appear here when available.</p>
                    @endforelse
                </div>
            </div>
        </div>
        <div class="col-lg-4">
            <div class="card border-0 shadow-sm">
                <div class="card-body p-4">
                    <h2 class="h5 fw-bold mb-3">Payment &amp; total</h2>
                    <p class="d-flex justify-content-between"><span>Payment status</span><strong>{{ ucfirst($order->payment_status) }}</strong></p>
                    <p class="d-flex justify-content-between"><span>Subtotal</span><span>${{ number_format($order->subtotal, 2) }}</span></p>
                    <p class="d-flex justify-content-between"><span>Shipping</span><span>${{ number_format($order->shipping_charge, 2) }}</span></p>
                    <p class="d-flex justify-content-between"><span>GST</span><span>${{ number_format($order->gst, 2) }}</span></p>
                    <hr>
                    <p class="d-flex justify-content-between fw-bold"><span>Total</span><span>${{ number_format($order->grand_total, 2) }}</span></p>
                </div>
            </div>
        </div>
    </div>
    <div class="d-flex gap-2 mt-4">
        <a href="{{ route('orders.index') }}" class="btn btn-outline-primary">All orders</a>
        <a href="{{ route('shop') }}" class="btn btn-primary-custom">Continue shopping</a>
    </div>
</section>
@endsection
