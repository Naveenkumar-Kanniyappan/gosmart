@extends('layouts.app')
@section('title', 'Manage Customers')
@section('content')
<section class="container py-5">
    @include('admin._nav')
    <h1 class="h3 fw-bold mb-4">Customers</h1>
    <form class="row g-2 mb-4" method="GET" action="{{ route('admin.customers.index') }}"><div class="col-sm-8 col-md-5"><label class="visually-hidden" for="customerSearch">Search customers</label><input class="form-control" id="customerSearch" name="q" value="{{ request('q') }}" placeholder="Name, email, or phone"></div><div class="col-auto"><button class="btn btn-outline-primary" type="submit">Search</button></div></form>
    <div class="card border-0 shadow-sm"><div class="table-responsive"><table class="table table-hover align-middle mb-0"><thead><tr><th>Customer</th><th>Phone</th><th>Joined</th><th>Orders</th><th>Account</th><th></th></tr></thead><tbody>
        @forelse($customers as $customer)
            <tr><td>{{ $customer->name }}<div class="small text-muted">{{ $customer->email }}</div></td><td>{{ $customer->phone ?: '—' }}</td><td>{{ $customer->created_at->format('d M Y') }}</td><td>{{ $customer->orders()->count() }}</td><td>{{ $customer->is_active ? 'Active' : 'Inactive' }}</td><td class="text-nowrap"><a class="btn btn-sm btn-outline-primary" href="{{ route('admin.customers.show', $customer) }}">View</a><form class="d-inline" method="POST" action="{{ route('admin.people.status', $customer) }}">@csrf @method('PATCH')<input type="hidden" name="is_active" value="{{ $customer->is_active ? 0 : 1 }}"><button class="btn btn-sm {{ $customer->is_active ? 'btn-outline-danger' : 'btn-outline-success' }}" type="submit">{{ $customer->is_active ? 'Disable' : 'Enable' }}</button></form></td></tr>
        @empty
            <tr><td colspan="6" class="text-center text-muted py-5">No customers found.</td></tr>
        @endforelse
    </tbody></table></div></div>
    <div class="mt-4">{{ $customers->links() }}</div>
</section>
@endsection
