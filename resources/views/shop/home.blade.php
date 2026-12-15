@extends('layouts.app')
@section('title', config('app.name', 'Gosgmart'))
@push('styles')
<link rel="stylesheet" href="{{ asset('assets/css/home.css') }}">
@endpush
@section('content')
<div class="container main-banner-container">
    @if($banners->isNotEmpty())
        <div id="homeBannerCarousel" class="carousel slide main-banner" data-bs-ride="carousel" data-bs-interval="3000" data-bs-pause="false" data-bs-wrap="true">
            @if($banners->count() > 1)
                <div class="carousel-indicators">
                    @foreach($banners as $banner)
                        <button type="button" data-bs-target="#homeBannerCarousel" data-bs-slide-to="{{ $loop->index }}" class="{{ $loop->first ? 'active' : '' }}" @if($loop->first) aria-current="true" @endif aria-label="Banner {{ $loop->iteration }}"></button>
                    @endforeach
                </div>
            @endif
            <div class="carousel-inner">
                @foreach($banners as $banner)
                    <div class="carousel-item {{ $loop->first ? 'active' : '' }}">
                        <a href="{{ $banner->link ?: route('shop') }}" aria-label="Shop banner {{ $loop->iteration }}">
                            <img src="{{ \App\Services\StoreImage::url($banner->image, 'assets/assets/banner%203.png') }}" onerror="this.onerror=null;this.src='{{ asset('assets/assets/banner%203.png') }}'" alt="{{ $banner->title ?: 'Shop banner '.$loop->iteration }}" class="img-fluid" @if($loop->first) fetchpriority="high" @else loading="lazy" @endif>
                        </a>
                    </div>
                @endforeach
            </div>
            @if($banners->count() > 1)
                <button class="carousel-control-prev" type="button" data-bs-target="#homeBannerCarousel" data-bs-slide="prev" aria-label="Previous banner">
                    <span class="carousel-control-prev-icon" aria-hidden="true"></span>
                </button>
                <button class="carousel-control-next" type="button" data-bs-target="#homeBannerCarousel" data-bs-slide="next" aria-label="Next banner">
                    <span class="carousel-control-next-icon" aria-hidden="true"></span>
                </button>
            @endif
        </div>
    @else
        <div class="main-banner">
            <a href="{{ route('shop') }}" aria-label="Browse the shop">
                <img src="{{ asset('assets/assets/banner 3.png') }}" alt="Gosgmart offers and products" class="img-fluid" fetchpriority="high">
            </a>
        </div>
    @endif
</div>

<section class="py-5">
    <div class="container">
        <div class="d-flex justify-content-between align-items-center mb-4 section-title left-align">
            <h3>Customer <span>Must Loved</span></h3>
            <a href="{{ route('shop') }}" class="view-all">View All <i class="fas fa-arrow-right ms-1" aria-hidden="true"></i></a>
        </div>
        <div class="row product-grid-5">
            @forelse($featured as $product)
                <div class="col product-grid-item mb-4">
                    @include('shop.partials.product-card', ['product' => $product, 'cardType' => 'featured'])
                </div>
            @empty
                <div class="col-12 text-muted">Products will appear here as soon as the store is stocked.</div>
            @endforelse
        </div>
    </div>
</section>

<section class="py-5 bg-light">
    <div class="container">
        <div class="d-flex justify-content-between align-items-center mb-4 section-title left-align">
            <h3>Deal Of The <span>Day</span></h3>
            <a href="{{ route('shop', ['deals' => 'true']) }}" class="view-all">View All <i class="fas fa-arrow-right ms-1" aria-hidden="true"></i></a>
        </div>
        <div class="row product-grid-5">
            @forelse($deals as $product)
                <div class="col product-grid-item mb-4">
                    @include('shop.partials.product-card', ['product' => $product, 'cardType' => 'deal'])
                </div>
            @empty
                <div class="col-12 text-muted">No deals are available right now.</div>
            @endforelse
        </div>
    </div>
</section>

<section class="py-5 bg-light">
    <div class="container">
        <div class="d-flex justify-content-between align-items-center mb-4 section-title left-align">
            <h3 id="recommendations">Recommended <span>For You</span></h3>
            <a href="{{ route('shop') }}" class="view-all">View All <i class="fas fa-arrow-right ms-1" aria-hidden="true"></i></a>
        </div>
        <div class="row product-grid-5">
            @forelse($recommendations as $product)
                <div class="col product-grid-item mb-4">
                    @include('shop.partials.product-card', ['product' => $product, 'cardType' => 'recommended'])
                </div>
            @empty
                <div class="col-12 text-muted">Recommendations will appear here soon.</div>
            @endforelse
        </div>
        {{ $recommendations->links() }}
    </div>
</section>

<section class="py-5">
    <div class="container">
        <div class="section-title text-center mb-5">
            <h3>What Our <span>Customers Say</span></h3>
            <p class="text-muted">Over happy customers and counting</p>
        </div>
        <div class="row">
            @forelse($testimonials as $testimonial)
                @php($rating = min(5, max(0, (int) $testimonial->rating)))
                <div class="col-lg-4 col-md-6 mb-4">
                    <div class="testimonial-card">
                        <div class="rating" aria-label="{{ $rating }} out of 5 stars">
                            @for($star = 1; $star <= 5; $star++)
                                <i class="fas fa-star {{ $star <= $rating ? '' : 'text-light' }}" aria-hidden="true"></i>
                            @endfor
                        </div>
                        <p class="fst-italic mb-3">"{{ $testimonial->message }}"</p>
                        <div class="client-info">
                            @if($testimonial->image)
                                <img src="{{ asset(str_starts_with($testimonial->image, 'assets/') || str_starts_with($testimonial->image, 'storage/') || str_starts_with($testimonial->image, 'http') ? $testimonial->image : 'storage/'.$testimonial->image) }}" alt="" loading="lazy" style="object-fit: cover;">
                            @else
                                <div class="rounded-circle d-flex align-items-center justify-content-center text-white me-3" style="width: 50px; height: 50px; background: linear-gradient(135deg, #0A192F, #15325c);" aria-hidden="true">
                                    <i class="fas fa-user"></i>
                                </div>
                            @endif
                            <div>
                                <h6 class="fw-bold mb-0">{{ $testimonial->name }}</h6>
                                <small class="text-muted">Customer</small>
                            </div>
                        </div>
                    </div>
                </div>
            @empty
                <div class="col-12 text-center text-muted"><p>No testimonials available at the moment.</p></div>
            @endforelse
        </div>
    </div>
</section>
@endsection
