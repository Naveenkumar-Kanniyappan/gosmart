@extends('layouts.app')
@section('title', 'Wholesale Categories')
@section('content')
<section class="container py-5">
    @include('admin._nav')
    <div class="d-flex justify-content-between align-items-center mb-4"><h1 class="h3 fw-bold mb-0">Wholesale categories</h1><a class="btn btn-outline-primary" href="{{ route('admin.wholesale.products') }}">Wholesale products</a></div>
    <div class="card border-0 shadow-sm mb-4"><div class="card-body p-4"><form class="d-flex gap-2" method="POST" action="{{ route('admin.wholesale.categories.store') }}">@csrf<label class="visually-hidden" for="wholesale_category_name">New category</label><input class="form-control" id="wholesale_category_name" name="name" placeholder="Category name" maxlength="100" required><button class="btn btn-primary-custom" type="submit">Add category</button></form></div></div>
    <div class="card border-0 shadow-sm"><div class="table-responsive"><table class="table align-middle mb-0"><thead><tr><th>Name</th><th>Products</th><th></th></tr></thead><tbody>
        @forelse($categories as $category)
            <tr><td><form class="d-flex gap-2" method="POST" action="{{ route('admin.wholesale.categories.update', $category) }}">@csrf @method('PATCH')<input class="form-control" name="name" value="{{ $category->name }}" maxlength="100" required aria-label="Category name"><button class="btn btn-sm btn-primary" type="submit">Save</button></form></td><td>{{ $category->products_count }}</td><td><form method="POST" action="{{ route('admin.wholesale.categories.destroy', $category) }}" onsubmit="return confirm('Remove this category?')">@csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger" type="submit">Delete</button></form></td></tr>
        @empty
            <tr><td colspan="3" class="text-center text-muted py-4">No wholesale categories yet.</td></tr>
        @endforelse
    </tbody></table></div></div>
</section>
@endsection
