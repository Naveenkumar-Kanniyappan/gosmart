@extends('layouts.app')
@section('title', 'My orders')
@push('styles')
<link rel="stylesheet" href="{{ asset('assets/css/orders.css') }}">
@endpush
@section('content')
<section class="orders-page">
    <div class="container">
        <header class="orders-header">
            <div>
                <h1 class="orders-title">My orders</h1>
                <p class="orders-subtitle">Track deliveries and view past orders.</p>
            </div>
            <a class="orders-link" href="{{ route('shop') }}">Continue shopping <i class="fas fa-arrow-right" aria-hidden="true"></i></a>
        </header>

        @if($orders->isEmpty())
            <div class="orders-empty">
                <span class="orders-empty__icon" aria-hidden="true"><i class="fas fa-box-open"></i></span>
                <h2 class="orders-empty__title">No orders yet</h2>
                <p class="orders-empty__text">When you place an order, you can track it here.</p>
                <a class="btn btn-primary-custom orders-empty__cta" href="{{ route('shop') }}">Start shopping</a>
            </div>
        @else
            <ul class="orders-list">
                @foreach($orders as $order)
                    @php($first = $order->items->first())
                    <li>
                        <a class="order-row" href="{{ route('orders.show', $order) }}">
                            <div class="order-row__main">
                                <div class="order-row__id">Order #{{ $order->id }}</div>
                                <div class="order-row__meta">
                                    <time datetime="{{ $order->created_at->toIso8601String() }}" data-local="date">{{ $order->created_at->format('d M Y') }}</time>
                                    · {{ $order->items_count }} {{ Str::plural('item', $order->items_count) }}
                                </div>
                                @if($first)
                                    <div class="order-row__items">{{ $first->product_name }}@if($order->items_count > 1) and {{ $order->items_count - 1 }} more @endif</div>
                                @endif
                            </div>
                            <span class="order-status order-status--{{ $order->statusTone() }}">{{ ucfirst($order->status) }}</span>
                            <div class="order-row__total">${{ number_format($order->grand_total, 2) }} <small>{{ $order->currency }}</small></div>
                            <i class="fas fa-chevron-right order-row__chevron" aria-hidden="true"></i>
                        </a>
                    </li>
                @endforeach
            </ul>
            @if($orders->hasPages())
                <div class="orders-pagination">{{ $orders->links() }}</div>
            @endif
        @endif
    </div>
</section>
@endsection
