@extends('layouts.app')
@section('title', 'Order #'.$order->id)
@push('styles')
<link rel="stylesheet" href="{{ asset('assets/css/orders.css') }}">
@endpush
@php
    $money = fn ($amount) => '$'.number_format((float) $amount, 2);
    $imageUrl = function ($product) {
        $path = $product?->image ?: $product?->images->first()?->path;
        if (! $path) {
            return asset('assets/assets/products/placeholder.svg');
        }

        return asset(str_starts_with($path, 'assets/') || str_starts_with($path, 'storage/') || str_starts_with($path, 'http') ? $path : 'storage/'.$path);
    };
    $steps = \App\Models\Order::PROGRESS_STEPS;
    // Delivered completes every step; otherwise the order's status is the current step.
    $currentStep = $order->status === 'delivered' ? count($steps) : array_search($order->status, array_keys($steps), true);
    $events = $order->trackingEvents->sortByDesc('tracked_at')->values(); // newest first
@endphp
@section('content')
<section class="orders-page">
    <div class="container">
        <a class="orders-link orders-back" href="{{ route('orders.index') }}"><i class="fas fa-arrow-left" aria-hidden="true"></i> All orders</a>

        <header class="orders-header">
            <div>
                <h1 class="orders-title">Order #{{ $order->id }}</h1>
                <p class="orders-subtitle">Placed <time datetime="{{ $order->created_at->toIso8601String() }}" data-local>{{ $order->created_at->format('d M Y, h:i A') }} UTC</time></p>
            </div>
            <span class="order-status order-status--{{ $order->statusTone() }} order-status--lg">{{ ucfirst($order->status) }}</span>
        </header>

        @if($order->status === 'cancelled')
            <div class="order-cancelled" role="status"><i class="fas fa-circle-xmark" aria-hidden="true"></i> This order was cancelled. Contact the store if you have questions about a refund.</div>
        @else
            <ol class="order-progress" aria-label="Order progress">
                @foreach($steps as $label)
                    @php($state = $loop->index < $currentStep ? 'done' : ($loop->index === $currentStep ? 'current' : 'todo'))
                    <li class="order-progress__step order-progress__step--{{ $state }}" @if($state === 'current') aria-current="step" @endif>
                        <span class="order-progress__dot" aria-hidden="true">@if($state === 'done')<i class="fas fa-check"></i>@endif</span>
                        <span class="order-progress__label">{{ $label }}</span>
                    </li>
                @endforeach
            </ol>
        @endif

        <div class="row g-4">
            <div class="col-lg-8">
                <section class="order-card" aria-labelledby="order-items">
                    <h2 class="order-card__title" id="order-items">Items</h2>
                    <ul class="order-items">
                        @foreach($order->items as $item)
                            <li class="order-item">
                                <img class="order-item__image" src="{{ $imageUrl($item->product) }}" alt="" loading="lazy">
                                <div class="order-item__info">
                                    {{-- Name and option as they were when ordered, even if the product was renamed since. --}}
                                    @if($item->product)
                                        <a class="order-item__name" href="{{ route('product.show', $item->product) }}">{{ $item->product_name }}</a>
                                    @else
                                        <span class="order-item__name">{{ $item->product_name }}</span>
                                    @endif
                                    <div class="order-item__meta">
                                        @if($item->variant_label){{ $item->variant_label }} · @endif{{ $item->qty }} × {{ $money($item->price) }}
                                    </div>
                                </div>
                                <div class="order-item__total">{{ $money($item->price * $item->qty) }}</div>
                            </li>
                        @endforeach
                    </ul>
                </section>

                <section class="order-card" aria-labelledby="order-tracking">
                    <h2 class="order-card__title" id="order-tracking">Tracking history</h2>
                    @if($events->isEmpty())
                        <p class="order-muted">Tracking updates will appear here when available.</p>
                    @else
                        <ol class="order-timeline">
                            @foreach($events as $event)
                                <li class="order-timeline__event {{ $loop->first ? 'order-timeline__event--latest' : '' }}">
                                    <div class="order-timeline__status">{{ ucfirst(str_replace('_', ' ', $event->status)) }}</div>
                                    <div class="order-timeline__meta">
                                        <time datetime="{{ $event->tracked_at->toIso8601String() }}" data-local>{{ $event->tracked_at->format('d M Y, h:i A') }} UTC</time>
                                        @if($event->current_location) · {{ $event->current_location }}@endif
                                    </div>
                                    @if($event->notes)<p class="order-timeline__notes">{{ $event->notes }}</p>@endif
                                </li>
                            @endforeach
                        </ol>
                    @endif
                </section>
            </div>

            <div class="col-lg-4">
                <section class="order-card" aria-labelledby="order-delivery">
                    <h2 class="order-card__title" id="order-delivery">Delivery</h2>
                    <p class="order-address">{{ $order->shipping_address }}</p>
                    <dl class="order-facts">
                        <div><dt>Time slot</dt><dd>{{ $order->delivery_slot ?: 'Not selected' }}</dd></div>
                        @if($order->status === 'delivered' && $order->actual_delivery_date)
                            <div><dt>Delivered on</dt><dd>{{ $order->actual_delivery_date->format('d M Y') }}</dd></div>
                        @elseif($order->status !== 'cancelled')
                            <div><dt>Estimated delivery</dt><dd>{{ $order->estimated_delivery_date->format('d M Y') }}</dd></div>
                        @endif
                        @if($order->customer_phone)
                            <div><dt>Phone</dt><dd>{{ $order->customer_phone }}</dd></div>
                        @endif
                    </dl>
                </section>

                <section class="order-card" aria-labelledby="order-payment">
                    <h2 class="order-card__title" id="order-payment">Payment</h2>
                    <dl class="order-facts">
                        <div><dt>Status</dt><dd>{{ ucfirst($order->payment_status) }} · {{ $order->payment_method === 'paypal' ? 'PayPal' : ucfirst($order->payment_method) }}</dd></div>
                        <div><dt>Subtotal</dt><dd>{{ $money($order->subtotal) }}</dd></div>
                        <div><dt>Delivery</dt><dd>{{ (float) $order->shipping_charge > 0 ? $money($order->shipping_charge) : 'Free' }}</dd></div>
                        <div><dt>GST</dt><dd>{{ $money($order->gst) }}</dd></div>
                        <div class="order-facts__total"><dt>Total <small>{{ $order->currency }}</small></dt><dd>{{ $money($order->grand_total) }}</dd></div>
                    </dl>
                </section>
            </div>
        </div>
    </div>
</section>
@endsection
