@extends('layouts.app')
@section('title', 'Delivery Zones')
@section('content')
<section class="container py-5">
    @include('admin._nav')
    <div class="d-flex justify-content-between align-items-center mb-4"><div><h1 class="h3 fw-bold mb-1">Pincode delivery zones</h1><p class="text-muted mb-0">Manage serviceability, delivery estimates, charges, and slots.</p></div></div>
    <div class="card border-0 shadow-sm mb-4"><div class="card-body p-4"><h2 class="h5 fw-bold">Add delivery zone</h2><form class="row g-3" method="POST" action="{{ route('admin.pincodes.store') }}">@csrf
        <div class="col-md-2"><label class="form-label" for="pincode">Postal code</label><input class="form-control" id="pincode" name="pincode" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" required></div>
        <div class="col-md-2"><label class="form-label" for="zone_type">Zone</label><input class="form-control" id="zone_type" name="zone_type" value="Standard" maxlength="50" required></div>
        <div class="col-md-2"><label class="form-label" for="delivery_days">Delivery days</label><input class="form-control" id="delivery_days" name="delivery_days" type="number" min="1" max="60" value="5" required></div>
        <div class="col-md-2"><label class="form-label" for="shipping_charge">Shipping charge</label><input class="form-control" id="shipping_charge" name="shipping_charge" type="number" min="0" step="0.01" value="0" required></div>
        <div class="col-md-4"><label class="form-label" for="delivery_slots">Slots (comma-separated)</label><input class="form-control" id="delivery_slots" name="delivery_slots" value="16:00-18:00,19:00-21:30" maxlength="255" required></div>
        <div class="col-12"><button class="btn btn-primary-custom" type="submit">Add zone</button></div>
    </form></div></div>
    <div class="card border-0 shadow-sm"><div class="table-responsive"><table class="table align-middle mb-0"><thead><tr><th>Postal code</th><th>Zone</th><th>Days</th><th>Charge</th><th>Delivery slots</th><th></th></tr></thead><tbody>
        @forelse($zones as $zone)
            <tr><td colspan="6"><form class="row g-2 align-items-center" method="POST" action="{{ route('admin.pincodes.update', $zone) }}">@csrf @method('PATCH')
                <div class="col-md-2"><input class="form-control" name="pincode" value="{{ $zone->pincode }}" inputmode="numeric" maxlength="6" required aria-label="Postal code"></div>
                <div class="col-md-2"><input class="form-control" name="zone_type" value="{{ $zone->zone_type }}" maxlength="50" required aria-label="Zone"></div>
                <div class="col-md-1"><input class="form-control" name="delivery_days" type="number" min="1" max="60" value="{{ $zone->delivery_days }}" required aria-label="Delivery days"></div>
                <div class="col-md-2"><input class="form-control" name="shipping_charge" type="number" min="0" step="0.01" value="{{ $zone->shipping_charge }}" required aria-label="Shipping charge"></div>
                <div class="col-md-3"><input class="form-control" name="delivery_slots" value="{{ $zone->delivery_slots }}" maxlength="255" required aria-label="Delivery slots"></div>
                <div class="col-md-2 d-flex gap-1"><button class="btn btn-sm btn-primary" type="submit">Save</button></form><form method="POST" action="{{ route('admin.pincodes.destroy', $zone) }}" onsubmit="return confirm('Remove this delivery zone?')">@csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger" type="submit">Delete</button></form></div>
            </td></tr>
        @empty
            <tr><td colspan="6" class="text-center text-muted py-4">No delivery zones defined.</td></tr>
        @endforelse
    </tbody></table></div></div>
    <div class="mt-4">{{ $zones->links() }}</div>
</section>
@endsection
