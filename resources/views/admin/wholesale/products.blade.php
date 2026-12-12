@extends('layouts.app')
@section('title', 'Wholesale Products')
@section('content')
<section class="container py-5">
    @include('admin._nav')
    <div class="d-flex justify-content-between align-items-center mb-4"><h1 class="h3 fw-bold mb-0">Wholesale products</h1><div class="d-flex gap-2"><a class="btn btn-outline-primary" href="{{ route('admin.wholesale.categories') }}">Categories</a><a class="btn btn-primary-custom" href="{{ route('admin.wholesale.products.create') }}">Add wholesale product</a></div></div>
    <div class="card border-0 shadow-sm"><div class="table-responsive"><table class="table table-hover align-middle mb-0"><thead><tr><th>Product</th><th>Category</th><th>Price</th><th>Minimum</th><th>Stock</th><th>Assigned sellers</th><th>Status</th><th></th></tr></thead><tbody>
        @forelse($products as $product)
            <tr><td>{{ $product->name }}<div class="small text-muted">SKU {{ $product->sku }}</div></td><td>{{ $product->category?->name ?? '—' }}</td><td>${{ number_format($product->wholesale_price, 2) }}</td><td>{{ $product->minimum_order_quantity }}</td><td>{{ $product->stock }}</td><td>{{ $product->sellers->pluck('name')->join(', ') ?: '—' }}</td><td>{{ $product->status ? 'Active' : 'Inactive' }}</td><td class="text-nowrap"><a class="btn btn-sm btn-outline-primary" href="{{ route('admin.wholesale.products.edit', $product) }}">Edit</a>@if($product->status)<form class="d-inline" method="POST" action="{{ route('admin.wholesale.products.destroy', $product) }}" onsubmit="return confirm('Deactivate this wholesale product?')">@csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger" type="submit">Deactivate</button></form>@endif</td></tr>
        @empty
            <tr><td colspan="8" class="text-center text-muted py-5">No wholesale products created.</td></tr>
        @endforelse
    </tbody></table></div></div>
    <div class="mt-4">{{ $products->links() }}</div>
</section>
@endsection
