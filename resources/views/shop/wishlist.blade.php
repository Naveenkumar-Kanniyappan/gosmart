@extends('layouts.app')
@section('title', 'My Wishlist')
@section('content')
<section class="container py-5">
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 pb-3 border-bottom">
        <h1 class="h3 fw-bold m-0">My Wishlist</h1>
        <a href="{{ route('shop') }}" class="btn btn-outline-primary">Continue shopping</a>
    </div>

    @if($items->isEmpty())
        <div class="text-center py-5">
            <i class="far fa-heart fa-3x text-muted mb-3" aria-hidden="true"></i>
            <p class="text-muted">Your wishlist is empty.</p>
            <a href="{{ route('shop') }}" class="btn btn-primary-custom">Browse products</a>
        </div>
    @else
        <div class="row">
            @foreach($items as $item)
                <div class="col-lg-3 col-md-4 col-sm-6 mb-4">
                    @include('shop.partials.product-card', ['product' => $item->product, 'cardType' => 'wishlist'])
                </div>
            @endforeach
        </div>
    @endif
</section>
@endsection
