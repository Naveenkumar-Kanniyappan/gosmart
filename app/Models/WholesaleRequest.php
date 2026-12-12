<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class WholesaleRequest extends Model
{
    protected $fillable = [
        'user_id', 'business_name', 'contact_name', 'email', 'phone', 'products',
        'estimated_quantity', 'delivery_location', 'notes', 'status', 'admin_notes',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
