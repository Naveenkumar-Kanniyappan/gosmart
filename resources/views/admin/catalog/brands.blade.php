@extends('layouts.app')
@section('title', 'Manage Brands')
@section('content')
<section class="container py-5">
    @include('admin._nav')
    <div class="d-flex justify-content-between align-items-center mb-4"><h1 class="h3 fw-bold mb-0">Brands</h1><a class="btn btn-outline-secondary" href="{{ route('admin.dashboard') }}">Admin dashboard</a></div>
    <div class="row g-4">
        <div class="col-lg-4"><div class="card border-0 shadow-sm"><div class="card-body p-4"><h2 class="h5 fw-bold">Add brand</h2><form method="POST" action="{{ route('admin.brands.store') }}">@csrf<div class="mb-3"><label class="form-label" for="brand_name">Name</label><input class="form-control" id="brand_name" name="name" required maxlength="100"></div><button class="btn btn-primary-custom" type="submit">Add brand</button></form></div></div></div>
        <div class="col-lg-8"><div class="card border-0 shadow-sm"><div class="table-responsive"><table class="table align-middle mb-0"><thead><tr><th>Brand</th><th>Products</th><th></th></tr></thead><tbody>
        @forelse($brands as $brand)
            <tr><td><form class="d-flex gap-2" method="POST" action="{{ route('admin.brands.update', $brand) }}">@csrf @method('PATCH')<input class="form-control" name="name" value="{{ $brand->name }}" required maxlength="100" aria-label="Brand name"><button class="btn btn-sm btn-primary" type="submit">Save</button></form></td><td>{{ $brand->products_count }}</td><td><form method="POST" action="{{ route('admin.brands.destroy', $brand) }}" onsubmit="return confirm('Remove this brand?')">@csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger" type="submit">Delete</button></form></td></tr>
        @empty
            <tr><td colspan="3" class="text-center text-muted py-4">No brands yet.</td></tr>
        @endforelse
        </tbody></table></div></div></div>
    </div>
</section>
@endsection
