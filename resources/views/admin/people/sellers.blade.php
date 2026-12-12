@extends('layouts.app')
@section('title', 'Manage Wholesale Sellers')
@section('content')
<section class="container py-5">
    @include('admin._nav')
    <h1 class="h3 fw-bold mb-4">Wholesale sellers</h1>
    <div class="card border-0 shadow-sm mb-4"><div class="card-body p-4"><h2 class="h5 fw-bold">Create seller account</h2><form class="row g-3" method="POST" action="{{ route('admin.sellers.store') }}">@csrf
        <div class="col-md-4"><label class="form-label" for="seller_name">Name</label><input class="form-control" id="seller_name" name="name" required maxlength="100"></div>
        <div class="col-md-4"><label class="form-label" for="seller_username">Username</label><input class="form-control" id="seller_username" name="username" required maxlength="100"></div>
        <div class="col-md-4"><label class="form-label" for="seller_email">Email</label><input class="form-control" id="seller_email" name="email" type="email" required maxlength="255"></div>
        <div class="col-md-4"><label class="form-label" for="seller_phone">Phone</label><input class="form-control" id="seller_phone" name="phone" maxlength="30"></div>
        <div class="col-md-6"><label class="form-label" for="seller_store_name">Business / store name</label><input class="form-control" id="seller_store_name" name="store_name" required maxlength="150"></div>
        <div class="col-md-6"><label class="form-label" for="seller_store_address">Business address</label><input class="form-control" id="seller_store_address" name="store_address" required maxlength="3000"></div>
        <div class="col-md-4"><label class="form-label" for="seller_password">Initial password</label><input class="form-control" id="seller_password" name="password" type="password" minlength="8" required></div>
        <div class="col-md-4"><label class="form-label" for="seller_password_confirmation">Confirm password</label><input class="form-control" id="seller_password_confirmation" name="password_confirmation" type="password" minlength="8" required></div>
        <div class="col-12"><button class="btn btn-primary-custom" type="submit">Create seller</button></div>
    </form></div></div>
    <div class="card border-0 shadow-sm"><div class="table-responsive"><table class="table table-hover align-middle mb-0"><thead><tr><th>Seller</th><th>Username</th><th>Phone</th><th>Joined</th><th>Account</th><th></th></tr></thead><tbody>
        @forelse($sellers as $seller)
            <tr><td>{{ $seller->name }}<div class="small text-muted">{{ $seller->email }}</div></td><td>{{ $seller->username }}</td><td>{{ $seller->phone ?: '—' }}</td><td>{{ $seller->created_at->format('d M Y') }}</td><td>{{ $seller->is_active ? 'Active' : 'Inactive' }}</td><td><form method="POST" action="{{ route('admin.people.status', $seller) }}">@csrf @method('PATCH')<input type="hidden" name="is_active" value="{{ $seller->is_active ? 0 : 1 }}"><button class="btn btn-sm {{ $seller->is_active ? 'btn-outline-danger' : 'btn-outline-success' }}" type="submit">{{ $seller->is_active ? 'Disable' : 'Enable' }}</button></form></td></tr>
        @empty
            <tr><td colspan="6" class="text-center text-muted py-5">No wholesale sellers registered.</td></tr>
        @endforelse
    </tbody></table></div></div>
    <div class="mt-4">{{ $sellers->links() }}</div>
</section>
@endsection
