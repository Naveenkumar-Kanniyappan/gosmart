<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RazorpayPayment extends Model
{
    protected $fillable = [
        'user_id', 'razorpay_order_id', 'razorpay_payment_id', 'razorpay_signature',
        'amount', 'currency', 'snapshot', 'status', 'order_id',
    ];

    protected $casts = ['snapshot' => 'array', 'amount' => 'integer'];
}
