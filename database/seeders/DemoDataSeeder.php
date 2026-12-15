<?php

namespace Database\Seeders;

use App\Models\DeliveryTracking;
use App\Models\Order;
use App\Models\PaymentIncident;
use App\Models\PincodeZone;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\User;
use App\Models\UserAddress;
use App\Models\WholesaleCategory;
use App\Models\WholesaleOrder;
use App\Models\WholesaleProduct;
use App\Models\WholesaleRequest;
use App\Models\WishlistItem;
use App\Models\CartItem;
use App\Models\Category;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Sample data so every storefront, admin and wholesale page has something to show.
 *
 * Run: php artisan db:seed --class=DemoDataSeeder
 *
 * - Includes a starter catalog when the products table is empty.
 * - Safe to re-run: rows are keyed by email, postal code, SKU or order reference, so nothing duplicates.
 * - Demo accounts get DEMO_PASSWORD from .env, or a random password when it is not set.
 * - Refuses to run in production.
 */
class DemoDataSeeder extends Seeder
{
    private const ZONES = [
        ['408701', 'Standard', 2, 5.00],
        ['018956', 'Central', 1, 3.50],
        ['238859', 'Central', 1, 3.50],
        ['310145', 'Standard', 2, 4.00],
        ['520201', 'East', 3, 4.50],
        ['640501', 'West', 3, 4.50],
        ['730888', 'North', 4, 6.00],
        ['819663', 'Remote', 5, 8.00],
    ];

    private const CUSTOMERS = [
        ['Priya Raman', 'priya.raman', '+65 81234501', 'Blk 21 Tampines Ave 1', '#05-112', '520201'],
        ['Arjun Mehta', 'arjun.mehta', '+65 81234502', '8 Marina Boulevard', '#12-03', '018956'],
        ['Lim Wei Ling', 'lim.weiling', '+65 81234503', '391 Orchard Road', '#08-21', '238859'],
        ['Daniel Tan', 'daniel.tan', '+65 81234504', 'Blk 145 Toa Payoh Lor 2', '#11-40', '310145'],
        ['Siti Nurhaliza', 'siti.nur', '+65 81234505', 'Blk 501 Jurong West St 51', '#03-77', '640501'],
        ['Rahul Krishnan', 'rahul.k', '+65 81234506', 'Blk 888 Woodlands Dr 50', '#07-15', '730888'],
        ['Emily Wong', 'emily.wong', '+65 81234507', '10 Changi Airport Rd', 'Unit 2', '819663'],
        ['Karthik Subramanian', 'karthik.s', '+65 81234508', '3007 Ubi Road 1', '#06-428', '408701'],
        ['Grace Ho', 'grace.ho', '+65 81234509', 'Blk 21 Tampines Ave 1', '#09-210', '520201'],
        ['Mohamed Faizal', 'm.faizal', '+65 81234510', '1 Raffles Place', '#20-01', '018956'],
    ];

    private const SELLERS = [
        ['FreshFarm Traders', 'freshfarm', '+65 91110001', 'FreshFarm Traders Pte Ltd', '12 Pasir Panjang Rd, Wholesale Centre, S118489'],
        ['Golden Grains Supply', 'goldengrains', '+65 91110002', 'Golden Grains Supply', '25 Senoko Way, S758047'],
        ['NutHouse Distributors', 'nuthouse', '+65 91110003', 'NutHouse Distributors', '61 Kaki Bukit Ave 1, #02-10, S417943'],
    ];

    private const WHOLESALE_CATEGORIES = ['Fresh Produce', 'Grains & Pulses', 'Dry Fruits', 'Beverages'];

    /** [category, name, sku, price, moq, stock, image, seller usernames, tiers [min, max, price]] */
    private const WHOLESALE_PRODUCTS = [
        ['Fresh Produce', 'Fuji Apple Crate (18 kg)', 'WS-APL-018', 42.00, 5, 240, '1786960657_APPLE.jpg', ['freshfarm'], [[5, 19, 42.00], [20, 49, 39.50], [50, null, 37.00]]],
        ['Fresh Produce', 'Robusta Banana Box (13 kg)', 'WS-BAN-013', 18.50, 10, 400, '1786960483_BANANA.jpg', ['freshfarm'], [[10, 49, 18.50], [50, null, 16.90]]],
        ['Fresh Produce', 'Navel Orange Carton (15 kg)', 'WS-ORG-015', 31.00, 5, 180, '1786960513_Orange.jpg', ['freshfarm'], [[5, 24, 31.00], [25, null, 28.75]]],
        ['Fresh Produce', 'Bangalore Tomato Crate (10 kg)', 'WS-TOM-010', 12.80, 10, 0, '1788602581_Bangalore Tomato.jpg', ['freshfarm'], []],
        ['Fresh Produce', 'Big Onion Sack (25 kg)', 'WS-ONI-025', 21.00, 4, 150, '1788710869_Big onion.jpg', ['freshfarm', 'goldengrains'], [[4, 19, 21.00], [20, null, 19.20]]],
        ['Grains & Pulses', 'Idly Rice Bag (25 kg)', 'WS-RIC-025', 34.00, 4, 300, '1788711554_Idly Rice.jpg', ['goldengrains'], [[4, 19, 34.00], [20, 99, 32.00], [100, null, 30.50]]],
        ['Grains & Pulses', 'Toor Dal Bag (30 kg)', 'WS-TDL-030', 88.00, 2, 120, '1788711646_Tool dal.jpg', ['goldengrains'], [[2, 9, 88.00], [10, null, 83.00]]],
        ['Grains & Pulses', 'Channa Dal Bag (30 kg)', 'WS-CDL-030', 72.00, 2, 95, '1788711707_Channa dal.jpg', ['goldengrains'], [[2, 9, 72.00], [10, null, 68.50]]],
        ['Grains & Pulses', 'Moong Dal Bag (30 kg)', 'WS-MDL-030', 79.00, 2, 60, '1788711756_moong dal.jpg', ['goldengrains'], []],
        ['Dry Fruits', 'Cashew W240 Tin (10 kg)', 'WS-CSH-010', 145.00, 1, 70, '1786960014_cashew nuts.jpg', ['nuthouse'], [[1, 4, 145.00], [5, null, 138.00]]],
        ['Dry Fruits', 'California Almond Carton (11 kg)', 'WS-ALM-011', 119.00, 1, 85, '1786960564_Almond nuts.jpg', ['nuthouse'], [[1, 4, 119.00], [5, null, 112.00]]],
        ['Dry Fruits', 'Golden Raisins Box (10 kg)', 'WS-RSN-010', 46.00, 2, 110, '1788711320_Raisins.jpg', ['nuthouse'], [[2, 9, 46.00], [10, null, 42.50]]],
        ['Dry Fruits', 'Walnut Kernel Carton (10 kg)', 'WS-WAL-010', 132.00, 1, 40, '1788711378_walnut.jpg', ['nuthouse'], []],
        ['Beverages', 'Orange Soda Can Tray (24 x 330 ml)', 'WS-SOD-024', 14.40, 10, 500, '1787905334_Fanta.jpg', ['freshfarm', 'nuthouse'], [[10, 49, 14.40], [50, null, 13.20]]],
    ];

    private const ORDER_STATUSES = ['pending', 'processing', 'shipped', 'delivered', 'cancelled'];

    private const LOCATIONS = [
        'processing' => 'Gosgmart Warehouse, Ubi',
        'shipped' => 'Out for delivery',
        'delivered' => 'Delivered at doorstep',
    ];

    private string $password;

    private ?int $adminId;

    public function run(): void
    {
        if (app()->environment('production')) {
            $this->command?->error('DemoDataSeeder will not run in production.');

            return;
        }

        // Fixed seed: the same picks every run, so re-runs stay stable.
        mt_srand(20261212);
        $this->password = env('DEMO_PASSWORD') ?: Str::random(32);
        $this->adminId = User::where('role', 'admin')->value('id');

        Model::unguarded(fn () => DB::transaction(function () {
            $this->seedRetailCatalog();
            $this->seedZones();
            $customers = $this->seedCustomers();
            $this->seedWishlistsAndCarts($customers);
            $this->seedOrders($customers);
            $this->seedPaymentIncidents($customers);
            $sellers = $this->seedSellers();
            $this->seedWholesaleCatalog($sellers);
            $this->seedWholesaleOrders($sellers);
            $this->seedWholesaleRequests($customers);
        }));

        $this->command?->info('Demo data ready.');
        $this->command?->line(env('DEMO_PASSWORD')
            ? 'Demo customers and sellers use DEMO_PASSWORD from .env.'
            : 'Demo accounts have random passwords. Set DEMO_PASSWORD in .env and re-run to log in as them.');
    }

    public function previewCatalog(): void
    {
        abort_unless(app()->environment('local', 'testing'), 403);
        $this->password = Str::random(32);
        DB::transaction(function () {
            $this->seedRetailCatalog();
            $this->seedZones();
            $this->seedWholesaleCatalog($this->seedSellers());

            // Local sample packs use the bundled photos and prices.
            foreach (range(2, 26) as $packs) {
                foreach (self::WHOLESALE_PRODUCTS as [$category, $name, $sku, $price, , $stock, $image]) {
                    $base = Product::whereSlug(Str::slug('demo-'.$sku))->firstOrFail();
                    Product::firstOrCreate(['slug' => $base->slug.'-'.$packs], [
                        'category_id' => $base->category_id,
                        'name' => "$name - $packs packs (demo)",
                        'description' => 'Local preview listing only.',
                        'image' => 'assets/assets/products/'.$image,
                        'offer_price' => $price * $packs,
                        'original_price' => round($price * $packs * 1.15, 2),
                        'unit_amount' => $packs, 'unit' => 'packs',
                        'qty' => intdiv($stock, $packs), 'status' => true,
                    ]);
                }
            }
        });
    }

    private function seedRetailCatalog(): void
    {
        foreach (self::WHOLESALE_PRODUCTS as $demoProduct) {
            [$categoryName, $name, $sku, $price, , $stock, $image] = $demoProduct;
            $category = Category::firstOrCreate(
                ['slug' => Str::slug($categoryName)],
                ['name' => $categoryName, 'status' => true],
            );
            $imagePath = 'assets/assets/products/'.$image;

            Product::firstOrCreate(['slug' => Str::slug('demo-'.$sku)], [
                'category_id' => $category->id,
                'name' => $name,
                'description' => "Demo retail listing for {$name}.",
                'image' => is_file(public_path($imagePath)) ? $imagePath : null,
                'original_price' => round($price * 1.15, 2),
                'offer_price' => $price,
                'unit_amount' => 1,
                'unit' => 'pack',
                'qty' => $stock,
                'status' => true,
            ]);
        }
    }

    private function seedZones(): void
    {
        foreach (self::ZONES as [$pincode, $zone, $days, $charge]) {
            PincodeZone::firstOrCreate(['pincode' => $pincode], [
                'zone_type' => $zone,
                'delivery_days' => $days,
                'shipping_charge' => $charge,
                'delivery_slots' => '09:00-12:00,16:00-18:00,19:00-21:30',
            ]);
        }
    }

    /** Demo customers plus every existing customer account, so the logged-in user also sees data. */
    private function seedCustomers()
    {
        foreach (self::CUSTOMERS as $i => [$name, $username, $phone, $line1, $line2, $pin]) {
            $user = User::firstOrNew(['email' => $username.'@demo.gosgmart.test']);
            $isNew = ! $user->exists;
            $user->fill(['name' => $name, 'username' => $username, 'phone' => $phone, 'role' => 'customer', 'is_active' => $i !== 9]);
            if ($isNew || env('DEMO_PASSWORD')) {
                $user->password = $this->password;
            }
            if ($isNew) {
                $user->created_at = now()->subDays(150 - $i * 12);
            }
            $user->save();

            UserAddress::firstOrCreate(
                ['user_id' => $user->id, 'postal_code' => $pin],
                ['address_line1' => $line1, 'address_line2' => $line2, 'is_default' => true]
            );
        }

        // Existing customers without an address get one so their orders have a delivery address.
        $customers = User::where('role', 'customer')->get();
        foreach ($customers as $customer) {
            if (! $customer->addresses()->exists()) {
                $customer->addresses()->create([
                    'address_line1' => '3007 Ubi Road 1', 'address_line2' => '#06-428', 'postal_code' => '408701', 'is_default' => true,
                ]);
            }
        }

        return $customers;
    }

    private function seedWishlistsAndCarts($customers): void
    {
        $productIds = Product::where('status', true)->pluck('id')->all();

        foreach ($customers as $customer) {
            // Top up only short wishlists, so re-runs don't keep adding random products.
            $missing = 4 - $customer->wishlistItems()->count();
            foreach ($this->pick($productIds, $missing > 0 ? $missing + mt_rand(0, 3) : 0) as $productId) {
                WishlistItem::firstOrCreate(['user_id' => $customer->id, 'product_id' => $productId]);
            }

            // Only demo accounts get a cart; a real user's cart is left as they had it.
            if (! str_ends_with($customer->email, '@demo.gosgmart.test') || $customer->cartItems()->exists()) {
                continue;
            }
            foreach ($this->pick($this->simpleProductIds(), mt_rand(1, 3)) as $productId) {
                CartItem::create(['user_id' => $customer->id, 'product_id' => $productId, 'variant_id' => null, 'qty' => mt_rand(1, 3)]);
            }
        }
    }

    private function seedOrders($customers): void
    {
        $gstRate = (float) config('shop.gst_rate', 0.09);
        $simple = Product::whereIn('id', $this->simpleProductIds())->where('status', true)->where('offer_price', '<', 60)->get(['id', 'name', 'offer_price']);
        $variants = ProductVariant::with('product:id,name')->where('status', true)->get();
        $zones = PincodeZone::all()->keyBy('pincode');

        if ($simple->isEmpty() && $variants->isEmpty()) {
            $this->command?->warn('No active retail products or variants; skipping demo orders.');

            return;
        }

        foreach ($customers as $customer) {
            $address = $customer->addresses()->orderByDesc('is_default')->first();
            $zone = $zones[$address->postal_code] ?? $zones['408701'];
            // Seed each customer once: picks are random, so a partial re-seed would add different orders.
            if (Order::where('user_id', $customer->id)->where('paypal_order_id', 'like', 'DEMO-%')->exists()) {
                continue;
            }
            $orderCount = mt_rand(3, 5);

            for ($n = 1; $n <= $orderCount; $n++) {
                $ref = sprintf('DEMO-%d-%02d', $customer->id, $n);

                // Older orders are finished; the newest ones are still in progress.
                $placedAt = Carbon::now()->subDays(($orderCount - $n) * mt_rand(12, 25) + mt_rand(0, 3))->setTime(mt_rand(8, 21), mt_rand(0, 59));
                $ageDays = $placedAt->diffInDays(now());
                $status = match (true) {
                    mt_rand(1, 10) === 1 => 'cancelled',
                    $ageDays > 7 => 'delivered',
                    $ageDays > 3 => 'shipped',
                    default => self::ORDER_STATUSES[mt_rand(0, 2)],
                };

                $lines = [];
                if ($simple->isNotEmpty()) {
                    foreach ($this->pick(range(0, $simple->count() - 1), mt_rand(1, 3)) as $idx) {
                        $p = $simple[$idx];
                        $lines[] = ['product_id' => $p->id, 'variant_id' => null, 'product_name' => $p->name, 'variant_label' => null, 'qty' => mt_rand(1, 4), 'price' => (float) $p->offer_price];
                    }
                }
                if ($variants->isNotEmpty() && ($simple->isEmpty() || mt_rand(0, 1))) {
                    $v = $variants[mt_rand(0, $variants->count() - 1)];
                    $lines[] = ['product_id' => $v->product_id, 'variant_id' => $v->id, 'product_name' => $v->product->name, 'variant_label' => $v->label, 'qty' => mt_rand(1, 2), 'price' => (float) $v->price];
                }

                // Same arithmetic as CartTotals: sum, then round once.
                $subtotal = round(array_sum(array_map(fn ($l) => $l['price'] * $l['qty'], $lines)), 2);
                $gst = round($subtotal * $gstRate, 2);
                $shipping = (float) $zone->shipping_charge;
                $estimated = $placedAt->copy()->addDays($zone->delivery_days);

                $order = Order::create([
                    'user_id' => $customer->id,
                    'subtotal' => $subtotal,
                    'shipping_charge' => $shipping,
                    'gst' => $gst,
                    'grand_total' => round($subtotal + $shipping + $gst, 2),
                    'currency' => config('paypal.currency', 'USD'),
                    'status' => $status,
                    'payment_method' => 'paypal',
                    'payment_status' => $status === 'pending' && $n % 2 ? 'pending' : 'completed',
                    'paypal_order_id' => $ref,
                    'paypal_capture_id' => $ref.'-CAP',
                    'shipping_address' => $address->address_line1.($address->address_line2 ? ', '.$address->address_line2 : '').' - '.$address->postal_code.', Singapore',
                    'pincode' => $address->postal_code,
                    'delivery_zone' => $zone->zone_type,
                    'delivery_slot' => $zone->slotList()[mt_rand(0, count($zone->slotList()) - 1)] ?? null,
                    'estimated_delivery_date' => $estimated->toDateString(),
                    'actual_delivery_date' => $status === 'delivered' ? $estimated->copy()->subDays(mt_rand(0, 1))->max($placedAt)->toDateString() : null,
                    'expected_delivery_days' => $zone->delivery_days,
                    'customer_phone' => $customer->phone ?: '+65 80000000',
                    'created_at' => $placedAt,
                    'updated_at' => $placedAt,
                ]);
                foreach ($lines as $line) {
                    $order->items()->create($line + ['created_at' => $placedAt, 'updated_at' => $placedAt]);
                }
                $this->seedTracking($order, $placedAt);
            }
        }
    }

    /** Tracking history matching the order's current status, like the admin update flow writes it. */
    private function seedTracking(Order $order, Carbon $placedAt): void
    {
        $events = [['pending', null, 'Order placed successfully.', $placedAt, null]];
        if ($order->status === 'cancelled') {
            $events[] = ['cancelled', null, 'Order cancelled at customer request. Payment refunded.', $placedAt->copy()->addHours(5), $this->adminId];
        } else {
            $steps = ['processing' => 'Order is being packed.', 'shipped' => 'Handed over to the delivery partner.', 'delivered' => 'Delivered. Thank you for shopping with us!'];
            $reached = array_search($order->status, self::ORDER_STATUSES, true);
            $at = $placedAt->copy();
            foreach ($steps as $status => $note) {
                if (array_search($status, self::ORDER_STATUSES, true) > $reached) {
                    break;
                }
                $at = $status === 'delivered' && $order->actual_delivery_date
                    ? $order->actual_delivery_date->copy()->setTime(mt_rand(16, 21), mt_rand(0, 59))->max($at->copy()->addHour())
                    : $at->copy()->addHours(mt_rand(3, 20));
                $events[] = [$status, self::LOCATIONS[$status], $note, $at, $this->adminId];
            }
        }

        foreach ($events as [$status, $location, $notes, $at, $by]) {
            DeliveryTracking::create([
                'order_id' => $order->id, 'updated_by' => $by, 'status' => $status,
                'current_location' => $location, 'notes' => $notes, 'tracked_at' => $at,
                'created_at' => $at, 'updated_at' => $at,
            ]);
        }
    }

    private function seedPaymentIncidents($customers): void
    {
        $rows = [
            ['DEMO-INC-01', 24.67, 'Stock changed while placing the order.', false],
            ['DEMO-INC-02', 58.10, 'Database timeout while saving the order. Refunded via PayPal.', true],
        ];
        foreach ($rows as $i => [$ref, $amount, $reason, $resolved]) {
            PaymentIncident::firstOrCreate(['paypal_order_id' => $ref], [
                'user_id' => $customers[$i % $customers->count()]->id,
                'paypal_capture_id' => $ref.'-CAP',
                'amount' => $amount,
                'reason' => $reason,
                'resolved' => $resolved,
                'created_at' => now()->subDays(3 + $i * 9),
            ]);
        }
    }

    private function seedSellers()
    {
        $sellers = collect();
        foreach (self::SELLERS as [$name, $username, $phone, $store, $address]) {
            $user = User::firstOrNew(['email' => $username.'@demo.gosgmart.test']);
            $isNew = ! $user->exists;
            $user->fill(['name' => $name, 'username' => $username, 'phone' => $phone, 'role' => 'wholesale_seller', 'is_active' => true]);
            if ($isNew || env('DEMO_PASSWORD')) {
                $user->password = $this->password;
            }
            $user->save();
            $user->wholesaleProfile()->firstOrCreate([], ['store_name' => $store, 'store_address' => $address]);
            $sellers[$username] = $user;
        }

        return $sellers;
    }

    private function seedWholesaleCatalog($sellers): void
    {
        $categories = collect(self::WHOLESALE_CATEGORIES)->mapWithKeys(fn ($name) => [
            $name => WholesaleCategory::firstOrCreate(['slug' => Str::slug($name)], ['name' => $name, 'status' => true]),
        ]);

        foreach (self::WHOLESALE_PRODUCTS as [$category, $name, $sku, $price, $moq, $stock, $image, $sellerKeys, $tiers]) {
            $product = WholesaleProduct::firstOrCreate(['sku' => $sku], [
                'category_id' => $categories[$category]->id,
                'name' => $name,
                'description' => "Bulk pack of {$name}. Sourced fresh and packed for restaurants, caterers and retailers.",
                'wholesale_price' => $price,
                'minimum_order_quantity' => $moq,
                'stock' => $stock,
                'status' => true,
            ]);
            if (! $product->wasRecentlyCreated) {
                continue;
            }

            foreach ($tiers as [$min, $max, $unit]) {
                $product->pricingTiers()->create(['min_quantity' => $min, 'max_quantity' => $max, 'unit_price' => $unit]);
            }
            $product->sellers()->syncWithoutDetaching(collect($sellerKeys)->map(fn ($k) => $sellers[$k]->id)->all());

            // Wholesale pages read images from the public disk (asset('storage/...')), so copy a catalog photo there.
            $source = public_path('assets/assets/products/'.$image);
            if (is_file($source)) {
                $path = 'wholesale/products/demo-'.Str::lower($sku).'.'.pathinfo($image, PATHINFO_EXTENSION);
                Storage::disk('public')->put($path, file_get_contents($source));
                $product->images()->create(['image_path' => $path, 'is_primary' => true]);
            }
        }
    }

    private function seedWholesaleOrders($sellers): void
    {
        $buyers = [
            ['Spice Route Restaurant', 'orders@spiceroute.demo', '+65 62001001', '45 Race Course Rd, S218561'],
            ['Little India Caterers', 'buy@licaterers.demo', '+65 62001002', '12 Dunlop St, S209344'],
            ['Tampines Mini Mart', 'tampinesmart@demo.test', '+65 62001003', 'Blk 201 Tampines St 21, #01-1150, S520201'],
            ['Ocean View Hotel', 'purchasing@oceanview.demo', '+65 62001004', '1 Siloso Rd, Sentosa, S099981'],
            ['Kopi Corner Cafe', null, '+65 62001005', 'Blk 34 Whampoa West, #01-21, S330034'],
        ];
        $statuses = ['delivered', 'delivered', 'shipped', 'processing', 'pending', 'delivered', 'cancelled', 'pending'];
        $number = 0;

        foreach ($sellers as $seller) {
            $products = $seller->wholesaleProducts()->with('pricingTiers')->where('stock', '>', 0)->get();
            if ($products->isEmpty()) {
                continue;
            }
            for ($i = 0; $i < 6; $i++) {
                $orderNumber = sprintf('WH-DEMO-%04d', ++$number);
                if (WholesaleOrder::where('order_number', $orderNumber)->exists()) {
                    continue;
                }
                [$buyer, $email, $phone, $address] = $buyers[$number % count($buyers)];
                $placedAt = now()->subDays(($i * 17 + $number * 3) % 170 + 1)->setTime(mt_rand(9, 18), mt_rand(0, 59));

                $order = WholesaleOrder::create([
                    'seller_id' => $seller->id, 'order_number' => $orderNumber,
                    'customer_name' => $buyer, 'customer_email' => $email, 'customer_phone' => $phone, 'customer_address' => $address,
                    'subtotal' => 0, 'status' => $statuses[$number % count($statuses)],
                    'created_at' => $placedAt, 'updated_at' => $placedAt,
                ]);

                $subtotal = 0;
                foreach ($this->pick(range(0, $products->count() - 1), min(mt_rand(1, 3), $products->count())) as $idx) {
                    $product = $products[$idx];
                    $qty = $product->minimum_order_quantity * mt_rand(1, 4);
                    // Same tier lookup as WholesaleManagementController::storeOrder.
                    $tier = $product->pricingTiers
                        ->filter(fn ($t) => $t->min_quantity <= $qty && ($t->max_quantity === null || $t->max_quantity >= $qty))
                        ->sortByDesc('min_quantity')->first();
                    $unit = (float) ($tier?->unit_price ?? $product->wholesale_price);
                    $lineTotal = round($unit * $qty, 2);
                    $order->items()->create([
                        'product_id' => $product->id, 'product_name' => $product->name, 'sku' => $product->sku,
                        'quantity' => $qty, 'unit_price' => $unit, 'line_total' => $lineTotal,
                        'created_at' => $placedAt, 'updated_at' => $placedAt,
                    ]);
                    $subtotal += $lineTotal;
                }
                $order->timestamps = false;
                $order->update(['subtotal' => round($subtotal, 2)]);
            }
        }
    }

    private function seedWholesaleRequests($customers): void
    {
        $rows = [
            ['Spice Route Restaurant', 'Anand Pillai', 'anand@spiceroute.demo', 'Rice, toor dal, onions', '200 kg per week', 'pending', null],
            ['Tampines Mini Mart', 'Grace Ho', 'grace.ho@demo.gosgmart.test', 'Fresh fruits and soft drinks', '50 cartons per month', 'pending', null],
            ['Ocean View Hotel', 'Marcus Lee', 'purchasing@oceanview.demo', 'Dry fruits for banquets', '30 kg per month', 'approved', 'Approved. Assigned to NutHouse Distributors.'],
            ['Quick Bites Food Truck', 'Hafiz Rahman', 'hafiz@quickbites.demo', 'Potatoes and onions', '40 kg per week', 'rejected', 'Volume below wholesale minimum. Please use the retail store.'],
            ['Little India Caterers', 'Meena Kumar', 'buy@licaterers.demo', 'Channa dal, moong dal, cashew', '150 kg per month', 'approved', 'Approved for monthly supply.'],
        ];
        foreach ($rows as $i => [$business, $contact, $email, $products, $qty, $status, $notes]) {
            WholesaleRequest::firstOrCreate(['email' => $email, 'business_name' => $business], [
                'user_id' => $customers->firstWhere('email', $email)?->id,
                'contact_name' => $contact,
                'phone' => sprintf('+65 6300%04d', $i + 1),
                'products' => $products,
                'estimated_quantity' => $qty,
                'delivery_location' => 'Singapore',
                'notes' => $i % 2 ? 'Prefer morning deliveries.' : null,
                'status' => $status,
                'admin_notes' => $notes,
                'created_at' => now()->subDays(2 + $i * 6),
            ]);
        }
    }

    /** Products without active variants (variant products must be ordered through a variant). */
    private function simpleProductIds(): array
    {
        static $ids;

        return $ids ??= Product::whereDoesntHave('activeVariants')->where('qty', '>', 0)->pluck('id')->all();
    }

    private function pick(array $items, int $count): array
    {
        $count = min($count, count($items));
        $keys = $count ? (array) array_rand($items, $count) : [];

        return array_map(fn ($k) => $items[$k], $keys);
    }
}
