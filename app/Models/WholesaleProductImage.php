<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class WholesaleProductImage extends Model
{
    protected $fillable = ['product_id', 'image_path', 'is_primary'];

    protected $casts = ['is_primary' => 'boolean'];
}
