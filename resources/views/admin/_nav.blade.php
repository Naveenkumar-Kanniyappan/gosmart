@push('styles')
<link rel="stylesheet" href="{{ asset('assets/css/admin.css') }}">
@endpush
@php
    // [route, active pattern, label, icon]
    $adminNavLinks = [
        ['admin.dashboard', 'admin.dashboard', 'Dashboard', 'fa-gauge-high'],
        ['admin.orders.index', 'admin.orders.*', 'Orders & tracking', 'fa-receipt'],
        ['admin.products.index', 'admin.products.*', 'Products', 'fa-box-open'],
        ['admin.categories.index', 'admin.categories.*', 'Categories', 'fa-layer-group'],
        ['admin.brands.index', 'admin.brands.*', 'Brands', 'fa-tags'],
        ['admin.pincodes.index', 'admin.pincodes.*', 'Delivery zones', 'fa-location-dot'],
        ['admin.banners.index', 'admin.banners.*', 'Banners', 'fa-images'],
        ['admin.testimonials.index', 'admin.testimonials.*', 'Testimonials', 'fa-quote-left'],
        ['admin.settings.edit', 'admin.settings.*', 'Store settings', 'fa-gear'],
        ['admin.credentials.index', 'admin.credentials.*', 'Credentials', 'fa-key'],
        ['admin.accounts.index', 'admin.accounts.*', 'Login accounts', 'fa-user-shield'],
        ['admin.customers.index', 'admin.customers.*', 'Customers', 'fa-users'],
        ['admin.sellers.index', 'admin.sellers.*', 'Sellers', 'fa-user-tie'],
        ['admin.wholesale.requests', 'admin.wholesale.*', 'Wholesale', 'fa-handshake'],
    ];
    $wholesaleNavLinks = [
        ['admin.wholesale.requests', 'admin.wholesale.requests*', 'Requests'],
        ['admin.wholesale.products', 'admin.wholesale.products*', 'Products'],
        ['admin.wholesale.categories', 'admin.wholesale.categories*', 'Categories'],
        ['admin.wholesale.orders', 'admin.wholesale.orders*', 'Orders'],
    ];
@endphp
<nav class="admin-nav" aria-label="Admin sections">
    @foreach($adminNavLinks as [$route, $pattern, $label, $icon])
        @php($active = request()->routeIs($pattern))
        <a class="admin-nav__link {{ $active ? 'is-active' : '' }}" href="{{ route($route) }}" @if($active) aria-current="page" @endif>
            <i class="fas {{ $icon }}" aria-hidden="true"></i>{{ $label }}
        </a>
    @endforeach
</nav>
@if(request()->routeIs('admin.wholesale.*'))
    <nav class="admin-nav admin-nav--sub" aria-label="Wholesale sections">
        @foreach($wholesaleNavLinks as [$route, $pattern, $label])
            @php($active = request()->routeIs($pattern))
            <a class="admin-nav__link {{ $active ? 'is-active' : '' }}" href="{{ route($route) }}" @if($active) aria-current="page" @endif>{{ $label }}</a>
        @endforeach
    </nav>
@endif
