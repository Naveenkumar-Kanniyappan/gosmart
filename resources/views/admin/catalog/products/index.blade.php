@extends('layouts.app')
@section('title', 'Manage Products')
@section('content')
<section class="container py-5">
    @include('admin._nav')
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <div><h1 class="h3 fw-bold mb-1">Products</h1><p class="text-muted mb-0">Manage products, inventory, images, and variants.</p></div>
        <a class="btn btn-primary-custom" href="{{ route('admin.products.create') }}">Add product</a>
    </div>
    <form class="row g-2 mb-4" method="GET" action="{{ route('admin.products.index') }}">
        <div class="col-sm-8 col-md-5"><label class="visually-hidden" for="productSearch">Search products</label><input class="form-control" id="productSearch" name="q" value="{{ request('q') }}" placeholder="Search products"></div>
        <div class="col-auto"><button class="btn btn-outline-primary" type="submit">Search</button></div>
    </form>
    <div class="card border-0 shadow-sm"><div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead><tr><th>Product</th><th>Category</th><th>Brand</th><th>Price</th><th>Stock</th><th>Status</th><th></th></tr></thead>
            <tbody>
            @forelse($products as $product)
                <tr>
                    <td><div class="fw-semibold">{{ $product->name }}</div><small class="text-muted">{{ $product->slug }}</small></td>
                    <td>{{ $product->category?->name ?? '—' }}</td>
                    <td>{{ $product->brand?->name ?? '—' }}</td>
                    <td>{{ number_format($product->offer_price, 2) }}</td>
                    <td>{{ $product->qty }}</td>
                    <td><span class="badge {{ $product->status ? 'text-bg-success' : 'text-bg-secondary' }}">{{ $product->status ? 'Active' : 'Inactive' }}</span></td>
                    <td class="text-nowrap">
                        <a class="btn btn-sm btn-outline-primary" href="{{ route('admin.products.edit', $product) }}">Edit</a>
                        @if($product->status)
                            <form class="d-inline" method="POST" action="{{ route('admin.products.destroy', $product) }}" onsubmit="return confirm('Deactivate this product?')">@csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger" type="submit">Deactivate</button></form>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="7" class="text-center text-muted py-5">No products found.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div></div>
    <div class="mt-4">{{ $products->links() }}</div>
</section>
@endsection
