@extends('layouts.app')
@section('title', 'Wholesale Sellers')
@section('inline-alerts', '')
@section('content')
{{-- Keeps typed values only in the modal whose save failed. --}}
@php($val = fn (string $modal, string $name, $default = null) => old('_modal') === $modal ? old($name, $default) : $default)
<section class="container py-5">
    @include('admin._nav')
    <div class="admin-page-header">
        <div><div class="admin-page-header__eyebrow">Wholesale</div><h1 class="admin-page-header__title">Sellers</h1></div>
        <button class="btn btn-primary-custom" type="button" data-bs-toggle="modal" data-bs-target="#create-seller"><i class="fas fa-plus" aria-hidden="true"></i> Add seller</button>
    </div>
    @include('admin._modal-forms')

    <form class="row g-2 mb-3" method="GET" action="{{ route('admin.sellers.index') }}">
        <div class="col-sm-8 col-md-5">
            <label class="visually-hidden" for="seller-search">Search sellers</label>
            <input class="form-control" id="seller-search" name="q" value="{{ request('q') }}" placeholder="Search name, store, email, username or phone">
        </div>
        <div class="col-auto"><button class="btn btn-outline-primary" type="submit">Search</button></div>
        @if(request('q'))
            <div class="col-auto"><a class="btn btn-outline-secondary" href="{{ route('admin.sellers.index') }}">Clear</a></div>
        @endif
    </form>

    <div class="admin-panel">
        <div class="table-responsive">
            <table class="table admin-table align-middle mb-0">
                <thead><tr><th>Seller</th><th>Store</th><th>Phone</th><th class="num">Products</th><th class="num">Orders</th><th>Status</th><th class="text-end">Manage</th></tr></thead>
                <tbody>
                    @forelse($sellers as $seller)
                        <tr>
                            <td>
                                <strong>{{ $seller->name }}</strong>
                                <div class="small text-muted">{{ $seller->email }}</div>
                                @if($seller->username)<div class="small text-muted">{{ '@'.$seller->username }}</div>@endif
                            </td>
                            <td>
                                {{ $seller->wholesaleProfile?->store_name ?? '—' }}
                                @if($seller->wholesaleProfile)<div class="small text-muted">{{ \Illuminate\Support\Str::limit($seller->wholesaleProfile->store_address, 60) }}</div>@endif
                            </td>
                            <td class="text-nowrap">{{ $seller->phone ?: '—' }}</td>
                            <td class="num">{{ $seller->wholesale_products_count }}</td>
                            <td class="num">{{ $seller->wholesale_orders_count }}</td>
                            <td><span class="admin-pill admin-pill--{{ $seller->is_active ? 'success' : 'danger' }}">{{ $seller->is_active ? 'Active' : 'Inactive' }}</span></td>
                            <td class="text-end">
                                <div class="d-inline-flex flex-wrap justify-content-end gap-2">
                                    <button class="btn btn-sm btn-outline-primary" type="button" data-bs-toggle="modal" data-bs-target="#edit-seller-{{ $seller->id }}"><i class="fas fa-pen" aria-hidden="true"></i> Edit</button>
                                    <form method="POST" action="{{ route('admin.sellers.destroy', $seller) }}" onsubmit="return confirm('Delete this seller? Sellers with order history cannot be deleted.');">
                                        @csrf @method('DELETE')
                                        <button class="btn btn-sm btn-outline-danger" type="submit"><i class="fas fa-trash" aria-hidden="true"></i> Delete</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="text-center text-muted py-5">No wholesale sellers found.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    <div class="mt-4">{{ $sellers->links() }}</div>

    @php($modal = 'create-seller')
    <div class="modal fade" id="{{ $modal }}" tabindex="-1" aria-labelledby="{{ $modal }}-title" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
            <form class="modal-content" method="POST" action="{{ route('admin.sellers.store') }}">
                @csrf
                <div class="modal-header">
                    <h2 class="modal-title h5 fw-bold" id="{{ $modal }}-title">Add seller</h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    @include('admin._modal-errors', ['modal' => $modal])
                    <div class="row g-3">
                        <div class="col-md-6"><label class="form-label" for="{{ $modal }}-name">Name</label><input class="form-control" id="{{ $modal }}-name" name="name" value="{{ $val($modal, 'name') }}" maxlength="100" required></div>
                        <div class="col-md-6"><label class="form-label" for="{{ $modal }}-username">Username</label><input class="form-control" id="{{ $modal }}-username" name="username" value="{{ $val($modal, 'username') }}" maxlength="100" required></div>
                        <div class="col-md-6"><label class="form-label" for="{{ $modal }}-email">Email</label><input class="form-control" id="{{ $modal }}-email" name="email" type="email" value="{{ $val($modal, 'email') }}" maxlength="255" required></div>
                        <div class="col-md-6"><label class="form-label" for="{{ $modal }}-phone">Phone</label><input class="form-control" id="{{ $modal }}-phone" name="phone" value="{{ $val($modal, 'phone') }}" maxlength="30"></div>
                        <div class="col-md-6"><label class="form-label" for="{{ $modal }}-store">Store name</label><input class="form-control" id="{{ $modal }}-store" name="store_name" value="{{ $val($modal, 'store_name') }}" maxlength="150" required></div>
                        <div class="col-md-6"><label class="form-label" for="{{ $modal }}-address">Business address</label><input class="form-control" id="{{ $modal }}-address" name="store_address" value="{{ $val($modal, 'store_address') }}" maxlength="3000" required></div>
                        <div class="col-md-6"><label class="form-label" for="{{ $modal }}-password">Password</label><input class="form-control" id="{{ $modal }}-password" name="password" type="password" minlength="8" autocomplete="new-password" required></div>
                        <div class="col-md-6"><label class="form-label" for="{{ $modal }}-password-confirmation">Confirm password</label><input class="form-control" id="{{ $modal }}-password-confirmation" name="password_confirmation" type="password" minlength="8" autocomplete="new-password" required></div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button class="btn btn-primary-custom" type="submit">Create seller</button>
                </div>
            </form>
        </div>
    </div>

    @foreach($sellers as $seller)
        @php($modal = 'edit-seller-'.$seller->id)
        <div class="modal fade" id="{{ $modal }}" tabindex="-1" aria-labelledby="{{ $modal }}-title" aria-hidden="true">
            <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
                <form class="modal-content" method="POST" action="{{ route('admin.sellers.update', $seller) }}">
                    @csrf @method('PUT')
                    <div class="modal-header">
                        <h2 class="modal-title h5 fw-bold" id="{{ $modal }}-title">Edit {{ $seller->name }}</h2>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        @include('admin._modal-errors', ['modal' => $modal])
                        <div class="row g-3">
                            <div class="col-md-6"><label class="form-label" for="{{ $modal }}-name">Name</label><input class="form-control" id="{{ $modal }}-name" name="name" value="{{ $val($modal, 'name', $seller->name) }}" maxlength="100" required></div>
                            <div class="col-md-6"><label class="form-label" for="{{ $modal }}-username">Username</label><input class="form-control" id="{{ $modal }}-username" name="username" value="{{ $val($modal, 'username', $seller->username) }}" maxlength="100" required></div>
                            <div class="col-md-6"><label class="form-label" for="{{ $modal }}-email">Email</label><input class="form-control" id="{{ $modal }}-email" name="email" type="email" value="{{ $val($modal, 'email', $seller->email) }}" maxlength="255" required></div>
                            <div class="col-md-6"><label class="form-label" for="{{ $modal }}-phone">Phone</label><input class="form-control" id="{{ $modal }}-phone" name="phone" value="{{ $val($modal, 'phone', $seller->phone) }}" maxlength="30"></div>
                            <div class="col-md-6"><label class="form-label" for="{{ $modal }}-store">Store name</label><input class="form-control" id="{{ $modal }}-store" name="store_name" value="{{ $val($modal, 'store_name', $seller->wholesaleProfile?->store_name) }}" maxlength="150" required></div>
                            <div class="col-md-6"><label class="form-label" for="{{ $modal }}-address">Business address</label><input class="form-control" id="{{ $modal }}-address" name="store_address" value="{{ $val($modal, 'store_address', $seller->wholesaleProfile?->store_address) }}" maxlength="3000" required></div>
                            <div class="col-md-6">
                                <label class="form-label" for="{{ $modal }}-active">Status</label>
                                @php($active = (string) $val($modal, 'is_active', $seller->is_active ? '1' : '0'))
                                <select class="form-select" id="{{ $modal }}-active" name="is_active" required>
                                    <option value="1" @selected($active === '1')>Active</option>
                                    <option value="0" @selected($active === '0')>Inactive</option>
                                </select>
                            </div>
                            <div class="col-md-6"></div>
                            <div class="col-md-6"><label class="form-label" for="{{ $modal }}-password">New password</label><input class="form-control" id="{{ $modal }}-password" name="password" type="password" minlength="8" autocomplete="new-password" placeholder="Leave blank to keep current"></div>
                            <div class="col-md-6"><label class="form-label" for="{{ $modal }}-password-confirmation">Confirm new password</label><input class="form-control" id="{{ $modal }}-password-confirmation" name="password_confirmation" type="password" minlength="8" autocomplete="new-password"></div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button class="btn btn-primary-custom" type="submit">Save changes</button>
                    </div>
                </form>
            </div>
        </div>
    @endforeach
</section>
@endsection
