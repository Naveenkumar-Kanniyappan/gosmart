<?php

use App\Models\Product;
use App\Models\User;
use App\Models\WholesaleProduct;
use App\Services\PayPalClient;
use Database\Seeders\PreviewCatalogSeeder;
use Illuminate\Foundation\Testing\TestCase;
use Illuminate\Support\Facades\Http;

class StorefrontTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->app['env'] = 'testing';
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:',
            'database.connections.sqlite.url' => null, 'session.driver' => 'array', 'cache.default' => 'array',
            'hashing.bcrypt.rounds' => 4, 'paypal.client_id' => 'test', 'paypal.client_secret' => 'test',
            'paypal.currency' => 'USD']);
        Http::preventStrayRequests();
        $this->withoutMockingConsoleOutput();
        $this->artisan('migrate');
        $this->seed(PreviewCatalogSeeder::class);
    }

    public function test_catalog_and_public_pages(): void
    {
        $this->get('/')->assertOk()->assertSee('favicon.svg')->assertSee('banner%201.png')->assertSee('assets/assets/logo.png');
        $this->get('/shop?page=16')->assertOk()->assertSee('364 products');
        $this->get('/wholesale')->assertOk()->assertSee('Create wholesale buyer account');
        $this->get('/register?return_to=wholesale')->assertOk()->assertSee('Business name');
        $this->get('/login')->assertOk()->assertSee('return true;', false);
        foreach (Product::with('images')->get() as $item) {
            $this->assertStringNotContainsString('placeholder', $item->photo());
        }
    }

    public function test_otp_registration_and_login(): void
    {
        config(['firebase.api_key' => 'test', 'firebase.project_id' => 'preview']);
        $phone = '+6591234567';
        Http::fake(['identitytoolkit.googleapis.com/*' => Http::response(['users' => [['localId' => 'abc', 'phoneNumber' => $phone]]])]);
        $token = 'test.'.base64_encode(json_encode(['sub' => 'abc', 'aud' => 'preview',
            'iss' => 'https://securetoken.google.com/preview', 'phone_number' => $phone, 'auth_time' => time()])).'.test';
        $this->get('/register?return_to=wholesale')->assertOk();
        $this->postJson('/register', ['country' => 'Singapore', 'phone_local' => '91234567', 'phone' => $phone,
            'firebase_id_token' => $token, 'full_name' => 'Test Buyer', 'email' => 'buyer@example.test',
            'password' => 'examplepass', 'confirm_password' => 'examplepass', 'postal_code' => '408701',
            'building_name' => 'Test', 'floor_no' => '2', 'unit_no' => '1', 'business_name' => 'Shop'])->assertOk();
        $this->assertDatabaseHas('users', ['phone' => $phone, 'wholesale_buyer_status' => 'pending']);
        $this->post('/logout');
        $this->postJson('/login', ['login' => 'buyer@example.test', 'password' => 'examplepass'])->assertJsonPath('status', 'otp_required');
        $this->postJson('/login/verify-otp', ['firebase_id_token' => 'invalid'])->assertStatus(422);
        $this->postJson('/login/verify-otp', ['firebase_id_token' => $token])->assertOk();
    }

    public function test_buyer_checkout(): void
    {
        $buyer = User::create(['name' => 'Buyer', 'email' => 'test@example.test', 'password' => 'samplepassword',
            'role' => 'customer', 'is_active' => true]);
        $this->actingAs($buyer)->get('/wholesale/cart')->assertForbidden();
        $this->post('/cart', ['product_id' => Product::where('qty', '>', 0)->firstOrFail()->id, 'qty' => 1])->assertRedirect();
        $this->get('/cart')->assertOk()->assertSee('Proceed to checkout');
        $this->get('/checkout')->assertRedirect(route('account.addresses.index', ['continue' => 'checkout']));
        $this->get('/account/addresses?continue=checkout')->assertOk()->assertSee('Save and continue');
        $buyer->update(['wholesale_buyer_status' => 'approved']);
        $product = WholesaleProduct::where('sku', 'WS-APL-018')->firstOrFail();
        $this->get('/wholesale?category=fresh-produce')->assertOk()->assertSee('Add to cart')->assertDontSee('Toor Dal');
        $this->post('/wholesale/cart/'.$product->id, ['quantity' => 1])->assertSessionHasErrors('quantity');
        $this->post('/wholesale/cart/'.$product->id, ['quantity' => 20])->assertRedirect(route('wholesale.cart'));
        $this->get('/wholesale/cart')->assertOk()->assertSee('790.00');
        $this->get('/wholesale/checkout')->assertRedirect(route('account.addresses.index', ['continue' => 'wholesale.checkout']));
        $this->post('/account/addresses', ['address_line1' => 'Test','postal_code' => '408701',
            'continue' => 'wholesale.checkout'])->assertRedirect(route('wholesale.checkout'));
        $this->get('/checkout')->assertOk();
        $this->get('/wholesale/checkout')->assertOk()->assertSee('paypal-buttons');
        $paypal = $this->createMock(PayPalClient::class);
        $this->app->instance(PayPalClient::class, $paypal);
        $paypal->method('createOrder')->willReturn(['id' => 'TESTORDER123']);
        $amount = ['currency_code' => 'USD', 'value' => '790.00'];
        $paypal->method('getOrder')->willReturn(['status' => 'APPROVED', 'purchase_units' => [[
            'custom_id' => 'buyer_cart_'.$buyer->id, 'amount' => $amount]]]);
        $paypal->expects($this->once())->method('capture')->willReturn(['status' => 'COMPLETED', 'purchase_units' => [
            ['payments' => ['captures' => [['id' => 'CAPTURE', 'status' => 'COMPLETED', 'amount' => $amount]]]]]]);
        $this->postJson('/wholesale/paypal/create')->assertOk();
        $this->postJson('/wholesale/paypal/capture', ['id' => 'OTHER'])->assertStatus(422);
        $product->update(['stock' => 19]);
        $this->postJson('/wholesale/paypal/capture', ['id' => 'TESTORDER123'])->assertStatus(422);
        $this->assertDatabaseCount('wholesale_orders', 0);
        $product->update(['stock' => 240]);
        $this->postJson('/wholesale/paypal/capture', ['id' => 'TESTORDER123'])->assertOk();
        $this->assertDatabaseHas('wholesale_orders', ['buyer_id' => $buyer->id, 'paypal_capture_id' => 'CAPTURE']);
        $this->assertSame(220, $product->fresh()->stock);
        $this->postJson('/wholesale/paypal/capture', ['id' => 'TESTORDER123'])->assertStatus(422);
    }
}
