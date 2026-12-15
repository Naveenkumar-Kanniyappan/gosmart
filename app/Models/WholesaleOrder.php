<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class WholesaleOrder extends Model
{
    protected $fillable = [
        'buyer_id', 'paypal_order_id', 'paypal_capture_id', 'currency',
        'seller_id', 'order_number', 'customer_name', 'customer_email', 'customer_phone',
        'customer_address', 'subtotal', 'status',
    ];

    protected $casts = ['subtotal' => 'decimal:2'];

    public function seller()
    {
        return $this->belongsTo(User::class, 'seller_id');
    }

    public function items()
    {
        return $this->hasMany(WholesaleOrderItem::class, 'order_id');
    }
}
