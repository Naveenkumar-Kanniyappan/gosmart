<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PaymentIncident extends Model
{
    protected $fillable = ['user_id', 'paypal_order_id', 'paypal_capture_id', 'amount', 'reason', 'resolved'];
    protected $casts = ['resolved' => 'boolean'];
}
