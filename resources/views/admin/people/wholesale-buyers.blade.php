@extends('layouts.app')
@section('title', 'Wholesale Buyer Approvals')
@section('content')
<section class="container py-5">
    @include('admin._nav')
    <div class="admin-page-header">
        <div><div class="admin-page-header__eyebrow">Wholesale access</div><h1 class="admin-page-header__title">Wholesale buyer approvals</h1></div>
    </div>
    @if(session('status'))<div class="alert alert-success" role="status">{{ session('status') }}</div>@endif
    @if($errors->any())<div class="alert alert-danger" role="alert">{{ $errors->first() }}</div>@endif

    <form class="row g-2 mb-3" method="GET" action="{{ route('admin.wholesale.buyers') }}">
        <div class="col-sm-6 col-md-4">
            <label class="visually-hidden" for="buyer-status">Application status</label>
            <select class="form-select" id="buyer-status" name="status">
                <option value="">All applications</option>
                @foreach(['pending' => 'Pending', 'approved' => 'Approved', 'rejected' => 'Rejected'] as $key => $label)
                    <option value="{{ $key }}" @selected(request('status') === $key)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-auto"><button class="btn btn-outline-primary" type="submit">Filter</button></div>
    </form>

    <div class="admin-panel">
        <div class="table-responsive">
            <table class="table admin-table">
                <thead><tr><th>Business</th><th>Buyer</th><th>Contact</th><th>Applied</th><th>Status</th><th>Review</th></tr></thead>
                <tbody>
                    @forelse($applications as $buyer)
                        <tr>
                            <td class="fw-semibold">{{ $buyer->wholesale_business_name }}</td>
                            <td>{{ $buyer->name }}</td>
                            <td><a href="mailto:{{ $buyer->email }}">{{ $buyer->email }}</a><div class="small text-muted">{{ $buyer->phone ?: '—' }}</div></td>
                            <td>{{ $buyer->created_at->format('d M Y') }}</td>
                            <td><span class="admin-pill admin-pill--{{ $buyer->wholesale_buyer_status === 'approved' ? 'success' : ($buyer->wholesale_buyer_status === 'rejected' ? 'danger' : 'warning') }}">{{ ucfirst($buyer->wholesale_buyer_status) }}</span></td>
                            <td>
                                <form class="d-flex flex-wrap gap-2" method="POST" action="{{ route('admin.wholesale.buyers.update', $buyer) }}">
                                    @csrf @method('PATCH')
                                    <button class="btn btn-sm btn-primary-custom" type="submit" name="status" value="approved" @disabled($buyer->wholesale_buyer_status === 'approved')>Approve</button>
                                    <button class="btn btn-sm btn-outline-danger" type="submit" name="status" value="rejected" @disabled($buyer->wholesale_buyer_status === 'rejected')>Reject</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-center text-muted py-5">No wholesale buyer applications found.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    <div class="mt-4">{{ $applications->links() }}</div>
</section>
@endsection
