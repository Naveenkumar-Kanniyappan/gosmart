@extends('layouts.app')
@section('title', $product->exists ? 'Edit Wholesale Product' : 'Add Wholesale Product')
@section('content')
<section class="container py-5">
    @include('admin._nav')
    <div class="d-flex justify-content-between align-items-center mb-4"><h1 class="h3 fw-bold mb-0">{{ $product->exists ? 'Edit wholesale product' : 'Add wholesale product' }}</h1><a class="btn btn-outline-secondary" href="{{ route('admin.wholesale.products') }}">Back to products</a></div>
    <form class="card border-0 shadow-sm" method="POST" enctype="multipart/form-data" action="{{ $product->exists ? route('admin.wholesale.products.update', $product) : route('admin.wholesale.products.store') }}">@csrf @if($product->exists) @method('PUT') @endif
        <div class="card-body p-4"><div class="row g-3">
            <div class="col-md-6"><label class="form-label" for="name">Name</label><input class="form-control" id="name" name="name" value="{{ old('name', $product->name) }}" maxlength="255" required></div>
            <div class="col-md-3"><label class="form-label" for="sku">SKU</label><input class="form-control" id="sku" name="sku" value="{{ old('sku', $product->sku) }}" maxlength="100" required></div>
            <div class="col-md-3"><label class="form-label" for="category_id">Category</label><select class="form-select" id="category_id" name="category_id"><option value="">None</option>@foreach($categories as $category)<option value="{{ $category->id }}" @selected((string) old('category_id', $product->category_id) === (string) $category->id)>{{ $category->name }}</option>@endforeach</select></div>
            <div class="col-md-3"><label class="form-label" for="wholesale_price">Base price</label><input class="form-control" id="wholesale_price" name="wholesale_price" type="number" step="0.01" min="0" value="{{ old('wholesale_price', $product->wholesale_price ?? 0) }}" required></div>
            <div class="col-md-3"><label class="form-label" for="minimum_order_quantity">Minimum order</label><input class="form-control" id="minimum_order_quantity" name="minimum_order_quantity" type="number" min="1" value="{{ old('minimum_order_quantity', $product->minimum_order_quantity ?? 1) }}" required></div>
            <div class="col-md-3"><label class="form-label" for="stock">Stock</label><input class="form-control" id="stock" name="stock" type="number" min="0" value="{{ old('stock', $product->stock ?? 0) }}" required></div>
            <div class="col-md-3"><label class="form-label" for="image">Primary image</label><input class="form-control" id="image" name="image" type="file" accept="image/*"></div>
            <div class="col-12"><label class="form-label" for="description">Description</label><textarea class="form-control" id="description" name="description" rows="3">{{ old('description', $product->description) }}</textarea></div>
            <div class="col-12"><label class="form-label" for="images">Additional images</label><input class="form-control" id="images" name="images[]" type="file" accept="image/*" multiple></div>
            <div class="col-12"><label class="form-label">Assign to sellers</label><div class="row">@foreach($sellers as $seller)<div class="col-md-4"><div class="form-check"><input class="form-check-input" id="seller_{{ $seller->id }}" name="seller_ids[]" type="checkbox" value="{{ $seller->id }}" @checked(collect(old('seller_ids', $product->exists ? $product->sellers->modelKeys() : []))->contains($seller->id))><label class="form-check-label" for="seller_{{ $seller->id }}">{{ $seller->name }}</label></div></div>@endforeach</div></div>
            <div class="col-12"><div class="d-flex justify-content-between align-items-center mb-2"><h2 class="h5 mb-0">Volume pricing</h2><button class="btn btn-sm btn-outline-primary" id="addTier" type="button">Add price tier</button></div><div id="tiers">
                @php($tierRows = $product->exists ? $product->pricingTiers : collect([null]))
                @foreach($tierRows as $index => $tier)<div class="row g-2 mb-2 tier-row"><div class="col-md-4"><label class="form-label">Minimum quantity</label><input class="form-control" name="tiers[{{ $index }}][min_quantity]" type="number" min="1" value="{{ old("tiers.$index.min_quantity", $tier?->min_quantity) }}"></div><div class="col-md-4"><label class="form-label">Maximum quantity (optional)</label><input class="form-control" name="tiers[{{ $index }}][max_quantity]" type="number" min="1" value="{{ old("tiers.$index.max_quantity", $tier?->max_quantity) }}"></div><div class="col-md-3"><label class="form-label">Unit price</label><input class="form-control" name="tiers[{{ $index }}][unit_price]" type="number" min="0" step="0.01" value="{{ old("tiers.$index.unit_price", $tier?->unit_price) }}"></div><div class="col-md-1 d-flex align-items-end"><button class="btn btn-outline-danger remove-tier" type="button" aria-label="Remove tier">×</button></div></div>@endforeach
            </div></div>
            <div class="col-12 form-check ms-2"><input class="form-check-input" id="status" name="status" type="checkbox" value="1" @checked(old('status', $product->exists ? $product->status : true))><label class="form-check-label" for="status">Active in wholesale catalogue</label></div>
        </div></div>
        <div class="card-footer bg-white p-4"><button class="btn btn-primary-custom" type="submit">Save product</button></div>
    </form>
</section>
<script>
(() => {
    const container = document.getElementById('tiers');
    let nextIndex = container.querySelectorAll('.tier-row').length;
    document.getElementById('addTier').addEventListener('click', () => {
        const row = document.createElement('div');
        row.className = 'row g-2 mb-2 tier-row';
        row.innerHTML = `<div class="col-md-4"><label class="form-label">Minimum quantity</label><input class="form-control" name="tiers[${nextIndex}][min_quantity]" type="number" min="1"></div><div class="col-md-4"><label class="form-label">Maximum quantity (optional)</label><input class="form-control" name="tiers[${nextIndex}][max_quantity]" type="number" min="1"></div><div class="col-md-3"><label class="form-label">Unit price</label><input class="form-control" name="tiers[${nextIndex}][unit_price]" type="number" min="0" step="0.01"></div><div class="col-md-1 d-flex align-items-end"><button class="btn btn-outline-danger remove-tier" type="button" aria-label="Remove tier">×</button></div>`;
        container.appendChild(row);
        nextIndex++;
    });
    container.addEventListener('click', event => {
        if (event.target.closest('.remove-tier')) event.target.closest('.tier-row').remove();
    });
})();
</script>
@endsection
