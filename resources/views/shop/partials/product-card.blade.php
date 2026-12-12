@php
    $image = $product->image ?: $product->images->first()?->path;
    $imageUrl = $image
        ? asset(str_starts_with($image, 'assets/') || str_starts_with($image, 'storage/') || str_starts_with($image, 'http') ? $image : 'storage/'.$image)
        : asset('assets/assets/products/placeholder.svg');
    $cardType = $cardType ?? 'standard';
    $hasDiscount = $product->original_price > $product->offer_price;
    $unitAmount = rtrim(rtrim(number_format((float) $product->unit_amount, 2), '0'), '.');
    $rating = $cardType === 'deal' ? '5.0' : ($cardType === 'recommended' ? '4.0' : '4.5');
    $fullStars = (int) floor((float) $rating);
    $hasHalfStar = (float) $rating - $fullStars >= 0.5;
@endphp
<article class="product-card">
    @if($cardType === 'featured')
        <span class="discount-badge">HOT</span>
    @elseif($cardType === 'deal')
        <span class="discount-badge bg-danger">DEAL</span>
    @elseif($cardType === 'recommended')
        <span class="discount-badge bg-warning text-dark">NEW</span>
    @elseif($hasDiscount)
        <span class="discount-badge bg-danger">DEAL</span>
    @endif

    @auth
        <form method="POST" action="{{ route('wishlist.toggle', $product) }}" class="m-0">
            @csrf
            <button type="submit" class="wishlist-icon" aria-label="Toggle {{ $product->name }} in wishlist">
                <i class="{{ $cardType === 'wishlist' ? 'fas' : 'far' }} fa-heart" aria-hidden="true"></i>
            </button>
        </form>
    @else
        <a class="wishlist-icon" href="{{ route('login') }}" aria-label="Sign in to save {{ $product->name }} to wishlist">
            <i class="far fa-heart" aria-hidden="true"></i>
        </a>
    @endauth

    <a href="{{ route('product.show', $product) }}" aria-label="View {{ $product->name }}">
        <img src="{{ $imageUrl }}" alt="{{ $product->name }}" loading="lazy" onerror="this.onerror=null;this.src='{{ asset('assets/assets/products/placeholder.svg') }}'">
    </a>
    <div class="card-body">
        <span class="category-name">{{ $product->category?->name }}</span>
        <a href="{{ route('product.show', $product) }}" class="text-decoration-none">
            <h5 class="product-title">
                {{ $product->name }}
                @if($cardType === 'featured')
                    <small class="text-muted">{{ $unitAmount }} {{ $product->unit }}</small>
                @endif
            </h5>
        </a>
        <div class="rating" aria-label="{{ $rating }} out of 5 stars">
            @for($star = 1; $star <= $fullStars; $star++)
                <i class="fas fa-star" aria-hidden="true"></i>
            @endfor
            @if($hasHalfStar)<i class="fas fa-star-half-alt" aria-hidden="true"></i>@endif
            @for($star = $fullStars + ($hasHalfStar ? 1 : 0); $star < 5; $star++)
                <i class="far fa-star" aria-hidden="true"></i>
            @endfor
            <span class="text-muted ms-1" style="font-size: 11px;">({{ $rating }})</span>
        </div>
        <div class="d-flex align-items-center mb-2">
            <span class="price">${{ number_format($product->offer_price, 2) }}</span>
            @if($hasDiscount)
                <span class="original-price">${{ number_format($product->original_price, 2) }}</span>
            @endif
        </div>
        <a href="{{ route('product.show', $product) }}" class="btn btn-add-cart">
            <i class="fas fa-shopping-bag me-2" aria-hidden="true"></i> Buy Now
        </a>
    </div>
</article>
