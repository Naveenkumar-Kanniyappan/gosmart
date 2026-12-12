@extends('layouts.app')
@section('title', 'Admin Dashboard')
@section('content')
@php
    $statCards = [
        ['key' => 'earnings', 'label' => 'Earnings', 'icon' => 'fa-sack-dollar', 'hint' => 'From delivered orders', 'href' => route('admin.orders.index', ['status' => 'delivered'])],
        ['key' => 'orders', 'label' => 'Orders', 'icon' => 'fa-receipt', 'hint' => 'All time', 'href' => route('admin.orders.index')],
        ['key' => 'products', 'label' => 'Products', 'icon' => 'fa-box-open', 'hint' => 'In catalog', 'href' => route('admin.products.index')],
        ['key' => 'customers', 'label' => 'Customers', 'icon' => 'fa-users', 'hint' => 'Registered accounts', 'href' => route('admin.customers.index')],
        ['key' => 'out_of_stock', 'label' => 'Out of stock', 'icon' => 'fa-box-open', 'hint' => 'Needs restocking', 'href' => route('admin.products.index'), 'alert' => true],
        ['key' => 'open_incidents', 'label' => 'Payment incidents', 'icon' => 'fa-triangle-exclamation', 'hint' => 'Unresolved', 'href' => null, 'alert' => true],
    ];
    $statusTone = ['pending' => 'warning', 'processing' => 'info', 'shipped' => 'info', 'delivered' => 'success', 'cancelled' => 'danger'];
    $paymentTone = ['pending' => 'warning', 'completed' => 'success', 'failed' => 'danger'];
@endphp
<section class="container py-5">
    @include('admin._nav')

    <header class="admin-page-header">
        <div>
            <div class="admin-page-header__eyebrow">Store overview · {{ now()->format('l, d M Y') }}</div>
            <h1 class="admin-page-header__title">Dashboard</h1>
        </div>
        <a class="btn btn-primary" href="{{ route('admin.orders.index') }}"><i class="fas fa-truck-fast me-2" aria-hidden="true"></i>Manage orders &amp; tracking</a>
    </header>

    <div class="row g-3 mb-4">
        @foreach($statCards as $card)
            @php
                $value = $stats[$card['key']];
                $isAlert = ($card['alert'] ?? false) && $value > 0;
                $tag = $card['href'] ? 'a' : 'div';
            @endphp
            <div class="col-6 col-lg-4 col-xl-2">
                <{{ $tag }} class="admin-stat {{ $isAlert ? 'admin-stat--alert' : '' }}" @if($card['href']) href="{{ $card['href'] }}" @endif>
                    <div class="admin-stat__top">
                        <span class="admin-stat__label">{{ $card['label'] }}</span>
                        <span class="admin-stat__icon"><i class="fas {{ $card['icon'] }}" aria-hidden="true"></i></span>
                    </div>
                    <div class="admin-stat__value">{{ $card['key'] === 'earnings' ? '$'.number_format($value, 2) : number_format($value) }}</div>
                    <div class="admin-stat__hint">{{ $isAlert ? 'Action needed' : $card['hint'] }}</div>
                </{{ $tag }}>
            </div>
        @endforeach
    </div>

    <div class="admin-panel">
        <div class="admin-panel__header">
            <h2 class="admin-panel__title">Recent orders</h2>
            <a class="admin-link" href="{{ route('admin.orders.index') }}">View all <i class="fas fa-arrow-right" aria-hidden="true"></i></a>
        </div>
        @if($recentOrders->isEmpty())
            <div class="admin-empty"><i class="fas fa-inbox" aria-hidden="true"></i>No orders yet. New orders will appear here.</div>
        @else
            <div class="table-responsive">
                <table class="table admin-table">
                    <thead>
                        <tr><th>Order</th><th>Customer</th><th>Placed</th><th>Status</th><th>Payment</th><th class="num">Total</th></tr>
                    </thead>
                    <tbody>
                    @foreach($recentOrders as $o)
                        <tr>
                            <td><a class="fw-semibold" href="{{ route('admin.orders.show', $o) }}">#{{ $o->id }}</a></td>
                            <td>{{ $o->user->name }}</td>
                            <td class="text-muted text-nowrap">{{ $o->created_at->format('d M Y, h:i A') }}</td>
                            <td><span class="admin-pill admin-pill--{{ $statusTone[$o->status] ?? 'neutral' }}">{{ ucfirst($o->status) }}</span></td>
                            <td><span class="admin-pill admin-pill--{{ $paymentTone[$o->payment_status] ?? 'neutral' }}">{{ ucfirst($o->payment_status) }}</span></td>
                            <td class="num fw-semibold">${{ number_format($o->grand_total, 2) }}</td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
</section>
@endsection
