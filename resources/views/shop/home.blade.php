@extends('layouts.app')
@section('title', 'Make Online Grocery Shopping in Singapore | Gosgmart')
@push('styles')
<link rel="stylesheet" href="{{ asset('assets/css/home.css') }}">
@endpush
@section('content')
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
