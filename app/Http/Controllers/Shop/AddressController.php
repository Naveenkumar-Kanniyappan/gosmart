<?php

namespace App\Http\Controllers\Shop;

use App\Http\Controllers\Controller;
use App\Models\UserAddress;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AddressController extends Controller
{
    public function index(Request $request)
    {
        $addresses = $request->user()->addresses()->latest()->get();

        return view('shop.addresses.index', compact('addresses'));
    }

    public function store(Request $request)
    {
        $data = $this->validatedAddress($request);
        $user = $request->user();
        $makeDefault = ($data['is_default'] ?? false) || ! $user->addresses()->exists();

        DB::transaction(function () use ($user, $data, $makeDefault) {
            if ($makeDefault) {
                $user->addresses()->update(['is_default' => false]);
            }

            $user->addresses()->create([
                'address_line1' => $data['address_line1'],
                'address_line2' => $data['address_line2'] ?? null,
                'postal_code' => $data['postal_code'],
                'is_default' => $makeDefault,
            ]);
        });

        if (in_array($request->input('continue'), ['checkout', 'wholesale.checkout'], true)) {
            return redirect()->route($request->input('continue'));
        }

        return back()->with('status', 'Address saved.');
    }

    public function update(Request $request, UserAddress $address)
    {
        $address = $request->user()->addresses()->findOrFail($address->getKey());
        $data = $this->validatedAddress($request);
        $user = $request->user();
        $makeDefault = (bool) ($data['is_default'] ?? false) || $address->is_default;

        DB::transaction(function () use ($user, $address, $data, $makeDefault) {
            if ($makeDefault) {
                $user->addresses()->update(['is_default' => false]);
            }

            $address->update([
                'address_line1' => $data['address_line1'],
                'address_line2' => $data['address_line2'] ?? null,
                'postal_code' => $data['postal_code'],
                'is_default' => $makeDefault,
            ]);
        });

        return back()->with('status', 'Address updated.');
    }

    public function destroy(Request $request, UserAddress $address)
    {
        $address = $request->user()->addresses()->findOrFail($address->getKey());
        $user = $request->user();

        DB::transaction(function () use ($address, $user) {
            $wasDefault = $address->is_default;
            $address->delete();

            if ($wasDefault) {
                $nextAddress = $user->addresses()->oldest()->first();
                $nextAddress?->update(['is_default' => true]);
            }
        });

        return back()->with('status', 'Address removed.');
    }

    public function makeDefault(Request $request, UserAddress $address)
    {
        $address = $request->user()->addresses()->findOrFail($address->getKey());
        $user = $request->user();

        DB::transaction(function () use ($address, $user) {
            $user->addresses()->update(['is_default' => false]);
            $address->update(['is_default' => true]);
        });

        return back()->with('status', 'Default address updated.');
    }

    private function validatedAddress(Request $request): array
    {
        return $request->validate([
            'address_line1' => ['required', 'string', 'max:255'],
            'address_line2' => ['nullable', 'string', 'max:255'],
            'postal_code' => ['required', 'digits:6'],
            'is_default' => ['sometimes', 'boolean'],
        ]);
    }
}
