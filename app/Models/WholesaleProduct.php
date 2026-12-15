<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class WholesaleProduct extends Model
{
    protected $fillable = [
        'category_id', 'name', 'sku', 'description', 'wholesale_price',
        'minimum_order_quantity', 'stock', 'status',
    ];

    protected $casts = ['status' => 'boolean', 'wholesale_price' => 'decimal:2'];

    public function scopeAvailable($query)
    {
        return $query->where('status', true)->where('wholesale_price', '>', 0)
            ->whereColumn('stock', '>=', 'minimum_order_quantity')
            ->where(fn ($q) => $q->whereNull('category_id')
                ->orWhereHas('category', fn ($category) => $category->where('status', true)))
            ->whereHas('sellers', fn ($q) => $q->where('role', 'wholesale_seller')->where('is_active', true));
    }

    public function category()
    {
        return $this->belongsTo(WholesaleCategory::class, 'category_id');
    }

    public function images()
    {
        return $this->hasMany(WholesaleProductImage::class, 'product_id');
    }

    public function pricingTiers()
    {
        return $this->hasMany(WholesalePricingTier::class, 'product_id')->orderBy('min_quantity');
    }

    public function sellers()
    {
        return $this->belongsToMany(User::class, 'wholesale_seller_products', 'product_id', 'seller_id');
    }
}
