@php
    $adminNavLinks = [
        ['admin.dashboard', 'admin.dashboard', 'Dashboard', 'fa-gauge-high'],
        ['admin.orders.index', 'admin.orders.*', 'Orders & tracking', 'fa-receipt'],
        ['admin.products.index', 'admin.products.*', 'Products', 'fa-box-open'],
        ['admin.categories.index', 'admin.categories.*', 'Categories', 'fa-layer-group'],
        ['admin.brands.index', 'admin.brands.*', 'Brands', 'fa-tags'],
        ['admin.pincodes.index', 'admin.pincodes.*', 'Delivery zones', 'fa-location-dot'],
        ['admin.banners.index', 'admin.banners.*', 'Home banners', 'fa-images'],
        ['admin.testimonials.index', 'admin.testimonials.*', 'Testimonials', 'fa-quote-left'],
        ['admin.settings.edit', 'admin.settings.*', 'Store settings', 'fa-gear'],
        ['admin.credentials.index', 'admin.credentials.*', 'Credentials', 'fa-key'],
        ['admin.accounts.index', 'admin.accounts.*', 'Login accounts', 'fa-user-shield'],
        ['admin.customers.index', 'admin.customers.*', 'Customers', 'fa-users'],
        ['admin.sellers.index', 'admin.sellers.*', 'Sellers', 'fa-user-tie'],
    ];
    $wholesaleNavLinks = [
        ['admin.wholesale.buyers', 'admin.wholesale.buyers*', 'Buyer approvals', 'fa-user-check'],
        ['admin.wholesale.requests', 'admin.wholesale.requests*', 'Requests', 'fa-inbox'],
        ['admin.wholesale.products', 'admin.wholesale.products*', 'Products', 'fa-box-open'],
        ['admin.wholesale.categories', 'admin.wholesale.categories*', 'Categories', 'fa-layer-group'],
        ['admin.wholesale.orders', 'admin.wholesale.orders*', 'Orders', 'fa-receipt'],
    ];
@endphp
<aside class="admin-sidebar" id="adminSidebar" aria-label="Admin navigation">
    <a class="admin-sidebar__brand" href="{{ route('admin.dashboard') }}">
        <img src="{{ asset($headerLogo ?? 'assets/assets/logo.png') }}" alt="{{ $siteName ?? config('app.name', 'Gosgmart') }}">
        <span><strong>{{ $siteName ?? config('app.name', 'Gosgmart') }}</strong><small>Admin workspace</small></span>
    </a>
    <nav class="admin-sidebar__nav">
        <span class="admin-sidebar__label">Store management</span>
        @foreach($adminNavLinks as [$route, $pattern, $label, $icon])
            @php($active = request()->routeIs($pattern))
            <a class="admin-sidebar__link {{ $active ? 'is-active' : '' }}" href="{{ route($route) }}" @if($active) aria-current="page" @endif><i class="fas {{ $icon }}" aria-hidden="true"></i><span>{{ $label }}</span></a>
        @endforeach
        <span class="admin-sidebar__label admin-sidebar__label--spaced">Wholesale</span>
        @foreach($wholesaleNavLinks as [$route, $pattern, $label, $icon])
            @php($active = request()->routeIs($pattern))
            <a class="admin-sidebar__link admin-sidebar__link--nested {{ $active ? 'is-active' : '' }}" href="{{ route($route) }}" @if($active) aria-current="page" @endif><i class="fas {{ $icon }}" aria-hidden="true"></i><span>{{ $label }}</span></a>
        @endforeach
    </nav>
    <div class="admin-sidebar__footer">
        <a class="admin-sidebar__link" href="{{ route('home') }}"><i class="fas fa-globe" aria-hidden="true"></i><span>View website</span></a>
        <form method="POST" action="{{ route('logout') }}">@csrf<button class="admin-sidebar__link admin-sidebar__logout" type="submit"><i class="fas fa-right-from-bracket" aria-hidden="true"></i><span>Sign out</span></button></form>
    </div>
</aside>
