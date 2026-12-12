<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductVariant;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class OrderManagementController extends Controller
{
    private const ORDER_STATUSES = ['pending', 'processing', 'shipped', 'delivered', 'cancelled'];

    public function index(Request $request)
    {
        $status = $request->query('status');
        abort_if($status && ! in_array($status, self::ORDER_STATUSES, true), 404);

        $orders = Order::query()
            ->with('user')
            ->withCount('items')
            ->when($status, fn ($query) => $query->where('status', $status))
            ->latest()
            ->paginate(20)
            ->withQueryString();

        return view('admin.orders.index', compact('orders', 'status'));
    }

    public function show(Order $order)
    {
        $order->load([
            'user',
            'items.product',
            'trackingEvents' => fn ($query) => $query->with('updater')->orderByDesc('tracked_at'),
        ]);

        return view('admin.orders.show', ['order' => $order, 'statuses' => self::ORDER_STATUSES]);
    }

    public function update(Request $request, Order $order)
    {
        $data = $request->validate([
            'status' => ['required', Rule::in(self::ORDER_STATUSES)],
            'payment_status' => ['required', Rule::in(['pending', 'completed', 'failed'])],
            'estimated_delivery_date' => ['nullable', 'date'],
            'actual_delivery_date' => ['nullable', 'date'],
            'tracking_status' => ['nullable', 'string', 'max:50'],
            'current_location' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);
        // Optional fields may be left out of the request entirely; treat that like an empty field.
        $data += array_fill_keys(['estimated_delivery_date', 'actual_delivery_date', 'tracking_status', 'current_location', 'notes'], null);

        DB::transaction(function () use ($request, $order, $data) {
            $lockedOrder = Order::query()->with('items')->lockForUpdate()->findOrFail($order->id);
            $statusChanged = $lockedOrder->status !== $data['status'];

            // Same rule as wholesale orders: stock comes back once on cancel, and a
            // cancelled order cannot be reopened (that would sell stock it no longer holds).
            if ($lockedOrder->status === 'cancelled' && $data['status'] !== 'cancelled') {
                throw ValidationException::withMessages(['status' => 'Cancelled orders cannot be reopened.']);
            }
            if ($lockedOrder->status === 'delivered' && $data['status'] === 'cancelled') {
                throw ValidationException::withMessages(['status' => 'Delivered orders cannot be cancelled; their stock has already left.']);
            }
            if ($statusChanged && $data['status'] === 'cancelled') {
                foreach ($lockedOrder->items as $item) {
                    $item->variant_id && ProductVariant::whereKey($item->variant_id)->exists()
                        ? ProductVariant::whereKey($item->variant_id)->increment('qty', $item->qty)
                        : Product::whereKey($item->product_id)->increment('qty', $item->qty);
                }
            }

            $lockedOrder->status = $data['status'];
            $lockedOrder->payment_status = $data['payment_status'];

            if ($data['estimated_delivery_date']) {
                $lockedOrder->estimated_delivery_date = $data['estimated_delivery_date'];
            }

            if ($data['actual_delivery_date']) {
                $lockedOrder->actual_delivery_date = $data['actual_delivery_date'];
            } elseif ($data['status'] === 'delivered' && ! $lockedOrder->actual_delivery_date) {
                $lockedOrder->actual_delivery_date = now()->toDateString();
            }

            $lockedOrder->save();

            if ($statusChanged || $data['tracking_status'] || $data['current_location'] || $data['notes']) {
                $lockedOrder->trackingEvents()->create([
                    'updated_by' => $request->user()->id,
                    'status' => $data['tracking_status'] ?: $data['status'],
                    'current_location' => $data['current_location'] ?: null,
                    'notes' => $data['notes'] ?: ($statusChanged ? 'Order status updated.' : null),
                ]);
            }
        });

        return redirect()
            ->route('admin.orders.show', $order)
            ->with('status', 'Order and delivery details updated.');
    }
}
