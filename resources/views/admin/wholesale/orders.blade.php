@extends('layouts.app')
@section('title', 'Wholesale Orders')
@section('content')
<section class="container py-5">
    @include('admin._nav')
    <h1 class="h3 fw-bold mb-4">Wholesale orders</h1>
    <div class="card border-0 shadow-sm mb-4"><div class="card-body p-4"><h2 class="h5 fw-bold">Create wholesale order</h2><form method="POST" action="{{ route('admin.wholesale.orders.store') }}">@csrf
        <div class="row g-3"><div class="col-md-4"><label class="form-label" for="seller_id">Seller</label><select class="form-select" id="seller_id" name="seller_id" required><option value="">Select seller</option>@foreach($sellers as $seller)<option value="{{ $seller->id }}">{{ $seller->name }} ({{ $seller->email }})</option>@endforeach</select></div><div class="col-md-4"><label class="form-label" for="customer_name">Customer</label><input class="form-control" id="customer_name" name="customer_name" required maxlength="255"></div><div class="col-md-4"><label class="form-label" for="customer_email">Customer email</label><input class="form-control" id="customer_email" name="customer_email" type="email" maxlength="255"></div><div class="col-md-4"><label class="form-label" for="customer_phone">Customer phone</label><input class="form-control" id="customer_phone" name="customer_phone" maxlength="30"></div><div class="col-md-8"><label class="form-label" for="customer_address">Delivery address</label><input class="form-control" id="customer_address" name="customer_address" maxlength="3000"></div>
            <div class="col-12"><label class="form-label">Products and quantities</label><div id="orderLines">@foreach([0] as $i)<div class="row g-2 mb-2 order-line"><div class="col-md-9"><select class="form-select" name="items[{{ $i }}][product_id]" required><option value="">Select product</option>@foreach($products as $product)<option value="{{ $product->id }}">{{ $product->name }} · {{ $product->sku }} · ${{ number_format($product->wholesale_price, 2) }} · stock {{ $product->stock }}</option>@endforeach</select></div><div class="col-md-2"><input class="form-control" name="items[{{ $i }}][quantity]" type="number" min="1" placeholder="Quantity" required></div><div class="col-md-1"><button class="btn btn-outline-danger remove-order-line" type="button" aria-label="Remove order line">×</button></div></div>@endforeach</div><button class="btn btn-sm btn-outline-primary" id="addOrderLine" type="button">Add another product</button></div>
            <div class="col-12"><button class="btn btn-primary-custom" type="submit">Create order</button></div>
        </div>
    </form></div></div>
    <div class="card border-0 shadow-sm"><div class="table-responsive"><table class="table align-middle mb-0"><thead><tr><th>Order</th><th>Seller</th><th>Customer</th><th>Items</th><th>Total</th><th>Status</th><th>Update status</th></tr></thead><tbody>
        @forelse($orders as $order)
            <tr><td>{{ $order->order_number }}<div class="small text-muted">{{ $order->created_at->format('d M Y') }}</div></td><td>{{ $order->seller->name }}</td><td>{{ $order->customer_name }}<div class="small text-muted">{{ $order->customer_email }}</div></td><td>@foreach($order->items as $item)<div>{{ $item->product_name }} × {{ $item->quantity }}</div>@endforeach</td><td>${{ number_format($order->subtotal, 2) }}</td><td>{{ ucfirst($order->status) }}</td><td><form class="d-flex gap-1" method="POST" action="{{ route('admin.wholesale.orders.update', $order) }}">@csrf @method('PATCH')<select class="form-select form-select-sm" name="status" aria-label="Order status">@foreach(['pending','processing','shipped','delivered','cancelled'] as $status)<option value="{{ $status }}" @selected($order->status === $status)>{{ ucfirst($status) }}</option>@endforeach</select><button class="btn btn-sm btn-primary" type="submit">Save</button></form></td></tr>
        @empty
            <tr><td colspan="7" class="text-center text-muted py-5">No wholesale orders yet.</td></tr>
        @endforelse
    </tbody></table></div></div>
    <div class="mt-4">{{ $orders->links() }}</div>
</section>
<script>
(() => {
    const container = document.getElementById('orderLines');
    let nextIndex = container.querySelectorAll('.order-line').length;
    document.getElementById('addOrderLine').addEventListener('click', () => {
        const row = container.querySelector('.order-line').cloneNode(true);
        row.querySelectorAll('select,input').forEach(input => { input.name = input.name.replace(/items\[\d+\]/, `items[${nextIndex}]`); input.value = ''; });
        container.appendChild(row);
        nextIndex++;
    });
    container.addEventListener('click', event => {
        if (event.target.closest('.remove-order-line') && container.querySelectorAll('.order-line').length > 1) event.target.closest('.order-line').remove();
    });
})();
</script>
@endsection
