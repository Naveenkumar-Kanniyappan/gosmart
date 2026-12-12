<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use Notifiable;

    protected $fillable = ['name', 'username', 'email', 'phone', 'password', 'role', 'is_active'];
    protected $hidden = ['password', 'remember_token'];
    protected $casts = ['password' => 'hashed', 'is_active' => 'boolean'];

    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    public function cartItems()
    {
        return $this->hasMany(CartItem::class);
    }

    public function wishlistItems()
    {
        return $this->hasMany(WishlistItem::class);
    }

    public function addresses()
    {
        return $this->hasMany(UserAddress::class);
    }

    public function orders()
    {
        return $this->hasMany(Order::class);
    }

    public function wholesaleRequests()
    {
        return $this->hasMany(WholesaleRequest::class);
    }

    public function wholesaleProfile()
    {
        return $this->hasOne(WholesaleSellerProfile::class);
    }

    public function wholesaleProducts()
    {
        return $this->belongsToMany(WholesaleProduct::class, 'wholesale_seller_products', 'seller_id', 'product_id');
    }

    public function wholesaleOrders()
    {
        return $this->hasMany(WholesaleOrder::class, 'seller_id');
    }
}
