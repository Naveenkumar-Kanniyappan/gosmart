<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ProductVariant extends Model
{
    protected $fillable = ['product_id', 'label', 'price', 'qty', 'status'];
    protected $casts = ['status' => 'boolean', 'price' => 'decimal:2'];

    public function product() { return $this->belongsTo(Product::class); }
}
