<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PincodeZone extends Model
{
    protected $primaryKey = 'pincode';
    public $incrementing = false;
    protected $keyType = 'string';
    protected $fillable = ['pincode', 'zone_type', 'delivery_days', 'shipping_charge', 'delivery_slots'];
    protected $casts = ['shipping_charge' => 'decimal:2'];

    public function slotList(): array
    {
        return array_values(array_filter(array_map('trim', explode(',', $this->delivery_slots))));
    }
}
