<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class PeopleManagementController extends Controller
{
    public function accounts(Request $request)
    {
        $accounts = User::query()
            ->whereIn('role', ['admin', 'wholesale_seller'])
            ->when($request->filled('q'), function ($query) use ($request) {
                $term = '%'.$request->string('q').'%';
                $query->where(fn ($search) => $search->where('name', 'like', $term)
                    ->orWhere('email', 'like', $term)
                    ->orWhere('username', 'like', $term));
            })
            ->orderBy('role')
            ->orderBy('name')
            ->paginate(20)
            ->withQueryString();

        return view('admin.people.accounts', compact('accounts'));
    }

    public function storeAccount(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'username' => ['nullable', 'string', 'max:100', 'alpha_dash', 'unique:users,username'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'phone' => ['nullable', 'string', 'max:30'],
            'role' => ['required', Rule::in(['admin', 'wholesale_seller'])],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        DB::transaction(function () use ($data) {
            $account = User::create([
                'name' => $data['name'],
                'username' => $data['username'] ?? null,
                'email' => $data['email'],
                'phone' => $data['phone'] ?? null,
                'password' => Hash::make($data['password']),
                'role' => $data['role'],
                'is_active' => true,
            ]);

            if ($account->role === 'wholesale_seller') {
                $account->wholesaleProfile()->create([
                    'store_name' => $account->name,
                    'store_address' => 'Please update your business address.',
                ]);
            }
        });

        return back()->with('status', 'Login account created.');
    }

    public function updateAccount(Request $request, User $user)
    {
        abort_unless(in_array($user->role, ['admin', 'wholesale_seller'], true), 404);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'username' => ['nullable', 'string', 'max:100', 'alpha_dash', Rule::unique('users', 'username')->ignore($user->id)],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'phone' => ['nullable', 'string', 'max:30'],
            'password' => ['nullable', 'string', 'min:8', 'confirmed'],
            'is_active' => ['required', 'boolean'],
        ]);

        $isActive = (bool) $data['is_active'];
        if ($user->is($request->user()) && ! $isActive) {
            throw ValidationException::withMessages(['is_active' => 'You cannot deactivate your own account.']);
        }
        if ($user->role === 'admin' && $user->is_active && ! $isActive
            && User::where('role', 'admin')->where('is_active', true)->count() <= 1) {
            throw ValidationException::withMessages(['is_active' => 'At least one active admin account must remain.']);
        }

        $user->name = $data['name'];
        $user->username = $data['username'] ?? null;
        $user->email = $data['email'];
        $user->phone = $data['phone'] ?? null;
        $user->is_active = $isActive;
        if (filled($data['password'] ?? null)) {
            $user->password = Hash::make($data['password']);
        }
        $user->save();

        return back()->with('status', 'Login account updated.');
    }

    public function deleteAccount(Request $request, User $user)
    {
        abort_unless(in_array($user->role, ['admin', 'wholesale_seller'], true), 404);
        if ($user->is($request->user())) {
            throw ValidationException::withMessages(['account' => 'You cannot delete your own account.']);
        }
        if ($user->role === 'admin' && $user->is_active
            && User::where('role', 'admin')->where('is_active', true)->count() <= 1) {
            throw ValidationException::withMessages(['account' => 'At least one active admin account must remain.']);
        }
        if ($user->orders()->exists() || $user->wholesaleOrders()->exists()) {
            throw ValidationException::withMessages(['account' => 'This account has order history and cannot be deleted. Deactivate it instead.']);
        }

        $user->delete();

        return back()->with('status', 'Login account deleted.');
    }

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

    public function wholesaleBuyers(Request $request)
    {
        $applications = User::query()
            ->where('role', 'customer')
            ->whereNotNull('wholesale_buyer_status')
            ->when(in_array($request->query('status'), ['pending', 'approved', 'rejected'], true), fn ($query) => $query->where('wholesale_buyer_status', $request->query('status')))
            ->orderByRaw("CASE wholesale_buyer_status WHEN 'pending' THEN 0 WHEN 'approved' THEN 1 ELSE 2 END")
            ->latest()
            ->paginate(25)
            ->withQueryString();

        return view('admin.people.wholesale-buyers', compact('applications'));
    }

    public function updateWholesaleBuyerStatus(Request $request, User $user)
    {
        abort_unless($user->role === 'customer' && $user->wholesale_buyer_status !== null, 404);

        $data = $request->validate([
            'status' => ['required', Rule::in(['pending', 'approved', 'rejected'])],
        ]);

        $user->update(['wholesale_buyer_status' => $data['status']]);

        return back()->with('status', 'Wholesale buyer access status updated.');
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
