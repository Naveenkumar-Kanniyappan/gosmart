<?php

namespace App\Http\Controllers\Shop;

use App\Http\Controllers\Controller;
use App\Models\PaymentIncident;
use App\Models\WholesaleOrder;
use App\Models\WholesaleProduct;
use App\Services\CheckoutService;
use App\Services\PayPalClient;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Throwable;

class BuyerCheckoutController extends Controller
{
    private function key(Request $request): string
    {
        $user = $request->user();
        abort_unless($user->is_active && $user->role === 'customer' && $user->wholesale_buyer_status === 'approved', 403);

        return 'buyer_cart_'.$user->id;
    }

    public function change(Request $request, int $id)
    {
        $key = $this->key($request);
        $data = $request->validate(['quantity' => 'required|integer|min:0|max:9999999']);
        $cart = session($key, []);
        $qty = (int) $data['quantity'];
        if (!$qty) {
            unset($cart[$id]);
        } else {
            $product = WholesaleProduct::available()->findOrFail($id);
            if ($request->boolean('add')) {
                $qty += $cart[$id] ?? 0;
            }
            if ($qty < $product->minimum_order_quantity || $qty > $product->stock) {
                return back()->withErrors(['quantity' => "Choose between {$product->minimum_order_quantity} and {$product->stock} units in total."]);
            }
            $cart[$id] = $qty;
        }

        session([$key => $cart]);
        session()->forget($key.'_payment');

        return redirect()->route('wholesale.cart');
    }

    private function summary(Request $request, bool $lock = false): array
    {
        $cart = session($this->key($request), []);
        $query = WholesaleProduct::available()->whereKey(array_keys($cart))->orderBy('id')
            ->with(['pricingTiers', 'sellers' => fn ($q) => $q->where('role', 'wholesale_seller')
                ->where('is_active', true)->orderBy('users.id')]);
        $products = ($lock ? $query->lockForUpdate() : $query)->get()->keyBy('id');
        $lines = [];
        $invalid = [];
        $total = 0;
        foreach ($cart as $id => $qty) {
            $product = $products->get($id);
            if (!$product || $qty < $product->minimum_order_quantity || $qty > $product->stock || !$product->sellers->first()) {
                $invalid[$id] = $product?->name ?? "Item #$id";
                continue;
            }
            $tier = $product->pricingTiers->last(fn ($tier) => $tier->min_quantity <= $qty
                && ($tier->max_quantity === null || $tier->max_quantity >= $qty));
            $price = (int) round(100 * ($tier?->unit_price ?? $product->wholesale_price));
            abort_if($price <= 0, 422, 'Invalid wholesale price.');
            $total += $price * $qty;
            $lines[] = [
                'seller_id' => $product->sellers->first()->id,
                'product_id' => $id, 'product_name' => $product->name, 'sku' => $product->sku,
                'quantity' => $qty, 'unit_price' => $price / 100, 'line_total' => $price * $qty / 100,
            ];
        }

        return ['lines' => $lines, 'invalid' => $invalid, 'amount' => number_format($total / 100, 2, '.', ''),
            'currency' => config('paypal.currency')];
    }

    public function cart(Request $request)
    {
        return view('wholesale.cart', $this->summary($request) + ['pay' => false]);
    }

    public function checkout(Request $request)
    {
        $summary = $this->summary($request);
        if (!$summary['lines'] || $summary['invalid']) {
            return redirect()->route('wholesale.cart');
        }
        $address = app(CheckoutService::class)->defaultAddress($request->user());
        if (!$address) {
            return redirect()->route('account.addresses.index', ['continue' => 'wholesale.checkout']);
        }

        return view('wholesale.cart', $summary + ['pay' => true, 'address' => $address]);
    }

    private function snapshot(Request $request, bool $lock = false): array
    {
        $summary = $this->summary($request, $lock);
        $address = app(CheckoutService::class)->defaultAddress($request->user());
        abort_if(!$summary['lines'] || $summary['invalid'] || !$address, 422, 'Review your cart and address.');

        return $summary + ['address' => implode(', ', array_filter([
            $address->address_line1, $address->address_line2, $address->postal_code,
        ]))];
    }

    public function create(Request $request, PayPalClient $paypal)
    {
        $key = $this->key($request);
        abort_unless(config('paypal.client_id') && config('paypal.client_secret'), 503, 'PayPal is unavailable.');
        $snapshot = $this->snapshot($request);
        $url = route('wholesale.checkout');
        $order = $paypal->createOrder($snapshot['amount'], $key, $url, $url);
        session([$key.'_payment' => ['id' => $order['id'], 'snapshot' => $snapshot, 'expires' => time() + 1200]]);

        return response()->json(['id' => $order['id']]);
    }

    public function capture(Request $request, PayPalClient $paypal)
    {
        $key = $this->key($request);
        $payment = session($key.'_payment');
        abort_unless($payment && $payment['expires'] >= time() && $request->input('id') === $payment['id'], 422, 'Restart checkout.');
        $id = $payment['id'];
        $snapshot = $payment['snapshot'];
        $remote = $paypal->getOrder($id);
        $unit = $remote['purchase_units'][0] ?? [];
        abort_unless(($remote['status'] ?? '') === 'APPROVED' && count($remote['purchase_units'] ?? []) === 1
            && ($unit['custom_id'] ?? '') === $key && ($unit['amount']['currency_code'] ?? '') === $snapshot['currency']
            && ($unit['amount']['value'] ?? '') === $snapshot['amount'], 422, 'Payment does not match checkout.');

        $buyer = $request->user();
        $started = false;
        $captureId = null;
        try {
            DB::transaction(function () use ($request, $paypal, $buyer, $id, $snapshot, &$started, &$captureId) {
                abort_if($this->snapshot($request, true) !== $snapshot || WholesaleOrder::where('paypal_order_id', $id)->exists(),
                    422, 'Cart changed or already paid. Review your cart.');
                foreach (collect($snapshot['lines'])->groupBy('seller_id') as $seller => $items) {
                    $order = WholesaleOrder::create([
                        'seller_id' => $seller, 'buyer_id' => $buyer->id, 'order_number' => 'WB-'.Str::upper(Str::random(12)),
                        'customer_name' => $buyer->name, 'customer_email' => $buyer->email, 'customer_phone' => $buyer->phone,
                        'customer_address' => $snapshot['address'], 'subtotal' => $items->sum('line_total'),
                        'paypal_order_id' => $id, 'currency' => $snapshot['currency'], 'status' => 'pending',
                    ]);
                    foreach ($items as $item) {
                        unset($item['seller_id']);
                        $order->items()->create($item);
                        WholesaleProduct::whereKey($item['product_id'])->decrement('stock', $item['quantity']);
                    }
                }
                $started = true;
                $result = $paypal->capture($id);
                $capture = $result['purchase_units'][0]['payments']['captures'][0] ?? [];
                $captureId = $capture['id'] ?? null;
                abort_unless($captureId && ($result['status'] ?? '') === 'COMPLETED' && ($capture['status'] ?? '') === 'COMPLETED'
                    && ($capture['amount']['currency_code'] ?? '') === $snapshot['currency']
                    && ($capture['amount']['value'] ?? '') === $snapshot['amount'], 502, 'Payment unconfirmed. Contact support.');
                WholesaleOrder::where('paypal_order_id', $id)->update(['paypal_capture_id' => $captureId]);
            });
        } catch (Throwable $e) {
            if ($started) {
                session()->forget($key.'_payment');
                PaymentIncident::create(['user_id' => $buyer->id, 'paypal_order_id' => $id, 'paypal_capture_id' => $captureId,
                    'amount' => $snapshot['amount'], 'reason' => 'Check wholesale capture before retrying.']);
                report($e);
                return response()->json(['message' => "Contact support before retrying. Reference $id"], 502);
            }
            throw $e;
        }
        session()->forget([$key, $key.'_payment']);
        session()->flash('status', "Wholesale payment received. PayPal reference $id.");

        return response()->json(['redirect' => route('wholesale')]);
    }
}
