@extends('layouts.app')
@section('title', 'Shop | ' . config('app.name', 'Gosgmart'))
@push('styles')
<link rel="stylesheet" href="{{ asset('assets/css/shop.css') }}">
@endpush
@section('content')
@php($selectedMaxPrice = max(100, min(2000, (int) request('max_price', 2000))))
<div class="container py-5">
    <div class="d-block d-lg-none mb-4">
        <h5 class="fw-bold mb-3">Categories</h5>
        <div class="shop-category-row">
            @foreach($categories as $category)
                <div class="shop-category-item">
                    <a href="{{ route('shop', ['category' => $category->slug]) }}" class="shop-category-link">
                        <div class="shop-category-circle">
                            @if($category->image)
                                <img src="{{ asset(str_starts_with($category->image, 'assets/') || str_starts_with($category->image, 'storage/') || str_starts_with($category->image, 'http') ? $category->image : 'storage/'.$category->image) }}" alt="" loading="lazy">
                            @endif
                        </div>
                        <h5 class="shop-category-name">{{ $category->name }}</h5>
                    </a>
                </div>
            @endforeach
        </div>
    </div>

    <div class="row">
        <div class="col-lg-3 shop-filter-sidebar mb-4">
            <aside class="product-filter-panel">
                <div class="product-filter-header">
                    <div class="product-filter-title">
                        <span class="filter-icon" aria-hidden="true"><i class="fas fa-sliders-h"></i></span>
                        <span>Filters</span>
                    </div>
                    <a href="{{ route('shop') }}" class="product-filter-reset">Reset All</a>
                </div>

                <form method="GET" action="{{ route('shop') }}" id="shopFilterForm">
                    @if(request()->boolean('deals'))
                        <input type="hidden" name="deals" value="true">
                    @endif
                    <div class="product-filter-section">
                        <div class="product-filter-label">CATEGORY</div>
                        <label class="product-filter-option">
                            <input type="radio" name="category" value="" @checked(!request('category'))>
                            <span>All categories</span>
                        </label>
                        @foreach($categories as $category)
                            <label class="product-filter-option">
                                <input type="radio" name="category" value="{{ $category->slug }}" @checked(request('category') === $category->slug)>
                                <span>{{ $category->name }} ({{ $category->products_count }})</span>
                            </label>
                        @endforeach
                    </div>

                    <div class="product-filter-section">
                        <div class="product-filter-price-row">
                            <label class="product-filter-label mb-0" for="max-price-filter">MAX PRICE</label>
                            <span class="product-filter-price-value">$<span id="max-price-value">{{ $selectedMaxPrice }}</span></span>
                        </div>
                        <input type="range" min="100" max="2000" step="100" value="{{ $selectedMaxPrice }}" class="product-filter-range" id="max-price-filter" name="max_price" aria-label="Maximum price">
                        <div class="d-flex justify-content-between small text-muted"><span>$100</span><span>$2,000</span></div>
                    </div>

                    <div class="product-filter-section">
                        <label class="product-filter-option mb-3">
                            <input type="checkbox" name="in_stock" value="1" @checked(request()->boolean('in_stock'))>
                            <span>In Stock Only</span>
                        </label>
                        <label class="product-filter-label" for="shop-search">SEARCH</label>
                        <input id="shop-search" class="form-control" type="search" name="q" value="{{ request('q') }}" placeholder="Search products...">
                        <button type="submit" class="btn btn-primary-custom w-100 mt-3">Apply Filters</button>
                    </div>
                </form>
            </aside>
        </div>

        <div class="col-lg-9">
            <div class="d-flex flex-wrap justify-content-between align-items-center mb-3">
                <h1 class="h3 fw-bold mb-2">{{ request()->boolean('deals') ? 'Deals' : 'Shop Products' }}</h1>
                <span class="text-muted small">Showing {{ $products->firstItem() ?? 0 }}–{{ $products->lastItem() ?? 0 }} of {{ $products->total() }} products</span>
            </div>

            <div class="row shop-product-grid">
                @forelse($products as $product)
                    <div class="col-md-4 col-sm-6 mb-4">
                        @include('shop.partials.product-card', ['product' => $product])
                    </div>
                @empty
                    <div class="col-12 text-center text-muted py-5">
                        <i class="fas fa-search fa-2x mb-3" aria-hidden="true"></i>
                        <p>No products found. Try changing your search or filters.</p>
                    </div>
                @endforelse
            </div>
            @if($products->hasPages())
                <div class="mt-4">{{ $products->links() }}</div>
            @endif
        </div>
    </div>
</div>
<script>
    const shopFilterForm = document.getElementById('shopFilterForm');

    document.querySelectorAll('#shopFilterForm input[name="category"]').forEach(function (radio) {
        radio.addEventListener('change', function () {
            shopFilterForm.requestSubmit();
        });
    });

    document.getElementById('max-price-filter').addEventListener('input', function () {
        document.getElementById('max-price-value').textContent = this.value;
    });
</script>
@endsection
