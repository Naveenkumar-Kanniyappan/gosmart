<?php

namespace App\Http\Controllers\Shop;

use App\Http\Controllers\Controller;
use App\Models\Order;
use Illuminate\Http\Request;

class OrderController extends Controller
{
    public function index(Request $request)
    {
        $orders = $request->user()
            ->orders()
            ->withCount('items')
            ->with('items:id,order_id,product_name') // first item name in the list
            ->latest()
            ->paginate(10);

        return view('shop.orders.index', compact('orders'));
    }

    public function show(Request $request, Order $order)
    {
        abort_unless((int) $order->user_id === (int) $request->user()->getKey(), 404);

        $order->load([
            'items.product.images', // thumbnails and links; names come from the order snapshot
            'trackingEvents' => fn ($query) => $query->orderBy('tracked_at'),
        ]);

        return view('shop.orders.show', compact('order'));
    }
}
