@extends('layouts.app')
@section('title', 'Login Accounts')
@section('content')
<section class="container py-5">
    @include('admin._nav')
    <h1 class="h3 fw-bold mb-4">Admin and seller login accounts</h1>

    <div class="card border-0 shadow-sm mb-4">
        <div class="card-body p-4">
            <h2 class="h5 fw-bold">Create login account</h2>
            <p class="text-muted">Passwords are stored as hashes and are never shown after saving.</p>
            <form class="row g-3" method="POST" action="{{ route('admin.accounts.store') }}">
                @csrf
                <div class="col-md-4">
                    <label class="form-label" for="account_name">Name</label>
                    <input class="form-control" id="account_name" name="name" value="{{ old('name') }}" maxlength="100" required>
                </div>
                <div class="col-md-4">
                    <label class="form-label" for="account_username">Username</label>
                    <input class="form-control" id="account_username" name="username" value="{{ old('username') }}" maxlength="100">
                </div>
                <div class="col-md-4">
                    <label class="form-label" for="account_email">Email</label>
                    <input class="form-control" id="account_email" name="email" type="email" value="{{ old('email') }}" maxlength="255" required>
                </div>
                <div class="col-md-4">
                    <label class="form-label" for="account_phone">Phone</label>
                    <input class="form-control" id="account_phone" name="phone" value="{{ old('phone') }}" maxlength="30">
                </div>
                <div class="col-md-4">
                    <label class="form-label" for="account_role">Account type</label>
                    <select class="form-select" id="account_role" name="role" required>
                        <option value="admin" @selected(old('role') === 'admin')>Admin</option>
                        <option value="wholesale_seller" @selected(old('role') === 'wholesale_seller')>Wholesale seller</option>
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label" for="account_password">Initial password</label>
                    <input class="form-control" id="account_password" name="password" type="password" minlength="8" autocomplete="new-password" required>
                </div>
                <div class="col-md-4">
                    <label class="form-label" for="account_password_confirmation">Confirm password</label>
                    <input class="form-control" id="account_password_confirmation" name="password_confirmation" type="password" minlength="8" autocomplete="new-password" required>
                </div>
                <div class="col-12">
                    <button class="btn btn-primary-custom" type="submit">Create account</button>
                </div>
            </form>
        </div>
    </div>

    <form class="row g-2 mb-3" method="GET" action="{{ route('admin.accounts.index') }}">
        <div class="col-sm-8 col-md-5">
            <label class="visually-hidden" for="account-search">Search accounts</label>
            <input class="form-control" id="account-search" name="q" value="{{ request('q') }}" placeholder="Search name, username or email">
        </div>
        <div class="col-auto"><button class="btn btn-outline-primary" type="submit">Search</button></div>
        @if(request('q'))
            <div class="col-auto"><a class="btn btn-outline-secondary" href="{{ route('admin.accounts.index') }}">Clear</a></div>
        @endif
    </form>

    <div class="card border-0 shadow-sm">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr><th>Account</th><th>Type</th><th>Status</th><th>Created</th><th>Manage</th></tr>
                </thead>
                <tbody>
                    @forelse($accounts as $account)
                        <tr>
                            <td>
                                <strong>{{ $account->name }}</strong>
                                <div class="small text-muted">{{ $account->email }}</div>
                                @if($account->username)<div class="small text-muted">{{ $account->username }}</div>@endif
                            </td>
                            <td>{{ $account->role === 'admin' ? 'Admin' : 'Wholesale seller' }}</td>
                            <td>{{ $account->is_active ? 'Active' : 'Inactive' }}</td>
                            <td>{{ $account->created_at->format('d M Y') }}</td>
                            <td>
                                <details>
                                    <summary class="text-primary fw-semibold">Edit account</summary>
                                    <form class="row g-2 mt-2" method="POST" action="{{ route('admin.accounts.update', $account) }}">
                                        @csrf
                                        @method('PATCH')
                                        <div class="col-12">
                                            <label class="form-label" for="account-name-{{ $account->id }}">Name</label>
                                            <input class="form-control" id="account-name-{{ $account->id }}" name="name" value="{{ $account->name }}" maxlength="100" required>
                                        </div>
                                        <div class="col-12">
                                            <label class="form-label" for="account-username-{{ $account->id }}">Username</label>
                                            <input class="form-control" id="account-username-{{ $account->id }}" name="username" value="{{ $account->username }}" maxlength="100">
                                        </div>
                                        <div class="col-12">
                                            <label class="form-label" for="account-email-{{ $account->id }}">Email</label>
                                            <input class="form-control" id="account-email-{{ $account->id }}" name="email" type="email" value="{{ $account->email }}" maxlength="255" required>
                                        </div>
                                        <div class="col-12">
                                            <label class="form-label" for="account-phone-{{ $account->id }}">Phone</label>
                                            <input class="form-control" id="account-phone-{{ $account->id }}" name="phone" value="{{ $account->phone }}" maxlength="30">
                                        </div>
                                        <div class="col-12">
                                            <label class="form-label" for="account-active-{{ $account->id }}">Status</label>
                                            <select class="form-select" id="account-active-{{ $account->id }}" name="is_active" required>
                                                <option value="1" @selected($account->is_active)>Active</option>
                                                <option value="0" @selected(! $account->is_active)>Inactive</option>
                                            </select>
                                        </div>
                                        <div class="col-12">
                                            <label class="form-label" for="account-password-{{ $account->id }}">New password</label>
                                            <input class="form-control" id="account-password-{{ $account->id }}" name="password" type="password" minlength="8" autocomplete="new-password" placeholder="Leave blank to keep current password">
                                        </div>
                                        <div class="col-12">
                                            <label class="form-label" for="account-password-confirmation-{{ $account->id }}">Confirm new password</label>
                                            <input class="form-control" id="account-password-confirmation-{{ $account->id }}" name="password_confirmation" type="password" minlength="8" autocomplete="new-password">
                                        </div>
                                        <div class="col-12"><button class="btn btn-sm btn-primary-custom" type="submit">Save changes</button></div>
                                    </form>
                                    @if($account->id !== auth()->id())
                                        <form class="mt-2" method="POST" action="{{ route('admin.accounts.destroy', $account) }}" onsubmit="return confirm('Delete this login account? Accounts with order history cannot be deleted.');">
                                            @csrf
                                            @method('DELETE')
                                            <button class="btn btn-sm btn-outline-danger" type="submit">Delete account</button>
                                        </form>
                                    @endif
                                </details>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="py-5 text-center text-muted">No admin or seller accounts found.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    <div class="mt-4">{{ $accounts->links() }}</div>
</section>
@endsection
