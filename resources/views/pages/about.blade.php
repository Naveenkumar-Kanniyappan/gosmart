@extends('layouts.app')
@section('title', 'About Us | ' . config('app.name', 'Gosgmart'))
@push('styles')
<link rel="stylesheet" href="{{ asset('assets/css/about.css') }}">
@endpush
@section('content')
<section class="about-hero">
    <div class="container about-hero__content">
        <span class="about-hero__badge">ABOUT GOSGMART</span>
        <h1>Quality, Style &amp; More</h1>
        <p>We bring quality products and a convenient shopping experience together. Discover our story and the care behind every customer experience.</p>
        <a href="#our-story" class="btn btn-light btn-lg rounded-pill px-4 fw-bold me-2 mb-2">Our Story <i class="fas fa-arrow-right ms-2" aria-hidden="true"></i></a>
        <a href="{{ route('shop') }}" class="btn btn-outline-light btn-lg rounded-pill px-4 mb-2">Browse Products</a>
    </div>
</section>

<section class="container py-5" id="our-story">
    <div class="row align-items-center g-4 g-lg-5 mb-5 pb-lg-5">
        <div class="col-lg-6">
            <div class="about-story">
                <h2>Our Story</h2>
                <p>Founded with a passion for bringing the best products to our community, Gosgmart started as a small dream and has grown into a trusted online shopping destination. We believe that shopping should be easy, accessible, and enjoyable for everyone.</p>
                <p>We carefully curate our collections, working directly with trusted brands and artisans to ensure that every item you purchase meets our high standards of quality and style. From the latest electronics to elegant fashion and fun toys, we have something for everyone.</p>
                <p>At Gosgmart, our mission is to make quality products available at great value while providing a smooth and reliable shopping experience from order to delivery. Every customer matters to us, and we are committed to serving you with care.</p>
                <p class="fw-bold text-dark mt-4 mb-0">Our commitment is simple: Quality, Style &amp; More.</p>
            </div>
        </div>
        <div class="col-lg-6">
            <aside class="about-highlight">
                <h2>Shopping with care</h2>
                <p>We want every part of your experience—from finding the right product to receiving your order—to feel clear and dependable.</p>
                <p class="mb-0"><strong>Quality. Value. Customer care.</strong></p>
            </aside>
        </div>
    </div>

    <div class="text-center about-section-heading">
        <h2>Why Choose Us?</h2>
        <p>We go above and beyond to provide you with the best experience.</p>
    </div>
    <div class="row g-4 mb-5 pb-lg-5">
        <div class="col-sm-6 col-lg-3"><article class="about-feature-card"><span class="about-feature-card__icon"><i class="fas fa-medal" aria-hidden="true"></i></span><h3>Premium Quality</h3><p>We source only the finest materials and top-tier brands to ensure excellence.</p></article></div>
        <div class="col-sm-6 col-lg-3"><article class="about-feature-card"><span class="about-feature-card__icon"><i class="fas fa-shipping-fast" aria-hidden="true"></i></span><h3>Fast Delivery</h3><p>Get your favorite items delivered right to your doorstep quickly and safely.</p></article></div>
        <div class="col-sm-6 col-lg-3"><article class="about-feature-card"><span class="about-feature-card__icon"><i class="fas fa-shield-alt" aria-hidden="true"></i></span><h3>Secure Payments</h3><p>Your transactions are 100% safe with our industry-leading security protocols.</p></article></div>
        <div class="col-sm-6 col-lg-3"><article class="about-feature-card"><span class="about-feature-card__icon"><i class="fas fa-headset" aria-hidden="true"></i></span><h3>24/7 Support</h3><p>Our dedicated customer service team is always here to help you out.</p></article></div>
    </div>
</section>

<section class="about-cta">
    <div class="container py-4 text-center">
        <h2>Ready to start shopping?</h2>
        <p>Explore our collections and find your new favorites today.</p>
        <a href="{{ route('shop') }}" class="btn btn-primary-custom rounded-pill px-5 py-3 fw-bold">Explore Shop <i class="fas fa-arrow-right ms-2" aria-hidden="true"></i></a>
    </div>
</section>
@endsection
