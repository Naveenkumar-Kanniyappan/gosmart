@extends('layouts.app')
@section('title', 'Wholesale Buyers')
@section('inline-alerts', '')
@section('content')
{{-- Keeps typed values only in the modal whose save failed. --}}
@php($val = fn (string $modal, string $name, $default = null) => old('_modal') === $modal ? old($name, $default) : $default)
@php($statusPill = ['approved' => 'success', 'rejected' => 'danger', 'pending' => 'warning'])
<section class="container py-5">
    @include('admin._nav')
    <div class="admin-page-header">
        <div><div class="admin-page-header__eyebrow">Wholesale</div><h1 class="admin-page-header__title">Buyers</h1></div>
        <button class="btn btn-primary-custom" type="button" data-bs-toggle="modal" data-bs-target="#create-buyer"><i class="fas fa-plus" aria-hidden="true"></i> Add buyer</button>
    </div>
    @include('admin._modal-forms')

    <ul class="nav nav-pills mb-3">
        @foreach(['pending' => 'Pending', 'approved' => 'Approved', 'rejected' => 'Rejected', '' => 'All'] as $key => $label)
            @php($isCurrent = ($status ?? '') === $key)
            <li class="nav-item">
                <a class="nav-link {{ $isCurrent ? 'active' : '' }}" href="{{ route('admin.wholesale.buyers', array_filter(['status' => $key, 'q' => request('q')])) }}" @if($isCurrent) aria-current="page" @endif>
                    {{ $label }} <span class="badge rounded-pill {{ $isCurrent ? 'bg-light text-dark' : 'bg-secondary' }}">{{ $key === '' ? $counts->sum() : ($counts[$key] ?? 0) }}</span>
                </a>
            </li>
        @endforeach
    </ul>

    <form class="row g-2 mb-3" method="GET" action="{{ route('admin.wholesale.buyers') }}">
        @if($status)<input type="hidden" name="status" value="{{ $status }}">@endif
        <div class="col-sm-8 col-md-5">
            <label class="visually-hidden" for="buyer-search">Search buyers</label>
            <input class="form-control" id="buyer-search" name="q" value="{{ request('q') }}" placeholder="Search business, name, email or phone">
        </div>
        <div class="col-auto"><button class="btn btn-outline-primary" type="submit">Search</button></div>
        @if(request('q'))
            <div class="col-auto"><a class="btn btn-outline-secondary" href="{{ route('admin.wholesale.buyers', array_filter(['status' => $status])) }}">Clear</a></div>
        @endif
    </form>

    <div class="admin-panel">
        <div class="table-responsive">
            <table class="table admin-table align-middle mb-0">
                <thead><tr><th>Business</th><th>Buyer</th><th>Contact</th><th>Joined</th><th>Access</th><th>Review</th><th class="text-end">Manage</th></tr></thead>
                <tbody>
                    @forelse($applications as $buyer)
                        <tr>
                            <td class="fw-semibold">{{ $buyer->wholesale_business_name ?: '—' }}</td>
                            <td>
                                {{ $buyer->name }}
                                @unless($buyer->is_active)<div><span class="admin-pill admin-pill--danger">Account inactive</span></div>@endunless
                            </td>
                            <td><a href="mailto:{{ $buyer->email }}">{{ $buyer->email }}</a><div class="small text-muted">{{ $buyer->phone ?: '—' }}</div></td>
                            <td class="text-nowrap">{{ $buyer->created_at->format('d M Y') }}</td>
                            <td><span class="admin-pill admin-pill--{{ $statusPill[$buyer->wholesale_buyer_status] ?? 'info' }}">{{ ucfirst($buyer->wholesale_buyer_status) }}</span></td>
                            <td>
                                <form class="d-flex flex-wrap gap-2" method="POST" action="{{ route('admin.wholesale.buyers.update', $buyer) }}">
                                    @csrf @method('PATCH')
                                    <button class="btn btn-sm btn-outline-success" type="submit" name="status" value="approved" @disabled($buyer->wholesale_buyer_status === 'approved')>Approve</button>
                                    <button class="btn btn-sm btn-outline-danger" type="submit" name="status" value="rejected" @disabled($buyer->wholesale_buyer_status === 'rejected')>Reject</button>
                                </form>
                            </td>
                            <td class="text-end">
                                <div class="d-inline-flex flex-wrap justify-content-end gap-2">
                                    <button class="btn btn-sm btn-outline-primary" type="button" data-bs-toggle="modal" data-bs-target="#edit-buyer-{{ $buyer->id }}"><i class="fas fa-pen" aria-hidden="true"></i> Edit</button>
                                    <form method="POST" action="{{ route('admin.wholesale.buyers.destroy', $buyer) }}" onsubmit="return confirm('Delete this buyer? Buyers with order history cannot be deleted.');">
                                        @csrf @method('DELETE')
                                        <button class="btn btn-sm btn-outline-danger" type="submit"><i class="fas fa-trash" aria-hidden="true"></i> Delete</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="text-center text-muted py-5">No wholesale buyers found.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    <div class="mt-4">{{ $applications->links() }}</div>

    @php($modal = 'create-buyer')
    <div class="modal fade" id="{{ $modal }}" tabindex="-1" aria-labelledby="{{ $modal }}-title" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
            <form class="modal-content" method="POST" action="{{ route('admin.wholesale.buyers.store') }}">
                @csrf
                <div class="modal-header">
                    <h2 class="modal-title h5 fw-bold" id="{{ $modal }}-title">Add buyer</h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    @include('admin._modal-errors', ['modal' => $modal])
                    <p class="text-muted small">Buyers added here are approved straight away and sign in with an OTP sent to their phone.</p>
                    <div class="row g-3">
                        <div class="col-md-6"><label class="form-label" for="{{ $modal }}-name">Name</label><input class="form-control" id="{{ $modal }}-name" name="name" value="{{ $val($modal, 'name') }}" maxlength="100" required></div>
                        <div class="col-md-6"><label class="form-label" for="{{ $modal }}-business">Business name</label><input class="form-control" id="{{ $modal }}-business" name="wholesale_business_name" value="{{ $val($modal, 'wholesale_business_name') }}" maxlength="150" required></div>
                        <div class="col-md-6"><label class="form-label" for="{{ $modal }}-email">Email</label><input class="form-control" id="{{ $modal }}-email" name="email" type="email" value="{{ $val($modal, 'email') }}" maxlength="255" required></div>
                        <div class="col-md-6"><label class="form-label" for="{{ $modal }}-phone">Mobile number</label><input class="form-control" id="{{ $modal }}-phone" name="phone" value="{{ $val($modal, 'phone') }}" maxlength="20" placeholder="+6581234567" required></div>
                        <div class="col-md-6"><label class="form-label" for="{{ $modal }}-password">Password</label><input class="form-control" id="{{ $modal }}-password" name="password" type="password" minlength="8" autocomplete="new-password" required></div>
                        <div class="col-md-6"><label class="form-label" for="{{ $modal }}-password-confirmation">Confirm password</label><input class="form-control" id="{{ $modal }}-password-confirmation" name="password_confirmation" type="password" minlength="8" autocomplete="new-password" required></div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button class="btn btn-primary-custom" type="submit">Create buyer</button>
                </div>
            </form>
        </div>
    </div>

    @foreach($applications as $buyer)
        @php($modal = 'edit-buyer-'.$buyer->id)
        <div class="modal fade" id="{{ $modal }}" tabindex="-1" aria-labelledby="{{ $modal }}-title" aria-hidden="true">
            <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
                <form class="modal-content" method="POST" action="{{ route('admin.wholesale.buyers.details', $buyer) }}">
                    @csrf @method('PUT')
                    <div class="modal-header">
                        <h2 class="modal-title h5 fw-bold" id="{{ $modal }}-title">Edit {{ $buyer->name }}</h2>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        @include('admin._modal-errors', ['modal' => $modal])
                        <div class="row g-3">
                            <div class="col-md-6"><label class="form-label" for="{{ $modal }}-name">Name</label><input class="form-control" id="{{ $modal }}-name" name="name" value="{{ $val($modal, 'name', $buyer->name) }}" maxlength="100" required></div>
                            <div class="col-md-6"><label class="form-label" for="{{ $modal }}-business">Business name</label><input class="form-control" id="{{ $modal }}-business" name="wholesale_business_name" value="{{ $val($modal, 'wholesale_business_name', $buyer->wholesale_business_name) }}" maxlength="150" required></div>
                            <div class="col-md-6"><label class="form-label" for="{{ $modal }}-email">Email</label><input class="form-control" id="{{ $modal }}-email" name="email" type="email" value="{{ $val($modal, 'email', $buyer->email) }}" maxlength="255" required></div>
                            <div class="col-md-6"><label class="form-label" for="{{ $modal }}-phone">Mobile number</label><input class="form-control" id="{{ $modal }}-phone" name="phone" value="{{ $val($modal, 'phone', $buyer->phone) }}" maxlength="20" placeholder="+6581234567" required></div>
                            <div class="col-md-6">
                                <label class="form-label" for="{{ $modal }}-status">Wholesale access</label>
                                @php($access = $val($modal, 'wholesale_buyer_status', $buyer->wholesale_buyer_status))
                                <select class="form-select" id="{{ $modal }}-status" name="wholesale_buyer_status" required>
                                    @foreach(['pending' => 'Pending', 'approved' => 'Approved', 'rejected' => 'Rejected'] as $key => $label)
                                        <option value="{{ $key }}" @selected($access === $key)>{{ $label }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label" for="{{ $modal }}-active">Account</label>
                                @php($active = (string) $val($modal, 'is_active', $buyer->is_active ? '1' : '0'))
                                <select class="form-select" id="{{ $modal }}-active" name="is_active" required>
                                    <option value="1" @selected($active === '1')>Active</option>
                                    <option value="0" @selected($active === '0')>Inactive</option>
                                </select>
                            </div>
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
