@extends('layouts.app')
@section('title', 'Wholesale Buyers | ' . config('app.name', 'Gosgmart'))
@push('styles')
<link rel="stylesheet" href="{{ asset('assets/css/wholesale.css') }}?v=20261214-4">
@endpush
@section('content')
<section class="wholesale-hero text-center">
    <div class="container position-relative">
        <span class="wholesale-hero__badge">GOSGMART WHOLESALE</span>
        <h1>Bulk orders, made simple</h1>
        <p>Looking to order for your business, team, or event? Tell us what you need and we’ll help check product availability and prepare an order quote.</p>
        <a href="#wholesale-request" class="btn btn-light btn-lg rounded-pill px-4 fw-bold me-2 mb-2">Request a Quote <i class="fas fa-arrow-right ms-2" aria-hidden="true"></i></a>
        @if($canViewCatalogue)
            <a href="#wholesale-catalog" class="btn btn-outline-light btn-lg rounded-pill px-4 mb-2">Browse Products</a>
        @elseif(auth()->check() && $buyerStatus === 'pending')
            <span class="btn btn-outline-light btn-lg rounded-pill px-4 mb-2" aria-live="polite">Application pending approval</span>
        @elseif(auth()->check() && $buyerStatus === 'rejected')
            <a href="{{ route('contact') }}" class="btn btn-outline-light btn-lg rounded-pill px-4 mb-2">Contact us about access</a>
        @else
            <a href="{{ route('login', ['return_to' => 'wholesale']) }}" class="btn btn-outline-light btn-lg rounded-pill px-4 mb-2">Sign in</a>
            <a href="{{ route('register', ['return_to' => 'wholesale']) }}" class="btn btn-outline-light btn-lg rounded-pill px-4 mb-2">Register as a buyer</a>
        @endif
    </div>
</section>

<section class="container py-5">
    <div class="text-center wholesale-section-heading mb-4">
        <h2>A straightforward way to order in bulk</h2>
        <p>Share your requirements and our team will follow up with the next steps.</p>
    </div>
    <div class="row g-4">
        <div class="col-md-4"><article class="wholesale-info-card"><span class="wholesale-info-card__icon"><i class="fas fa-list-check" aria-hidden="true"></i></span><h3>Tell us what you need</h3><p>Share the products, quantities, and preferred delivery details for your order.</p></article></div>
        <div class="col-md-4"><article class="wholesale-info-card"><span class="wholesale-info-card__icon"><i class="fas fa-clipboard-check" aria-hidden="true"></i></span><h3>We’ll confirm availability</h3><p>Our team will review your request and get back to you with availability and pricing.</p></article></div>
        <div class="col-md-4"><article class="wholesale-info-card"><span class="wholesale-info-card__icon"><i class="fas fa-truck" aria-hidden="true"></i></span><h3>Arrange your order</h3><p>Once details are confirmed, we’ll help you complete the order and coordinate delivery.</p></article></div>
    </div>
</section>

<section class="wholesale-steps-section py-5">
    <div class="container">
        <div class="text-center wholesale-section-heading mb-4"><h2>How to get started</h2></div>
        <div class="row g-4 text-center">
            <div class="col-md-4 wholesale-step"><span class="wholesale-step__number">1</span><h3>Browse the catalogue</h3><p>Choose the products you’re interested in from our online shop.</p></div>
            <div class="col-md-4 wholesale-step"><span class="wholesale-step__number">2</span><h3>Send your request</h3><p>Contact us with your product list, quantities, and delivery requirements.</p></div>
            <div class="col-md-4 wholesale-step"><span class="wholesale-step__number">3</span><h3>Review the details</h3><p>We’ll respond to discuss availability, pricing, and how to place your order.</p></div>
        </div>
    </div>
</section>

<section class="container py-5" id="wholesale-request">
    <div class="row justify-content-center">
        <div class="col-lg-8">
            <div class="wholesale-card">
                <h2 class="wholesale-section-title mb-2">Request a wholesale quote</h2>
                <p class="text-muted mb-4">Share your business and order details. Sending a request while signed in also submits your buyer application for admin approval.</p>
                @if(session('status'))<div class="alert alert-success" role="status">{{ session('status') }}</div>@endif
                @if(auth()->check() && $buyerStatus === 'pending')<div class="alert alert-info" role="status">Your wholesale buyer application is awaiting admin approval.</div>@elseif(auth()->check() && $buyerStatus === 'rejected')<div class="alert alert-warning" role="status">Wholesale access was not approved. Contact us if you need help.</div>@endif
                @if($latestRequest)<div class="alert alert-info">Your latest request status: <strong>{{ ucfirst($latestRequest->status) }}</strong>.</div>@endif
                @if($errors->any())<div class="alert alert-danger"><p class="fw-bold mb-1">Please check these fields:</p><ul class="mb-0">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
                <form method="POST" action="{{ route('wholesale.request') }}">@csrf
                    <div class="row g-3">
                        <div class="col-md-6"><label for="business_name" class="form-label">Business name *</label><input id="business_name" name="business_name" class="form-control" maxlength="150" required value="{{ old('business_name', auth()->user()?->wholesale_business_name) }}"></div>
                        <div class="col-md-6"><label for="contact_name" class="form-label">Contact person *</label><input id="contact_name" name="contact_name" class="form-control" maxlength="100" required value="{{ old('contact_name', auth()->user()?->name) }}"></div>
                        <div class="col-md-6"><label for="wholesale_phone" class="form-label">Mobile number *</label><input id="wholesale_phone" name="phone" type="tel" class="form-control" maxlength="30" required value="{{ old('phone', auth()->user()?->phone) }}"></div>
                        <div class="col-md-6"><label for="wholesale_email" class="form-label">Email address *</label><input id="wholesale_email" name="email" type="email" class="form-control" maxlength="100" required value="{{ old('email', auth()->user()?->email) }}"></div>
                        <div class="col-12"><label for="delivery_location" class="form-label">Business / delivery address *</label><textarea id="delivery_location" name="delivery_location" class="form-control" rows="2" maxlength="1000" required>{{ old('delivery_location') }}</textarea></div>
                        <div class="col-12"><label for="products_requested" class="form-label">Products required *</label><textarea id="products_requested" name="products" class="form-control" rows="3" maxlength="5000" required>{{ old('products') }}</textarea></div>
                        <div class="col-md-6"><label for="estimated_quantity" class="form-label">Estimated quantity *</label><input id="estimated_quantity" name="estimated_quantity" class="form-control" maxlength="100" required value="{{ old('estimated_quantity') }}"></div>
                        <div class="col-12"><label for="wholesale_notes" class="form-label">Additional details</label><textarea id="wholesale_notes" name="notes" class="form-control" rows="3" maxlength="2000">{{ old('notes') }}</textarea></div>
                        <div class="col-12"><button type="submit" class="btn btn-primary-custom rounded-pill px-4 py-2 fw-bold">Send wholesale request</button></div>
                    </div>
                </form>
            </div>
        </div>
    </div>
</section>

@if($canViewCatalogue)
<section class="container py-5" id="wholesale-catalog">
    <div class="wholesale-catalog-heading"><div><span class="section-eyebrow">Gosgmart for business</span><h2>Wholesale product catalogue</h2><p>Explore available products and volume pricing.</p></div></div>
    @if($products->isNotEmpty())
        <div class="row g-4">
            @foreach($products as $product)
                <div class="col-md-6 col-xl-4"><article class="card wholesale-catalog-card border-0 h-100">
                    <div class="wholesale-catalog-card__image"><img src="{{ $product->images->isNotEmpty() ? asset('storage/'.$product->images->first()->image_path) : asset('assets/assets/products/placeholder.svg') }}" alt="{{ $product->name }}" loading="lazy" onerror="this.onerror=null;this.src='{{ asset('assets/assets/products/placeholder.svg') }}'"></div>
                    <div class="card-body"><span class="wholesale-catalog-card__category">{{ $product->category?->name ?? 'Wholesale' }} · SKU {{ $product->sku }}</span><h3 class="wholesale-catalog-card__title">{{ $product->name }}</h3>
                        @if($product->description)<p class="wholesale-catalog-card__description">{{ $product->description }}</p>@endif
                        <p class="wholesale-catalog-card__price mb-1">Starting at <strong>{{ config('paypal.currency') }} {{ number_format($product->wholesale_price, 2) }}</strong></p><p class="small text-muted mb-0">Minimum order: {{ $product->minimum_order_quantity }} · {{ $product->stock }} in stock</p>
                        @if($product->pricingTiers->isNotEmpty())<details class="wholesale-catalog-card__tiers"><summary>Volume prices</summary>@foreach($product->pricingTiers as $tier)<div class="small">{{ $tier->min_quantity }}{{ $tier->max_quantity ? '–'.$tier->max_quantity : '+' }} units: {{ config('paypal.currency') }} {{ number_format($tier->unit_price, 2) }} each</div>@endforeach</details>@endif
                    </div></article></div>
            @endforeach
        </div>
    @else
        <div class="wholesale-empty-state"><i class="fas fa-box-open" aria-hidden="true"></i><p>Our wholesale catalogue is being prepared. Contact us to discuss your requirements.</p><a href="#wholesale-request" class="btn btn-primary-custom rounded-pill px-4">Request a Quote</a></div>
    @endif
</section>
@endif

@endsection
