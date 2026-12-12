<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\PaymentIncident;
use App\Models\Product;
use App\Models\User;

class DashboardController extends Controller
{
    public function index()
    {
        $stats = [
            'earnings' => (float) Order::where('status', 'delivered')->sum('grand_total'),
            'orders' => Order::count(),
            'products' => Product::count(),
            'customers' => User::where('role', 'customer')->count(),
            // Mirrors the storefront rule: variant products are sellable only via an in-stock active variant.
            'out_of_stock' => Product::whereDoesntHave('activeVariants', fn ($q) => $q->where('qty', '>', 0))
                ->where(fn ($q) => $q->where('qty', '<=', 0)->orWhereHas('activeVariants'))
                ->count(),
            'open_incidents' => PaymentIncident::where('resolved', false)->count(),
        ];
        $recentOrders = Order::with('user')->latest()->take(5)->get();

        return view('admin.dashboard', compact('stats', 'recentOrders'));
    }
}
