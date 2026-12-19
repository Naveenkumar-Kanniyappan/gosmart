<!doctype html>
<html lang="en">
<head>
    @php
        $siteSettings = \App\Models\Setting::query()->first();
        $siteName = $siteSettings?->site_name ?: config('app.name', 'Gosgmart');
        $themeColor = $siteSettings?->theme_color ?: '#0d6efd';
        if (! preg_match('/^#[0-9A-Fa-f]{6}$/', $themeColor)) {
            $themeColor = '#0d6efd';
        }
        $themeRgb = implode(',', array_map('hexdec', str_split(substr($themeColor, 1), 2)));
        $fontKey = $siteSettings?->font_family ?: 'system';
        $fontCssName = config('store.font_css_names.'.$fontKey, 'system-ui');
        $googleFontQuery = config('store.google_font_queries.'.$fontKey);
        $customFontName = $siteSettings?->custom_font_name;
        $customFontPath = $siteSettings?->custom_font_path;
        if ($fontKey === 'custom') {
            $validCustomFontName = is_string($customFontName) && preg_match('/^[A-Za-z0-9][A-Za-z0-9 _-]{0,59}$/', $customFontName) === 1;
            $validCustomFontPath = is_string($customFontPath) && preg_match('#^branding/fonts/[A-Za-z0-9_-]+\.(woff2?|ttf|otf)$#i', $customFontPath) === 1;
            if ($validCustomFontName && $validCustomFontPath) {
                $fontCssName = $customFontName;
                $googleFontQuery = null;
            } else {
                $fontKey = 'system';
                $fontCssName = 'system-ui';
                $googleFontQuery = null;
            }
        }
        $customFontUrl = $fontKey === 'custom' ? asset('storage/'.$customFontPath) : null;
        $customFontFormat = $fontKey === 'custom' ? match (strtolower(pathinfo($customFontPath, PATHINFO_EXTENSION))) {
            'woff2' => 'woff2',
            'woff' => 'woff',
            'ttf' => 'truetype',
            'otf' => 'opentype',
            default => null,
        } : null;
        $themeChannels = array_map('intval', explode(',', $themeRgb));
        $sidebarColor = '#'.implode('', array_map(fn ($channel) => sprintf('%02x', (int) round($channel * 0.42)), $themeChannels));
        $headerLogo = \App\Services\StoreImage::url($siteSettings?->logo, 'assets/assets/logo.png');
        $footerLogo = \App\Services\StoreImage::url($siteSettings?->footer_logo, 'assets/assets/Logo%20white.png');
        $contactEmail = $siteSettings?->contact_email ?: 'amrealestatein@gmail.com';
    @endphp
    <meta charset="utf-8">
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', $siteName)</title>
    <link rel="stylesheet" href="{{ asset('assets/css/bootstrap.min.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/css/all.min.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/css/style.css') }}">
    @if(request()->routeIs('admin.*'))
        <link rel="stylesheet" href="{{ asset('assets/css/admin.css') }}?v=20261214-5">
    @endif
    @if($googleFontQuery)
        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family={{ $googleFontQuery }}&display=swap">
    @endif
    <style>
        @if($customFontUrl && $customFontFormat)
        @font-face { font-family: "{{ $fontCssName }}"; src: url("{{ $customFontUrl }}") format("{{ $customFontFormat }}"); font-style: normal; font-weight: 100 900; font-display: swap; }
        @endif
        :root { --primary-color: {{ $themeColor }}; --primary-color-rgb: {{ $themeRgb }}; --font-sans: "{{ $fontCssName }}", system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif; --admin-sidebar-color: {{ $sidebarColor }}; }
    </style>
    @stack('styles')
</head>
<body class="{{ request()->routeIs('admin.*') ? 'admin-body' : '' }}">
    @if(request()->routeIs('admin.*'))
        <div id="page-load-indicator" class="page-load-indicator" role="status" aria-label="Loading admin page">
            <span class="page-load-indicator__spinner" aria-hidden="true"></span>
        </div>
    @endif
    @php
        $headerCategories = $navigationCategories
            ?? ($categories ?? \App\Models\Category::query()->where('status', true)->orderBy('name')->get(['name', 'slug']));
        // Number of products (cart lines), not units: 11 kg of one product is 1 item.
        $buyerView = request()->routeIs('wholesale', 'wholesale.cart', 'wholesale.checkout')
            && auth()->user()?->wholesale_buyer_status === 'approved';
        $headerCartCount = $buyerView ? count(session('buyer_cart_'.auth()->id(), []))
            : (auth()->check() ? auth()->user()->cartItems()->count() : 0);
        // Only active products, matching what the wishlist page shows.
        $headerWishlistCount = auth()->check() ? auth()->user()->wishlistItems()->whereHas('product', fn ($q) => $q->where('status', true))->count() : 0;
    @endphp
        @if(request()->routeIs('admin.*'))
        <header class="admin-topbar">
            <button class="admin-topbar__toggle" type="button" id="adminSidebarToggle" aria-label="Open admin navigation" aria-controls="adminSidebar" aria-expanded="false"><i class="fas fa-bars" aria-hidden="true"></i></button>
            <div class="admin-topbar__heading"><span class="admin-topbar__eyebrow">Gosgmart control panel</span><span class="admin-topbar__title">Store administration</span></div>
            <div class="admin-topbar__actions"><span class="admin-topbar__user"><i class="fas fa-circle-user" aria-hidden="true"></i>{{ auth()->user()->name }}</span><a class="admin-topbar__store" href="{{ route('home') }}"><i class="fas fa-arrow-up-right-from-square" aria-hidden="true"></i><span>View store</span></a></div>
        </header>
    @else
        <div class="top-bar">
        <div class="container d-flex justify-content-between align-items-center">
            <span><i class="far fa-clock me-2" aria-hidden="true"></i>Delivery on Next Day from 10:00 AM to 08:00 PM</span>
            <a class="top-bar-contact" href="tel:+6588212377"><i class="fas fa-phone-alt me-2" aria-hidden="true"></i>+65 88212377</a>
        </div>
    </div>

    <nav class="navbar navbar-expand-xl bg-white shadow-sm site-navigation">
        <div class="container">
            <a class="navbar-brand d-flex align-items-center" href="{{ route('home') }}">
                <img class="site-logo" src="{{ $headerLogo }}" onerror="this.onerror=null;this.src='{{ asset('assets/assets/logo.png') }}'" alt="{{ $siteName }}">
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#siteNavigation" aria-controls="siteNavigation" aria-expanded="false" aria-label="Toggle navigation">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="siteNavigation">
                <div class="navbar-nav mx-xl-auto">
                    <a class="nav-link {{ request()->routeIs('home') ? 'active' : '' }}" href="{{ route('home') }}">Home</a>
                    <a class="nav-link" href="{{ route('about') }}">About Us</a>
                    <div class="nav-item category-dropdown">
                        <a class="nav-link" href="{{ route('shop') }}" id="categoryNavigation">Category<i class="fas fa-chevron-down nav-caret" aria-hidden="true"></i></a>
                        <ul class="dropdown-menu category-menu" aria-labelledby="categoryNavigation">
                            <li class="category-menu-all"><a class="dropdown-item" href="{{ route('shop') }}"><span class="category-icon"><i class="fas fa-store" aria-hidden="true"></i></span><span class="category-name">All Categories</span></a></li>
                            @forelse($headerCategories as $category)
                                <li><a class="dropdown-item" href="{{ route('shop', ['category' => $category->slug]) }}"><span class="category-icon"><i class="fas fa-tag" aria-hidden="true"></i></span><span class="category-name">{{ $category->name }}</span></a></li>
                            @empty
                                <li class="text-muted small px-3 py-2">Categories will appear here when the catalog is imported.</li>
                            @endforelse
                        </ul>
                    </div>
                    <a class="nav-link {{ request()->routeIs('wholesale', 'wholesale.*') ? 'active' : '' }}" href="{{ route('wholesale') }}">Wholesale Buyers</a>
                    <a class="nav-link" href="{{ route('contact') }}">Contact</a>
                </div>

                <form class="site-search" method="GET" action="{{ route('shop') }}" role="search">
                    <label class="visually-hidden" for="siteSearch">Search for products</label>
                    <input id="siteSearch" class="search-bar" type="search" name="q" value="{{ request('q') }}" placeholder="Search for products...">
                    <button type="submit" aria-label="Search"><i class="fas fa-search" aria-hidden="true"></i></button>
                </form>

                <div class="site-header-actions">
                    @guest
                        <a class="site-icon-link" href="{{ route('login') }}" aria-label="Login or account"><i class="far fa-user" aria-hidden="true"></i></a>
                    @else
                        <div class="dropdown">
                            <button class="site-icon-link" type="button" id="accountNavigation" data-bs-toggle="dropdown" aria-expanded="false" aria-label="Account menu">
                                <i class="far fa-user" aria-hidden="true"></i>
                            </button>
                            <ul class="dropdown-menu dropdown-menu-end site-account-menu" aria-labelledby="accountNavigation">
                                <li><span class="dropdown-item-text">{{ auth()->user()->name }}</span></li>
                                <li><a class="dropdown-item" href="{{ route('account') }}">My Account</a></li>
                                @if(auth()->user()->isAdmin())
                                    <li><a class="dropdown-item" href="{{ route('admin.dashboard') }}">Admin</a></li>
                                @elseif(auth()->user()->role === 'wholesale_seller')
                                    <li><a class="dropdown-item" href="{{ route('wholesale.dashboard') }}">Seller Dashboard</a></li>
                                @endif
                                <li><a class="dropdown-item" href="{{ route('cart') }}">My Cart</a></li>
                                <li>
                                    <form method="POST" action="{{ route('logout') }}">
                                        @csrf
                                        <button class="dropdown-item" type="submit">Logout</button>
                                    </form>
                                </li>
                            </ul>
                        </div>
                    @endguest
                    <a class="site-icon-link" href="{{ route('wishlist.index') }}" aria-label="Wishlist, {{ $headerWishlistCount }} {{ Str::plural('item', $headerWishlistCount) }}">
                        <i class="far fa-heart" aria-hidden="true"></i>
                        @if($headerWishlistCount > 0)<span class="cart-badge">{{ $headerWishlistCount }}</span>@endif
                    </a>
                    <a class="site-icon-link cart-icon" href="{{ route($buyerView ? 'wholesale.cart' : 'cart') }}" aria-label="Cart, {{ $headerCartCount }} {{ Str::plural('item', $headerCartCount) }}">
                        <i class="fas fa-shopping-cart" aria-hidden="true"></i>
                        @if($headerCartCount > 0)<span class="cart-badge">{{ $headerCartCount }}</span>@endif
                    </a>
                </div>
            </div>
        </div>
    </nav>
    @endif

    <main>
        @unless(View::hasSection('inline-alerts'))
            @if(session('status'))
                <div class="container mt-3"><div class="alert alert-success" role="status">{{ session('status') }}</div></div>
            @endif
            @if($errors->any())
                <div class="container mt-3">
                    <div class="alert alert-danger" role="alert">
                        @foreach($errors->all() as $error)<div>{{ $error }}</div>@endforeach
                    </div>
                </div>
            @endif
        @endunless
        @if(isset(\App\Models\Banner::PAGES[request()->route()?->getName()]))
            @include('shop.partials.page-banners', ['banners' => \App\Models\Banner::forPage(request()->route()->getName())])
        @endif
        @yield('content')
    </main>

    @unless(request()->routeIs('admin.*'))
    <footer class="footer" id="contact-us">
        <div class="container">
            <div class="row g-4">
                <div class="col-lg-4 col-md-6" id="about-us">
                    <div class="footer-brand">
                        <img src="{{ $footerLogo }}" onerror="this.onerror=null;this.src='{{ asset('assets/assets/Logo%20white.png') }}'" alt="" loading="lazy">
                        <h5>{{ $siteName }}</h5>
                    </div>
                    <p class="footer-description">Quality products, transparent pricing, and dependable delivery for everyday shopping and wholesale orders.</p>
                    <div class="social-icons" aria-label="Quick contact links">
                        <a href="{{ route('shop') }}" aria-label="Shop"><i class="fas fa-shopping-bag" aria-hidden="true"></i></a>
                        <a href="{{ route('track-order') }}" aria-label="Track an order"><i class="fas fa-truck" aria-hidden="true"></i></a>
                        <a href="mailto:amrealestatein@gmail.com" aria-label="Email us"><i class="fas fa-envelope" aria-hidden="true"></i></a>
                        <a href="tel:+6588212377" aria-label="Call us"><i class="fas fa-phone-alt" aria-hidden="true"></i></a>
                    </div>
                </div>

                <div class="col-6 col-lg-2 col-md-3">
                    <h5>Quick Links</h5>
                    <ul>
                        <li><a href="{{ route('home') }}">Home</a></li>
                        <li><a href="{{ route('shop') }}">Shop</a></li>
                        <li><a href="{{ route('about') }}">About Us</a></li>
                        <li><a href="{{ route('wholesale') }}">Wholesale</a></li>
                        <li><a href="{{ route('contact') }}">Contact Us</a></li>
                    </ul>
                </div>

                <div class="col-6 col-lg-3 col-md-3">
                    <h5>Customer Service</h5>
                    <ul>
                        <li><a href="{{ route('track-order') }}">Track Order</a></li>
                        <li><a href="{{ route('faq') }}">FAQ</a></li>
                        <li><a href="{{ route('shipping') }}">Shipping Info</a></li>
                        <li><a href="{{ route('returns') }}">Returns &amp; Refunds</a></li>
                        <li><a href="{{ route('privacy') }}">Privacy Policy</a></li>
                        <li><a href="{{ route('terms') }}">Terms &amp; Conditions</a></li>
                        <li class="footer-legal-note">Your order will be processed in accordance with Singapore law.</li>
                    </ul>
                </div>

                <div class="col-lg-3 col-md-6">
                    <h5>Contact Us</h5>
                    <ul class="footer-contact">
                        <li><i class="fas fa-map-marker-alt" aria-hidden="true"></i><span>3007 UBI RD 1,<br>#06-428, S408701</span></li>
                        <li><i class="fas fa-phone-alt" aria-hidden="true"></i><a href="tel:+6588212377">+65 88212377</a></li>
                        <li><i class="fas fa-envelope" aria-hidden="true"></i><a href="mailto:{{ $contactEmail }}">{{ $contactEmail }}</a></li>
                    </ul>
                </div>
            </div>
            <div class="footer-bottom">
                <span>© {{ now()->year }} {{ $siteName }}. All rights reserved.</span>
                <div class="footer-bottom-links">
                    <a href="{{ route('privacy') }}">Privacy</a>
                    <a href="{{ route('terms') }}">Terms</a>
                </div>
            </div>
        </div>
    </footer>
    @endunless
    <script src="{{ asset('assets/js/bootstrap.bundle.min.js') }}"></script>
    <script>
        // Show/hide password: any <button data-password-toggle aria-controls="inputId"> works on every page.
        document.addEventListener('click', (event) => {
            const button = event.target.closest('[data-password-toggle]');
            const input = button && document.getElementById(button.getAttribute('aria-controls'));
            if (!input) return;
            const show = input.type === 'password';
            input.type = show ? 'text' : 'password';
            button.setAttribute('aria-label', show ? 'Hide password' : 'Show password');
            button.setAttribute('aria-pressed', show);
            button.querySelector('i').className = show ? 'far fa-eye-slash' : 'far fa-eye';
        });

        // Timestamps are stored in UTC; show them in the viewer's own timezone.
        // <time datetime="ISO-8601" data-local> keeps the server-rendered UTC text if JS is off.
        document.querySelectorAll('time[data-local]').forEach((el) => {
            const date = new Date(el.getAttribute('datetime'));
            if (Number.isNaN(date.getTime())) return;
            const options = {day: '2-digit', month: 'short', year: 'numeric'};
            if (el.dataset.local !== 'date') Object.assign(options, {hour: 'numeric', minute: '2-digit', hour12: true});
            el.textContent = new Intl.DateTimeFormat('en-GB', options).format(date);
            el.title = Intl.DateTimeFormat().resolvedOptions().timeZone;
        });

        const sidebarToggle = document.getElementById('adminSidebarToggle');
        const adminSidebar = document.getElementById('adminSidebar');
        sidebarToggle?.addEventListener('click', () => {
            const open = adminSidebar?.classList.toggle('is-open') ?? false;
            sidebarToggle.setAttribute('aria-expanded', String(open));
        });
        @if(request()->routeIs('admin.*'))
            const pageLoader = document.getElementById('page-load-indicator');
            window.setTimeout(() => {
                if (!pageLoader) return;
                pageLoader.classList.add('is-hidden');
                pageLoader.setAttribute('aria-hidden', 'true');
            }, 2000);
        @endif

        document.querySelectorAll('.alert-success').forEach((alert) => {
            window.setTimeout(() => {
                alert.classList.add('is-dismissing');
                window.setTimeout(() => alert.remove(), 250);
            }, 2000);
        });
    </script>
    @stack('scripts')
</body>
</html>
