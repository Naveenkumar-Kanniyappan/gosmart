@extends('layouts.app')
@section('title', 'Manage Order #' . $order->id)
@section('content')
<section class="container py-5">
    @include('admin._nav')
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <div><h1 class="h3 fw-bold mb-1">Order #{{ $order->id }}</h1><p class="text-muted mb-0">{{ $order->user->name }} · {{ $order->user->email }}</p></div>
        <a class="btn btn-outline-secondary" href="{{ route('admin.orders.index') }}">Back to orders</a>
    </div>
    <div class="row g-4">
        <div class="col-lg-7">
            <div class="card border-0 shadow-sm mb-4">
                <div class="card-body p-4">
                    <h2 class="h5 fw-bold">Items</h2>
                    @foreach($order->items as $item)
                        <div class="d-flex justify-content-between border-bottom py-3">
                            <span>{{ $item->product_name }} @if($item->variant_label) <small class="text-muted">({{ $item->variant_label }})</small>@endif × {{ $item->qty }}</span>
                            <span>{{ $order->currency }} {{ number_format($item->price * $item->qty, 2) }}</span>
                        </div>
                    @endforeach
                    <div class="mt-3"><strong>Ship to:</strong> {{ $order->shipping_address }}, {{ $order->pincode }}</div>
                </div>
            </div>
            <div class="card border-0 shadow-sm">
                <div class="card-body p-4">
                    <h2 class="h5 fw-bold mb-3">Tracking history</h2>
                    @forelse($order->trackingEvents as $event)
                        <div class="border-start border-3 ps-3 pb-3 mb-2">
                            <strong>{{ ucfirst(str_replace('_', ' ', $event->status)) }}</strong>
                            <div class="small text-muted">{{ $event->tracked_at->format('d M Y, h:i A') }} @if($event->current_location) · {{ $event->current_location }}@endif</div>
                            @if($event->notes)<p class="mb-0">{{ $event->notes }}</p>@endif
                        </div>
                    @empty
                        <p class="text-muted mb-0">No tracking events have been added.</p>
                    @endforelse
                </div>
            </div>
        </div>
        <div class="col-lg-5">
            <div class="card border-0 shadow-sm">
                <div class="card-body p-4">
                    <h2 class="h5 fw-bold mb-3">Update order &amp; delivery</h2>
                    <form method="POST" action="{{ route('admin.orders.update', $order) }}">
                        @csrf
                        @method('PATCH')
                        <div class="mb-3"><label class="form-label" for="status">Order status</label><select class="form-select" id="status" name="status" required>@foreach($statuses as $status)<option value="{{ $status }}" @selected(old('status', $order->status) === $status)>{{ ucfirst($status) }}</option>@endforeach</select></div>
                        <div class="mb-3"><label class="form-label" for="payment_status">Payment status</label><select class="form-select" id="payment_status" name="payment_status" required>@foreach(['pending', 'completed', 'failed'] as $paymentStatus)<option value="{{ $paymentStatus }}" @selected(old('payment_status', $order->payment_status) === $paymentStatus)>{{ ucfirst($paymentStatus) }}</option>@endforeach</select></div>
                        <div class="mb-3"><label class="form-label" for="estimated_delivery_date">Estimated delivery</label><input class="form-control" id="estimated_delivery_date" type="date" name="estimated_delivery_date" value="{{ old('estimated_delivery_date', $order->estimated_delivery_date?->format('Y-m-d')) }}"></div>
                        <div class="mb-3"><label class="form-label" for="actual_delivery_date">Actual delivery</label><input class="form-control" id="actual_delivery_date" type="date" name="actual_delivery_date" value="{{ old('actual_delivery_date', $order->actual_delivery_date?->format('Y-m-d')) }}"></div>
                        <hr>
                        <div class="mb-3"><label class="form-label" for="tracking_status">Tracking event (optional)</label><input class="form-control" id="tracking_status" name="tracking_status" maxlength="50" placeholder="Out for delivery"></div>
                        <div class="mb-3"><label class="form-label" for="current_location">Current location</label><input class="form-control" id="current_location" name="current_location" maxlength="255"></div>
                        <div class="mb-3"><label class="form-label" for="notes">Customer-visible note</label><textarea class="form-control" id="notes" name="notes" rows="3" maxlength="2000"></textarea></div>
                        <button class="btn btn-primary-custom w-100" type="submit">Save update</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</section>
@endsection
