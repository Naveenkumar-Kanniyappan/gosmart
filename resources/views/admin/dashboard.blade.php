@extends('layouts.app')
@section('title', 'Admin')
@section('content')
<section class="container py-5">
@include('admin._nav')
<h3 class="mb-3">Admin dashboard</h3>
<div class="d-flex flex-wrap gap-2 mb-4">
    <a class="btn btn-primary" href="{{ route('admin.orders.index') }}">Manage orders &amp; tracking</a>
</div>
<div class="row g-3 mb-4">
    @foreach(['earnings' => 'Earnings (delivered)', 'orders' => 'Orders', 'products' => 'Products', 'customers' => 'Customers', 'out_of_stock' => 'Out of stock', 'open_incidents' => 'Open payment incidents'] as $key => $label)
        <div class="col-6 col-md-2"><div class="card"><div class="card-body">
            <small class="text-muted">{{ $label }}</small>
            <div class="fs-5 fw-bold">{{ $key === 'earnings' ? '$'.number_format($stats[$key], 2) : $stats[$key] }}</div>
        </div></div></div>
    @endforeach
</div>
<h5>Recent orders</h5>
<table class="table table-sm">
    <thead><tr><th>#</th><th>Customer</th><th>Total</th><th>Status</th><th>Payment</th></tr></thead>
    <tbody>
    @foreach($recentOrders as $o)
        <tr><td>{{ $o->id }}</td><td>{{ $o->user->name }}</td><td>${{ number_format($o->grand_total, 2) }}</td><td>{{ $o->status }}</td><td>{{ $o->payment_status }}</td></tr>
    @endforeach
    </tbody>
</table>
</section>
@endsection
