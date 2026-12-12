<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class WholesaleSellerProfile extends Model
{
    protected $fillable = ['user_id', 'store_name', 'store_address', 'store_image'];

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
