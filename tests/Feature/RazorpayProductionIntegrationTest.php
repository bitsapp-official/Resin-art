<?php

namespace Tests\Feature;

use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\Product;
use App\Models\RazorpayWebhookEvent;
use App\Models\RefundRequest;
use App\Models\User;
use App\Services\OrderFulfillmentService;
use App\Services\RazorpayRefundService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class RazorpayProductionIntegrationTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;
    protected User $otherUser;
    protected Product $product;
    protected string $testKeyId = 'rzp_test_aelina_12345';
    protected string $testKeySecret = 'rzp_secret_aelina_67890';
    protected string $testWebhookSecret = 'whsec_razorpay_test_secret_12345';

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(\Database\Seeders\EcommerceSeeder::class);

        $this->user = User::factory()->create([
            'email'             => 'patron@example.com',
            'name'              => 'Patron User',
            'password'          => bcrypt('password'),
            'email_verified_at' => now(),
        ]);

        $this->otherUser = User::factory()->create([
            'email'             => 'stranger@example.com',
            'name'              => 'Stranger User',
            'password'          => bcrypt('password'),
            'email_verified_at' => now(),
        ]);

        $this->product = Product::published()
            ->where('inventory_type', 'READY_TO_SHIP')
            ->where('stock', '>', 5)
            ->firstOrFail();

        config([
            'services.razorpay.key'            => $this->testKeyId,
            'services.razorpay.secret'         => $this->testKeySecret,
            'services.razorpay.webhook_secret' => $this->testWebhookSecret,
            'services.razorpay.currency'       => 'INR',
            'services.razorpay.force_inr'      => false,
        ]);
    }

    private function setupUserCart(User $user, Product $product, int $quantity = 1, ?float $price = null): Cart
    {
        $cart = Cart::firstOrCreate(['user_id' => $user->id]);
        $cart->items()->delete();

        CartItem::create([
            'cart_id'    => $cart->id,
            'product_id' => $product->id,
            'quantity'   => $quantity,
            'price'      => $price ?? $product->effective_price,
            'options'    => [],
        ]);

        $cart->recalculateTotal();

        return $cart;
    }

    private function validCheckoutData(array $overrides = []): array
    {
        return array_merge([
            'full_name'        => 'Aarav Sharma',
            'email'            => $this->user->email,
            'phone'            => '+91 98201 45678',
            'address_line_1'   => 'Flat 502, Oceanic Towers, Marine Drive',
            'address_line_2'   => 'Near Nariman Point',
            'city'             => 'Mumbai',
            'state'            => 'Maharashtra',
            'postal_code'      => '400021',
            'country'          => 'India',
            'payment_method'   => 'razorpay',
            'same_as_shipping' => '1',
        ], $overrides);
    }

    private function signCallback(string $razorpayOrderId, string $razorpayPaymentId): string
    {
        return hash_hmac('sha256', $razorpayOrderId . '|' . $razorpayPaymentId, $this->testKeySecret);
    }

    private function signWebhook(string $rawPayload): string
    {
        return hash_hmac('sha256', $rawPayload, $this->testWebhookSecret);
    }

    public function test_01_checkout_creates_razorpay_order_in_inr_and_supports_json_modal(): void
    {
        $this->actingAs($this->user);
        $this->setupUserCart($this->user, $this->product, 1);

        $capturedPayload = null;
        Http::fake([
            'https://api.razorpay.com/v1/orders' => function ($request) use (&$capturedPayload) {
                $capturedPayload = $request->data();

                return Http::response([
                    'id'       => 'order_rzp_india_001',
                    'amount'   => $capturedPayload['amount'],
                    'currency' => $capturedPayload['currency'],
                    'status'   => 'created',
                ], 200);
            },
        ]);

        $response = $this->postJson(route('checkout.process'), $this->validCheckoutData());

        $response->assertOk()
            ->assertJson([
                'success'  => true,
                'key'      => $this->testKeyId,
                'order_id' => 'order_rzp_india_001',
                'currency' => 'INR',
            ]);

        $this->assertNotNull($capturedPayload);
        $this->assertEquals('INR', $capturedPayload['currency']);
        $this->assertEquals((int) round($this->product->effective_price * 100), $capturedPayload['amount']);
    }

    public function test_02_client_cannot_tamper_currency_or_amount(): void
    {
        $this->actingAs($this->user);
        $authenticPrice = (float) $this->product->effective_price;
        $cart = $this->setupUserCart($this->user, $this->product, 1, 5.00);
        CartItem::where('cart_id', $cart->id)->update(['price' => 5.00]);

        $capturedPayload = null;
        Http::fake([
            'https://api.razorpay.com/v1/orders' => function ($request) use (&$capturedPayload) {
                $capturedPayload = $request->data();

                return Http::response([
                    'id'       => 'order_rzp_tamper_chk',
                    'amount'   => $capturedPayload['amount'],
                    'currency' => $capturedPayload['currency'],
                    'status'   => 'created',
                ], 200);
            },
        ]);

        $response = $this->post(route('checkout.process'), $this->validCheckoutData([
            'currency' => 'USD',
            'amount'   => '1.00',
        ]));

        $order = Order::where('user_id', $this->user->id)->latest()->firstOrFail();
        $response->assertRedirect(route('checkout.pay', ['order' => $order->order_reference]));

        $this->assertEquals('INR', $capturedPayload['currency']);
        $this->assertEquals((int) round($authenticPrice * 100), $capturedPayload['amount']);
        $this->assertGreaterThan(5.00, (float) $order->grand_total);
    }

    public function test_03_missing_razorpay_keys_gracefully_fails_without_auto_fulfillment(): void
    {
        $this->actingAs($this->user);
        $this->setupUserCart($this->user, $this->product, 1);

        config(['services.razorpay.key' => '', 'services.razorpay.secret' => '']);

        $response = $this->post(route('checkout.process'), $this->validCheckoutData());
        $response->assertSessionHas('error');

        $order = Order::where('user_id', $this->user->id)->latest()->first();
        if ($order) {
            $this->assertEquals('unpaid', $order->payment_status);
            $this->assertEquals(Order::STATUS_PENDING_PAYMENT, $order->status);
        }
    }

    public function test_04_valid_razorpay_callback_signature_and_captured_api_fulfills_order(): void
    {
        $this->actingAs($this->user);
        $cart = $this->setupUserCart($this->user, $this->product, 1);

        $order = Order::create([
            'order_reference'           => 'MR-2026-RZPVERIFY1',
            'user_id'                   => $this->user->id,
            'email'                     => $this->user->email,
            'status'                    => Order::STATUS_PENDING_PAYMENT,
            'payment_status'            => 'unpaid',
            'payment_method'            => 'razorpay',
            'payment_reference'         => 'order_rzp_valid_111',
            'currency'                  => 'INR',
            'currency_symbol'           => '₹',
            'subtotal'                  => $this->product->effective_price,
            'grand_total'               => $this->product->effective_price,
            'inr_grand_total'           => $this->product->effective_price,
            'shipping_address_snapshot' => ['full_name' => 'Aarav'],
            'billing_address_snapshot'  => ['full_name' => 'Aarav'],
        ]);

        Http::fake([
            'https://api.razorpay.com/v1/payments/pay_rzp_valid_999' => Http::response([
                'id'       => 'pay_rzp_valid_999',
                'entity'   => 'payment',
                'order_id' => 'order_rzp_valid_111',
                'status'   => 'captured',
                'amount'   => (int) round($this->product->effective_price * 100),
                'currency' => 'INR',
            ], 200),
        ]);

        $response = $this->post(route('checkout.razorpay.verify'), [
            'order_reference'     => $order->order_reference,
            'razorpay_order_id'   => 'order_rzp_valid_111',
            'razorpay_payment_id' => 'pay_rzp_valid_999',
            'razorpay_signature'  => $this->signCallback('order_rzp_valid_111', 'pay_rzp_valid_999'),
        ]);

        $response->assertRedirect(route('checkout.confirmation', ['order' => $order->order_reference]));

        $order->refresh();
        $this->assertEquals(Order::STATUS_CONFIRMED, $order->status);
        $this->assertEquals('paid', $order->payment_status);
        $this->assertEquals('razorpay', $order->payment_method);
        $this->assertEquals('pay_rzp_valid_999', $order->payment_reference);
        $this->assertEquals(0, $cart->items()->count());

        $this->assertDatabaseHas('payments', [
            'order_id'          => $order->id,
            'payment_reference' => 'pay_rzp_valid_999',
            'provider'          => 'razorpay',
            'status'            => 'successful',
        ]);
    }

    public function test_05_tampered_razorpay_signature_is_rejected(): void
    {
        $this->actingAs($this->user);

        $order = Order::create([
            'order_reference'           => 'MR-2026-RZPBADSIG',
            'user_id'                   => $this->user->id,
            'email'                     => $this->user->email,
            'status'                    => Order::STATUS_PENDING_PAYMENT,
            'payment_status'            => 'unpaid',
            'payment_method'            => 'razorpay',
            'payment_reference'         => 'order_rzp_sigfail',
            'currency'                  => 'INR',
            'subtotal'                  => 10000,
            'grand_total'               => 10000,
            'shipping_address_snapshot' => [],
            'billing_address_snapshot'  => [],
        ]);

        $response = $this->post(route('checkout.razorpay.verify'), [
            'order_reference'     => $order->order_reference,
            'razorpay_order_id'   => 'order_rzp_sigfail',
            'razorpay_payment_id' => 'pay_rzp_forged',
            'razorpay_signature'  => 'forged_invalid_signature_hash',
        ]);

        $response->assertRedirect(route('checkout.pay', ['order' => $order->order_reference]));
        $response->assertSessionHas('error');

        $order->refresh();
        $this->assertEquals(Order::STATUS_PENDING_PAYMENT, $order->status);
        $this->assertEquals('unpaid', $order->payment_status);
    }

    public function test_06_order_swap_attack_rejected_when_razorpay_order_id_mismatches(): void
    {
        $this->actingAs($this->user);

        $order = Order::create([
            'order_reference'           => 'MR-2026-RZPSWAP',
            'user_id'                   => $this->user->id,
            'email'                     => $this->user->email,
            'status'                    => Order::STATUS_PENDING_PAYMENT,
            'payment_status'            => 'unpaid',
            'payment_method'            => 'razorpay',
            'payment_reference'         => 'order_rzp_real_expensive',
            'currency'                  => 'INR',
            'subtotal'                  => 200000,
            'grand_total'               => 200000,
            'shipping_address_snapshot' => [],
            'billing_address_snapshot'  => [],
        ]);

        $attackerOrderId = 'order_rzp_cheap_1rs';
        $attackerPaymentId = 'pay_rzp_cheap_1rs';

        $response = $this->post(route('checkout.razorpay.verify'), [
            'order_reference'     => $order->order_reference,
            'razorpay_order_id'   => $attackerOrderId,
            'razorpay_payment_id' => $attackerPaymentId,
            'razorpay_signature'  => $this->signCallback($attackerOrderId, $attackerPaymentId),
        ]);

        $response->assertRedirect(route('checkout.pay', ['order' => $order->order_reference]));
        $response->assertSessionHas('error');

        $order->refresh();
        $this->assertEquals('unpaid', $order->payment_status);
    }

    public function test_07_direct_confirmation_url_on_unpaid_order_redirects_to_pay(): void
    {
        $this->actingAs($this->user);

        $order = Order::create([
            'order_reference'           => 'MR-2026-RZPWAIT',
            'user_id'                   => $this->user->id,
            'email'                     => $this->user->email,
            'status'                    => Order::STATUS_PENDING_PAYMENT,
            'payment_status'            => 'unpaid',
            'payment_method'            => 'razorpay',
            'payment_reference'         => 'order_rzp_wait_1',
            'currency'                  => 'INR',
            'subtotal'                  => 15000,
            'grand_total'               => 15000,
            'shipping_address_snapshot' => [],
            'billing_address_snapshot'  => [],
        ]);

        Http::fake([
            'https://api.razorpay.com/v1/orders/order_rzp_wait_1/payments' => Http::response(['items' => []], 200),
        ]);

        $response = $this->get(route('checkout.confirmation', ['order' => $order->order_reference]));
        $response->assertRedirect(route('checkout.pay', ['order' => $order->order_reference]));
    }

    public function test_08_valid_webhook_signature_payment_captured_fulfills_order(): void
    {
        $order = Order::create([
            'order_reference'           => 'MR-2026-WHCAPTURED',
            'user_id'                   => $this->user->id,
            'email'                     => $this->user->email,
            'status'                    => Order::STATUS_PENDING_PAYMENT,
            'payment_status'            => 'unpaid',
            'payment_method'            => 'razorpay',
            'payment_reference'         => 'order_rzp_wh_1',
            'currency'                  => 'INR',
            'subtotal'                  => 8400,
            'grand_total'               => 8400,
            'shipping_address_snapshot' => [],
            'billing_address_snapshot'  => [],
        ]);

        $payload = json_encode([
            'event'   => 'payment.captured',
            'payload' => [
                'payment' => [
                    'entity' => [
                        'id'       => 'pay_rzp_wh_ok_1',
                        'entity'   => 'payment',
                        'order_id' => 'order_rzp_wh_1',
                        'status'   => 'captured',
                        'amount'   => 840000,
                        'currency' => 'INR',
                        'notes'    => ['order_reference' => $order->order_reference],
                    ],
                ],
            ],
        ]);

        $response = $this->call('POST', route('webhook.razorpay'), [], [], [], [
            'HTTP_X_RAZORPAY_SIGNATURE' => $this->signWebhook($payload),
            'HTTP_X_RAZORPAY_EVENT_ID'  => 'evt_rzp_cap_1',
            'CONTENT_TYPE'              => 'application/json',
        ], $payload);

        $response->assertStatus(200)->assertJson(['status' => 'success']);

        $order->refresh();
        $this->assertEquals(Order::STATUS_CONFIRMED, $order->status);
        $this->assertEquals('paid', $order->payment_status);
        $this->assertEquals('pay_rzp_wh_ok_1', $order->payment_reference);
    }

    public function test_09_invalid_webhook_signature_returns_400_without_fulfilling(): void
    {
        $order = Order::create([
            'order_reference'           => 'MR-2026-WHBADSIG',
            'user_id'                   => $this->user->id,
            'email'                     => $this->user->email,
            'status'                    => Order::STATUS_PENDING_PAYMENT,
            'payment_status'            => 'unpaid',
            'payment_method'            => 'razorpay',
            'payment_reference'         => 'order_rzp_wh_bad',
            'currency'                  => 'INR',
            'subtotal'                  => 5000,
            'grand_total'               => 5000,
            'shipping_address_snapshot' => [],
            'billing_address_snapshot'  => [],
        ]);

        $payload = json_encode([
            'event'   => 'payment.captured',
            'payload' => ['payment' => ['entity' => ['id' => 'pay_bad', 'order_id' => 'order_rzp_wh_bad']]],
        ]);

        $response = $this->call('POST', route('webhook.razorpay'), [], [], [], [
            'HTTP_X_RAZORPAY_SIGNATURE' => 'tampered_signature',
            'CONTENT_TYPE'              => 'application/json',
        ], $payload);

        $response->assertStatus(400);

        $order->refresh();
        $this->assertEquals('unpaid', $order->payment_status);
        $this->assertEquals(Order::STATUS_PENDING_PAYMENT, $order->status);
    }

    public function test_10_webhook_payment_failed_marks_order_failed_and_preserves_cart(): void
    {
        $cart = $this->setupUserCart($this->user, $this->product, 1);

        $order = Order::create([
            'order_reference'           => 'MR-2026-WHFAIL',
            'user_id'                   => $this->user->id,
            'email'                     => $this->user->email,
            'status'                    => Order::STATUS_PENDING_PAYMENT,
            'payment_status'            => 'unpaid',
            'payment_method'            => 'razorpay',
            'payment_reference'         => 'order_rzp_wh_fail',
            'currency'                  => 'INR',
            'subtotal'                  => 5250,
            'grand_total'               => 5250,
            'shipping_address_snapshot' => [],
            'billing_address_snapshot'  => [],
        ]);

        $payload = json_encode([
            'event'   => 'payment.failed',
            'payload' => [
                'payment' => [
                    'entity' => [
                        'id'                => 'pay_rzp_failed_1',
                        'order_id'          => 'order_rzp_wh_fail',
                        'error_description' => 'UPI transaction declined by issuer bank',
                        'notes'             => ['order_reference' => $order->order_reference],
                    ],
                ],
            ],
        ]);

        $response = $this->call('POST', route('webhook.razorpay'), [], [], [], [
            'HTTP_X_RAZORPAY_SIGNATURE' => $this->signWebhook($payload),
            'HTTP_X_RAZORPAY_EVENT_ID'  => 'evt_rzp_fail_1',
            'CONTENT_TYPE'              => 'application/json',
        ], $payload);

        $response->assertStatus(200);

        $order->refresh();
        $this->assertEquals('failed', $order->payment_status);
        $this->assertEquals('UPI transaction declined by issuer bank', $order->cancel_reason);
        $this->assertEquals(1, $cart->items()->count());
    }

    public function test_11_webhook_idempotency_and_single_inventory_deduction(): void
    {
        $product = Product::create([
            'name'           => 'Royal Solitaire Stud',
            'slug'           => 'royal-solitaire-stud-' . uniqid(),
            'sku'            => 'RZP-STK-' . uniqid(),
            'price'          => 12000,
            'stock'          => 10,
            'inventory_type' => 'READY_TO_SHIP',
            'status'         => 'active',
        ]);

        $order = Order::create([
            'order_reference'           => 'MR-2026-RZPIDEMP',
            'user_id'                   => $this->user->id,
            'email'                     => $this->user->email,
            'status'                    => Order::STATUS_PENDING_PAYMENT,
            'payment_status'            => 'unpaid',
            'payment_method'            => 'razorpay',
            'payment_reference'         => 'order_rzp_idemp_1',
            'currency'                  => 'INR',
            'subtotal'                  => 24000,
            'grand_total'               => 24000,
            'shipping_address_snapshot' => [],
            'billing_address_snapshot'  => [],
        ]);

        OrderItem::create([
            'order_id'     => $order->id,
            'product_id'   => $product->id,
            'product_name' => $product->name,
            'quantity'     => 2,
            'unit_price'   => 12000,
            'subtotal'     => 24000,
        ]);

        $eventId = 'evt_rzp_dedup_999';
        $payload = json_encode([
            'event'   => 'payment.captured',
            'payload' => [
                'payment' => [
                    'entity' => [
                        'id'       => 'pay_rzp_dedup_1',
                        'entity'   => 'payment',
                        'order_id' => 'order_rzp_idemp_1',
                        'status'   => 'captured',
                        'amount'   => 2400000,
                        'currency' => 'INR',
                        'notes'    => ['order_reference' => $order->order_reference],
                    ],
                ],
            ],
        ]);

        $sig = $this->signWebhook($payload);

        $res1 = $this->call('POST', route('webhook.razorpay'), [], [], [], [
            'HTTP_X_RAZORPAY_SIGNATURE' => $sig,
            'HTTP_X_RAZORPAY_EVENT_ID'  => $eventId,
            'CONTENT_TYPE'              => 'application/json',
        ], $payload);
        $res1->assertStatus(200)->assertJson(['status' => 'success']);

        $res2 = $this->call('POST', route('webhook.razorpay'), [], [], [], [
            'HTTP_X_RAZORPAY_SIGNATURE' => $sig,
            'HTTP_X_RAZORPAY_EVENT_ID'  => $eventId,
            'CONTENT_TYPE'              => 'application/json',
        ], $payload);
        $res2->assertStatus(200)->assertJson(['status' => 'already_processed']);

        // Also simulate concurrent synchronous fulfillment call
        OrderFulfillmentService::fulfill($order->fresh(), 'pay_rzp_dedup_1');

        $this->assertEquals(8, $product->fresh()->stock);
        $this->assertEquals(1, Payment::where('order_id', $order->id)->count());
        $this->assertEquals(1, RazorpayWebhookEvent::where('razorpay_event_id', $eventId)->count());
    }

    public function test_12_admin_approved_razorpay_refund_executes_and_is_idempotent(): void
    {
        $order = Order::create([
            'order_reference'           => 'MR-2026-RZPREF1',
            'user_id'                   => $this->user->id,
            'email'                     => $this->user->email,
            'status'                    => Order::STATUS_CONFIRMED,
            'payment_status'            => 'paid',
            'payment_method'            => 'razorpay',
            'payment_reference'         => 'pay_rzp_ref_src_1',
            'currency'                  => 'INR',
            'subtotal'                  => 18000,
            'grand_total'               => 18000,
            'shipping_address_snapshot' => [],
            'billing_address_snapshot'  => [],
        ]);

        Payment::create([
            'order_id'          => $order->id,
            'payment_reference' => 'pay_rzp_ref_src_1',
            'provider'          => 'razorpay',
            'amount'            => 18000,
            'currency'          => 'inr',
            'status'            => 'successful',
        ]);

        $refundReq = RefundRequest::create([
            'user_id'  => $this->user->id,
            'order_id' => $order->id,
            'amount'   => 18000,
            'reason'   => 'Ordered incorrect ring size',
            'status'   => 'APPROVED',
        ]);

        Http::fake([
            'https://api.razorpay.com/v1/payments/pay_rzp_ref_src_1/refund' => Http::response([
                'id'         => 'rfnd_rzp_success_001',
                'payment_id' => 'pay_rzp_ref_src_1',
                'amount'     => 1800000,
                'status'     => 'processed',
            ], 200),
        ]);

        $result = RazorpayRefundService::processRefund($refundReq);
        $this->assertTrue($result['success']);
        $this->assertEquals('rfnd_rzp_success_001', $result['razorpay_refund_id']);

        $refundReq->refresh();
        $order->refresh();

        $this->assertEquals('COMPLETED', $refundReq->status);
        $this->assertEquals('rfnd_rzp_success_001', $refundReq->razorpay_refund_id);
        $this->assertEquals('refunded', $order->payment_status);
        $this->assertEquals(Order::STATUS_CANCELLED, $order->status);

        // Duplicate call is idempotent without invoking API again
        Http::fake();
        $second = RazorpayRefundService::processRefund($refundReq);
        $this->assertTrue($second['already_refunded']);
        Http::assertNothingSent();
    }
}
