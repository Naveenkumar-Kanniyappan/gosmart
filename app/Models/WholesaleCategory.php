<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class WholesaleCategory extends Model
{
    protected $fillable = ['name', 'slug', 'status'];

    protected $casts = ['status' => 'boolean'];

    public function products()
    {
        return $this->hasMany(WholesaleProduct::class, 'category_id');
    }
}
