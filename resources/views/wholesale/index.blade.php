@extends('layouts.app')
@section('title', 'Wholesale Buyers | ' . config('app.name', 'Gosgmart'))
@push('styles')
<link rel="stylesheet" href="{{ asset('assets/css/wholesale.css') }}?v=20261214-5">
@endpush
@section('content')
@if($canViewCatalogue)
<section class="container py-5" id="wholesale-catalog">
    <div class="wholesale-catalog-heading"><div><span class="section-eyebrow">Gosgmart for business</span><h1>Wholesale product catalogue</h1><p>Explore available products and volume pricing.</p></div></div>
    @if($products->isNotEmpty())
        <div class="row g-4">
            @foreach($products as $product)
                <div class="col-md-6 col-xl-4"><article class="card wholesale-catalog-card border-0 h-100">
                    <div class="wholesale-catalog-card__image"><img src="{{ $product->images->isNotEmpty() ? asset('storage/'.$product->images->first()->image_path) : asset('assets/assets/products/placeholder.svg') }}" alt="{{ $product->name }}" loading="lazy" onerror="this.onerror=null;this.src='{{ asset('assets/assets/products/placeholder.svg') }}'"></div>
                    <div class="card-body"><span class="wholesale-catalog-card__category">{{ $product->category?->name ?? 'Wholesale' }} · SKU {{ $product->sku }}</span><h2 class="wholesale-catalog-card__title">{{ $product->name }}</h2>
                        @if($product->description)<p class="wholesale-catalog-card__description">{{ $product->description }}</p>@endif
                        <p class="wholesale-catalog-card__price mb-1">Starting at <strong>{{ config('paypal.currency') }} {{ number_format($product->wholesale_price, 2) }}</strong></p><p class="small text-muted mb-0">Minimum order: {{ $product->minimum_order_quantity }} · {{ $product->stock }} in stock</p>
                        @if($product->pricingTiers->isNotEmpty())<details class="wholesale-catalog-card__tiers"><summary>Volume prices</summary>@foreach($product->pricingTiers as $tier)<div class="small">{{ $tier->min_quantity }}{{ $tier->max_quantity ? '–'.$tier->max_quantity : '+' }} units: {{ config('paypal.currency') }} {{ number_format($tier->unit_price, 2) }} each</div>@endforeach</details>@endif
                    </div></article></div>
            @endforeach
        </div>
    @else
        <div class="wholesale-empty-state"><i class="fas fa-box-open" aria-hidden="true"></i><p>Our wholesale catalogue is being prepared. Please contact our team for product availability.</p></div>
    @endif
</section>
@elseif(auth()->check() && $buyerStatus === 'pending')
<section class="wholesale-access-section py-5"><div class="container"><div class="wholesale-access-card wholesale-access-card--notice"><span class="section-eyebrow">Wholesale buyers</span><h1>Application awaiting approval</h1><p>Your buyer application for <strong>{{ auth()->user()->wholesale_business_name }}</strong> is being reviewed. The catalogue will be available after approval.</p></div></div></section>
@else
<section class="wholesale-access-section py-5">
    <div class="container">
        <header class="wholesale-access-heading text-center"><span class="section-eyebrow">Gosgmart for business</span><h1>Wholesale Buyers</h1><p>Register your business for wholesale access or sign in if your buyer account is approved.</p></header>
        @if(auth()->check() && $buyerStatus === 'rejected')<div class="alert alert-warning" role="status">Your wholesale buyer application was not approved. Contact our team if you need help.</div>@endif
        @if(session('status'))<div class="alert alert-success" role="status">{{ session('status') }}</div>@endif
        <div class="row g-4 align-items-stretch">
            <div class="col-lg-6">
                <section class="wholesale-access-card h-100" aria-labelledby="wholesale-register-heading">
                    <span class="wholesale-access-card__icon" aria-hidden="true"><i class="fas fa-user-plus"></i></span>
                    <h2 id="wholesale-register-heading">Register as a wholesale buyer</h2>
                    <p>Create your account with your business details. Our admin team will review your application; the product catalogue opens after approval.</p>
                    @if(auth()->check() && auth()->user()->role === 'customer' && $buyerStatus === null)
                        <form method="POST" action="{{ route('wholesale.apply') }}">@csrf
                            <div class="mb-3"><label class="form-label" for="application_business_name">Business name</label><input class="form-control @error('application_business_name') is-invalid @enderror" id="application_business_name" name="application_business_name" value="{{ old('application_business_name', auth()->user()->wholesale_business_name) }}" maxlength="150" required>@error('application_business_name')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
                            <button class="btn btn-primary-custom w-100 rounded-pill" type="submit">Submit buyer application</button>
                        </form>
                    @else
                        <a class="btn btn-primary-custom w-100 rounded-pill" href="{{ route('register', ['return_to' => 'wholesale']) }}">Register your business</a>
                    @endif
                </section>
            </div>
            <div class="col-lg-6">
                <section class="wholesale-access-card h-100" aria-labelledby="wholesale-login-heading">
                    <span class="wholesale-access-card__icon" aria-hidden="true"><i class="fas fa-right-to-bracket"></i></span>
                    <h2 id="wholesale-login-heading">Wholesale buyer login</h2>
                    <p>Sign in to your approved buyer account to view products and volume prices.</p>
                    @if($errors->has('login') || $errors->has('password'))<div class="alert alert-danger" role="alert">{{ $errors->first('login') ?: $errors->first('password') }}</div>@endif
                    <form method="POST" action="{{ route('login') }}">@csrf
                        <div class="mb-3"><label class="form-label" for="wholesale_login">Email or username</label><input class="form-control" id="wholesale_login" name="login" type="text" value="{{ old('login') }}" autocomplete="username" required></div>
                        <div class="mb-3"><div class="d-flex justify-content-between align-items-baseline"><label class="form-label" for="wholesale_password">Password</label><a href="{{ route('password.request') }}">Forgot password?</a></div><input class="form-control" id="wholesale_password" name="password" type="password" autocomplete="current-password" required></div>
                        <label class="form-check mb-3"><input class="form-check-input" type="checkbox" name="remember" value="1"><span class="form-check-label">Remember me</span></label>
                        <button class="btn btn-primary-custom w-100 rounded-pill" type="submit">Sign in</button>
                    </form>
                </section>
            </div>
        </div>
    </div>
</section>
@endif
@endsection
