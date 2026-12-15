@extends('layouts.app')
@section('title', 'Delivery Addresses')
@section('content')
<section class="container py-5">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div><h1 class="h3 fw-bold mb-1">Delivery addresses</h1><p class="text-muted mb-0">Manage the addresses used during checkout.</p></div>
        <a class="btn btn-outline-secondary" href="{{ route('account') }}">Back to account</a>
    </div>
    @if($addresses->isNotEmpty() && in_array(request('continue'), ['checkout', 'wholesale.checkout'], true))
        <a class="btn btn-primary-custom mb-3" href="{{ route(request('continue')) }}">Continue with default address</a>
    @endif
    <div class="row g-4">
        <div class="col-lg-7">
            @forelse($addresses as $address)
                <div class="card border-0 shadow-sm mb-3">
                    <div class="card-body p-4">
                        <div class="d-flex justify-content-between align-items-start mb-3">
                            <h2 class="h6 fw-bold mb-0">Address{{ $address->is_default ? ' · Default' : '' }}</h2>
                            @unless($address->is_default)
                                <form method="POST" action="{{ route('account.addresses.default', $address) }}">@csrf @method('PATCH')<button class="btn btn-sm btn-outline-primary" type="submit">Set as default</button></form>
                            @endunless
                        </div>
                        <form method="POST" action="{{ route('account.addresses.update', $address) }}">
                            @csrf
                            @method('PATCH')
                            <div class="mb-3"><label class="form-label" for="address_line1_{{ $address->id }}">Address line 1</label><input class="form-control" id="address_line1_{{ $address->id }}" name="address_line1" value="{{ old('address_line1', $address->address_line1) }}" required maxlength="255"></div>
                            <div class="mb-3"><label class="form-label" for="address_line2_{{ $address->id }}">Address line 2</label><input class="form-control" id="address_line2_{{ $address->id }}" name="address_line2" value="{{ old('address_line2', $address->address_line2) }}" maxlength="255"></div>
                            <div class="mb-3"><label class="form-label" for="postal_code_{{ $address->id }}">Postal code</label><input class="form-control" id="postal_code_{{ $address->id }}" name="postal_code" value="{{ old('postal_code', $address->postal_code) }}" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" required></div>
                            <div class="form-check mb-3"><input class="form-check-input" id="is_default_{{ $address->id }}" type="checkbox" name="is_default" value="1" @checked(old('is_default', $address->is_default))><label class="form-check-label" for="is_default_{{ $address->id }}">Use as default address</label></div>
                            <button class="btn btn-primary-custom" type="submit">Save address</button>
                        </form>
                        <form class="mt-2" method="POST" action="{{ route('account.addresses.destroy', $address) }}" onsubmit="return confirm('Remove this address?')">@csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger" type="submit">Remove address</button></form>
                    </div>
                </div>
            @empty
                <div class="alert alert-info">No saved addresses yet. Add one to speed up checkout.</div>
            @endforelse
        </div>
        <div class="col-lg-5">
            <div class="card border-0 shadow-sm">
                <div class="card-body p-4">
                    <h2 class="h5 fw-bold mb-3">Add an address</h2>
                    <form method="POST" action="{{ route('account.addresses.store') }}">
                        @csrf
                        <div class="mb-3"><label class="form-label" for="new_address_line1">Address line 1</label><input class="form-control" id="new_address_line1" name="address_line1" value="{{ old('address_line1') }}" required maxlength="255"></div>
                        <div class="mb-3"><label class="form-label" for="new_address_line2">Address line 2</label><input class="form-control" id="new_address_line2" name="address_line2" value="{{ old('address_line2') }}" maxlength="255"></div>
                        <div class="mb-3"><label class="form-label" for="new_postal_code">Postal code</label><input class="form-control" id="new_postal_code" name="postal_code" value="{{ old('postal_code') }}" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" required></div>
                        <div class="form-check mb-3"><input class="form-check-input" id="new_is_default" type="checkbox" name="is_default" value="1" @checked(request()->has("continue"))><label class="form-check-label" for="new_is_default">Make this my default address</label></div>
                        <button class="btn btn-primary-custom w-100" type="submit">{{ request()->has('continue') ? 'Save and continue to checkout' : 'Add address' }}</button>
                        <input type="hidden" name="continue" value="{{ request('continue') }}">
                    </form>
                </div>
            </div>
        </div>
    </div>
</section>
@endsection
