<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class WholesalePricingTier extends Model
{
    protected $fillable = ['product_id', 'min_quantity', 'max_quantity', 'unit_price'];
}
