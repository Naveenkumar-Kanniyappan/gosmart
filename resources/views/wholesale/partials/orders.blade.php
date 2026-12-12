<div class="card border-0 shadow-sm"><div class="table-responsive"><table class="table align-middle mb-0"><thead><tr><th>Order</th><th>Customer</th><th>Total</th><th>Status</th><th>Update</th></tr></thead><tbody>
    @forelse($orders as $order)
        @php($nextStatus = ['pending' => 'processing', 'processing' => 'shipped', 'shipped' => 'delivered'][$order->status] ?? null)
        <tr><td>{{ $order->order_number }}<div class="small text-muted">{{ $order->created_at->format('d M Y') }}</div></td><td>{{ $order->customer_name }}<div class="small text-muted">{{ $order->customer_email }}</div></td><td>${{ number_format($order->subtotal, 2) }}</td><td>{{ ucfirst($order->status) }}</td><td>@if($nextStatus)<form method="POST" action="{{ route('wholesale.orders.update', $order) }}">@csrf @method('PATCH')<input type="hidden" name="status" value="{{ $nextStatus }}"><button class="btn btn-sm btn-outline-primary" type="submit">Mark {{ $nextStatus }}</button></form>@else<span class="text-muted">—</span>@endif</td></tr>
    @empty
        <tr><td colspan="5" class="text-center text-muted py-4">No wholesale orders have been assigned to your account.</td></tr>
    @endforelse
</tbody></table></div></div>
