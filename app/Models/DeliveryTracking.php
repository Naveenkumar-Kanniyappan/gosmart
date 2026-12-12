<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DeliveryTracking extends Model
{
    protected $fillable = [
        'order_id', 'updated_by', 'status', 'current_location', 'notes', 'tracked_at',
    ];

    protected $casts = ['tracked_at' => 'datetime'];

    public function order()
    {
        return $this->belongsTo(Order::class);
    }

    public function updater()
    {
        return $this->belongsTo(User::class, 'updated_by');
    }
}
