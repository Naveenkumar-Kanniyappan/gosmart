@extends('layouts.app')
@section('title', 'My wishlist')
@push('styles')
<link rel="stylesheet" href="{{ asset('assets/css/wishlist.css') }}">
@endpush
@section('content')
<section class="wishlist-page">
    <div class="container">
        <header class="wishlist-header">
            <div>
                <h1 class="wishlist-title">My wishlist</h1>
                @if($items->isNotEmpty())
                    <p class="wishlist-subtitle">{{ $items->count() }} saved {{ Str::plural('item', $items->count()) }}</p>
                @endif
            </div>
            <a class="wishlist-link" href="{{ route('shop') }}">Continue shopping <i class="fas fa-arrow-right" aria-hidden="true"></i></a>
        </header>

        @if($items->isEmpty())
            <div class="wishlist-empty">
                <span class="wishlist-empty__icon" aria-hidden="true"><i class="far fa-heart"></i></span>
                <h2 class="wishlist-empty__title">Your wishlist is empty</h2>
                <p class="wishlist-empty__text">Tap the heart on any product to save it for later.</p>
                <a class="btn btn-primary-custom wishlist-empty__cta" href="{{ route('shop') }}">Browse products</a>
            </div>
        @else
            <div class="row">
                @foreach($items as $item)
                    <div class="col-xl-3 col-lg-4 col-sm-6 mb-4">
                        @include('shop.partials.product-card', ['product' => $item->product, 'cardType' => 'wishlist'])
                    </div>
                @endforeach
            </div>
        @endif
    </div>
</section>
@endsection
