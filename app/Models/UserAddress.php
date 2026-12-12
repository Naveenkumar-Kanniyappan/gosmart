<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class UserAddress extends Model
{
    protected $fillable = ['user_id', 'address_line1', 'address_line2', 'postal_code', 'is_default'];
    protected $casts = ['is_default' => 'boolean'];
}
