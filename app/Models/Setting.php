<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Setting extends Model
{
    protected $fillable = ['site_name', 'logo', 'footer_logo', 'theme_color', 'font_family', 'contact_email'];
}
