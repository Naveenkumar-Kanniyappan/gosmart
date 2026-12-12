<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class WholesaleOrderItem extends Model
{
    protected $fillable = ['order_id', 'product_id', 'product_name', 'sku', 'quantity', 'unit_price', 'line_total'];

    protected $casts = ['unit_price' => 'decimal:2', 'line_total' => 'decimal:2'];
}
