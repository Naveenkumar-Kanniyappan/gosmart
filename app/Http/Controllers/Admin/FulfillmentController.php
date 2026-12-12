<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PincodeZone;
use Illuminate\Http\Request;

class FulfillmentController extends Controller
{
    public function index()
    {
        $zones = PincodeZone::query()->orderBy('pincode')->paginate(30);

        return view('admin.fulfillment.index', compact('zones'));
    }

    public function store(Request $request)
    {
        PincodeZone::create($this->validateZone($request));

        return back()->with('status', 'Delivery zone created.');
    }

    public function update(Request $request, PincodeZone $zone)
    {
        $zone->update($this->validateZone($request, $zone));

        return back()->with('status', 'Delivery zone updated.');
    }

    public function destroy(PincodeZone $zone)
    {
        $zone->delete();

        return back()->with('status', 'Delivery zone removed.');
    }

    private function validateZone(Request $request, ?PincodeZone $zone = null): array
    {
        $data = $request->validate([
            'pincode' => [$zone ? 'required' : 'required', 'digits:6', 'unique:pincode_zones,pincode'.($zone ? ','.$zone->pincode.',pincode' : '')],
            'zone_type' => ['required', 'string', 'max:50'],
            'delivery_days' => ['required', 'integer', 'min:1', 'max:60'],
            'shipping_charge' => ['required', 'numeric', 'min:0', 'max:999999'],
            'delivery_slots' => ['required', 'string', 'max:255'],
        ]);

        return $data;
    }
}
