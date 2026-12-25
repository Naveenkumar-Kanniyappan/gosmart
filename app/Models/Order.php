<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Order extends Model
{
    protected $fillable = [
        'user_id', 'subtotal', 'shipping_charge', 'gst', 'grand_total', 'currency', 'status',
        'payment_method', 'payment_status', 'paypal_order_id', 'paypal_capture_id', 'razorpay_order_id', 'razorpay_payment_id', 'razorpay_signature',
        'shipping_address', 'pincode', 'delivery_zone', 'delivery_slot',
        'estimated_delivery_date', 'actual_delivery_date', 'customer_phone',
    ];
    protected $casts = [
        'estimated_delivery_date' => 'date',
        'actual_delivery_date' => 'date',
        'grand_total' => 'decimal:2',
    ];

    /** Fulfilment steps shown as a progress tracker; "cancelled" is outside this flow. */
    public const PROGRESS_STEPS = ['pending' => 'Order placed', 'processing' => 'Processing', 'shipped' => 'Shipped', 'delivered' => 'Delivered'];

    /** Badge tone for the order status (matches Bootstrap's contextual colours). */
    public function statusTone(): string
    {
        return match ($this->status) {
            'delivered' => 'success',
            'cancelled' => 'danger',
            'shipped', 'processing' => 'info',
            default => 'warning',
        };
    }

    public function items() { return $this->hasMany(OrderItem::class); }
    public function user() { return $this->belongsTo(User::class); }
    public function trackingEvents() { return $this->hasMany(DeliveryTracking::class); }
}
