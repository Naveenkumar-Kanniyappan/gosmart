<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\DB;

class PeopleManagementController extends Controller
{
    public function customers(Request $request)
    {
        $customers = User::query()
            ->where('role', 'customer')
            ->when($request->filled('q'), function ($query) use ($request) {
                $term = '%'.$request->string('q').'%';
                $query->where(fn ($search) => $search->where('name', 'like', $term)
                    ->orWhere('email', 'like', $term)
                    ->orWhere('phone', 'like', $term));
            })
            ->latest()
            ->paginate(20)
            ->withQueryString();

        return view('admin.people.customers', compact('customers'));
    }

    public function customer(User $user)
    {
        abort_unless($user->role === 'customer', 404);
        $user->load(['addresses', 'orders' => fn ($query) => $query->latest()->limit(10)]);

        return view('admin.people.customer', compact('user'));
    }

    public function sellers(Request $request)
    {
        $sellers = User::query()
            ->where('role', 'wholesale_seller')
            ->when($request->filled('q'), function ($query) use ($request) {
                $term = '%'.$request->string('q').'%';
                $query->where(fn ($search) => $search->where('name', 'like', $term)
                    ->orWhere('email', 'like', $term)
                    ->orWhere('username', 'like', $term));
            })
            ->latest()
            ->paginate(20)
            ->withQueryString();

        return view('admin.people.sellers', compact('sellers'));
    }

    public function storeSeller(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'username' => ['required', 'string', 'max:100', 'alpha_dash', 'unique:users,username'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'phone' => ['nullable', 'string', 'max:30'],
            'store_name' => ['required', 'string', 'max:150'],
            'store_address' => ['required', 'string', 'max:3000'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);
        $data['role'] = 'wholesale_seller';
        $data['is_active'] = true;
        $data['password'] = Hash::make($data['password']);
        $profile = [
            'store_name' => $data['store_name'],
            'store_address' => $data['store_address'],
        ];
        unset($data['store_name'], $data['store_address']);

        DB::transaction(function () use ($data, $profile) {
            $seller = User::create($data);
            $seller->wholesaleProfile()->create($profile);
        });

        return back()->with('status', 'Wholesale seller account created.');
    }

    public function updateStatus(Request $request, User $user)
    {
        abort_unless(in_array($user->role, ['customer', 'wholesale_seller'], true), 404);
        $data = $request->validate(['is_active' => ['required', 'boolean']]);
        $user->update(['is_active' => (bool) $data['is_active']]);

        return back()->with('status', 'Account status updated.');
    }
}
