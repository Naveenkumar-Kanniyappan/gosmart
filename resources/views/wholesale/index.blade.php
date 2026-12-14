@extends('layouts.app')
@section('title', 'Wholesale Buyers | ' . config('app.name', 'Gosgmart'))
@push('styles')
<link rel="stylesheet" href="{{ asset('assets/css/wholesale.css') }}?v=20261214-2">
@endpush
@section('content')
<section class="wholesale-hero text-center">
    <div class="container position-relative">
        <span class="wholesale-hero__badge">GOSGMART WHOLESALE</span>
        <h1>Bulk orders, made simple</h1>
        <p>Looking to order for your business, team, or event? Tell us what you need and we’ll help check product availability and prepare an order quote.</p>
        <a href="#wholesale-request" class="btn btn-light btn-lg rounded-pill px-4 fw-bold me-2 mb-2">Request a Quote <i class="fas fa-arrow-right ms-2" aria-hidden="true"></i></a>
        <a href="#wholesale-catalog" class="btn btn-outline-light btn-lg rounded-pill px-4 mb-2">Browse Products</a>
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
            <div class="col-md-4 wholesale-step"><span class="wholesale-step__number">1</span><h3>Sign in to browse</h3><p>Create an account or sign in to view wholesale products and volume pricing.</p></div>
            <div class="col-md-4 wholesale-step"><span class="wholesale-step__number">2</span><h3>Send your request</h3><p>Contact us with your product list, quantities, and delivery requirements.</p></div>
            <div class="col-md-4 wholesale-step"><span class="wholesale-step__number">3</span><h3>Review the details</h3><p>We’ll respond to discuss availability, pricing, and how to place your order.</p></div>
        </div>
    </div>
</section>

<section class="container py-5" id="wholesale-catalog">
    <div class="wholesale-catalog-heading">
        <div><span class="section-eyebrow">Gosgmart for business</span><h2>Wholesale product catalogue</h2><p>Explore available products and volume pricing.</p></div>
    </div>
    @if($canViewCatalogue)
        @if(session('status'))<div class="alert alert-success" role="status">{{ session('status') }}</div>@endif
        @if($products->isNotEmpty())
            <div class="row g-4">
                @foreach($products as $product)
                    <div class="col-md-6 col-xl-4">
                        <article class="card wholesale-catalog-card border-0 h-100">
                            <div class="wholesale-catalog-card__image">
                                <img src="{{ $product->images->isNotEmpty() ? asset('storage/'.$product->images->first()->image_path) : asset('assets/assets/products/placeholder.svg') }}" alt="{{ $product->name }}" loading="lazy" onerror="this.onerror=null;this.src='{{ asset('assets/assets/products/placeholder.svg') }}'">
                            </div>
                            <div class="card-body">
                                <span class="wholesale-catalog-card__category">{{ $product->category?->name ?? 'Wholesale' }} · SKU {{ $product->sku }}</span>
                                <h3 class="wholesale-catalog-card__title">{{ $product->name }}</h3>
                                @if($product->description)<p class="wholesale-catalog-card__description">{{ $product->description }}</p>@endif
                                <p class="wholesale-catalog-card__price mb-1">Starting at <strong>{{ config('paypal.currency') }} {{ number_format($product->wholesale_price, 2) }}</strong></p>
                                <p class="small text-muted mb-0">Minimum order: {{ $product->minimum_order_quantity }} · {{ $product->stock }} in stock</p>
                                @if($product->pricingTiers->isNotEmpty())
                                    <details class="wholesale-catalog-card__tiers"><summary>Volume prices</summary>@foreach($product->pricingTiers as $tier)<div class="small">{{ $tier->min_quantity }}{{ $tier->max_quantity ? '–'.$tier->max_quantity : '+' }} units: {{ config('paypal.currency') }} {{ number_format($tier->unit_price, 2) }} each</div>@endforeach</details>
                                @endif
                            </div>
                        </article>
                    </div>
                @endforeach
            </div>
        @else
            <div class="wholesale-empty-state"><i class="fas fa-box-open" aria-hidden="true"></i><p>Our wholesale catalogue is being prepared. Contact us to discuss your requirements.</p><a href="#wholesale-request" class="btn btn-primary-custom rounded-pill px-4">Request a Quote</a></div>
        @endif
    @elseif(auth()->check() && $buyerStatus === 'pending')
        <div class="wholesale-catalog-gate">
            <span class="wholesale-catalog-gate__icon"><i class="fas fa-hourglass-half" aria-hidden="true"></i></span>
            <h3>Application awaiting approval</h3>
            <p>Your wholesale buyer application for <strong>{{ auth()->user()->wholesale_business_name }}</strong> has been sent to our team. We’ll enable the catalogue after approval.</p>
        </div>
    @elseif(auth()->check() && $buyerStatus === 'rejected')
        <div class="wholesale-catalog-gate">
            <span class="wholesale-catalog-gate__icon"><i class="fas fa-circle-info" aria-hidden="true"></i></span>
            <h3>Wholesale access is not approved</h3>
            <p>Please contact our team if you need help with your application.</p>
            <a class="btn btn-primary-custom rounded-pill px-4" href="{{ route('contact') }}">Contact us</a>
        </div>
    @elseif($canApplyForWholesale)
        <div class="wholesale-catalog-gate">
            <span class="wholesale-catalog-gate__icon"><i class="fas fa-building" aria-hidden="true"></i></span>
            <h3>Apply for wholesale access</h3>
            <p>Send your business name for admin review. The wholesale catalogue will appear here once your application is approved.</p>
            <form class="mx-auto text-start" style="max-width: 440px" method="POST" action="{{ route('wholesale.apply') }}">@csrf
                <label class="form-label" for="buyerBusinessName">Business name</label>
                <input class="form-control mb-3 @error('application_business_name') is-invalid @enderror" id="buyerBusinessName" name="application_business_name" value="{{ old('application_business_name', auth()->user()->wholesale_business_name) }}" maxlength="150" required>
                @error('application_business_name')<div class="invalid-feedback d-block mb-2">{{ $message }}</div>@enderror
                <button class="btn btn-primary-custom rounded-pill px-4" type="submit">Submit for approval</button>
            </form>
        </div>
    @else
        <div class="wholesale-catalog-gate">
            <span class="wholesale-catalog-gate__icon"><i class="fas fa-lock" aria-hidden="true"></i></span>
            <h3>Sign in or register for wholesale access</h3>
            <p>Register your business for admin approval. Approved wholesale buyers can sign in to browse the full catalogue and volume prices.</p>
            <div class="d-flex flex-wrap justify-content-center gap-2">
                <a class="btn btn-primary-custom rounded-pill px-4" href="{{ route('login', ['return_to' => 'wholesale']) }}">Sign in</a>
                <a class="btn btn-outline-primary rounded-pill px-4" href="{{ route('register', ['return_to' => 'wholesale']) }}">Create an account</a>
            </div>
        </div>
    @endif
</section>

<section class="wholesale-request-section py-5" id="wholesale-request">
    <div class="container">
        <div class="text-center wholesale-section-heading mb-4"><span class="section-eyebrow">Let’s work together</span><h2>Have a bulk order in mind?</h2><p>Send your requirements and our team will help you from there.</p></div>
        <div class="row g-4 align-items-start">
            <div class="col-lg-7">
                <div class="wholesale-panel h-100">
                    <h3>Request a wholesale quote</h3>
                    <p class="text-muted mb-4">No account is required. All fields marked * are required.</p>
                    @if(session('status'))<div class="alert alert-success" role="status">{{ session('status') }}</div>@endif
                    @if($latestRequest)<div class="alert alert-info">Your latest request status: <strong>{{ ucfirst($latestRequest->status) }}</strong>.</div>@endif
                    @if($errors->any())<div class="alert alert-danger"><p class="fw-bold mb-1">Please check these fields:</p><ul class="mb-0">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
                    <form method="POST" action="{{ route('wholesale.request') }}">@csrf
                        <div class="row g-3">
                            <div class="col-md-6"><label class="form-label" for="business_name">Business name *</label><input class="form-control" id="business_name" name="business_name" maxlength="150" value="{{ old('business_name') }}" required></div>
                            <div class="col-md-6"><label class="form-label" for="contact_name">Contact person *</label><input class="form-control" id="contact_name" name="contact_name" maxlength="100" value="{{ old('contact_name', auth()->user()?->name) }}" required></div>
                            <div class="col-md-6"><label class="form-label" for="wholesale_email">Email address *</label><input class="form-control" id="wholesale_email" name="email" type="email" maxlength="100" value="{{ old('email', auth()->user()?->email) }}" required></div>
                            <div class="col-md-6"><label class="form-label" for="wholesale_phone">Mobile number *</label><input class="form-control" id="wholesale_phone" name="phone" type="tel" maxlength="30" value="{{ old('phone', auth()->user()?->phone) }}" required></div>
                            <div class="col-12"><label class="form-label" for="delivery_location">Business / delivery address *</label><textarea class="form-control" id="delivery_location" name="delivery_location" rows="2" maxlength="1000" required>{{ old('delivery_location') }}</textarea></div>
                            <div class="col-12"><label class="form-label" for="products_requested">Products required *</label><textarea class="form-control" id="products_requested" name="products" rows="3" maxlength="5000" required>{{ old('products') }}</textarea></div>
                            <div class="col-md-6"><label class="form-label" for="estimated_quantity">Estimated quantity *</label><input class="form-control" id="estimated_quantity" name="estimated_quantity" maxlength="100" value="{{ old('estimated_quantity') }}" required></div>
                            <div class="col-12"><label class="form-label" for="wholesale_notes">Additional details</label><textarea class="form-control" id="wholesale_notes" name="notes" rows="3" maxlength="2000">{{ old('notes') }}</textarea></div>
                            <div class="col-12"><button class="btn btn-primary-custom rounded-pill px-4 py-2" type="submit">Send wholesale request <i class="fas fa-arrow-right ms-2" aria-hidden="true"></i></button></div>
                        </div>
                    </form>
                </div>
            </div>
            <div class="col-lg-5">
                <div class="wholesale-panel wholesale-seller-panel">
                    <span class="wholesale-seller-panel__icon"><i class="fas fa-store" aria-hidden="true"></i></span>
                    <h3>Existing seller?</h3>
                    @if(auth()->check() && auth()->user()->role === 'wholesale_seller')
                        <p>You are signed in as a wholesale seller.</p>
                        <a href="{{ route('wholesale.dashboard') }}" class="btn btn-primary-custom w-100 rounded-pill">Open Seller Dashboard</a>
                    @else
                        @if(auth()->check())<p class="text-muted">You are signed in as a customer. Use your seller account to open the seller dashboard.</p>@else<p class="text-muted">Sign in to manage your products and wholesale orders.</p>@endif
                        <form method="POST" action="{{ route('wholesale.login') }}">@csrf
                            <div class="mb-3"><label class="form-label" for="sellerIdentifier">Username, mobile number or email</label><input class="form-control @error('identifier') is-invalid @enderror" id="sellerIdentifier" name="identifier" type="text" value="{{ old('identifier') }}" autocomplete="username" required>@error('identifier')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
                            <div class="mb-3"><label class="form-label" for="sellerPassword">Password</label><input class="form-control" id="sellerPassword" name="password" type="password" autocomplete="current-password" required></div>
                            <button type="submit" class="btn btn-primary-custom w-100 rounded-pill">Seller Login</button>
                        </form>
                        <p class="text-end mt-3 mb-0"><a href="{{ route('password.request') }}">Forgot password?</a></p>
                    @endif
                </div>
                <div class="wholesale-contact-note mt-4"><h3>Need help?</h3><p>Contact our team if you have questions about bulk availability or delivery.</p><a href="{{ route('contact') }}" class="fw-bold">Contact Us <i class="fas fa-arrow-right ms-1" aria-hidden="true"></i></a></div>
            </div>
        </div>
    </div>
</section>
@endsection
