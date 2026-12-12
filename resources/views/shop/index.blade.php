@extends('layouts.app')
@section('title', 'Shop | ' . config('app.name', 'Gosgmart'))
@push('styles')
<style>
    .shop-category-row { display: flex; flex-wrap: wrap; justify-content: center; gap: 12px 10px; margin: 0 auto; }
    .shop-category-item { flex: 0 0 calc(100% / 5); max-width: calc(100% / 5); min-width: 90px; text-align: center; }
    .shop-category-link { display: inline-flex; flex-direction: column; align-items: center; text-decoration: none; }
    .shop-category-circle { width: 76px; height: 76px; overflow: hidden; border: 1px solid #f0f0f0; border-radius: 50%; background: #f5f5f5; box-shadow: 0 4px 12px rgba(0, 0, 0, .06); }
    .shop-category-circle img { display: block; width: 100%; height: 100%; object-fit: cover; }
    .shop-category-name { margin: 8px 0 0; color: #1d1d1d; font-family: Georgia, 'Times New Roman', serif; font-size: .85rem; font-weight: 700; line-height: 1.3; }
    .product-filter-panel { min-height: 430px; padding: 18px 18px 12px; border: 1px solid #e5e7eb; border-radius: 14px; background: #f8f8f8; box-shadow: 0 4px 18px rgba(17, 24, 39, .06); font-family: 'Segoe UI', Arial, sans-serif; }
    .product-filter-header { display: flex; align-items: center; justify-content: space-between; padding-bottom: 16px; margin-bottom: 18px; border-bottom: 1px solid #dfe3e8; }
    .product-filter-title { display: flex; align-items: center; gap: 10px; color: #1c3f6e; font-size: 1.05rem; font-weight: 700; }
    .filter-icon { display: inline-flex; width: 22px; height: 22px; align-items: center; justify-content: center; color: #0d4d77; }
    .filter-icon svg { width: 22px; height: 22px; stroke: currentColor; }
    .product-filter-reset { color: #1a5bb8; font-size: .85rem; font-weight: 600; text-decoration: none; }
    .product-filter-section { padding-bottom: 18px; margin-bottom: 18px; border-bottom: 1px solid #dfe3e8; }
    .product-filter-section:last-child { padding-bottom: 0; margin-bottom: 0; border-bottom: 0; }
    .product-filter-label { margin-bottom: 12px; color: #374151; font-size: .82rem; font-weight: 700; letter-spacing: .04em; }
    .product-filter-option { display: flex; align-items: center; gap: 9px; margin-bottom: 10px; color: #4b5563; font-size: .9rem; }
    .product-filter-option input { accent-color: var(--primary-color); }
    .product-filter-price-row { display: flex; justify-content: space-between; align-items: center; }
    .product-filter-price-value { color: #1c3f6e; font-weight: 700; }
    .product-filter-range { width: 100%; accent-color: var(--primary-color); }
    .shop-product-grid .product-card { margin-bottom: 24px; }
    @media (max-width: 991.98px) { .shop-filter-sidebar { display: none; } }
    @media (max-width: 575.98px) {
        .shop-category-item { flex-basis: calc(100% / 3); max-width: calc(100% / 3); }
        .shop-category-circle { width: 68px; height: 68px; }
    }
</style>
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
    document.getElementById('max-price-filter').addEventListener('input', function () {
        document.getElementById('max-price-value').textContent = this.value;
    });
</script>
@endsection
