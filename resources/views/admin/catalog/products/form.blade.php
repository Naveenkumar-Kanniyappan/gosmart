@extends('layouts.app')
@section('title', $product->exists ? 'Edit Product' : 'Add Product')
@section('content')
<section class="container py-5">
    @include('admin._nav')
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="h3 fw-bold mb-0">{{ $product->exists ? 'Edit product' : 'Add product' }}</h1>
        <a class="btn btn-outline-secondary" href="{{ route('admin.products.index') }}">Back to products</a>
    </div>
    <form class="card border-0 shadow-sm" method="POST" enctype="multipart/form-data" action="{{ $product->exists ? route('admin.products.update', $product) : route('admin.products.store') }}">
        @csrf
        @if($product->exists) @method('PUT') @endif
        <div class="card-body p-4">
            <div class="row g-3">
                <div class="col-md-8"><label class="form-label" for="name">Product name</label><input class="form-control" id="name" name="name" value="{{ old('name', $product->name) }}" maxlength="255" required></div>
                <div class="col-md-4"><label class="form-label" for="qty">Stock quantity</label><input class="form-control" id="qty" name="qty" type="number" min="0" value="{{ old('qty', $product->qty ?? 0) }}" required></div>
                <div class="col-md-6"><label class="form-label" for="category_id">Category</label><select class="form-select" id="category_id" name="category_id"><option value="">No category</option>@foreach($categories as $category)<option value="{{ $category->id }}" @selected((string) old('category_id', $product->category_id) === (string) $category->id)>{{ $category->name }}</option>@endforeach</select></div>
                <div class="col-md-6"><label class="form-label" for="brand_id">Brand</label><select class="form-select" id="brand_id" name="brand_id"><option value="">No brand</option>@foreach($brands as $brand)<option value="{{ $brand->id }}" @selected((string) old('brand_id', $product->brand_id) === (string) $brand->id)>{{ $brand->name }}</option>@endforeach</select></div>
                <div class="col-md-4"><label class="form-label" for="original_price">Original price</label><input class="form-control" id="original_price" name="original_price" type="number" min="0" step="0.01" value="{{ old('original_price', $product->original_price ?? 0) }}" required></div>
                <div class="col-md-4"><label class="form-label" for="offer_price">Offer price</label><input class="form-control" id="offer_price" name="offer_price" type="number" min="0" step="0.01" value="{{ old('offer_price', $product->offer_price ?? 0) }}" required></div>
                <div class="col-md-2"><label class="form-label" for="unit_amount">Unit amount</label><input class="form-control" id="unit_amount" name="unit_amount" type="number" min="0.01" step="0.01" value="{{ old('unit_amount', $product->unit_amount ?? 1) }}" required></div>
                <div class="col-md-2"><label class="form-label" for="unit">Unit</label><input class="form-control" id="unit" name="unit" value="{{ old('unit', $product->unit ?? 'piece') }}" maxlength="20" required></div>
                <div class="col-12"><label class="form-label" for="description">Description</label><textarea class="form-control" id="description" name="description" rows="4">{{ old('description', $product->description) }}</textarea></div>
                <div class="col-md-6"><label class="form-label" for="image">Main image</label><input class="form-control" id="image" name="image" type="file" accept="image/*">@if($product->image)<small class="text-muted">Current image: {{ $product->image }}</small>@endif</div>
                <div class="col-md-6"><label class="form-label" for="images">Additional images</label><input class="form-control" id="images" name="images[]" type="file" accept="image/*" multiple></div>
                <div class="col-12">
                    <div class="d-flex justify-content-between align-items-center mb-2"><h2 class="h5 mb-0">Product variants</h2><button class="btn btn-sm btn-outline-primary" id="addVariant" type="button">Add variant</button></div>
                    <div id="variants">
                        @php($variantRows = $product->exists ? $product->variants->where('status', true)->values() : collect([null]))
                        @foreach($variantRows as $index => $variant)
                            <div class="row g-2 mb-2 variant-row">
                                @if(old("variants.$index.id", $variant?->id))<input type="hidden" name="variants[{{ $index }}][id]" value="{{ old("variants.$index.id", $variant?->id) }}">@endif
                                <div class="col-md-5"><label class="form-label">Variant label</label><input class="form-control" name="variants[{{ $index }}][label]" value="{{ old("variants.$index.label", $variant?->label) }}" maxlength="100"></div>
                                <div class="col-md-3"><label class="form-label">Price</label><input class="form-control" name="variants[{{ $index }}][price]" type="number" min="0" step="0.01" value="{{ old("variants.$index.price", $variant?->price) }}"></div>
                                <div class="col-md-3"><label class="form-label">Quantity</label><input class="form-control" name="variants[{{ $index }}][qty]" type="number" min="0" value="{{ old("variants.$index.qty", $variant?->qty) }}"></div>
                                <div class="col-md-1 d-flex align-items-end"><button class="btn btn-outline-danger remove-variant" type="button" aria-label="Remove variant">×</button></div>
                            </div>
                        @endforeach
                    </div>
                </div>
                <div class="col-12 form-check ms-2"><input class="form-check-input" id="status" name="status" type="checkbox" value="1" @checked(old('status', $product->exists ? $product->status : true))><label class="form-check-label" for="status">Product is active and visible in the storefront</label></div>
            </div>
            @if($product->exists && $product->images->isNotEmpty())
                <hr><h2 class="h5">Additional image gallery</h2>
                <div class="d-flex flex-wrap gap-3">
                    @foreach($product->images as $image)
                        <div class="border rounded p-2"><img src="{{ asset(str_starts_with($image->path, 'assets/') || str_starts_with($image->path, 'storage/') || str_starts_with($image->path, 'http') ? $image->path : 'storage/'.$image->path) }}" alt="" style="width:100px;height:80px;object-fit:cover"><button class="btn btn-sm btn-outline-danger mt-2 w-100" type="submit" form="removeImage{{ $image->id }}">Remove image</button></div>
                    @endforeach
                </div>
            @endif
        </div>
        <div class="card-footer bg-white p-4"><button class="btn btn-primary-custom" type="submit">Save product</button></div>
    </form>
    {{-- Kept outside the product form: nested forms are invalid HTML and would make "Save" send DELETE. --}}
    @if($product->exists)
        @foreach($product->images as $image)
            <form id="removeImage{{ $image->id }}" method="POST" action="{{ route('admin.products.images.destroy', [$product, $image]) }}" hidden>@csrf @method('DELETE')</form>
        @endforeach
    @endif
</section>
<script>
(() => {
    const container = document.getElementById('variants');
    let nextIndex = container.querySelectorAll('.variant-row').length;
    document.getElementById('addVariant').addEventListener('click', () => {
        const row = document.createElement('div');
        row.className = 'row g-2 mb-2 variant-row';
        row.innerHTML = `<div class="col-md-5"><label class="form-label">Variant label</label><input class="form-control" name="variants[${nextIndex}][label]" maxlength="100"></div><div class="col-md-3"><label class="form-label">Price</label><input class="form-control" name="variants[${nextIndex}][price]" type="number" min="0" step="0.01"></div><div class="col-md-3"><label class="form-label">Quantity</label><input class="form-control" name="variants[${nextIndex}][qty]" type="number" min="0"></div><div class="col-md-1 d-flex align-items-end"><button class="btn btn-outline-danger remove-variant" type="button" aria-label="Remove variant">×</button></div>`;
        container.appendChild(row);
        nextIndex++;
    });
    container.addEventListener('click', event => {
        if (event.target.closest('.remove-variant')) event.target.closest('.variant-row').remove();
    });
})();
</script>
@endsection
