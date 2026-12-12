@extends('layouts.app')
@section('title', 'Manage Banners')
@section('content')
<section class="container py-5">
    @include('admin._nav')
    <h1 class="h3 fw-bold mb-4">Storefront banners</h1>
    <div class="card border-0 shadow-sm mb-4"><div class="card-body p-4"><h2 class="h5 fw-bold">Add banner</h2><form class="row g-3" method="POST" enctype="multipart/form-data" action="{{ route('admin.banners.store') }}">@csrf
        <div class="col-md-3"><label class="form-label" for="banner_title">Title</label><input class="form-control" id="banner_title" name="title" maxlength="255"></div>
        <div class="col-md-3"><label class="form-label" for="banner_image">Image</label><input class="form-control" id="banner_image" name="image" type="file" accept="image/*" required></div>
        <div class="col-md-3"><label class="form-label" for="banner_link">Link (optional)</label><input class="form-control" id="banner_link" name="link" type="url" maxlength="2048"></div>
        <div class="col-md-1"><label class="form-label" for="banner_sort">Order</label><input class="form-control" id="banner_sort" name="sort_order" type="number" min="0" value="0" required></div>
        <div class="col-md-2 form-check pt-4"><input class="form-check-input" id="banner_status" name="status" type="checkbox" value="1" checked><label class="form-check-label" for="banner_status">Active</label></div>
        <div class="col-12"><button class="btn btn-primary-custom" type="submit">Add banner</button></div>
    </form></div></div>
    <div class="row g-3">
        @forelse($banners as $banner)
            <div class="col-lg-6"><div class="card border-0 shadow-sm h-100"><div class="card-body p-3"><form class="row g-3" method="POST" enctype="multipart/form-data" action="{{ route('admin.banners.update', $banner) }}">@csrf @method('PATCH')
                <div class="col-sm-4"><img class="img-fluid rounded" src="{{ asset(str_starts_with($banner->image, 'assets/') || str_starts_with($banner->image, 'storage/') || str_starts_with($banner->image, 'http') ? $banner->image : 'storage/'.$banner->image) }}" alt="{{ $banner->title }}" style="max-height:120px;object-fit:cover"></div>
                <div class="col-sm-8"><label class="form-label" for="banner_title_{{ $banner->id }}">Title</label><input class="form-control mb-2" id="banner_title_{{ $banner->id }}" name="title" value="{{ $banner->title }}" maxlength="255"><label class="form-label" for="banner_image_{{ $banner->id }}">Replace image</label><input class="form-control mb-2" id="banner_image_{{ $banner->id }}" name="image" type="file" accept="image/*"></div>
                <div class="col-md-7"><label class="form-label" for="banner_link_{{ $banner->id }}">Link</label><input class="form-control" id="banner_link_{{ $banner->id }}" name="link" type="url" value="{{ $banner->link }}" maxlength="2048"></div>
                <div class="col-md-2"><label class="form-label" for="banner_order_{{ $banner->id }}">Order</label><input class="form-control" id="banner_order_{{ $banner->id }}" name="sort_order" type="number" min="0" value="{{ $banner->sort_order }}" required></div>
                <div class="col-md-3 form-check pt-4"><input class="form-check-input" id="banner_active_{{ $banner->id }}" name="status" type="checkbox" value="1" @checked($banner->status)><label class="form-check-label" for="banner_active_{{ $banner->id }}">Active</label></div>
                <div class="col-12 d-flex gap-2"><button class="btn btn-sm btn-primary" type="submit">Save banner</button></form><form method="POST" action="{{ route('admin.banners.destroy', $banner) }}" onsubmit="return confirm('Delete this banner?')">@csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger" type="submit">Delete</button></form></div>
            </div></div></div>
        @empty
            <div class="col-12"><p class="text-muted">No banners configured.</p></div>
        @endforelse
    </div>
</section>
@endsection
