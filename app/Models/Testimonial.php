<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Testimonial extends Model
{
    protected $fillable = ['name', 'message', 'image', 'rating', 'status'];

    protected $casts = ['status' => 'boolean', 'rating' => 'integer'];
}
