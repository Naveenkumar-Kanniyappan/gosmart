<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\WholesaleOrder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class PeopleManagementController extends Controller
{
    private const BUYER_STATUSES = ['pending', 'approved', 'rejected'];

    /** Same numbers registration accepts: buyers sign in with an OTP sent to this phone. */
    private const BUYER_PHONE_RULE = 'regex:/^\+(?:65\d{8}|91[6-9]\d{9})$/';

    /** Login accounts are admin staff only; sellers and buyers are managed under Wholesale. */
    public function accounts(Request $request)
    {
        $accounts = User::query()
            ->where('role', 'admin')
            ->when($request->filled('q'), function ($query) use ($request) {
                $term = '%'.$request->string('q').'%';
                $query->where(fn ($search) => $search->where('name', 'like', $term)
                    ->orWhere('email', 'like', $term)
                    ->orWhere('username', 'like', $term));
            })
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
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        User::create([
            'name' => $data['name'],
            'username' => $data['username'] ?? null,
            'email' => $data['email'],
            'phone' => $data['phone'] ?? null,
            'password' => Hash::make($data['password']),
            'role' => 'admin',
            'is_active' => true,
        ]);

        return back()->with('status', 'Admin account created.');
    }

    public function updateAccount(Request $request, User $user)
    {
        abort_unless($user->role === 'admin', 404);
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
        if ($user->is_active && ! $isActive
            && User::where('role', 'admin')->where('is_active', true)->count() <= 1) {
            throw ValidationException::withMessages(['is_active' => 'At least one active admin account must remain.']);
        }

        $user->fill([
            'name' => $data['name'],
            'username' => $data['username'] ?? null,
            'email' => $data['email'],
            'phone' => $data['phone'] ?? null,
            'is_active' => $isActive,
        ]);
        $this->applyNewPassword($user, $data);
        $user->save();

        return back()->with('status', 'Admin account updated.');
    }

    public function deleteAccount(Request $request, User $user)
    {
        abort_unless($user->role === 'admin', 404);
        if ($user->is($request->user())) {
            throw ValidationException::withMessages(['account' => 'You cannot delete your own account.']);
        }
        if ($user->is_active && User::where('role', 'admin')->where('is_active', true)->count() <= 1) {
            throw ValidationException::withMessages(['account' => 'At least one active admin account must remain.']);
        }
        $this->ensureNoOrderHistory($user, 'account');

        $user->delete();

        return back()->with('status', 'Admin account deleted.');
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
            ->with('wholesaleProfile')
            ->withCount(['wholesaleProducts', 'wholesaleOrders'])
            ->when($request->filled('q'), function ($query) use ($request) {
                $term = '%'.$request->string('q').'%';
                $query->where(fn ($search) => $search->where('name', 'like', $term)
                    ->orWhere('email', 'like', $term)
                    ->orWhere('username', 'like', $term)
                    ->orWhere('phone', 'like', $term)
                    ->orWhereHas('wholesaleProfile', fn ($profile) => $profile->where('store_name', 'like', $term)));
            })
            ->latest()
            ->paginate(20)
            ->withQueryString();

        return view('admin.people.sellers', compact('sellers'));
    }

    public function storeSeller(Request $request)
    {
        $data = $this->validateSeller($request);

        DB::transaction(function () use ($data) {
            $seller = User::create([
                'name' => $data['name'],
                'username' => $data['username'],
                'email' => $data['email'],
                'phone' => $data['phone'] ?? null,
                'password' => Hash::make($data['password']),
                'role' => 'wholesale_seller',
                'is_active' => true,
            ]);
            $seller->wholesaleProfile()->create([
                'store_name' => $data['store_name'],
                'store_address' => $data['store_address'],
            ]);
        });

        return back()->with('status', 'Wholesale seller account created.');
    }

    public function updateSeller(Request $request, User $user)
    {
        abort_unless($user->role === 'wholesale_seller', 404);
        $data = $this->validateSeller($request, $user);

        DB::transaction(function () use ($user, $data) {
            $user->fill([
                'name' => $data['name'],
                'username' => $data['username'],
                'email' => $data['email'],
                'phone' => $data['phone'] ?? null,
                'is_active' => (bool) $data['is_active'],
            ]);
            $this->applyNewPassword($user, $data);
            $user->save();
            // Sellers promoted from a wholesale request may not have a profile yet.
            $user->wholesaleProfile()->updateOrCreate([], [
                'store_name' => $data['store_name'],
                'store_address' => $data['store_address'],
            ]);
        });

        return back()->with('status', 'Wholesale seller updated.');
    }

    public function deleteSeller(User $user)
    {
        abort_unless($user->role === 'wholesale_seller', 404);
        $this->ensureNoOrderHistory($user, 'seller');

        $user->delete();

        return back()->with('status', 'Wholesale seller deleted.');
    }

    public function wholesaleBuyers(Request $request)
    {
        $status = in_array($request->query('status'), self::BUYER_STATUSES, true) ? $request->query('status') : null;
        $buyers = User::query()->where('role', 'customer')->whereNotNull('wholesale_buyer_status');

        $counts = (clone $buyers)
            ->selectRaw('wholesale_buyer_status, COUNT(*) as total')
            ->groupBy('wholesale_buyer_status')
            ->pluck('total', 'wholesale_buyer_status');

        $applications = $buyers
            ->when($status, fn ($query) => $query->where('wholesale_buyer_status', $status))
            ->when($request->filled('q'), function ($query) use ($request) {
                $term = '%'.$request->string('q').'%';
                $query->where(fn ($search) => $search->where('name', 'like', $term)
                    ->orWhere('wholesale_business_name', 'like', $term)
                    ->orWhere('email', 'like', $term)
                    ->orWhere('phone', 'like', $term));
            })
            ->orderByRaw("CASE wholesale_buyer_status WHEN 'pending' THEN 0 WHEN 'approved' THEN 1 ELSE 2 END")
            ->latest()
            ->paginate(25)
            ->withQueryString();

        return view('admin.people.wholesale-buyers', compact('applications', 'counts', 'status'));
    }

    public function updateWholesaleBuyerStatus(Request $request, User $user)
    {
        $this->abortUnlessWholesaleBuyer($user);

        $data = $request->validate([
            'status' => ['required', Rule::in(self::BUYER_STATUSES)],
        ]);

        $user->update(['wholesale_buyer_status' => $data['status']]);

        return back()->with('status', 'Wholesale buyer access status updated.');
    }

    public function storeWholesaleBuyer(Request $request)
    {
        $data = $this->validateWholesaleBuyer($request);

        User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'phone' => $data['phone'],
            'password' => Hash::make($data['password']),
            'role' => 'customer',
            'is_active' => true,
            'wholesale_business_name' => $data['wholesale_business_name'],
            // Added by an admin, so the buyer is approved straight away.
            'wholesale_buyer_status' => 'approved',
        ]);

        return back()->with('status', 'Wholesale buyer created.');
    }

    public function updateWholesaleBuyer(Request $request, User $user)
    {
        $this->abortUnlessWholesaleBuyer($user);
        $data = $this->validateWholesaleBuyer($request, $user);

        $user->fill([
            'name' => $data['name'],
            'email' => $data['email'],
            'phone' => $data['phone'],
            'is_active' => (bool) $data['is_active'],
            'wholesale_business_name' => $data['wholesale_business_name'],
            'wholesale_buyer_status' => $data['wholesale_buyer_status'],
        ]);
        $this->applyNewPassword($user, $data);
        $user->save();

        return back()->with('status', 'Wholesale buyer updated.');
    }

    public function deleteWholesaleBuyer(User $user)
    {
        $this->abortUnlessWholesaleBuyer($user);
        $this->ensureNoOrderHistory($user, 'buyer');

        $user->delete();

        return back()->with('status', 'Wholesale buyer deleted.');
    }

    public function updateStatus(Request $request, User $user)
    {
        abort_unless(in_array($user->role, ['customer', 'wholesale_seller'], true), 404);
        $data = $request->validate(['is_active' => ['required', 'boolean']]);
        $user->update(['is_active' => (bool) $data['is_active']]);

        return back()->with('status', 'Account status updated.');
    }

    private function validateSeller(Request $request, ?User $seller = null): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'username' => ['required', 'string', 'max:100', 'alpha_dash', Rule::unique('users', 'username')->ignore($seller?->id)],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($seller?->id)],
            'phone' => ['nullable', 'string', 'max:30'],
            'store_name' => ['required', 'string', 'max:150'],
            'store_address' => ['required', 'string', 'max:3000'],
            'is_active' => [$seller ? 'required' : 'prohibited', 'boolean'],
            'password' => [$seller ? 'nullable' : 'required', 'string', 'min:8', 'confirmed'],
        ]);
    }

    private function validateWholesaleBuyer(Request $request, ?User $buyer = null): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'wholesale_business_name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($buyer?->id)],
            'phone' => ['required', 'string', self::BUYER_PHONE_RULE],
            'wholesale_buyer_status' => [$buyer ? 'required' : 'prohibited', Rule::in(self::BUYER_STATUSES)],
            'is_active' => [$buyer ? 'required' : 'prohibited', 'boolean'],
            'password' => [$buyer ? 'nullable' : 'required', 'string', 'min:8', 'confirmed'],
        ], [
            'phone.regex' => 'Enter a +65 (8 digits) or +91 (10 digits) mobile number, e.g. +6581234567. Buyers sign in with an OTP sent to it.',
        ]);

        // Stored phones are free-form ("+65 8821-2377"), so compare digits only.
        $phoneTaken = User::query()
            ->whereRaw(
                "REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(phone, '+', ''), ' ', ''), '-', ''), '(', ''), ')', ''), '.', '') = ?",
                [preg_replace('/\D+/', '', $data['phone'])]
            )
            ->when($buyer, fn ($query) => $query->whereKeyNot($buyer->id))
            ->exists();
        if ($phoneTaken) {
            throw ValidationException::withMessages(['phone' => 'This mobile number is already used by another account.']);
        }

        return $data;
    }

    private function abortUnlessWholesaleBuyer(User $user): void
    {
        abort_unless($user->role === 'customer' && $user->wholesale_buyer_status !== null, 404);
    }

    private function applyNewPassword(User $user, array $data): void
    {
        if (filled($data['password'] ?? null)) {
            $user->password = Hash::make($data['password']);
        }
    }

    /** Retail orders cascade with the user and seller orders block the delete, so keep anyone with history. */
    private function ensureNoOrderHistory(User $user, string $errorKey): void
    {
        if ($user->orders()->exists() || $user->wholesaleOrders()->exists()
            || WholesaleOrder::where('buyer_id', $user->id)->exists()) {
            throw ValidationException::withMessages([$errorKey => 'This account has order history and cannot be deleted. Deactivate it instead.']);
        }
    }
}
