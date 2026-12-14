<?php

namespace App\Http\Controllers\Shop;

use App\Http\Controllers\Controller;
use App\Models\WholesaleOrder;
use App\Models\WholesaleProduct;
use App\Models\WholesaleRequest;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class WholesaleController extends Controller
{
    public function show(Request $request)
    {
        if (Auth::check() && Auth::user()->role === 'wholesale_seller') {
            return redirect()->route('wholesale.dashboard');
        }

        if (! $request->user()) {
            $request->session()->put('url.intended', route('wholesale').'#wholesale-catalog');
        }

        $buyerStatus = $request->user()?->wholesale_buyer_status;
        $canViewCatalogue = $request->user()?->role === 'customer' && $buyerStatus === 'approved';
        $canApplyForWholesale = $request->user()?->role === 'customer' && $buyerStatus === null;
        $products = $canViewCatalogue
            ? WholesaleProduct::query()
                ->where('status', true)
                ->where('stock', '>', 0)
                ->with(['category', 'pricingTiers', 'images'])
                ->orderBy('name')
                ->get()
            : collect();
        $latestRequest = $request->user()?->wholesaleRequests()->latest()->first();

        return view('wholesale.index', compact('products', 'latestRequest', 'canViewCatalogue', 'canApplyForWholesale', 'buyerStatus'));
    }

    public function apply(Request $request)
    {
        abort_unless($request->user()?->role === 'customer' && $request->user()->wholesale_buyer_status === null, 403);

        $data = $request->validate([
            'application_business_name' => ['required', 'string', 'max:150'],
        ]);

        $request->user()->update([
            'wholesale_business_name' => trim($data['application_business_name']),
            'wholesale_buyer_status' => 'pending',
        ]);

        return redirect()->route('wholesale')->with('status', 'Your wholesale buyer application has been sent for admin approval.');
    }

    public function submitRequest(Request $request)
    {
        $data = $request->validate([
            'business_name' => ['required', 'string', 'max:150'],
            'contact_name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:100'],
            'phone' => ['required', 'string', 'max:30'],
            'delivery_location' => ['required', 'string', 'max:1000'],
            'products' => ['required', 'string', 'max:5000'],
            'estimated_quantity' => ['required', 'string', 'max:100'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);
        $data['user_id'] = $request->user()?->id;
        $data['status'] = 'pending';
        WholesaleRequest::create($data);

        $user = $request->user();
        if ($user?->role === 'customer' && $user->wholesale_buyer_status === null) {
            $user->update([
                'wholesale_business_name' => trim($data['business_name']),
                'wholesale_buyer_status' => 'pending',
            ]);
        }

        return redirect()->route('wholesale')->with('status', 'Your wholesale request has been sent. Our team will contact you soon.');
    }

    public function login(Request $request)
    {
        $data = $request->validate([
            'identifier' => ['required', 'string', 'max:255'],
            'password' => ['required', 'string', 'max:255'],
        ]);
        $identifier = trim($data['identifier']);
        $user = User::query()
            ->where('email', $identifier)
            ->orWhere('username', $identifier)
            ->orWhere('phone', $identifier)
            ->first();

        if (! $user || $user->role !== 'wholesale_seller' || ! Hash::check($data['password'], $user->password)) {
            return back()->withErrors(['identifier' => 'Invalid seller login details.'])->onlyInput('identifier');
        }
        if (! $user->is_active) {
            return back()->withErrors(['identifier' => 'This seller account is inactive.'])->onlyInput('identifier');
        }

        Auth::login($user, $request->boolean('remember'));
        $request->session()->regenerate();

        return redirect()->route('wholesale.dashboard');
    }

    public function dashboard(Request $request)
    {
        abort_unless($request->user()->role === 'wholesale_seller', 403);
        $seller = $request->user();
        $profile = $seller->wholesaleProfile()->firstOrCreate([], [
            'store_name' => $seller->name,
            'store_address' => 'Please update your business address.',
        ]);
        $tab = $request->query('tab', 'dashboard');
        $tabs = ['dashboard', 'products', 'details', 'prices', 'stock', 'orders', 'customers', 'reports', 'profile', 'password'];
        abort_unless(in_array($tab, $tabs, true), 404);
        $products = $seller->wholesaleProducts()
            ->where('status', true)
            ->with(['category', 'pricingTiers', 'images'])
            ->orderBy('name')
            ->get();
        $orders = $seller->wholesaleOrders()->with('items')->latest()->get();
        $deliveredOrders = $orders->where('status', 'delivered');
        $metrics = [
            'assigned_products' => $seller->wholesaleProducts()->count(),
            'available_products' => $products->where('stock', '>', 0)->count(),
            'out_of_stock' => $products->where('stock', '<=', 0)->count(),
            'total_orders' => $orders->count(),
            'pending_orders' => $orders->where('status', 'pending')->count(),
            'completed_orders' => $deliveredOrders->count(),
            'total_sales' => (float) $deliveredOrders->sum('subtotal'),
        ];
        $customers = $orders->filter(fn ($order) => $order->customer_email || $order->customer_phone)
            ->groupBy(fn ($order) => strtolower($order->customer_email ?: $order->customer_phone))
            ->values();
        $monthlyReport = $deliveredOrders->groupBy(fn ($order) => $order->created_at->format('Y-m'))
            ->map(fn ($monthOrders, $month) => [
                'month' => $month,
                'orders' => $monthOrders->count(),
                'sales' => (float) $monthOrders->sum('subtotal'),
            ])
            ->sortKeysDesc()
            ->take(12);

        return view('wholesale.dashboard', compact('seller', 'profile', 'tab', 'products', 'orders', 'customers', 'metrics', 'monthlyReport'));
    }

    public function updateSellerOrder(Request $request, WholesaleOrder $order)
    {
        $data = $request->validate(['status' => ['required', Rule::in(['processing', 'shipped', 'delivered'])]]);
        $seller = $request->user();
        $allowedTransitions = [
            'pending' => 'processing',
            'processing' => 'shipped',
            'shipped' => 'delivered',
        ];

        DB::transaction(function () use ($seller, $order, $data, $allowedTransitions) {
            $lockedOrder = $seller->wholesaleOrders()->lockForUpdate()->findOrFail($order->getKey());
            if (($allowedTransitions[$lockedOrder->status] ?? null) !== $data['status']) {
                abort(422, 'That order status change is not permitted.');
            }
            $lockedOrder->update(['status' => $data['status']]);
        });

        return back()->with('status', 'Wholesale order status updated.');
    }

    public function updateProfile(Request $request)
    {
        $seller = $request->user();
        abort_unless($seller->role === 'wholesale_seller', 403);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($seller->getKey())],
            'phone' => ['nullable', 'string', 'max:30'],
            'store_name' => ['required', 'string', 'max:150'],
            'store_address' => ['required', 'string', 'max:3000'],
            'store_image' => ['nullable', 'image', 'max:5120'],
        ]);
        $profile = $seller->wholesaleProfile()->firstOrCreate([], [
            'store_name' => $seller->name,
            'store_address' => 'Please update your business address.',
        ]);

        DB::transaction(function () use ($request, $seller, $profile, $data) {
            if ($request->hasFile('store_image')) {
                if ($profile->store_image) {
                    Storage::disk('public')->delete($profile->store_image);
                }
                $profile->store_image = $request->file('store_image')->store('wholesale/stores', 'public');
            }
            $profile->store_name = $data['store_name'];
            $profile->store_address = $data['store_address'];
            $profile->save();
            $seller->name = $data['name'];
            $seller->email = $data['email'];
            $seller->phone = $data['phone'] ?? null;
            $seller->save();
        });

        return back()->with('status', 'Seller profile updated.');
    }

    public function updatePassword(Request $request)
    {
        $seller = $request->user();
        abort_unless($seller->role === 'wholesale_seller', 403);
        $data = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);
        $seller->password = Hash::make($data['password']);
        $seller->save();

        return back()->with('status', 'Seller password changed.');
    }
}
