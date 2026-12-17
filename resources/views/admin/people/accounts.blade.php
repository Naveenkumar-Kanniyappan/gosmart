@extends('layouts.app')
@section('title', 'Admin Accounts')
@section('inline-alerts', '')
@section('content')
{{-- Keeps typed values only in the modal whose save failed. --}}
@php($val = fn (string $modal, string $name, $default = null) => old('_modal') === $modal ? old($name, $default) : $default)
<section class="container py-5">
    @include('admin._nav')
    <div class="admin-page-header">
        <div><div class="admin-page-header__eyebrow">Store management</div><h1 class="admin-page-header__title">Admin accounts</h1></div>
        <button class="btn btn-primary-custom" type="button" data-bs-toggle="modal" data-bs-target="#create-admin"><i class="fas fa-plus" aria-hidden="true"></i> Add admin</button>
    </div>
    @include('admin._modal-forms')
    <p class="text-muted">Sellers and buyers are managed under Wholesale → Sellers and Wholesale → Buyers. Passwords are stored as hashes and are never shown after saving.</p>

    <form class="row g-2 mb-3" method="GET" action="{{ route('admin.accounts.index') }}">
        <div class="col-sm-8 col-md-5">
            <label class="visually-hidden" for="account-search">Search admin accounts</label>
            <input class="form-control" id="account-search" name="q" value="{{ request('q') }}" placeholder="Search name, username or email">
        </div>
        <div class="col-auto"><button class="btn btn-outline-primary" type="submit">Search</button></div>
        @if(request('q'))
            <div class="col-auto"><a class="btn btn-outline-secondary" href="{{ route('admin.accounts.index') }}">Clear</a></div>
        @endif
    </form>

    <div class="admin-panel">
        <div class="table-responsive">
            <table class="table admin-table align-middle mb-0">
                <thead><tr><th>Account</th><th>Phone</th><th>Status</th><th>Created</th><th class="text-end">Manage</th></tr></thead>
                <tbody>
                    @forelse($accounts as $account)
                        <tr>
                            <td>
                                <strong>{{ $account->name }}</strong> @if($account->id === auth()->id())<span class="small text-muted">(you)</span>@endif
                                <div class="small text-muted">{{ $account->email }}</div>
                                @if($account->username)<div class="small text-muted">{{ '@'.$account->username }}</div>@endif
                            </td>
                            <td class="text-nowrap">{{ $account->phone ?: '—' }}</td>
                            <td><span class="admin-pill admin-pill--{{ $account->is_active ? 'success' : 'danger' }}">{{ $account->is_active ? 'Active' : 'Inactive' }}</span></td>
                            <td class="text-nowrap">{{ $account->created_at->format('d M Y') }}</td>
                            <td class="text-end">
                                <div class="d-inline-flex flex-wrap justify-content-end gap-2">
                                    <button class="btn btn-sm btn-outline-primary" type="button" data-bs-toggle="modal" data-bs-target="#edit-admin-{{ $account->id }}"><i class="fas fa-pen" aria-hidden="true"></i> Edit</button>
                                    @if($account->id !== auth()->id())
                                        <form method="POST" action="{{ route('admin.accounts.destroy', $account) }}" onsubmit="return confirm('Delete this admin account? Accounts with order history cannot be deleted.');">
                                            @csrf @method('DELETE')
                                            <button class="btn btn-sm btn-outline-danger" type="submit"><i class="fas fa-trash" aria-hidden="true"></i> Delete</button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="py-5 text-center text-muted">No admin accounts found.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    <div class="mt-4">{{ $accounts->links() }}</div>

    @php($modal = 'create-admin')
    <div class="modal fade" id="{{ $modal }}" tabindex="-1" aria-labelledby="{{ $modal }}-title" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
            <form class="modal-content" method="POST" action="{{ route('admin.accounts.store') }}">
                @csrf
                <div class="modal-header">
                    <h2 class="modal-title h5 fw-bold" id="{{ $modal }}-title">Add admin</h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    @include('admin._modal-errors', ['modal' => $modal])
                    <div class="row g-3">
                        <div class="col-md-6"><label class="form-label" for="{{ $modal }}-name">Name</label><input class="form-control" id="{{ $modal }}-name" name="name" value="{{ $val($modal, 'name') }}" maxlength="100" required></div>
                        <div class="col-md-6"><label class="form-label" for="{{ $modal }}-username">Username</label><input class="form-control" id="{{ $modal }}-username" name="username" value="{{ $val($modal, 'username') }}" maxlength="100"></div>
                        <div class="col-md-6"><label class="form-label" for="{{ $modal }}-email">Email</label><input class="form-control" id="{{ $modal }}-email" name="email" type="email" value="{{ $val($modal, 'email') }}" maxlength="255" required></div>
                        <div class="col-md-6"><label class="form-label" for="{{ $modal }}-phone">Phone</label><input class="form-control" id="{{ $modal }}-phone" name="phone" value="{{ $val($modal, 'phone') }}" maxlength="30"></div>
                        <div class="col-md-6"><label class="form-label" for="{{ $modal }}-password">Password</label><input class="form-control" id="{{ $modal }}-password" name="password" type="password" minlength="8" autocomplete="new-password" required></div>
                        <div class="col-md-6"><label class="form-label" for="{{ $modal }}-password-confirmation">Confirm password</label><input class="form-control" id="{{ $modal }}-password-confirmation" name="password_confirmation" type="password" minlength="8" autocomplete="new-password" required></div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button class="btn btn-primary-custom" type="submit">Create admin</button>
                </div>
            </form>
        </div>
    </div>

    @foreach($accounts as $account)
        @php($modal = 'edit-admin-'.$account->id)
        <div class="modal fade" id="{{ $modal }}" tabindex="-1" aria-labelledby="{{ $modal }}-title" aria-hidden="true">
            <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
                <form class="modal-content" method="POST" action="{{ route('admin.accounts.update', $account) }}">
                    @csrf @method('PATCH')
                    <div class="modal-header">
                        <h2 class="modal-title h5 fw-bold" id="{{ $modal }}-title">Edit {{ $account->name }}</h2>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        @include('admin._modal-errors', ['modal' => $modal])
                        <div class="row g-3">
                            <div class="col-md-6"><label class="form-label" for="{{ $modal }}-name">Name</label><input class="form-control" id="{{ $modal }}-name" name="name" value="{{ $val($modal, 'name', $account->name) }}" maxlength="100" required></div>
                            <div class="col-md-6"><label class="form-label" for="{{ $modal }}-username">Username</label><input class="form-control" id="{{ $modal }}-username" name="username" value="{{ $val($modal, 'username', $account->username) }}" maxlength="100"></div>
                            <div class="col-md-6"><label class="form-label" for="{{ $modal }}-email">Email</label><input class="form-control" id="{{ $modal }}-email" name="email" type="email" value="{{ $val($modal, 'email', $account->email) }}" maxlength="255" required></div>
                            <div class="col-md-6"><label class="form-label" for="{{ $modal }}-phone">Phone</label><input class="form-control" id="{{ $modal }}-phone" name="phone" value="{{ $val($modal, 'phone', $account->phone) }}" maxlength="30"></div>
                            <div class="col-md-6">
                                <label class="form-label" for="{{ $modal }}-active">Status</label>
                                @php($active = (string) $val($modal, 'is_active', $account->is_active ? '1' : '0'))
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
