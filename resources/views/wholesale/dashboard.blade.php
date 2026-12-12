@extends('layouts.app')
@section('title', 'Seller Dashboard')
@section('content')
<section class="container-fluid py-5" style="max-width:1440px">
    <div class="row g-4">
        <aside class="col-lg-3 col-xl-2">
            <div class="card border-0 shadow-sm"><div class="card-body">
                <div class="fw-bold mb-3">{{ $profile->store_name }}</div>
                <nav class="nav nav-pills flex-column gap-1" aria-label="Seller portal">
                    @foreach(['dashboard'=>'Dashboard','products'=>'My assigned products','details'=>'Product details','prices'=>'Wholesale prices','stock'=>'Stock availability','orders'=>'My orders','customers'=>'Customer details','reports'=>'Sales reports','profile'=>'My profile','password'=>'Change password'] as $key=>$label)
                        <a class="nav-link {{ $tab === $key ? 'active' : '' }}" href="{{ route('wholesale.dashboard', ['tab' => $key]) }}">{{ $label }}</a>
                    @endforeach
                </nav>
            </div></div>
        </aside>
        <div class="col-lg-9 col-xl-10">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
                <div><small class="text-muted">Wholesale seller portal</small><h1 class="h3 fw-bold mb-0">{{ ucfirst($tab) }}</h1></div>
                <span class="badge text-bg-success">Account active</span>
            </div>

            @if($tab === 'dashboard')
                <div class="row g-3 mb-4">
                    @foreach(['assigned_products'=>'Assigned products','available_products'=>'Available products','out_of_stock'=>'Out of stock','total_orders'=>'Total orders','pending_orders'=>'Pending orders','completed_orders'=>'Completed orders'] as $key=>$label)
                        <div class="col-sm-6 col-xl-4"><div class="card border-0 shadow-sm h-100"><div class="card-body"><small class="text-muted text-uppercase">{{ $label }}</small><div class="fs-4 fw-bold">{{ $metrics[$key] }}</div></div></div></div>
                    @endforeach
                    <div class="col-sm-6 col-xl-4"><div class="card border-0 shadow-sm h-100"><div class="card-body"><small class="text-muted text-uppercase">Delivered sales</small><div class="fs-4 fw-bold">${{ number_format($metrics['total_sales'], 2) }}</div></div></div></div>
                </div>
                <h2 class="h5 fw-bold">Recent orders</h2>
                @include('wholesale.partials.orders', ['orders' => $orders->take(5)])
            @elseif(in_array($tab, ['products', 'details', 'prices', 'stock'], true))
                @if($tab === 'stock')
                    <div class="card border-0 shadow-sm"><div class="table-responsive"><table class="table align-middle mb-0"><thead><tr><th>Product</th><th>SKU</th><th>Stock</th><th>Minimum order</th><th>Availability</th></tr></thead><tbody>
                        @forelse($products as $product)<tr><td>{{ $product->name }}</td><td>{{ $product->sku }}</td><td>{{ $product->stock }}</td><td>{{ $product->minimum_order_quantity }}</td><td><span class="badge {{ $product->stock > 0 ? 'text-bg-success' : 'text-bg-danger' }}">{{ $product->stock > 0 ? 'Available' : 'Out of stock' }}</span></td></tr>@empty<tr><td colspan="5" class="text-center text-muted py-4">No products assigned yet.</td></tr>@endforelse
                    </tbody></table></div></div>
                @elseif($tab === 'prices')
                    <div class="card border-0 shadow-sm"><div class="table-responsive"><table class="table align-middle mb-0"><thead><tr><th>Product</th><th>SKU</th><th>Minimum order</th><th>Price tiers (view only)</th></tr></thead><tbody>
                        @forelse($products as $product)<tr><td>{{ $product->name }}</td><td>{{ $product->sku }}</td><td>{{ $product->minimum_order_quantity }}</td><td>@forelse($product->pricingTiers as $tier)<div>{{ $tier->min_quantity }}–{{ $tier->max_quantity ?? 'above' }}: <strong>${{ number_format($tier->unit_price, 2) }}</strong></div>@empty Base: ${{ number_format($product->wholesale_price, 2) }} @endforelse</td></tr>@empty<tr><td colspan="4" class="text-center text-muted py-4">No products assigned yet.</td></tr>@endforelse
                    </tbody></table></div></div>
                @else
                    <div class="row g-3">@forelse($products as $product)<div class="col-md-6 col-xl-4"><article class="card border-0 shadow-sm h-100">
                        @if($product->images->isNotEmpty())<img class="card-img-top" src="{{ asset('storage/'.$product->images->first()->image_path) }}" alt="{{ $product->name }}" style="height:150px;object-fit:cover">@endif
                        <div class="card-body"><small class="text-muted">{{ $product->category?->name ?? 'Wholesale' }} · SKU {{ $product->sku }}</small><h2 class="h5 fw-bold mt-1">{{ $product->name }}</h2>@if($tab === 'details')<p class="text-muted">{{ $product->description ?: 'No description provided.' }}</p>@endif<p class="mb-1">From ${{ number_format($product->wholesale_price, 2) }}</p><small class="text-muted">Minimum {{ $product->minimum_order_quantity }} · Stock {{ $product->stock }}</small></div>
                    </article></div>@empty<div class="col-12"><div class="alert alert-info">No active products are assigned to your seller account yet.</div></div>@endforelse</div>
                @endif
            @elseif($tab === 'orders')
                @include('wholesale.partials.orders', ['orders' => $orders])
            @elseif($tab === 'customers')
                <div class="card border-0 shadow-sm"><div class="table-responsive"><table class="table align-middle mb-0"><thead><tr><th>Customer</th><th>Email</th><th>Phone</th><th>Address</th><th>Orders</th></tr></thead><tbody>@forelse($customers as $customerOrders)@php($customer = $customerOrders->first())<tr><td>{{ $customer->customer_name }}</td><td>{{ $customer->customer_email ?: '—' }}</td><td>{{ $customer->customer_phone ?: '—' }}</td><td>{{ $customer->customer_address ?: '—' }}</td><td>{{ $customerOrders->count() }}</td></tr>@empty<tr><td colspan="5" class="text-center text-muted py-4">No customers yet.</td></tr>@endforelse</tbody></table></div></div>
            @elseif($tab === 'reports')
                <div class="card border-0 shadow-sm"><div class="table-responsive"><table class="table mb-0"><thead><tr><th>Month</th><th>Delivered orders</th><th>Sales</th></tr></thead><tbody>@forelse($monthlyReport as $report)<tr><td>{{ $report['month'] }}</td><td>{{ $report['orders'] }}</td><td>${{ number_format($report['sales'], 2) }}</td></tr>@empty<tr><td colspan="3" class="text-center text-muted py-4">No delivered sales yet.</td></tr>@endforelse</tbody></table></div></div>
            @elseif($tab === 'profile')
                <div class="card border-0 shadow-sm"><div class="card-body p-4"><form method="POST" enctype="multipart/form-data" action="{{ route('wholesale.profile.update') }}">@csrf @method('PATCH')
                    <div class="row g-3"><div class="col-md-6"><label class="form-label" for="seller_name">Contact name</label><input class="form-control" id="seller_name" name="name" value="{{ $seller->name }}" required maxlength="100"></div><div class="col-md-6"><label class="form-label" for="seller_email">Email</label><input class="form-control" id="seller_email" name="email" type="email" value="{{ $seller->email }}" required maxlength="255"></div><div class="col-md-6"><label class="form-label" for="seller_phone">Phone</label><input class="form-control" id="seller_phone" name="phone" value="{{ $seller->phone }}" maxlength="30"></div><div class="col-md-6"><label class="form-label" for="store_name">Store name</label><input class="form-control" id="store_name" name="store_name" value="{{ $profile->store_name }}" required maxlength="150"></div><div class="col-12"><label class="form-label" for="store_address">Store address</label><textarea class="form-control" id="store_address" name="store_address" rows="3" required maxlength="3000">{{ $profile->store_address }}</textarea></div><div class="col-md-6"><label class="form-label" for="store_image">Store image</label><input class="form-control" id="store_image" name="store_image" type="file" accept="image/*"></div></div>
                    @if($profile->store_image)<img class="mt-3" src="{{ asset('storage/'.$profile->store_image) }}" alt="{{ $profile->store_name }}" style="max-width:180px;max-height:120px">@endif
                    <button class="btn btn-primary-custom mt-3" type="submit">Save profile</button>
                </form></div></div>
            @elseif($tab === 'password')
                <div class="card border-0 shadow-sm"><div class="card-body p-4"><form method="POST" action="{{ route('wholesale.password.update') }}">@csrf @method('PATCH')
                    <div class="mb-3"><label class="form-label" for="current_password">Current password</label><input class="form-control" id="current_password" name="current_password" type="password" required autocomplete="current-password"></div><div class="mb-3"><label class="form-label" for="password">New password</label><input class="form-control" id="password" name="password" type="password" required minlength="8" autocomplete="new-password"></div><div class="mb-3"><label class="form-label" for="password_confirmation">Confirm new password</label><input class="form-control" id="password_confirmation" name="password_confirmation" type="password" required minlength="8" autocomplete="new-password"></div><button class="btn btn-primary-custom" type="submit">Change password</button>
                </form></div></div>
            @endif
        </div>
    </div>
</section>
@endsection
