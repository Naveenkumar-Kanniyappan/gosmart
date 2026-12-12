@extends('layouts.app')
@section('title', $product->name . ' | ' . config('app.name', 'Gosgmart'))
@section('content')
@php
    $gallery = collect([$product->image])
        ->merge($product->images->pluck('path'))
        ->filter()
        ->unique()
        ->values();
    $galleryUrls = $gallery->map(fn ($path) => asset(
        str_starts_with($path, 'assets/') || str_starts_with($path, 'storage/') || str_starts_with($path, 'http')
            ? $path
            : 'storage/'.$path
    ));
    $placeholder = asset('assets/assets/products/placeholder.svg');
    $mainImage = $galleryUrls->first() ?: $placeholder;
    $selectedVariant = $product->activeVariants->first(fn ($variant) => $variant->qty > 0);
    $hasVariants = $product->activeVariants->isNotEmpty();
    $inStock = $hasVariants ? $selectedVariant !== null : $product->qty > 0;
    $displayPrice = $selectedVariant ? $selectedVariant->price : $product->offer_price;
@endphp
<div class="container py-5">
    <div class="row">
        <div class="col-md-6 mb-4">
            <div class="card border-0 shadow-sm rounded-3 overflow-hidden">
                <img src="{{ $mainImage }}" class="img-fluid" id="mainImage" alt="{{ $product->name }}" style="width: 100%; height: 460px; object-fit: contain; background: #f8f9fa;" onerror="this.onerror=null;this.src='{{ $placeholder }}'">
            </div>
            @if($gallery->count() > 1)
                <div class="d-flex flex-wrap gap-2 mt-3" id="product-thumbnails" aria-label="Product images">
                    @foreach($galleryUrls as $index => $galleryImage)
                        <button type="button" class="p-0 border rounded overflow-hidden thumbnail-button {{ $loop->first ? 'border-primary' : 'border-secondary' }}" data-image="{{ $galleryImage }}" aria-label="Show product image {{ $loop->iteration }}" aria-pressed="{{ $loop->first ? 'true' : 'false' }}" style="width: 84px; height: 84px; background: #fff;">
                            <img src="{{ $galleryImage }}" class="w-100 h-100" alt="{{ $product->name }} image {{ $loop->iteration }}" style="object-fit: cover;" loading="lazy" onerror="this.onerror=null;this.src='{{ $placeholder }}'">
                        </button>
                    @endforeach
                </div>
            @endif
        </div>

        <div class="col-md-6">
            <div class="ps-md-4">
                <nav aria-label="breadcrumb">
                    <ol class="breadcrumb">
                        <li class="breadcrumb-item"><a href="{{ route('home') }}" class="text-decoration-none text-muted">Home</a></li>
                        <li class="breadcrumb-item"><a href="{{ route('shop') }}" class="text-decoration-none text-muted">Shop</a></li>
                        @if($product->category)
                            <li class="breadcrumb-item"><a href="{{ route('shop', ['category' => $product->category->slug]) }}" class="text-decoration-none text-muted">{{ $product->category->name }}</a></li>
                        @endif
                        <li class="breadcrumb-item active" aria-current="page">{{ $product->name }}</li>
                    </ol>
                </nav>

                <h1 class="h2 fw-bold mb-3">{{ $product->name }} <small class="text-muted fs-5">{{ rtrim(rtrim(number_format((float) $product->unit_amount, 2), '0'), '.') }} {{ $product->unit }}</small></h1>
                <div class="d-flex align-items-center mb-3">
                    <div class="rating text-secondary me-2" aria-label="4.5 out of 5 stars">
                        <i class="fas fa-star" aria-hidden="true"></i><i class="fas fa-star" aria-hidden="true"></i><i class="fas fa-star" aria-hidden="true"></i><i class="fas fa-star" aria-hidden="true"></i><i class="fas fa-star-half-alt" aria-hidden="true"></i>
                    </div>
                    <span class="text-muted">(120 Reviews)</span>
                </div>

                <div class="d-flex justify-content-between align-items-center mb-4">
                    <div>
                        <span class="fs-2 fw-bold text-primary" id="product-price">${{ number_format($displayPrice, 2) }}</span>
                        @if($product->original_price > $product->offer_price)
                            <span class="fs-5 text-muted text-decoration-line-through ms-2">${{ number_format($product->original_price, 2) }}</span>
                        @endif
                    </div>
                    @auth
                        @php($inWishlist = auth()->user()->hasInWishlist($product->id))
                        <form method="POST" action="{{ route('wishlist.toggle', $product) }}">
                            @csrf
                            <input type="hidden" name="action" value="{{ $inWishlist ? 'remove' : 'add' }}">
                            <button type="submit" class="wishlist-toggle {{ $inWishlist ? 'is-active' : '' }}" aria-pressed="{{ $inWishlist ? 'true' : 'false' }}" aria-label="{{ $inWishlist ? 'Remove from' : 'Add to' }} wishlist" title="{{ $inWishlist ? 'Remove from' : 'Add to' }} wishlist"><i class="{{ $inWishlist ? 'fas' : 'far' }} fa-heart" aria-hidden="true"></i></button>
                        </form>
                    @else
                        <a href="{{ route('login') }}" class="wishlist-toggle" aria-label="Sign in to save this product to your wishlist" title="Sign in to save to wishlist"><i class="far fa-heart" aria-hidden="true"></i></a>
                    @endauth
                </div>

                @if($product->description)
                    <p class="text-muted mb-4">{{ $product->description }}</p>
                @endif
                <hr>

                @if($inStock)
                    @auth
                        <form method="POST" action="{{ route('cart.add') }}" class="mb-4">
                            @csrf
                            <input type="hidden" name="product_id" value="{{ $product->id }}">
                            @if($hasVariants)
                                <div class="mb-3">
                                    <label class="fw-bold mb-2" for="product-variant">Choose an option:</label>
                                    <select class="form-select" id="product-variant" name="variant_id" required>
                                        @foreach($product->activeVariants as $variant)
                                            <option value="{{ $variant->id }}" data-price="{{ $variant->price }}" data-qty="{{ $variant->qty }}" @selected($selectedVariant && $selectedVariant->id === $variant->id) @disabled($variant->qty < 1)>
                                                {{ $variant->label }} — ${{ number_format($variant->price, 2) }}{{ $variant->qty < 1 ? ' (Out of stock)' : '' }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                            @endif
                            <div class="row align-items-center mb-4">
                                <div class="col-auto">
                                    <label class="fw-bold mb-2" for="qty-input">Quantity:</label>
                                    <div class="input-group" style="width: 150px;">
                                        <button class="btn btn-outline-secondary" type="button" id="btn-minus" aria-label="Decrease quantity">−</button>
                                        <input type="number" class="form-control text-center" value="1" min="1" max="50" name="qty" id="qty-input" required>
                                        <button class="btn btn-outline-secondary" type="button" id="btn-plus" aria-label="Increase quantity">+</button>
                                    </div>
                                </div>
                            </div>
                            <button type="submit" class="btn btn-primary-custom w-100 py-3 fw-bold fs-5">
                                <i class="fas fa-shopping-cart me-2" aria-hidden="true"></i> Add to Cart
                            </button>
                        </form>
                    @else
                        <a href="{{ route('login') }}" class="btn btn-primary-custom w-100 py-3 fw-bold fs-5 mb-4">Login to add to cart</a>
                    @endauth
                    <p class="text-success fw-semibold"><i class="fas fa-check-circle me-1" aria-hidden="true"></i> Available now</p>
                @else
                    <p class="text-danger fw-semibold"><i class="fas fa-times-circle me-1" aria-hidden="true"></i> Out of Stock</p>
                @endif
            </div>
        </div>
    </div>

    <div class="row mt-5">
        <div class="col-12">
            <ul class="nav nav-tabs" id="productTabs" role="tablist">
                <li class="nav-item" role="presentation">
                    <button class="nav-link active fw-bold text-dark" id="desc-tab" data-bs-toggle="tab" data-bs-target="#desc" type="button" role="tab" aria-controls="desc" aria-selected="true">Description</button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link fw-bold text-dark" id="specs-tab" data-bs-toggle="tab" data-bs-target="#specs" type="button" role="tab" aria-controls="specs" aria-selected="false">Specifications</button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link fw-bold text-dark" id="reviews-tab" data-bs-toggle="tab" data-bs-target="#reviews" type="button" role="tab" aria-controls="reviews" aria-selected="false">Reviews</button>
                </li>
            </ul>
            <div class="tab-content p-4 bg-white border border-top-0 rounded-bottom" id="productTabsContent">
                <div class="tab-pane fade show active" id="desc" role="tabpanel" aria-labelledby="desc-tab">
                    <p>{{ $product->description ?: 'Product details will be updated soon.' }}</p>
                </div>
                <div class="tab-pane fade" id="specs" role="tabpanel" aria-labelledby="specs-tab">
                    <p class="mb-1"><strong>Unit:</strong> {{ rtrim(rtrim(number_format((float) $product->unit_amount, 2), '0'), '.') }} {{ $product->unit }}</p>
                    @if($product->category)<p class="mb-0"><strong>Category:</strong> {{ $product->category->name }}</p>@endif
                </div>
                <div class="tab-pane fade" id="reviews" role="tabpanel" aria-labelledby="reviews-tab">
                    <p>Customer reviews will appear here.</p>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
@push('scripts')
<script>
    document.querySelectorAll('.thumbnail-button').forEach((button) => {
        button.addEventListener('click', () => {
            document.getElementById('mainImage').src = button.dataset.image;
            document.querySelectorAll('.thumbnail-button').forEach((thumbnail) => {
                thumbnail.classList.remove('border-primary');
                thumbnail.classList.add('border-secondary');
                thumbnail.setAttribute('aria-pressed', 'false');
            });
            button.classList.remove('border-secondary');
            button.classList.add('border-primary');
            button.setAttribute('aria-pressed', 'true');
        });
    });

    const quantityInput = document.getElementById('qty-input');
    if (quantityInput) {
        document.getElementById('btn-plus').addEventListener('click', () => {
            quantityInput.value = Math.min(parseInt(quantityInput.max, 10), parseInt(quantityInput.value || '1', 10) + 1);
        });
        document.getElementById('btn-minus').addEventListener('click', () => {
            quantityInput.value = Math.max(1, parseInt(quantityInput.value || '1', 10) - 1);
        });
    }

    const variantSelect = document.getElementById('product-variant');
    if (variantSelect) {
        variantSelect.addEventListener('change', () => {
            const option = variantSelect.selectedOptions[0];
            const stock = parseInt(option.dataset.qty, 10);
            document.getElementById('product-price').textContent = '$' + parseFloat(option.dataset.price).toFixed(2);
            quantityInput.max = Math.min(50, stock);
            if (parseInt(quantityInput.value, 10) > stock) quantityInput.value = Math.max(1, Math.min(50, stock));
        });
    }
</script>
@endpush
