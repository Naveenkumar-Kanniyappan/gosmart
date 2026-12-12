@extends('layouts.app')
@section('title', 'Manage Orders')
@section('content')
<section class="container py-5">
    @include('admin._nav')
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <div>
            <h1 class="h3 fw-bold mb-1">Orders &amp; Delivery</h1>
            <p class="text-muted mb-0">Review purchases and update their fulfilment status.</p>
        </div>
        <a class="btn btn-outline-primary" href="{{ route('admin.dashboard') }}">Admin dashboard</a>
    </div>
    <div class="btn-group flex-wrap mb-4" role="group" aria-label="Filter orders by status">
        <a class="btn btn-outline-secondary {{ !$status ? 'active' : '' }}" href="{{ route('admin.orders.index') }}">All</a>
        @foreach(['pending', 'processing', 'shipped', 'delivered', 'cancelled'] as $filter)
            <a class="btn btn-outline-secondary {{ $status === $filter ? 'active' : '' }}" href="{{ route('admin.orders.index', ['status' => $filter]) }}">{{ ucfirst($filter) }}</a>
        @endforeach
    </div>
    <div class="card border-0 shadow-sm">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead><tr><th>Order</th><th>Customer</th><th>Placed</th><th>Items</th><th>Total</th><th>Status</th><th>Delivery</th><th></th></tr></thead>
                <tbody>
                @forelse($orders as $order)
                    <tr>
                        <td>#{{ $order->id }}</td>
                        <td>{{ $order->user->name }}<div class="small text-muted">{{ $order->user->email }}</div></td>
                        <td>{{ $order->created_at->format('d M Y') }}</td>
                        <td>{{ $order->items_count }}</td>
                        <td>{{ $order->currency }} {{ number_format($order->grand_total, 2) }}</td>
                        <td><span class="badge text-bg-secondary">{{ ucfirst($order->status) }}</span></td>
                        <td>{{ $order->estimated_delivery_date?->format('d M Y') ?? 'Not set' }}</td>
                        <td><a class="btn btn-sm btn-primary" href="{{ route('admin.orders.show', $order) }}">Manage</a></td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="text-center text-muted py-5">No orders found.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
    <div class="mt-4">{{ $orders->links() }}</div>
</section>
@endsection
