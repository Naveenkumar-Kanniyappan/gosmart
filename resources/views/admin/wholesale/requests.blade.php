@extends('layouts.app')
@section('title', 'Wholesale Requests')
@section('content')
<section class="container py-5">
    @include('admin._nav')
    <h1 class="h3 fw-bold mb-4">Wholesale quote requests</h1>
    <div class="row g-3">
        @forelse($requests as $inquiry)
            <div class="col-12"><article class="card border-0 shadow-sm"><div class="card-body p-4">
                <div class="d-flex flex-wrap justify-content-between gap-2 mb-3"><div><h2 class="h5 fw-bold mb-1">{{ $inquiry->business_name }}</h2><div class="text-muted">{{ $inquiry->contact_name }} · {{ $inquiry->email }} · {{ $inquiry->phone }}</div></div><span class="badge text-bg-secondary align-self-start">{{ ucfirst($inquiry->status) }}</span></div>
                <div class="row g-3"><div class="col-md-4"><strong>Products</strong><p>{{ $inquiry->products }}</p></div><div class="col-md-2"><strong>Quantity</strong><p>{{ $inquiry->estimated_quantity }}</p></div><div class="col-md-3"><strong>Delivery location</strong><p>{{ $inquiry->delivery_location }}</p></div><div class="col-md-3"><strong>Additional details</strong><p>{{ $inquiry->notes ?: '—' }}</p></div></div>
                <form class="row g-2 align-items-end" method="POST" action="{{ route('admin.wholesale.requests.update', $inquiry) }}">@csrf @method('PATCH')
                    <div class="col-md-3"><label class="form-label" for="status_{{ $inquiry->id }}">Review status</label><select class="form-select" id="status_{{ $inquiry->id }}" name="status">@foreach(['pending','approved','rejected'] as $status)<option value="{{ $status }}" @selected($inquiry->status === $status)>{{ ucfirst($status) }}</option>@endforeach</select></div>
                    <div class="col-md-7"><label class="form-label" for="notes_{{ $inquiry->id }}">Internal notes</label><input class="form-control" id="notes_{{ $inquiry->id }}" name="admin_notes" value="{{ $inquiry->admin_notes }}" maxlength="2000"></div>
                    <div class="col-md-2"><button class="btn btn-primary-custom w-100" type="submit">Save review</button></div>
                </form>
            </div></article></div>
        @empty
            <div class="col-12"><div class="alert alert-info">No wholesale requests have been received.</div></div>
        @endforelse
    </div>
    <div class="mt-4">{{ $requests->links() }}</div>
</section>
@endsection
