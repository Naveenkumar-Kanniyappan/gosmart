@extends('layouts.app')
@section('title', 'Wholesale Buyers')
@section('content')
<section class="container py-5">
    <div class="row g-4 align-items-start mb-5">
        <div class="col-lg-7">
            <span class="section-eyebrow">Wholesale buyers</span>
            <h1 class="fw-bold mb-3">Wholesale Shopping</h1>
            <p class="lead text-muted">Request volume pricing and delivery for your business.</p>
            <p>Share the products, quantity, and delivery location you need. Our team will review your request and contact you.</p>
            <a class="btn btn-outline-primary" href="{{ route('contact') }}">Contact the store</a>
        </div>
        <div class="col-lg-5">
            <div class="card border-0 shadow-sm">
                <div class="card-body p-4">
                    <h2 class="h4 fw-bold mb-3">Seller Login</h2>
                    @guest
                        <form method="POST" action="{{ route('wholesale.login') }}">
                            @csrf
                            <div class="mb-3"><label class="form-label" for="sellerIdentifier">Username, mobile number or email</label><input class="form-control @error('identifier') is-invalid @enderror" id="sellerIdentifier" name="identifier" type="text" value="{{ old('identifier') }}" autocomplete="username" required>@error('identifier')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
                            <div class="mb-3"><label class="form-label" for="sellerPassword">Password</label><input class="form-control" id="sellerPassword" name="password" type="password" autocomplete="current-password" required></div>
                            <button type="submit" class="btn btn-primary-custom w-100">Login</button>
                        </form>
                        <p class="text-end mt-2 mb-0"><a href="{{ route('password.request') }}">Forgot password?</a></p>
                    @elseif(auth()->user()->role === 'wholesale_seller')
                        <p>You are signed in as a wholesale seller.</p>
                        <a href="{{ route('wholesale.dashboard') }}" class="btn btn-primary-custom w-100">Seller Dashboard</a>
                    @else
                        <p class="text-muted">You are signed in as a customer. Your wholesale request can be sent below.</p>
                    @endguest
                </div>
            </div>
        </div>
    </div>

    @if($products->isNotEmpty())
        <div class="mb-5">
            <h2 class="h4 fw-bold mb-3">Wholesale product catalogue</h2>
            <div class="row g-3">
                @foreach($products as $product)
                    <div class="col-md-6 col-xl-4">
                        <article class="card border-0 shadow-sm h-100">
                            @if($product->images->isNotEmpty())
                                <img class="card-img-top" src="{{ asset('storage/'.$product->images->first()->image_path) }}" alt="{{ $product->name }}" style="height:180px;object-fit:cover">
                            @endif
                            <div class="card-body">
                                <small class="text-muted">{{ $product->category?->name ?? 'Wholesale' }} · SKU {{ $product->sku }}</small>
                                <h3 class="h5 fw-bold mt-1">{{ $product->name }}</h3>
                                @if($product->description)<p class="text-muted">{{ $product->description }}</p>@endif
                                <p class="mb-1">Starting at <strong>${{ number_format($product->wholesale_price, 2) }}</strong></p>
                                <p class="small text-muted mb-0">Minimum order: {{ $product->minimum_order_quantity }} · Stock: {{ $product->stock }}</p>
                                @if($product->pricingTiers->isNotEmpty())
                                    <details class="mt-2"><summary>Volume prices</summary>@foreach($product->pricingTiers as $tier)<div class="small">{{ $tier->min_quantity }}{{ $tier->max_quantity ? '–'.$tier->max_quantity : '+' }} units: ${{ number_format($tier->unit_price, 2) }} each</div>@endforeach</details>
                                @endif
                            </div>
                        </article>
                    </div>
                @endforeach
            </div>
        </div>
    @endif

    <div class="row justify-content-center" id="wholesale-request">
        <div class="col-lg-9">
            <div class="card border-0 shadow-sm"><div class="card-body p-4 p-md-5">
                <h2 class="h4 fw-bold mb-2">Request a wholesale quote</h2>
                <p class="text-muted mb-4">No account is required. All fields marked * are required.</p>
                @if($latestRequest)
                    <div class="alert alert-info">Your latest request status: <strong>{{ ucfirst($latestRequest->status) }}</strong>.</div>
                @endif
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
                        <div class="col-12"><button class="btn btn-primary-custom" type="submit">Send wholesale request</button></div>
                    </div>
                </form>
            </div></div>
        </div>
    </div>
</section>
@endsection
