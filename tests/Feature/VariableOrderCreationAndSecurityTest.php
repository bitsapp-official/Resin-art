<?php

namespace Tests\Feature;

use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\SiteSetting;
use App\Models\User;
use App\Services\BullionPricingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class VariableOrderCreationAndSecurityTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;
    protected Product $product;

    protected function setUp(): void
    {
        parent::setUp();

        SiteSetting::set('gold_rate_22kt', '6966');
        SiteSetting::set('gold_rate_18kt', '5700');
        SiteSetting::set('gold_rate_14kt', '4433');
        SiteSetting::set('gold_gst_rate', '3');
        SiteSetting::set('invoice_tax_rate', '3');
        SiteSetting::set('invoice_show_tax', '0'); // Taxes already included in jewellery pricing

        config([
            'services.razorpay.key'      => 'rzp_test_mock_key_12345',
            'services.razorpay.secret'   => 'rzp_test_mock_secret_12345',
            'services.razorpay.currency' => 'INR',
        ]);

        $this->user = User::factory()->create([
            'email' => 'patron.collector@example.com',
            'name'  => 'Devavrat Singhania',
        ]);

        $this->product = Product::create([
            'name'           => 'Aura Royal Solitaire Diamond Ring',
            'slug'           => 'aura-royal-solitaire-diamond-ring',
            'sku'            => 'SOL-AURA-01',
            'price'          => 56526,
            'sale_price'     => 47105,
            'status'         => 'published',
            'inventory_type' => 'READY_TO_SHIP',
            'stock'          => 10,
            'attributes'     => [
                'pricing_mode'      => 'dynamic',
                'gold_weight_grams' => 4.0,
                'making_charge'     => 750,
                'diamond_value'     => 25000,
                'metal_colors'      => ['Yellow Gold', 'White Gold', 'Rose Gold'],
                'gold_purities'     => ['14KT Gold', '18KT Gold', '22KT Gold'],
                'size_variants'     => [
                    [
                        'size'         => 'Size 12',
                        'weight_grams' => 4.0,
                        'price_14k'    => 47105,
                        'mrp_14k'      => 56526,
                        'price_18k'    => 52324,
                        'mrp_18k'      => 62789,
                        'price_22k'    => 57543,
                        'mrp_22k'      => 69052,
                        'price'        => 52324,
                        'mrp'          => 62789,
                    ],
                    [
                        'size'         => 'Size 14',
                        'weight_grams' => 4.3,
                        'price_14k'    => 48707,
                        'mrp_14k'      => 58448,
                        'price_18k'    => 54317,
                        'mrp_18k'      => 65180,
                        'price_22k'    => 59927,
                        'mrp_22k'      => 71912,
                        'price'        => 54317,
                        'mrp'          => 65180,
                    ],
                ],
            ],
        ]);
    }

    private function mockRazorpay(?array &$capturedParams = null): void
    {
        Http::fake([
            'https://api.razorpay.com/v1/orders' => function ($request) use (&$capturedParams) {
                $capturedParams = $request->data();

                return Http::response([
                    'id'       => 'order_test_var_999',
                    'amount'   => $capturedParams['amount'],
                    'currency' => $capturedParams['currency'],
                    'status'   => 'created',
                ], 200);
            },
        ]);
    }

    /** @test */
    public function order_creation_with_all_variables_preserves_purity_size_color_end_to_end(): void
    {
        $this->actingAs($this->user);

        // 1. Add variable item to cart (Size 14, 18KT Gold, Rose Gold)
        $addResponse = $this->post(route('cart.add'), [
            'product_id' => $this->product->id,
            'quantity'   => 1,
            'options'    => [
                'gold_purity' => '18KT Gold',
                'size'        => 'Size 14',
                'metal_color' => 'Rose Gold',
            ],
        ]);
        $addResponse->assertRedirect();

        // Verify Cart Item was created with exact price 54317 (18KT Size 14)
        $cartItem = CartItem::where('product_id', $this->product->id)->firstOrFail();
        $this->assertEquals(54317.00, (float) $cartItem->price);
        $this->assertEquals('Size 14', $cartItem->options['size']);
        $this->assertEquals('18KT Gold', $cartItem->options['gold_purity']);
        $this->assertEquals('Rose Gold', $cartItem->options['metal_color']);

        // 2. Process checkout with authoritative Razorpay gateway
        $capturedRazorpayParams = null;
        $this->mockRazorpay($capturedRazorpayParams);

        $checkoutResponse = $this->post(route('checkout.process'), [
            'full_name'        => 'Devavrat Singhania',
            'email'            => $this->user->email,
            'phone'            => '+91 98201 11223',
            'address_line_1'   => '44 Altamount Road, Cumballa Hill',
            'city'             => 'Mumbai',
            'state'            => 'Maharashtra',
            'postal_code'      => '400026',
            'country'          => 'India',
            'payment_method'   => 'razorpay',
            'same_as_shipping' => '1',
        ]);

        // 3. Verify Order & OrderItem in Database
        $order = Order::where('user_id', $this->user->id)->latest()->firstOrFail();
        $checkoutResponse->assertRedirect(route('checkout.pay', ['order' => $order->order_reference]));
        $this->assertEquals(54317.00, (float) $order->subtotal);
        $this->assertEquals('PENDING_PAYMENT', $order->status);

        $orderItem = OrderItem::where('order_id', $order->id)->firstOrFail();
        $this->assertEquals(54317.00, (float) $orderItem->unit_price);
        $this->assertEquals(54317.00, (float) $orderItem->subtotal);
        $this->assertEquals('Size 14', $orderItem->options['size']);
        $this->assertEquals('18KT Gold', $orderItem->options['gold_purity']);
        $this->assertEquals('Rose Gold', $orderItem->options['metal_color']);

        // 4. Verify Razorpay was called with exact paise
        $this->assertNotNull($capturedRazorpayParams);
        $this->assertEquals(5431700, $capturedRazorpayParams['amount']);
    }

    /** @test */
    public function admin_order_items_preview_renders_all_variable_customizations(): void
    {
        $this->actingAs($this->user);

        $order = Order::create([
            'order_reference'           => 'MR-2026-VARTEST',
            'user_id'                   => $this->user->id,
            'email'                     => $this->user->email,
            'status'                    => 'CONFIRMED',
            'payment_status'            => 'paid',
            'payment_method'            => 'razorpay',
            'subtotal'                  => 54317.00,
            'grand_total'               => 54317.00,
            'shipping_address_snapshot' => ['city' => 'Mumbai'],
            'billing_address_snapshot'  => ['city' => 'Mumbai'],
        ]);

        OrderItem::create([
            'order_id'         => $order->id,
            'product_id'       => $this->product->id,
            'product_name'     => $this->product->name,
            'sku'              => $this->product->sku,
            'unit_price'       => 54317.00,
            'quantity'         => 1,
            'subtotal'         => 54317.00,
            'options'          => [
                'size'        => 'Size 14',
                'gold_purity' => '18KT Gold',
                'metal_color' => 'Rose Gold',
            ],
            'product_snapshot' => [
                'name'    => $this->product->name,
                'sku'     => $this->product->sku,
                'options' => [
                    'size'        => 'Size 14',
                    'gold_purity' => '18KT Gold',
                    'metal_color' => 'Rose Gold',
                ],
            ],
        ]);

        $renderedHtml = view('filament.orders.items-preview', ['order' => $order])->render();

        $this->assertStringContainsString('Rose Gold', $renderedHtml);
        $this->assertStringContainsString('18KT Gold', $renderedHtml);
        $this->assertStringContainsString('Size 14', $renderedHtml);
        $this->assertStringContainsString('54,317', $renderedHtml);
    }

    /** @test */
    public function multi_item_order_with_distinct_variants_calculates_correct_totals(): void
    {
        $this->actingAs($this->user);

        // Add Variant 1: Size 12 in 14KT (Price: 47105)
        $this->post(route('cart.add'), [
            'product_id' => $this->product->id,
            'quantity'   => 1,
            'options'    => [
                'gold_purity' => '14KT Gold',
                'size'        => 'Size 12',
                'metal_color' => 'Yellow Gold',
            ],
        ])->assertRedirect();

        // Add Variant 2: Size 14 in 18KT (Price: 54317)
        $this->post(route('cart.add'), [
            'product_id' => $this->product->id,
            'quantity'   => 1,
            'options'    => [
                'gold_purity' => '18KT Gold',
                'size'        => 'Size 14',
                'metal_color' => 'White Gold',
            ],
        ])->assertRedirect();

        $cart = Cart::where('user_id', $this->user->id)->firstOrFail();
        $this->assertEquals(2, $cart->items()->count());
        $this->assertEquals(47105 + 54317, (int) round($cart->total));

        // Checkout
        $capturedRazorpayParams = null;
        $this->mockRazorpay($capturedRazorpayParams);

        $resp = $this->post(route('checkout.process'), [
            'full_name'        => 'Devavrat Singhania',
            'email'            => $this->user->email,
            'phone'            => '+91 98201 11223',
            'address_line_1'   => '44 Altamount Road',
            'city'             => 'Mumbai',
            'state'            => 'Maharashtra',
            'postal_code'      => '400026',
            'country'          => 'India',
            'payment_method'   => 'razorpay',
            'same_as_shipping' => '1',
        ]);

        $order = Order::where('user_id', $this->user->id)->latest()->firstOrFail();
        $resp->assertRedirect(route('checkout.pay', ['order' => $order->order_reference]));
        $this->assertEquals(101422.00, (float) $order->subtotal);
        $this->assertEquals(2, $order->items()->count());
        $this->assertEquals(10142200, $capturedRazorpayParams['amount']);
    }

    /** @test */
    public function full_diamond_specifications_render_consistently_across_admin_invoice_and_customer_views(): void
    {
        $this->actingAs($this->user);

        $order = Order::create([
            'order_reference'           => 'MR-2026-DIAMOND-FULFILL',
            'user_id'                   => $this->user->id,
            'email'                     => $this->user->email,
            'status'                    => 'CONFIRMED',
            'payment_status'            => 'paid',
            'payment_method'            => 'razorpay',
            'subtotal'                  => 159212.00,
            'grand_total'               => 159212.00,
            'currency'                  => 'INR',
            'currency_symbol'           => '₹',
            'shipping_address_snapshot' => [
                'full_name'      => 'Devavrat Singhania',
                'address_line_1' => '44 Altamount Road',
                'city'           => 'Mumbai',
                'state'          => 'Maharashtra',
                'postal_code'    => '400026',
            ],
            'billing_address_snapshot'  => [
                'full_name'      => 'Devavrat Singhania',
                'address_line_1' => '44 Altamount Road',
                'city'           => 'Mumbai',
                'state'          => 'Maharashtra',
                'postal_code'    => '400026',
            ],
        ]);

        $item = OrderItem::create([
            'order_id'         => $order->id,
            'product_id'       => $this->product->id,
            'product_name'     => 'Aura Oval Solitaire Diamond Ring',
            'sku'              => 'SOL-OVAL-01',
            'unit_price'       => 159212.00,
            'quantity'         => 1,
            'subtotal'         => 159212.00,
            'options'          => [
                'size'            => 'Size 14',
                'gold_purity'     => '18KT Gold',
                'metal_color'     => 'Rose Gold',
                'diamond_carat'   => '1.20 ct',
                'diamond_clarity' => 'VVS1',
                'diamond_color'   => 'E-F Color',
            ],
            'product_snapshot' => [
                'name'       => 'Aura Oval Solitaire Diamond Ring',
                'sku'        => 'SOL-OVAL-01',
                'slug'       => 'aura-oval-solitaire-diamond-ring',
                'attributes' => [
                    'diamond_carat'   => '1.20',
                    'diamond_clarity' => 'VVS1',
                    'diamond_color'   => 'E-F Color',
                ],
            ],
        ]);

        // 1. Admin Preview (Filament)
        $adminHtml = view('filament.orders.items-preview', ['order' => $order])->render();
        $this->assertStringContainsString('18KT Gold', $adminHtml);
        $this->assertStringContainsString('Rose Gold', $adminHtml);
        $this->assertStringContainsString('Size 14', $adminHtml);
        $this->assertStringContainsString('1.20 ct', $adminHtml);
        $this->assertStringContainsString('VVS1', $adminHtml);
        $this->assertStringContainsString('E-F Color', $adminHtml);

        // 2. Tax Invoice PDF
        $invoiceHtml = view('pdf.order_invoice', ['order' => $order])->render();
        $this->assertStringContainsString('18KT Gold', $invoiceHtml);
        $this->assertStringContainsString('Rose Gold', $invoiceHtml);
        $this->assertStringContainsString('Size 14', $invoiceHtml);
        $this->assertStringContainsString('VVS1', $invoiceHtml);
        $this->assertStringContainsString('1.20 ct', $invoiceHtml);

        // 3. Customer Account Order Detail
        $this->get(route('account.orders.show', $order->order_reference))
            ->assertOk()
            ->assertSee('18KT Gold')
            ->assertSee('Rose Gold')
            ->assertSee('Size 14')
            ->assertSee('1.20 ct')
            ->assertSee('VVS1');

        // 4. Order Confirmation Page
        $this->get(route('checkout.confirmation', $order->order_reference))
            ->assertOk()
            ->assertSee('18KT Gold')
            ->assertSee('Rose Gold')
            ->assertSee('VVS1');

        // 5. Order Tracking Page
        $this->get(route('tracking.index', ['order_reference' => $order->order_reference, 'email' => $order->email]))
            ->assertOk()
            ->assertSee('18KT Gold')
            ->assertSee('Rose Gold')
            ->assertSee('VVS1');

        // 6. Order Confirmation Email
        $emailHtml = view('emails.orders.confirmation', ['order' => $order])->render();
        $this->assertStringContainsString('18KT Gold', $emailHtml);
        $this->assertStringContainsString('Rose Gold', $emailHtml);
        $this->assertStringContainsString('VVS1', $emailHtml);
        $this->assertStringContainsString('1.20 ct', $emailHtml);
    }

    public function test_customer_selected_diamond_size_reflects_across_entire_order_lifecycle(): void
    {
        $this->actingAs($this->user);

        $order = Order::create([
            'order_reference'  => 'ORD-250CT-TEST',
            'user_id'          => $this->user->id,
            'email'            => $this->user->email,
            'status'           => Order::STATUS_CONFIRMED,
            'payment_status'   => 'paid',
            'payment_method'   => 'razorpay',
            'subtotal'         => 285000.00,
            'tax_amount'       => 0.00,
            'shipping_amount'  => 0.00,
            'discount_amount'  => 0.00,
            'grand_total'      => 285000.00,
            'currency'                  => 'INR',
            'currency_symbol'           => '₹',
            'shipping_address_snapshot' => [
                'full_name'      => 'Devavrat Singhania',
                'address_line_1' => '74 Marine Drive',
                'city'           => 'Mumbai',
                'state'          => 'Maharashtra',
                'postal_code'    => '400020',
                'phone'          => '9876543210',
            ],
            'billing_address_snapshot'  => [
                'full_name'      => 'Devavrat Singhania',
                'address_line_1' => '74 Marine Drive',
                'city'           => 'Mumbai',
                'state'          => 'Maharashtra',
                'postal_code'    => '400020',
                'phone'          => '9876543210',
            ],
        ]);

        $item = OrderItem::create([
            'order_id'         => $order->id,
            'product_id'       => $this->product->id,
            'product_name'     => 'Aura Royal Solitaire Diamond Ring',
            'sku'              => 'SOL-AURA-250CT',
            'unit_price'       => 285000.00,
            'quantity'         => 1,
            'subtotal'         => 285000.00,
            'options'          => [
                'size'            => 'Size 14',
                'gold_purity'     => '18KT Gold',
                'metal_color'     => 'Yellow Gold',
                'diamond_carat'   => '2.50 ct',
                'diamond_clarity' => 'VVS1',
            ],
            'product_snapshot' => [
                'name'            => 'Aura Royal Solitaire Diamond Ring',
                'sku'             => 'SOL-AURA-250CT',
                'slug'            => 'aura-royal-solitaire-diamond-ring',
                'gold_purity'     => '18KT Gold',
                'metal_color'     => 'Yellow Gold',
                'size'            => 'Size 14',
                'diamond_carat'   => '2.50 ct',
                'diamond_clarity' => 'VVS1',
            ],
        ]);

        // 1. Admin Preview (Filament) - Checks that 2.50 ct is clearly displayed
        $adminHtml = view('filament.orders.items-preview', ['order' => $order])->render();
        $this->assertStringContainsString('Diamond Size:', $adminHtml);
        $this->assertStringContainsString('2.50 ct', $adminHtml);
        $this->assertStringContainsString('VVS1', $adminHtml);
        $this->assertStringContainsString('Yellow Gold', $adminHtml);
        $this->assertStringContainsString('18KT Gold', $adminHtml);

        // 2. Tax Invoice PDF - Checks that 2.50 ct and Diamond Size appear on invoice
        $invoiceHtml = view('pdf.order_invoice', ['order' => $order])->render();
        $this->assertStringContainsString('Diamond Size: 2.50 ct', $invoiceHtml);
        $this->assertStringContainsString('Diamond Clarity: VVS1', $invoiceHtml);
        $this->assertStringContainsString('Gold Purity: 18KT Gold', $invoiceHtml);
        $this->assertStringContainsString('Metal Tone: Yellow Gold', $invoiceHtml);

        // 3. Customer Account Order Detail
        $this->get(route('account.orders.show', $order->order_reference))
            ->assertOk()
            ->assertSee('2.50 ct')
            ->assertSee('VVS1')
            ->assertSee('18KT Gold')
            ->assertSee('Yellow Gold');

        // 4. Order Confirmation Page
        $this->get(route('checkout.confirmation', $order->order_reference))
            ->assertOk()
            ->assertSee('2.50 ct')
            ->assertSee('VVS1')
            ->assertSee('18KT Gold');

        // 5. Order Tracking Page
        $this->get(route('tracking.index', ['order_reference' => $order->order_reference, 'email' => $order->email]))
            ->assertOk()
            ->assertSee('2.50 ct')
            ->assertSee('VVS1')
            ->assertSee('18KT Gold');

        // 6. Order Confirmation Email
        $emailHtml = view('emails.orders.confirmation', ['order' => $order])->render();
        $this->assertTrue(str_contains($emailHtml, 'Diamond Size:') || str_contains($emailHtml, 'Carat:'));
        $this->assertStringContainsString('2.50 ct', $emailHtml);
        $this->assertStringContainsString('VVS1', $emailHtml);
    }
}
