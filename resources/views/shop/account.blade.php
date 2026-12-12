@extends('layouts.app')
@section('title', 'My Account')
@section('content')
<section class="container py-5">
    <h1 class="h3 fw-bold mb-4">My Account</h1>
    <div class="row g-4">
        <div class="col-lg-5">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body p-4">
                    <h2 class="h5 fw-bold mb-3">Account details</h2>
                    <form method="POST" action="{{ route('account.update') }}">
                        @csrf
                        @method('PATCH')
                        <div class="mb-3"><label class="form-label" for="name">Name</label><input class="form-control" id="name" name="name" value="{{ old('name', $user->name) }}" required maxlength="100"></div>
                        <div class="mb-3"><label class="form-label" for="email">Email</label><input class="form-control" id="email" name="email" type="email" value="{{ old('email', $user->email) }}" required maxlength="255"></div>
                        <div class="mb-3"><label class="form-label" for="phone">Phone</label><input class="form-control" id="phone" name="phone" value="{{ old('phone', $user->phone) }}" maxlength="30"></div>
                        <hr>
                        <p class="small text-muted">Leave password fields empty to keep your current password.</p>
                        <div class="mb-3"><label class="form-label" for="current_password">Current password</label><input class="form-control" id="current_password" name="current_password" type="password" autocomplete="current-password"></div>
                        <div class="mb-3"><label class="form-label" for="new_password">New password</label><input class="form-control" id="new_password" name="new_password" type="password" autocomplete="new-password"></div>
                        <div class="mb-3"><label class="form-label" for="new_password_confirmation">Confirm new password</label><input class="form-control" id="new_password_confirmation" name="new_password_confirmation" type="password" autocomplete="new-password"></div>
                        <button class="btn btn-primary-custom" type="submit">Save account details</button>
                    </form>
                    <hr>
                    <h3 class="h6 fw-bold">Default delivery address</h3>
                    @if($address)
                        <p class="text-muted mb-0">{{ $address->address_line1 }}{{ $address->address_line2 ? ', '.$address->address_line2 : '' }}, {{ $address->postal_code }}</p>
                    @else
                        <p class="text-muted mb-0">No delivery address saved yet.</p>
                    @endif
                    <a class="btn btn-sm btn-outline-primary mt-3" href="{{ route('account.addresses.index') }}">Manage addresses</a>
                </div>
            </div>
        </div>
        <div class="col-lg-7">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body p-4">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h2 class="h5 fw-bold mb-0">Recent orders</h2>
                        <a href="{{ route('orders.index') }}">View all</a>
                    </div>
                    @forelse($recentOrders as $order)
                        <div class="d-flex justify-content-between align-items-center border-bottom py-3">
                            <div>
                                <strong>Order #{{ $order->id }}</strong>
                                <div class="small text-muted"><time datetime="{{ $order->created_at->toIso8601String() }}" data-local="date">{{ $order->created_at->format('d M Y') }}</time> · {{ ucfirst($order->status) }}</div>
                            </div>
                            <a class="btn btn-sm btn-outline-primary" href="{{ route('orders.show', $order) }}">View</a>
                        </div>
                    @empty
                        <p class="text-muted">You have not placed any orders yet.</p>
                    @endforelse
                    <div class="d-flex gap-3 mt-4">
                        <a href="{{ route('wishlist.index') }}">Wishlist</a>
                        <a href="{{ route('shop') }}">Shop products</a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>
@endsection
