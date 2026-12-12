@extends('layouts.app')
@section('title', 'Manage Categories')
@section('content')
<section class="container py-5">
    @include('admin._nav')
    <div class="d-flex justify-content-between align-items-center mb-4"><h1 class="h3 fw-bold mb-0">Categories</h1><a class="btn btn-outline-secondary" href="{{ route('admin.dashboard') }}">Admin dashboard</a></div>
    <div class="row g-4">
        <div class="col-lg-4"><div class="card border-0 shadow-sm"><div class="card-body p-4"><h2 class="h5 fw-bold">Add category</h2><form method="POST" enctype="multipart/form-data" action="{{ route('admin.categories.store') }}">@csrf<div class="mb-3"><label class="form-label" for="new_category_name">Name</label><input class="form-control" id="new_category_name" name="name" required maxlength="100"></div><div class="mb-3"><label class="form-label" for="new_category_image">Image</label><input class="form-control" id="new_category_image" name="image" type="file" accept="image/*"></div><div class="form-check mb-3"><input class="form-check-input" id="new_category_status" name="status" type="checkbox" value="1" checked><label class="form-check-label" for="new_category_status">Active</label></div><button class="btn btn-primary-custom" type="submit">Add category</button></form></div></div></div>
        <div class="col-lg-8"><div class="card border-0 shadow-sm"><div class="table-responsive"><table class="table align-middle mb-0"><thead><tr><th>Name</th><th>Products</th><th>Update</th></tr></thead><tbody>
        @forelse($categories as $category)
            <tr><td colspan="3"><form class="row g-2 align-items-center" method="POST" enctype="multipart/form-data" action="{{ route('admin.categories.update', $category) }}">@csrf @method('PATCH')<div class="col-md-4"><input class="form-control" name="name" value="{{ $category->name }}" required maxlength="100" aria-label="Category name"></div><div class="col-md-2">{{ $category->products_count }} products</div><div class="col-md-2"><input class="form-control form-control-sm" name="image" type="file" accept="image/*" aria-label="Category image"></div><div class="col-md-2 form-check"><input class="form-check-input" id="category_status_{{ $category->id }}" name="status" type="checkbox" value="1" @checked($category->status)><label class="form-check-label" for="category_status_{{ $category->id }}">Active</label></div><div class="col-md-2 d-flex gap-1"><button class="btn btn-sm btn-primary" type="submit">Save</button></form><form method="POST" action="{{ route('admin.categories.destroy', $category) }}" onsubmit="return confirm('Remove this category?')">@csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger" type="submit">Delete</button></form></div></td></tr>
        @empty
            <tr><td colspan="3" class="text-center text-muted py-4">No categories yet.</td></tr>
        @endforelse
        </tbody></table></div></div></div>
    </div>
</section>
@endsection
