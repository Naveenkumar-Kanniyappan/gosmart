@extends('layouts.app')
@section('title', 'Track Order')
@section('content')
<section class="container py-5">
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4">
        <div>
            <h1 class="h3 fw-bold mb-1">Track Order</h1>
            <p class="text-muted mb-0">View order status and delivery details.</p>
        </div>
        <a href="{{ route('shop') }}" class="btn btn-outline-primary">Continue shopping</a>
    </div>

    @if($orders->isEmpty())
        <div class="text-center py-5">
            <i class="fas fa-box-open fa-3x text-muted mb-3" aria-hidden="true"></i>
            <p class="text-muted">You do not have any orders to track yet.</p>
            <a href="{{ route('shop') }}" class="btn btn-primary-custom">Browse products</a>
        </div>
    @else
        <div class="table-responsive">
            <table class="table align-middle">
                <thead><tr><th>Order</th><th>Date</th><th>Status</th><th>Items</th><th class="text-end">Total</th><th></th></tr></thead>
                <tbody>
                    @foreach($orders as $order)
                        <tr>
                            <td>#{{ $order->id }}</td>
                            <td>{{ $order->created_at->format('d M Y') }}</td>
                            <td><span class="badge text-bg-primary">{{ ucfirst($order->status) }}</span></td>
                            <td>{{ $order->items_count }}</td>
                            <td class="text-end">{{ $order->currency }} ${{ number_format($order->grand_total, 2) }}</td>
                            <td><a class="btn btn-sm btn-outline-primary" href="{{ route('orders.show', $order) }}">Track details</a></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        @if($orders->hasPages())<div class="mt-4">{{ $orders->links() }}</div>@endif
    @endif
</section>
@endsection
