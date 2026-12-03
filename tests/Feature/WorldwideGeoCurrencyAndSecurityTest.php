<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\User;
use App\Services\CurrencyService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class WorldwideGeoCurrencyAndSecurityTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(\Database\Seeders\EcommerceSeeder::class);
    }

    public function test_worldwide_country_codes_map_to_appropriate_currencies(): void
    {
        $this->assertSame('INR', CurrencyService::mapCountryCodeToCurrency('IN'));
        $this->assertSame('USD', CurrencyService::mapCountryCodeToCurrency('US'));
        $this->assertSame('AED', CurrencyService::mapCountryCodeToCurrency('AE'));
        $this->assertSame('AED', CurrencyService::mapCountryCodeToCurrency('SA'));
        $this->assertSame('GBP', CurrencyService::mapCountryCodeToCurrency('GB'));
        $this->assertSame('EUR', CurrencyService::mapCountryCodeToCurrency('FR'));
        $this->assertSame('EUR', CurrencyService::mapCountryCodeToCurrency('DE'));
        $this->assertSame('CAD', CurrencyService::mapCountryCodeToCurrency('CA'));
        $this->assertSame('AUD', CurrencyService::mapCountryCodeToCurrency('AU'));
        $this->assertSame('USD', CurrencyService::mapCountryCodeToCurrency('JP'));
        $this->assertSame('USD', CurrencyService::mapCountryCodeToCurrency('SG'));
        $this->assertSame('USD', CurrencyService::mapCountryCodeToCurrency('BR'));
    }

    public function test_first_visit_auto_detects_currency_from_proxy_header_and_respects_manual_override(): void
    {
        $response = $this->withHeaders(['CF-IPCountry' => 'FR'])->get('/shop');
        $response->assertStatus(200);
        $this->assertSame('EUR', session('user_currency'));

        // User manually switches to AED — subsequent requests must NOT overwrite with US header
        $this->get(route('currency.switch', 'AED'))->assertRedirect();
        $this->assertSame('AED', session('user_currency'));
        $this->assertTrue((bool) session('currency_manually_selected'));

        $this->withHeaders(['CF-IPCountry' => 'US'])->get('/shop')->assertStatus(200);
        $this->assertSame('AED', session('user_currency'));
    }

    public function test_public_ip_geo_lookup_caches_and_sets_currency(): void
    {
        Cache::flush();
        Http::fake([
            'https://api.country.is/8.8.8.8' => Http::response(['ip' => '8.8.8.8', 'country' => 'US'], 200),
        ]);

        $response = $this->withServerVariables(['REMOTE_ADDR' => '8.8.8.8'])->get('/shop');
        $response->assertStatus(200);
        $this->assertSame('USD', session('user_currency'));
        $this->assertSame('US', session('geo_detected_country'));
    }

    public function test_verify_razorpay_rejects_underpaid_or_currency_mismatched_payment(): void
    {
        config([
            'services.razorpay.key'       => 'rzp_test_aelina_12345',
            'services.razorpay.secret'    => 'rzp_secret_aelina_67890',
            'services.razorpay.force_inr' => false,
        ]);

        $user = User::factory()->create(['email_verified_at' => now()]);
        $this->actingAs($user);

        $order = Order::create([
            'order_reference'           => 'MR-2026-SEC01',
            'user_id'                   => $user->id,
            'email'                     => $user->email,
            'status'                    => Order::STATUS_PENDING_PAYMENT,
            'payment_status'            => 'unpaid',
            'payment_method'            => 'razorpay',
            'payment_reference'         => 'order_rzp_sec_111',
            'currency'                  => 'AED',
            'currency_symbol'           => 'AED',
            'subtotal'                  => 2303,
            'grand_total'               => 2303,
            'inr_grand_total'           => 54235,
            'shipping_address_snapshot' => ['full_name' => 'Test Buyer', 'country' => 'United States'],
            'billing_address_snapshot'  => ['full_name' => 'Test Buyer', 'country' => 'United States'],
        ]);

        // Currency mismatch (paid INR instead of AED)
        Http::fake([
            'https://api.razorpay.com/v1/payments/pay_mismatch_1' => Http::response([
                'id'       => 'pay_mismatch_1',
                'order_id' => 'order_rzp_sec_111',
                'status'   => 'captured',
                'amount'   => 230300,
                'currency' => 'INR',
            ], 200),
        ]);

        $sig = hash_hmac('sha256', 'order_rzp_sec_111|pay_mismatch_1', 'rzp_secret_aelina_67890');
        $res = $this->post(route('checkout.razorpay.verify'), [
            'order_reference'     => $order->order_reference,
            'razorpay_order_id'   => 'order_rzp_sec_111',
            'razorpay_payment_id' => 'pay_mismatch_1',
            'razorpay_signature'  => $sig,
        ]);

        $res->assertRedirect(route('checkout.pay', ['order' => $order->order_reference]));
        $res->assertSessionHas('error');
        $this->assertSame('unpaid', $order->fresh()->payment_status);

        // Underpaid amount (100 subunits instead of 230300)
        Http::fake([
            'https://api.razorpay.com/v1/payments/pay_underpaid_1' => Http::response([
                'id'       => 'pay_underpaid_1',
                'order_id' => 'order_rzp_sec_111',
                'status'   => 'captured',
                'amount'   => 100,
                'currency' => 'AED',
            ], 200),
        ]);

        $sig2 = hash_hmac('sha256', 'order_rzp_sec_111|pay_underpaid_1', 'rzp_secret_aelina_67890');
        $res2 = $this->post(route('checkout.razorpay.verify'), [
            'order_reference'     => $order->order_reference,
            'razorpay_order_id'   => 'order_rzp_sec_111',
            'razorpay_payment_id' => 'pay_underpaid_1',
            'razorpay_signature'  => $sig2,
        ]);

        $res2->assertRedirect(route('checkout.pay', ['order' => $order->order_reference]));
        $res2->assertSessionHas('error');
        $this->assertSame('unpaid', $order->fresh()->payment_status);
    }

    public function test_admin_order_preview_displays_dispatch_risk_protocol_for_cross_border_export(): void
    {
        $user = User::factory()->create();
        $order = Order::create([
            'order_reference'           => 'MR-2026-RISK01',
            'user_id'                   => $user->id,
            'email'                     => $user->email,
            'currency'                  => 'USD',
            'currency_symbol'           => '$',
            'subtotal'                  => 1650,
            'grand_total'               => 1650,
            'inr_grand_total'           => 142725,
            'status'                    => Order::STATUS_CONFIRMED,
            'payment_status'            => 'paid',
            'shipping_address_snapshot' => ['full_name' => 'Elena Vance', 'country' => 'United States'],
            'billing_address_snapshot'  => ['full_name' => 'Rohan Mehta', 'country' => 'India'],
        ]);

        OrderItem::create([
            'order_id'     => $order->id,
            'product_name' => 'Solitaire Ring',
            'quantity'     => 1,
            'unit_price'   => 1650,
            'subtotal'     => 1650,
        ]);

        $html = view('filament.orders.items-preview', ['order' => $order])->render();
        $this->assertStringContainsString('Dispatch Security &amp; Chargeback Protection Protocol', $html);
        $this->assertStringContainsString('Adult Signature Required', $html);
        $this->assertStringContainsString('Cross-Border Billing/Shipping Mismatch', $html);
    }

    public function test_razorpay_webhook_rejects_underpaid_amount_tampering(): void
    {
        config(['services.razorpay.webhook_secret' => 'whsec_test_sec_123']);

        $user = User::factory()->create();
        $order = Order::create([
            'order_reference'           => 'MR-2026-WHSEC01',
            'user_id'                   => $user->id,
            'email'                     => $user->email,
            'status'                    => Order::STATUS_PENDING_PAYMENT,
            'payment_status'            => 'unpaid',
            'payment_method'            => 'razorpay',
            'payment_reference'         => 'order_rzp_wh_sec1',
            'currency'                  => 'USD',
            'subtotal'                  => 1650,
            'grand_total'               => 1650,
            'inr_grand_total'           => 142725,
            'shipping_address_snapshot' => ['country' => 'United States'],
            'billing_address_snapshot'  => ['country' => 'United States'],
        ]);

        $payload = json_encode([
            'event'   => 'payment.captured',
            'payload' => [
                'payment' => [
                    'entity' => [
                        'id'       => 'pay_rzp_tamper_1',
                        'order_id' => 'order_rzp_wh_sec1',
                        'status'   => 'captured',
                        'amount'   => 100, // tampered $1.00 instead of $1650.00
                        'currency' => 'USD',
                        'notes'    => ['order_reference' => $order->order_reference],
                    ],
                ],
            ],
        ]);

        $sig = hash_hmac('sha256', $payload, 'whsec_test_sec_123');
        $res = $this->call('POST', route('webhook.razorpay'), [], [], [], [
            'HTTP_X_RAZORPAY_SIGNATURE' => $sig,
            'HTTP_X_RAZORPAY_EVENT_ID'  => 'evt_tamper_1',
            'CONTENT_TYPE'              => 'application/json',
        ], $payload);

        $res->assertStatus(200);
        $this->assertSame('unpaid', $order->fresh()->payment_status);
        $this->assertSame(Order::STATUS_PENDING_PAYMENT, $order->fresh()->status);
    }

    public function test_local_geo_country_simulator_works_in_local_testing_and_is_blocked_in_production(): void
    {
        // Local/testing simulation via URL query
        $this->get('/shop?geo_country=US')->assertStatus(200);
        $this->assertSame('USD', session('user_currency'));

        $this->get('/shop?geo_country=FR')->assertStatus(200);
        $this->assertSame('EUR', session('user_currency'));

        $this->get('/shop?geo_country=AE')->assertStatus(200);
        $this->assertSame('AED', session('user_currency'));

        $this->get('/shop?geo_country=JP')->assertStatus(200);
        $this->assertSame('USD', session('user_currency'));

        $this->get('/shop?geo_country=IN')->assertStatus(200);
        $this->assertSame('INR', session('user_currency'));

        // Production must ignore ?geo_country query parameter spoofing
        $originalEnv = app()->environment();
        $this->app['env'] = 'production';
        try {
            $this->get('/shop?geo_country=US')->assertStatus(200);
            $this->assertSame('INR', session('user_currency'));
        } finally {
            $this->app['env'] = $originalEnv;
        }
    }
}
