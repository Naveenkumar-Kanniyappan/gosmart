<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Banner extends Model
{
    public const PAGES = [
        'home' => 'Home', 'about' => 'About us', 'shop' => 'Shop & categories',
        'product.show' => 'Product details', 'contact' => 'Contact', 'faq' => 'FAQ',
        'shipping' => 'Shipping', 'returns' => 'Returns', 'privacy' => 'Privacy policy',
        'terms' => 'Terms', 'wholesale' => 'Wholesale buyers', 'wholesale.cart' => 'Wholesale cart',
        'wholesale.checkout' => 'Wholesale checkout', 'wholesale.dashboard' => 'Seller dashboard',
        'login' => 'Sign in', 'register' => 'Registration', 'password.request' => 'Forgot password',
        'password.reset' => 'Reset password', 'account' => 'My account',
        'account.addresses.index' => 'Addresses', 'wishlist.index' => 'Wishlist',
        'cart' => 'Cart', 'checkout' => 'Checkout', 'track-order' => 'Track order',
        'orders.index' => 'Orders', 'orders.show' => 'Order details',
    ];

    public static function forPage(string $page)
    {
        $rows = static::where('page', $page)->orderBy('sort_order')->orderBy('id')->get();
        if ($page === 'home' && $rows->isEmpty()) {
            return collect([1, 2, 3])->map(fn ($n) => (object) [
                'image' => "assets/assets/banner $n.png", 'link' => route('shop'), 'title' => "Gosgmart offers $n",
            ]);
        }

        return $rows->where('status', true)->filter(fn ($row) => \App\Services\StoreImage::url($row->image));
    }

    protected $fillable = ['page', 'title', 'image', 'link', 'sort_order', 'status'];

    protected $casts = ['status' => 'boolean'];
}
