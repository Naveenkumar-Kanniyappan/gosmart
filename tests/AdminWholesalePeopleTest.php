<?php

use App\Models\Order;
use App\Models\User;
use App\Models\WholesaleOrder;
use Illuminate\Foundation\Testing\TestCase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;

class AdminWholesalePeopleTest extends TestCase
{
    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->app['env'] = 'testing';
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:',
            'database.connections.sqlite.url' => null, 'session.driver' => 'array', 'cache.default' => 'array',
            'hashing.bcrypt.rounds' => 4]);
        Http::preventStrayRequests();
        $this->withoutMockingConsoleOutput();
        $this->artisan('migrate');
        $this->admin = User::create(['name' => 'Admin', 'email' => 'admin@example.test', 'password' => 'samplepassword',
            'role' => 'admin', 'is_active' => true]);
    }

    private function buyerData(array $overrides = []): array
    {
        return $overrides + ['name' => 'Asha', 'wholesale_business_name' => 'Asha Traders', 'email' => 'asha@example.test',
            'phone' => '+6581234567', 'password' => 'buyerpass1', 'password_confirmation' => 'buyerpass1'];
    }

    private function createBuyer(array $overrides = []): User
    {
        $this->actingAs($this->admin)->post('/admin/wholesale/buyers', $this->buyerData($overrides))->assertSessionHasNoErrors();

        return User::where('email', $overrides['email'] ?? 'asha@example.test')->firstOrFail();
    }

    private function sellerData(array $overrides = []): array
    {
        return $overrides + ['name' => 'Kumar', 'username' => 'kumar', 'email' => 'kumar@example.test', 'phone' => '+6590000000',
            'store_name' => 'Kumar Supplies', 'store_address' => '1 Market St', 'password' => 'sellerpass1', 'password_confirmation' => 'sellerpass1'];
    }

    private function createSeller(array $overrides = []): User
    {
        $this->actingAs($this->admin)->post('/admin/sellers', $this->sellerData($overrides))->assertSessionHasNoErrors();

        return User::where('email', $overrides['email'] ?? 'kumar@example.test')->firstOrFail();
    }

    public function test_admin_creates_lists_filters_and_searches_buyers(): void
    {
        $buyer = $this->createBuyer();
        $this->assertSame('customer', $buyer->role);
        $this->assertSame('approved', $buyer->wholesale_buyer_status);
        $this->assertTrue($buyer->is_active);
        $this->assertTrue(Hash::check('buyerpass1', $buyer->password));

        User::create(['name' => 'Ravi', 'email' => 'ravi@example.test', 'password' => 'x', 'role' => 'customer', 'is_active' => true,
            'wholesale_business_name' => 'Ravi Foods', 'wholesale_buyer_status' => 'pending', 'phone' => '+919876543210']);
        User::create(['name' => 'Retail Only', 'email' => 'retail@example.test', 'password' => 'x', 'role' => 'customer', 'is_active' => true]);

        $this->get('/admin/wholesale/buyers')->assertOk()->assertSee('Asha Traders')->assertSee('Ravi Foods')->assertDontSee('Retail Only')
            ->assertSee('id="create-buyer"', false)->assertSee('id="edit-buyer-'.$buyer->id.'"', false);
        $this->get('/admin/wholesale/buyers?status=pending')->assertSee('Ravi Foods')->assertDontSee('Asha Traders');
        $this->get('/admin/wholesale/buyers?q=8123')->assertSee('Asha Traders')->assertDontSee('Ravi Foods');
    }

    public function test_buyer_validation(): void
    {
        $this->actingAs($this->admin);
        $this->post('/admin/wholesale/buyers', $this->buyerData(['phone' => '12345']))->assertSessionHasErrors('phone');
        $this->post('/admin/wholesale/buyers', $this->buyerData(['wholesale_business_name' => '']))->assertSessionHasErrors('wholesale_business_name');
        $this->post('/admin/wholesale/buyers', $this->buyerData(['password_confirmation' => 'nope']))->assertSessionHasErrors('password');
        $this->post('/admin/wholesale/buyers', $this->buyerData(['email' => 'admin@example.test']))->assertSessionHasErrors('email');
        $this->assertSame(0, User::whereNotNull('wholesale_buyer_status')->count());

        $this->createBuyer();
        // Same number in another format is still the same phone.
        $this->post('/admin/wholesale/buyers', $this->buyerData(['email' => 'other@example.test', 'phone' => '+65 8123 4567']))->assertSessionHasErrors('phone');
    }

    public function test_admin_updates_buyer_and_keeps_password_when_blank(): void
    {
        $buyer = $this->createBuyer();
        $update = $this->buyerData(['name' => 'Asha K', 'wholesale_business_name' => 'Asha Wholesale', 'wholesale_buyer_status' => 'rejected',
            'is_active' => '0', 'password' => '', 'password_confirmation' => '']);
        $this->put('/admin/wholesale/buyers/'.$buyer->id, $update)->assertSessionHasNoErrors();
        $buyer->refresh();
        $this->assertSame('Asha K', $buyer->name);
        $this->assertSame('Asha Wholesale', $buyer->wholesale_business_name);
        $this->assertSame('rejected', $buyer->wholesale_buyer_status);
        $this->assertFalse($buyer->is_active);
        $this->assertTrue(Hash::check('buyerpass1', $buyer->password), 'blank password keeps the old one');

        $this->put('/admin/wholesale/buyers/'.$buyer->id, ['wholesale_buyer_status' => 'vip'] + $update)->assertSessionHasErrors('wholesale_buyer_status');
        $this->put('/admin/wholesale/buyers/'.$buyer->id, ['password' => 'newpass12', 'password_confirmation' => 'newpass12'] + $update)->assertSessionHasNoErrors();
        $this->assertTrue(Hash::check('newpass12', $buyer->fresh()->password));

        // Quick approve/reject buttons still work.
        $this->patch('/admin/wholesale/buyers/'.$buyer->id, ['status' => 'approved'])->assertSessionHasNoErrors();
        $this->assertSame('approved', $buyer->fresh()->wholesale_buyer_status);
    }

    public function test_buyer_delete_rules(): void
    {
        $buyer = $this->createBuyer();
        $this->delete('/admin/wholesale/buyers/'.$buyer->id)->assertSessionHasNoErrors();
        $this->assertNull($buyer->fresh());

        $withOrders = $this->createBuyer(['email' => 'orders@example.test', 'phone' => '+6589999999']);
        Order::create(['user_id' => $withOrders->id, 'subtotal' => 10, 'grand_total' => 10, 'shipping_address' => 'X',
            'pincode' => '408701', 'estimated_delivery_date' => now()->toDateString(), 'customer_phone' => '+6589999999']);
        $this->delete('/admin/wholesale/buyers/'.$withOrders->id)->assertSessionHasErrors('buyer');
        $this->assertNotNull($withOrders->fresh());

        $retail = User::create(['name' => 'Retail', 'email' => 'retail@example.test', 'password' => 'x', 'role' => 'customer', 'is_active' => true]);
        $this->put('/admin/wholesale/buyers/'.$retail->id, $this->buyerData(['email' => 'retail@example.test', 'phone' => '+6580000002',
            'wholesale_buyer_status' => 'approved', 'is_active' => '1']))->assertNotFound();
        $this->delete('/admin/wholesale/buyers/'.$retail->id)->assertNotFound();
    }

    public function test_admin_manages_sellers(): void
    {
        $seller = $this->createSeller();
        $this->assertSame('wholesale_seller', $seller->role);
        $this->assertSame('Kumar Supplies', $seller->wholesaleProfile->store_name);

        $this->get('/admin/sellers')->assertOk()->assertSee('Kumar Supplies')->assertSee('id="edit-seller-'.$seller->id.'"', false);
        $this->get('/admin/sellers?q=supplies')->assertSee('kumar@example.test');

        $update = $this->sellerData(['name' => 'Kumar R', 'store_name' => 'Kumar Wholesale', 'store_address' => '2 Market St',
            'is_active' => '0', 'password' => '', 'password_confirmation' => '']);
        $this->put('/admin/sellers/'.$seller->id, $update)->assertSessionHasNoErrors();
        $seller->refresh();
        $this->assertSame('Kumar R', $seller->name);
        $this->assertFalse($seller->is_active);
        $this->assertSame('Kumar Wholesale', $seller->wholesaleProfile->store_name);
        $this->assertSame('2 Market St', $seller->wholesaleProfile->store_address);
        $this->assertTrue(Hash::check('sellerpass1', $seller->password));

        $this->put('/admin/sellers/'.$seller->id, ['store_name' => ''] + $update)->assertSessionHasErrors('store_name');
        $this->post('/admin/sellers', $this->sellerData(['email' => 'two@example.test']))->assertSessionHasErrors('username');

        // A seller promoted from a request may have no profile yet: editing creates it.
        $promoted = User::create(['name' => 'P', 'username' => 'promoted', 'email' => 'p@example.test', 'password' => 'x',
            'role' => 'wholesale_seller', 'is_active' => true]);
        $this->put('/admin/sellers/'.$promoted->id, $this->sellerData(['name' => 'P', 'username' => 'promoted', 'email' => 'p@example.test',
            'is_active' => '1', 'password' => '', 'password_confirmation' => '']))->assertSessionHasNoErrors();
        $this->assertSame('Kumar Supplies', $promoted->fresh()->wholesaleProfile->store_name);
    }

    public function test_seller_delete_rules(): void
    {
        $seller = $this->createSeller();
        WholesaleOrder::create(['seller_id' => $seller->id, 'order_number' => 'WO-1', 'customer_name' => 'Buyer', 'subtotal' => 10]);
        $this->delete('/admin/sellers/'.$seller->id)->assertSessionHasErrors('seller');
        $this->assertNotNull($seller->fresh());

        $free = $this->createSeller(['username' => 'free', 'email' => 'free@example.test']);
        $this->delete('/admin/sellers/'.$free->id)->assertSessionHasNoErrors();
        $this->assertNull($free->fresh());

        $this->delete('/admin/sellers/'.$this->admin->id)->assertNotFound();
    }

    public function test_admin_accounts_page_is_admin_only(): void
    {
        $seller = $this->createSeller();
        $buyer = $this->createBuyer();

        $this->get('/admin/accounts')->assertOk()->assertSee('admin@example.test')
            ->assertDontSee('kumar@example.test')->assertDontSee('asha@example.test');

        // Even if a role is posted, a login account is always an admin.
        $this->post('/admin/accounts', ['name' => 'Second', 'email' => 'second@example.test', 'role' => 'wholesale_seller',
            'password' => 'adminpass1', 'password_confirmation' => 'adminpass1'])->assertSessionHasNoErrors();
        $this->assertSame('admin', User::where('email', 'second@example.test')->value('role'));

        $this->patch('/admin/accounts/'.$seller->id, ['name' => 'X', 'email' => 'kumar@example.test', 'is_active' => '1'])->assertNotFound();
        $this->delete('/admin/accounts/'.$buyer->id)->assertNotFound();

        // The last active admin is still protected.
        $this->patch('/admin/accounts/'.$this->admin->id, ['name' => 'Admin', 'email' => 'admin@example.test', 'is_active' => '0'])
            ->assertSessionHasErrors('is_active');
    }

    public function test_non_admins_are_forbidden(): void
    {
        $buyer = $this->createBuyer();
        $seller = $this->createSeller();
        $this->actingAs($buyer)->post('/admin/wholesale/buyers', $this->buyerData(['email' => 'x@example.test', 'phone' => '+6580000001']))->assertForbidden();
        $this->actingAs($buyer)->delete('/admin/sellers/'.$seller->id)->assertForbidden();
        $this->actingAs($seller)->delete('/admin/wholesale/buyers/'.$buyer->id)->assertForbidden();
        $this->assertNotNull($buyer->fresh());
        $this->assertNotNull($seller->fresh());
    }
}
