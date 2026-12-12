<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Product extends Model
{
    protected $fillable = [
        'category_id', 'brand_id', 'name', 'slug', 'description', 'image',
        'original_price', 'offer_price', 'unit_amount', 'unit', 'qty', 'status',
    ];
    protected $casts = ['status' => 'boolean', 'offer_price' => 'decimal:2'];

    public function category() { return $this->belongsTo(Category::class); }
    public function brand() { return $this->belongsTo(Brand::class); }
    public function variants() { return $this->hasMany(ProductVariant::class); }
    public function images() { return $this->hasMany(ProductImage::class)->orderBy('sort_order'); }

    public function activeVariants()
    {
        return $this->variants()->where('status', true);
    }

    public function scopeActive($q)
    {
        return $q->where('status', true);
    }

    public function hasVariants(): bool
    {
        // Reuse an eager-loaded relation (cart, checkout) instead of one query per product.
        return $this->relationLoaded('activeVariants')
            ? $this->activeVariants->isNotEmpty()
            : $this->activeVariants()->exists();
    }
}
