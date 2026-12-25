<?php

use App\Http\Controllers\Shop\AuthController;
use App\Http\Controllers\Shop\AccountController;
use App\Http\Controllers\Shop\AddressController;
use App\Http\Controllers\Shop\CartController;
use App\Http\Controllers\Shop\CheckoutController;
use App\Http\Controllers\Shop\OrderController;
use App\Http\Controllers\Shop\PayPalController;
use App\Http\Controllers\Shop\RazorpayController;
use App\Http\Controllers\Shop\ShopController;
use App\Http\Controllers\Shop\StorePageController;
use App\Http\Controllers\Shop\WishlistController;
use App\Http\Controllers\Shop\WholesaleController;
use App\Http\Controllers\Shop\BuyerCheckoutController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\OrderManagementController;
use App\Http\Controllers\Admin\CatalogController;
use App\Http\Controllers\Admin\ContentManagementController;
use App\Http\Controllers\Admin\CredentialsController;
use App\Http\Controllers\Admin\FulfillmentController;
use App\Http\Controllers\Admin\PeopleManagementController;
use App\Http\Controllers\Admin\WholesaleManagementController;
use Illuminate\Support\Facades\Route;

// Serve public uploads on hosts where the storage symlink is unavailable.
Route::get('/storage/{path}', function (string $path) {
    abort_if(str_contains($path, '..') || str_contains($path, '\\'), 404);
    $file = storage_path('app/public/'.$path);
    abort_unless(is_file($file) && str_starts_with(mime_content_type($file), 'image/'), 404);

    return response()->file($file, ['X-Content-Type-Options' => 'nosniff']);
})->where('path', '[a-zA-Z0-9 _./-]+\.(?i:png|jpe?g|jfif|webp|gif|avif)');

// cPanel can serve the site from a different directory than Laravel's public disk.
Route::get('/store-media/{path}', function (string $path) {
    $disk = \Illuminate\Support\Facades\Storage::disk('public');
    abort_unless($disk->exists($path) && str_starts_with((string) $disk->mimeType($path), 'image/'), 404);

    return $disk->response($path, null, ['X-Content-Type-Options' => 'nosniff']);
})->where('path', '(branding|banners)/[a-zA-Z0-9 _.-]+\.(?i:png|jpe?g|gif|webp|bmp|avif)')->name('store.media');

Route::get('/', [ShopController::class, 'home'])->name('home');
Route::get('/shop', [ShopController::class, 'index'])->name('shop');
Route::get('/product/{product}', [ShopController::class, 'show'])->name('product.show');
Route::get('/about', [StorePageController::class, 'show'])->defaults('page', 'about')->name('about');
Route::get('/contact', [StorePageController::class, 'show'])->defaults('page', 'contact')->name('contact');
Route::get('/faq', [StorePageController::class, 'show'])->defaults('page', 'faq')->name('faq');
Route::get('/shipping', [StorePageController::class, 'show'])->defaults('page', 'shipping')->name('shipping');
Route::get('/returns', [StorePageController::class, 'show'])->defaults('page', 'returns')->name('returns');
Route::get('/privacy-policy', [StorePageController::class, 'show'])->defaults('page', 'privacy')->name('privacy');
Route::get('/terms', [StorePageController::class, 'show'])->defaults('page', 'terms')->name('terms');
Route::get('/wholesale', [WholesaleController::class, 'show'])->name('wholesale');
Route::post('/wholesale/request', [WholesaleController::class, 'submitRequest'])
    ->middleware('throttle:10,1')
    ->name('wholesale.request');
Route::post('/wholesale/apply', [WholesaleController::class, 'apply'])
    ->middleware(['auth', 'throttle:10,1'])
    ->name('wholesale.apply');
Route::post('/wholesale/login', [WholesaleController::class, 'login'])
    ->middleware('throttle:login')
    ->name('wholesale.login');

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:login');
    Route::post('/login/verify-otp', [AuthController::class, 'verifyLoginOtp'])
        ->middleware('throttle:login')
        ->name('login.verify-otp');
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register']);
    Route::get('/forgot-password', [AuthController::class, 'showForgotPassword'])->name('password.request');
    Route::post('/forgot-password', [AuthController::class, 'sendResetLink'])->middleware('throttle:password-reset')->name('password.email');
    Route::get('/reset-password/{token}', [AuthController::class, 'showResetPassword'])->name('password.reset');
    Route::post('/reset-password', [AuthController::class, 'resetPassword'])->middleware('throttle:password-reset')->name('password.store');
    Route::post('/register/availability', [AuthController::class, 'checkRegistrationAvailability'])
        ->middleware('throttle:60,1')
        ->name('register.availability');
    Route::get('/register/address-lookup', [AuthController::class, 'lookupAddress'])
        ->middleware('throttle:30,1')
        ->name('register.address-lookup');
});
Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

Route::post('/webhooks/razorpay', [RazorpayController::class, 'webhook'])->name('webhooks.razorpay');

Route::middleware('auth')->group(function () {
    Route::get('/account', [AccountController::class, 'show'])->name('account');
    Route::patch('/account', [AccountController::class, 'update'])->name('account.update');
    Route::get('/account/addresses', [AddressController::class, 'index'])->name('account.addresses.index');
    Route::post('/account/addresses', [AddressController::class, 'store'])->name('account.addresses.store');
    Route::patch('/account/addresses/{address}', [AddressController::class, 'update'])->name('account.addresses.update');
    Route::patch('/account/addresses/{address}/default', [AddressController::class, 'makeDefault'])->name('account.addresses.default');
    Route::delete('/account/addresses/{address}', [AddressController::class, 'destroy'])->name('account.addresses.destroy');
    Route::get('/wishlist', [WishlistController::class, 'index'])->name('wishlist.index');
    Route::post('/wishlist/{product}/toggle', [WishlistController::class, 'toggle'])->name('wishlist.toggle');
    Route::get('/track-order', [OrderController::class, 'index'])->name('track-order');
    Route::get('/orders', [OrderController::class, 'index'])->name('orders.index');
    Route::get('/orders/{order}', [OrderController::class, 'show'])->name('orders.show');
    Route::prefix('wholesale')->name('wholesale.')->controller(BuyerCheckoutController::class)->group(function () {
        Route::get('/cart', 'cart')->name('cart');
        Route::post('/cart/{id}', 'change')->whereNumber('id')->name('change');
        Route::get('/checkout', 'checkout')->name('checkout');
        Route::post('/paypal/create', 'create')->middleware('throttle:10,1')->name('create');
        Route::post('/paypal/capture', 'capture')->middleware('throttle:10,1')->name('capture');
    });
    Route::get('/wholesale/dashboard', [WholesaleController::class, 'dashboard'])->name('wholesale.dashboard');
    Route::patch('/wholesale/orders/{order}', [WholesaleController::class, 'updateSellerOrder'])->name('wholesale.orders.update');
    Route::patch('/wholesale/profile', [WholesaleController::class, 'updateProfile'])->name('wholesale.profile.update');
    Route::patch('/wholesale/password', [WholesaleController::class, 'updatePassword'])->name('wholesale.password.update');

    Route::get('/cart', [CartController::class, 'index'])->name('cart');
    Route::post('/cart', [CartController::class, 'add'])->name('cart.add');
    Route::patch('/cart/{item}', [CartController::class, 'update'])->name('cart.update');
    Route::delete('/cart/{item}', [CartController::class, 'remove'])->name('cart.remove');

    Route::get('/checkout', [CheckoutController::class, 'show'])->name('checkout');
    Route::post('/checkout/paypal/create', [PayPalController::class, 'createOrder'])->name('paypal.create');
    Route::post('/checkout/paypal/capture', [PayPalController::class, 'captureAndPlace'])->name('paypal.capture');
    Route::post('/checkout/razorpay/create', [RazorpayController::class, 'createOrder'])->middleware('throttle:10,1')->name('razorpay.create');
    Route::post('/checkout/razorpay/verify', [RazorpayController::class, 'verify'])->middleware('throttle:10,1')->name('razorpay.verify');
});

Route::middleware(['auth', 'admin'])->prefix('admin')->name('admin.')->group(function () {
    // Serve public uploads on hosts where the storage symlink is unavailable.
Route::get('/storage/{path}', function (string $path) {
    abort_if(str_contains($path, '..') || str_contains($path, '\\'), 404);
    $file = storage_path('app/public/'.$path);
    abort_unless(is_file($file) && str_starts_with(mime_content_type($file), 'image/'), 404);

    return response()->file($file, ['X-Content-Type-Options' => 'nosniff']);
})->where('path', '[a-zA-Z0-9 _./-]+\.(?i:png|jpe?g|jfif|webp|gif|avif)');

Route::get('/', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/orders', [OrderManagementController::class, 'index'])->name('orders.index');
    Route::get('/orders/{order}', [OrderManagementController::class, 'show'])->name('orders.show');
    Route::patch('/orders/{order}', [OrderManagementController::class, 'update'])->name('orders.update');

    Route::get('/products', [CatalogController::class, 'products'])->name('products.index');
    Route::get('/products/create', [CatalogController::class, 'createProduct'])->name('products.create');
    Route::post('/products', [CatalogController::class, 'storeProduct'])->name('products.store');
    Route::get('/products/{product}/edit', [CatalogController::class, 'editProduct'])->name('products.edit');
    Route::put('/products/{product}', [CatalogController::class, 'updateProduct'])->name('products.update');
    Route::delete('/products/{product}', [CatalogController::class, 'destroyProduct'])->name('products.destroy');
    Route::delete('/products/{product}/images/{image}', [CatalogController::class, 'destroyProductImage'])->name('products.images.destroy');
    Route::get('/categories', [CatalogController::class, 'categories'])->name('categories.index');
    Route::post('/categories', [CatalogController::class, 'storeCategory'])->name('categories.store');
    Route::patch('/categories/{category}', [CatalogController::class, 'updateCategory'])->name('categories.update');
    Route::delete('/categories/{category}', [CatalogController::class, 'destroyCategory'])->name('categories.destroy');
    Route::get('/brands', [CatalogController::class, 'brands'])->name('brands.index');
    Route::post('/brands', [CatalogController::class, 'storeBrand'])->name('brands.store');
    Route::patch('/brands/{brand}', [CatalogController::class, 'updateBrand'])->name('brands.update');
    Route::delete('/brands/{brand}', [CatalogController::class, 'destroyBrand'])->name('brands.destroy');

    Route::get('/pincodes', [FulfillmentController::class, 'index'])->name('pincodes.index');
    Route::post('/pincodes', [FulfillmentController::class, 'store'])->name('pincodes.store');
    Route::patch('/pincodes/{zone}', [FulfillmentController::class, 'update'])->name('pincodes.update');
    Route::delete('/pincodes/{zone}', [FulfillmentController::class, 'destroy'])->name('pincodes.destroy');

    Route::get('/banners', [ContentManagementController::class, 'banners'])->name('banners.index');
    Route::post('/banners', [ContentManagementController::class, 'storeBanner'])->name('banners.store');
    Route::patch('/banners/{banner}', [ContentManagementController::class, 'updateBanner'])->name('banners.update');
    Route::delete('/banners/{banner}', [ContentManagementController::class, 'destroyBanner'])->name('banners.destroy');
    Route::get('/testimonials', [ContentManagementController::class, 'testimonials'])->name('testimonials.index');
    Route::post('/testimonials', [ContentManagementController::class, 'storeTestimonial'])->name('testimonials.store');
    Route::patch('/testimonials/{testimonial}', [ContentManagementController::class, 'updateTestimonial'])->name('testimonials.update');
    Route::delete('/testimonials/{testimonial}', [ContentManagementController::class, 'destroyTestimonial'])->name('testimonials.destroy');
    Route::get('/settings', [ContentManagementController::class, 'settings'])->name('settings.edit');
    Route::patch('/settings', [ContentManagementController::class, 'updateSettings'])->name('settings.update');
    Route::get('/credentials', [CredentialsController::class, 'index'])->name('credentials.index');
    Route::post('/credentials', [CredentialsController::class, 'store'])->name('credentials.store');
    Route::patch('/credentials/{key}', [CredentialsController::class, 'update'])->name('credentials.update');
    Route::delete('/credentials/{key}', [CredentialsController::class, 'destroy'])->name('credentials.destroy');

    Route::get('/customers', [PeopleManagementController::class, 'customers'])->name('customers.index');
    Route::get('/customers/{user}', [PeopleManagementController::class, 'customer'])->name('customers.show');
    Route::get('/accounts', [PeopleManagementController::class, 'accounts'])->name('accounts.index');
    Route::post('/accounts', [PeopleManagementController::class, 'storeAccount'])->name('accounts.store');
    Route::patch('/accounts/{user}', [PeopleManagementController::class, 'updateAccount'])->name('accounts.update');
    Route::delete('/accounts/{user}', [PeopleManagementController::class, 'deleteAccount'])->name('accounts.destroy');
    Route::get('/sellers', [PeopleManagementController::class, 'sellers'])->name('sellers.index');
    Route::post('/sellers', [PeopleManagementController::class, 'storeSeller'])->name('sellers.store');
    Route::put('/sellers/{user}', [PeopleManagementController::class, 'updateSeller'])->name('sellers.update');
    Route::delete('/sellers/{user}', [PeopleManagementController::class, 'deleteSeller'])->name('sellers.destroy');
    Route::get('/wholesale/buyers', [PeopleManagementController::class, 'wholesaleBuyers'])->name('wholesale.buyers');
    Route::post('/wholesale/buyers', [PeopleManagementController::class, 'storeWholesaleBuyer'])->name('wholesale.buyers.store');
    Route::patch('/wholesale/buyers/{user}', [PeopleManagementController::class, 'updateWholesaleBuyerStatus'])->name('wholesale.buyers.update');
    Route::put('/wholesale/buyers/{user}', [PeopleManagementController::class, 'updateWholesaleBuyer'])->name('wholesale.buyers.details');
    Route::delete('/wholesale/buyers/{user}', [PeopleManagementController::class, 'deleteWholesaleBuyer'])->name('wholesale.buyers.destroy');
    Route::patch('/people/{user}/status', [PeopleManagementController::class, 'updateStatus'])->name('people.status');

    Route::get('/wholesale/requests', [WholesaleManagementController::class, 'requests'])->name('wholesale.requests');
    Route::patch('/wholesale/requests/{inquiry}', [WholesaleManagementController::class, 'updateRequest'])->name('wholesale.requests.update');
    Route::get('/wholesale/categories', [WholesaleManagementController::class, 'categories'])->name('wholesale.categories');
    Route::post('/wholesale/categories', [WholesaleManagementController::class, 'storeCategory'])->name('wholesale.categories.store');
    Route::patch('/wholesale/categories/{category}', [WholesaleManagementController::class, 'updateCategory'])->name('wholesale.categories.update');
    Route::delete('/wholesale/categories/{category}', [WholesaleManagementController::class, 'destroyCategory'])->name('wholesale.categories.destroy');
    Route::get('/wholesale/products', [WholesaleManagementController::class, 'products'])->name('wholesale.products');
    Route::get('/wholesale/products/create', [WholesaleManagementController::class, 'createProduct'])->name('wholesale.products.create');
    Route::post('/wholesale/products', [WholesaleManagementController::class, 'storeProduct'])->name('wholesale.products.store');
    Route::get('/wholesale/products/{product}/edit', [WholesaleManagementController::class, 'editProduct'])->name('wholesale.products.edit');
    Route::put('/wholesale/products/{product}', [WholesaleManagementController::class, 'updateProduct'])->name('wholesale.products.update');
    Route::delete('/wholesale/products/{product}', [WholesaleManagementController::class, 'destroyProduct'])->name('wholesale.products.destroy');
    Route::get('/wholesale/orders', [WholesaleManagementController::class, 'orders'])->name('wholesale.orders');
    Route::post('/wholesale/orders', [WholesaleManagementController::class, 'storeOrder'])->name('wholesale.orders.store');
    Route::patch('/wholesale/orders/{order}', [WholesaleManagementController::class, 'updateOrder'])->name('wholesale.orders.update');
});
