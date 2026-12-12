<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Order extends Model
{
    protected $fillable = [
        'user_id', 'subtotal', 'shipping_charge', 'gst', 'grand_total', 'currency', 'status',
        'payment_method', 'payment_status', 'paypal_order_id', 'paypal_capture_id',
        'shipping_address', 'pincode', 'delivery_zone', 'delivery_slot',
        'estimated_delivery_date', 'actual_delivery_date', 'customer_phone',
    ];
    protected $casts = [
        'estimated_delivery_date' => 'date',
        'actual_delivery_date' => 'date',
        'grand_total' => 'decimal:2',
    ];

    public function items() { return $this->hasMany(OrderItem::class); }
    public function user() { return $this->belongsTo(User::class); }
    public function trackingEvents() { return $this->hasMany(DeliveryTracking::class); }
}
