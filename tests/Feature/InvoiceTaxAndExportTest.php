<?php

namespace Tests\Feature;

use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\SiteSetting;
use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class InvoiceTaxAndExportTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;
    protected Product $product;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(\Database\Seeders\EcommerceSeeder::class);

        $this->user = User::factory()->create([
            'email' => 'collector@aelinajewel.com',
            'email_verified_at' => now(),
        ]);

        $this->product = Product::published()
            ->where('inventory_type', 'READY_TO_SHIP')
            ->where('stock', '>', 2)
            ->firstOrFail();

        SiteSetting::set('invoice_address', 'Flagship Atelier, Surat, Gujarat, India', 'invoice');
        SiteSetting::set('invoice_state', 'Gujarat', 'invoice');
        SiteSetting::set('invoice_tax_rate', '3', 'invoice');
        SiteSetting::set('invoice_hsn_code', '7113', 'invoice');
    }

    private function addCartItem(): void
    {
        $cart = Cart::create(['user_id' => $this->user->id]);
        CartItem::create([
            'cart_id' => $cart->id,
            'product_id' => $this->product->id,
            'quantity' => 1,
            'price' => $this->product->price,
        ]);
        $cart->recalculateTotal();
    }

    private function fakeRazorpayOrder(): void
    {
        config([
            'services.razorpay.key' => 'rzp_test_mock_key_12345',
            'services.razorpay.secret' => 'rzp_test_mock_secret_12345',
            'services.razorpay.currency' => 'INR',
        ]);

        Http::fake([
            'https://api.razorpay.com/v1/orders' => Http::response([
                'id' => 'order_test_gst_001',
                'amount' => (int) round($this->product->price * 100),
                'currency' => 'INR',
                'status' => 'created',
            ], 200),
        ]);
    }

    public function test_domestic_intra_state_checkout_and_invoice_splits_cgst_and_sgst(): void
    {
        $this->actingAs($this->user);
        $this->addCartItem();
        $this->fakeRazorpayOrder();

        $response = $this->post(route('checkout.process'), [
            'full_name' => 'Ananya Patel',
            'email' => $this->user->email,
            'phone' => '+91 98201 45678',
            'address_line_1' => '14 Ghod Dod Road',
            'city' => 'Surat',
            'state' => 'Gujarat',
            'postal_code' => '395007',
            'country' => 'India',
            'payment_method' => 'razorpay',
        ]);

        $response->assertRedirect();

        $order = Order::latest('id')->firstOrFail();
        $expectedTax = round($order->subtotal - ($order->subtotal / 1.03), 2);
        $this->assertEquals($expectedTax, (float) $order->tax);

        $order->update(['status' => Order::STATUS_CONFIRMED, 'payment_status' => 'paid']);

        $html = view('pdf.order_invoice', compact('order'))->render();
        $this->assertStringContainsString('Tax Invoice', $html);
        $this->assertStringContainsString('CGST (1.5% Included)', $html);
        $this->assertStringContainsString('SGST (1.5% Included)', $html);
        $this->assertStringNotContainsString('IGST (3% Included)', $html);
        $this->assertStringContainsString('Billing Address', $html);
        $this->assertStringContainsString('Shipping Address', $html);
        $this->assertStringContainsString('Gujarat', $html);
        $this->assertStringContainsString('HSN:', $html);
        $this->assertStringContainsString('7113', $html);

        $pdf = Pdf::loadHTML($html)->output();
        $this->assertStringStartsWith('%PDF-', $pdf);

        $mail = new \App\Mail\OrderConfirmationMail($order);
        $this->assertStringContainsString('& Tax Invoice', $mail->envelope()->subject);

        $accountView = $this->get(route('account.orders.show', $order->order_reference));
        $accountView->assertStatus(200);
        $accountView->assertSee('CGST (1.5%) + SGST (1.5%)');
    }

    public function test_domestic_inter_state_invoice_applies_igst_3_percent(): void
    {
        $order = Order::create([
            'order_reference' => 'MR-2026-IGST01',
            'user_id' => $this->user->id,
            'email' => $this->user->email,
            'currency' => 'INR',
            'currency_symbol' => '₹',
            'subtotal' => 103000,
            'tax' => 3000,
            'shipping_fee' => 0,
            'discount' => 0,
            'grand_total' => 103000,
            'status' => Order::STATUS_CONFIRMED,
            'payment_status' => 'paid',
            'payment_method' => 'razorpay',
            'shipping_address_snapshot' => [
                'full_name' => 'Rohan Mehta',
                'address_line_1' => 'Marine Drive',
                'city' => 'Mumbai',
                'state' => 'Maharashtra',
                'postal_code' => '400020',
                'country' => 'India',
                'phone' => '+91 98201 45678',
            ],
            'billing_address_snapshot' => [
                'full_name' => 'Rohan Mehta',
                'address_line_1' => 'Marine Drive',
                'city' => 'Mumbai',
                'state' => 'Maharashtra',
                'postal_code' => '400020',
                'country' => 'India',
                'phone' => '+91 98201 45678',
            ],
        ]);

        OrderItem::create([
            'order_id' => $order->id,
            'product_name' => 'Solitaire Ring',
            'sku' => 'AJ-IGST-01',
            'quantity' => 1,
            'unit_price' => 103000,
            'subtotal' => 103000,
        ]);

        $html = view('pdf.order_invoice', compact('order'))->render();
        $this->assertStringContainsString('Tax Invoice', $html);
        $this->assertStringContainsString('IGST (3% Included)', $html);
        $this->assertStringNotContainsString('CGST (1.5% Included)', $html);
        $this->assertStringContainsString('Maharashtra - 400020', $html);
    }

    public function test_international_export_checkout_and_invoice_records_zero_gst(): void
    {
        SiteSetting::set('invoice_lut_arn', 'AD070426000123X', 'invoice');

        $this->actingAs($this->user);
        $this->addCartItem();
        $this->fakeRazorpayOrder();

        $response = $this->post(route('checkout.process'), [
            'full_name' => 'Elena Vance',
            'email' => $this->user->email,
            'phone' => '+1 415 555 0199',
            'address_line_1' => '450 Sutter Street',
            'city' => 'San Francisco',
            'state' => 'California',
            'postal_code' => '94108',
            'country' => 'United States',
            'payment_method' => 'razorpay',
        ]);

        $response->assertRedirect();

        $order = Order::latest('id')->firstOrFail();
        $this->assertSame(0.0, (float) $order->tax);
        $this->assertGreaterThan(0, (float) $order->grand_total);

        $order->update(['status' => Order::STATUS_CONFIRMED, 'payment_status' => 'paid']);

        $html = view('pdf.order_invoice', compact('order'))->render();
        $this->assertStringContainsString('Export Invoice', $html);
        $this->assertStringContainsString('Net Export Value', $html);
        $this->assertStringContainsString('Export IGST (0% LUT)', $html);
        $this->assertStringContainsString('AD070426000123X', $html);
        $this->assertStringContainsString('United States', $html);
        $this->assertStringNotContainsString('CGST (1.5% Included)', $html);
        $this->assertStringNotContainsString('IGST (3% Included)', $html);

        $pdf = Pdf::loadHTML($html)->output();
        $this->assertStringStartsWith('%PDF-', $pdf);

        $mail = new \App\Mail\OrderConfirmationMail($order);
        $this->assertStringContainsString('& Export Invoice', $mail->envelope()->subject);

        $accountView = $this->get(route('account.orders.show', $order->order_reference));
        $accountView->assertStatus(200);
        $accountView->assertSee('Export IGST (0% LUT)');

        $adminPreviewHtml = view('filament.orders.items-preview', ['order' => $order])->render();
        $this->assertStringContainsString('Export IGST (0% LUT)', $adminPreviewHtml);
        $this->assertStringNotContainsString('GST (3% Included)', $adminPreviewHtml);
    }

    public function test_admin_panel_gst_settings_orders_edit_and_pdf_routes_work_end_to_end(): void
    {
        $admin = User::factory()->create([
            'is_admin' => true,
            'email_verified_at' => now(),
        ]);

        // 1. Admin GST Settings Page loads and saves via Livewire cleanly
        $settingsRes = $this->actingAs($admin, 'admin')->get('/admin/invoice-gst-settings');
        $settingsRes->assertSuccessful();
        $settingsRes->assertSee('Dispatch / Seller State (India)');
        $settingsRes->assertSee('Export LUT ARN Number (Optional)');
        $settingsRes->assertSee('HSN Code (Jewellery)');
        $settingsRes->assertSee('Authorised Signatory Signature Image (Optional)');

        \Livewire\Livewire::actingAs($admin, 'admin')
            ->test(\App\Filament\Pages\InvoiceGstSettings::class)
            ->set('invoice_state', 'Gujarat')
            ->set('invoice_hsn_code', '7113')
            ->set('invoice_lut_arn', 'AD070426000999Z')
            ->set('invoice_tax_rate', '3')
            ->set('invoice_signatory_name', 'Proprietor (Surat)')
            ->call('save')
            ->assertHasNoErrors();

        $this->assertSame('AD070426000999Z', SiteSetting::get('invoice_lut_arn'));

        // 2. Domestic Order & Export Order render cleanly in Admin Order Edit + PDF Stream + Confirmation
        $exportOrder = Order::create([
            'order_reference' => 'MR-2026-EXP99',
            'user_id' => $this->user->id,
            'email' => $this->user->email,
            'currency' => 'USD',
            'currency_symbol' => '$',
            'subtotal' => 1500,
            'tax' => 0,
            'shipping_fee' => 0,
            'discount' => 0,
            'grand_total' => 1500,
            'status' => Order::STATUS_CONFIRMED,
            'payment_status' => 'paid',
            'payment_method' => 'razorpay',
            'shipping_address_snapshot' => [
                'full_name' => 'Elena Vance',
                'address_line_1' => '450 Sutter Street',
                'city' => 'San Francisco',
                'state' => 'California',
                'postal_code' => '94108',
                'country' => 'United States',
                'phone' => '+1 415 555 0199',
            ],
            'billing_address_snapshot' => [
                'full_name' => 'Elena Vance',
                'address_line_1' => '450 Sutter Street',
                'city' => 'San Francisco',
                'state' => 'California',
                'postal_code' => '94108',
                'country' => 'United States',
                'phone' => '+1 415 555 0199',
            ],
        ]);

        OrderItem::create([
            'order_id' => $exportOrder->id,
            'product_name' => 'Heritage Oval Ring',
            'sku' => 'AJ-EXP-99',
            'quantity' => 1,
            'unit_price' => 1500,
            'subtotal' => 1500,
        ]);

        $adminOrderEdit = $this->actingAs($admin, 'admin')->get("/admin/orders/{$exportOrder->id}/edit");
        $adminOrderEdit->assertSuccessful();
        $adminOrderEdit->assertSee('MR-2026-EXP99');
        $adminOrderEdit->assertSee('Export IGST (0% LUT)');

        $adminPdfRes = $this->actingAs($admin, 'admin')->get(route('admin.orders.pdf', $exportOrder));
        $adminPdfRes->assertSuccessful();
        $this->assertStringContainsString('application/pdf', (string) $adminPdfRes->headers->get('content-type'));

        $publicPdfRes = $this->get(route('orders.invoice.public', [
            'order' => $exportOrder->order_reference,
            'email' => $exportOrder->email,
        ]));
        $publicPdfRes->assertSuccessful();
        $this->assertStringContainsString('application/pdf', (string) $publicPdfRes->headers->get('content-type'));
    }

    public function test_utgst_and_uploaded_signature_render_cleanly_on_invoice(): void
    {
        // 1. Gujarat (Surat) -> Daman & Diu (UT) is inter-jurisdiction, so IGST 3% applies (NOT UTGST)
        $orderToDaman = Order::create([
            'order_reference' => 'MR-2026-DMN01',
            'user_id' => $this->user->id,
            'email' => $this->user->email,
            'currency' => 'INR',
            'currency_symbol' => '₹',
            'subtotal' => 103000,
            'tax' => 3000,
            'shipping_fee' => 0,
            'discount' => 0,
            'grand_total' => 103000,
            'status' => Order::STATUS_CONFIRMED,
            'payment_status' => 'paid',
            'payment_method' => 'razorpay',
            'shipping_address_snapshot' => [
                'full_name' => 'Dev Patel',
                'address_line_1' => 'Nani Daman',
                'city' => 'Daman',
                'state' => 'Daman and Diu',
                'postal_code' => '396210',
                'country' => 'India',
                'phone' => '+91 98201 45678',
            ],
            'billing_address_snapshot' => [
                'full_name' => 'Dev Patel',
                'address_line_1' => 'Nani Daman',
                'city' => 'Daman',
                'state' => 'Daman and Diu',
                'postal_code' => '396210',
                'country' => 'India',
                'phone' => '+91 98201 45678',
            ],
        ]);
        OrderItem::create([
            'order_id' => $orderToDaman->id,
            'product_name' => 'Solitaire Studs',
            'sku' => 'AJ-DMN-01',
            'quantity' => 1,
            'unit_price' => 103000,
            'subtotal' => 103000,
        ]);

        $damanHtml = view('pdf.order_invoice', ['order' => $orderToDaman])->render();
        $this->assertStringContainsString('IGST (3% Included)', $damanHtml);
        $this->assertStringNotContainsString('UTGST', $damanHtml);

        // 2. Intra-UT without legislature (Chandigarh -> Chandigarh) applies CGST + UTGST
        SiteSetting::set('invoice_address', 'Atelier Chandigarh, Chandigarh, India', 'invoice');
        SiteSetting::set('invoice_state', 'Chandigarh', 'invoice');

        // 3. Upload a temporary signature PNG into public disk and configure signatory designation
        \Illuminate\Support\Facades\Storage::fake('public');
        $pngTiny = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNkYAAAAAYAAjCB0C8AAAAASUVORK5CYII=');
        \Illuminate\Support\Facades\Storage::disk('public')->put('invoice-signatures/test-sign.png', $pngTiny);
        SiteSetting::set('invoice_signature_image', 'invoice-signatures/test-sign.png', 'invoice');
        SiteSetting::set('invoice_signatory_name', 'Managing Partner (Surat)', 'invoice');

        $utOrder = Order::create([
            'order_reference' => 'MR-2026-CHD01',
            'user_id' => $this->user->id,
            'email' => $this->user->email,
            'currency' => 'INR',
            'currency_symbol' => '₹',
            'subtotal' => 103000,
            'tax' => 3000,
            'shipping_fee' => 0,
            'discount' => 0,
            'grand_total' => 103000,
            'status' => Order::STATUS_CONFIRMED,
            'payment_status' => 'paid',
            'payment_method' => 'razorpay',
            'shipping_address_snapshot' => [
                'full_name' => 'Rhea Gill',
                'address_line_1' => 'Sector 17',
                'city' => 'Chandigarh',
                'state' => 'Chandigarh',
                'postal_code' => '160017',
                'country' => 'India',
                'phone' => '+91 98201 45678',
            ],
            'billing_address_snapshot' => [
                'full_name' => 'Rhea Gill',
                'address_line_1' => 'Sector 17',
                'city' => 'Chandigarh',
                'state' => 'Chandigarh',
                'postal_code' => '160017',
                'country' => 'India',
                'phone' => '+91 98201 45678',
            ],
        ]);
        OrderItem::create([
            'order_id' => $utOrder->id,
            'product_name' => 'Diamond Band',
            'sku' => 'AJ-CHD-01',
            'quantity' => 1,
            'unit_price' => 103000,
            'subtotal' => 103000,
        ]);

        $utHtml = view('pdf.order_invoice', ['order' => $utOrder])->render();
        $this->assertStringContainsString('CGST (1.5% Included)', $utHtml);
        $this->assertStringContainsString('UTGST (1.5% Included)', $utHtml);
        $this->assertStringContainsString('data:image/png;base64,', $utHtml);
        $this->assertStringContainsString('Managing Partner (Surat)', $utHtml);

        $pdf = Pdf::loadHTML($utHtml)->output();
        $this->assertStringStartsWith('%PDF-', $pdf);
    }

    public function test_size_variants_inch_and_dark_mode_dispatch_card_render_cleanly(): void
    {
        $earring = Product::create([
            'name'           => '2 Carat Halo Studs',
            'slug'           => '2-carat-halo-studs-test',
            'sku'            => 'AJ-EAR-INCH',
            'price'          => 123456,
            'status'         => 'published',
            'inventory_type' => 'MADE_TO_ORDER',
            'attributes'     => [
                'size_label'    => 'Wrist Size',
                'size_variants' => [
                    ['size' => '6.5 Inch'],
                    ['size' => '7.0 Inch'],
                ],
            ],
        ]);

        $this->actingAs($this->user);
        $this->post(route('cart.add'), [
            'product_id' => $earring->id,
            'quantity'   => 1,
            'options'    => [
                'gold_purity' => '18KT Gold',
                'metal_color' => 'Yellow Gold',
            ],
        ])->assertRedirect();

        $cart = Cart::where('user_id', $this->user->id)->firstOrFail();
        $cartItem = $cart->items()->latest('id')->firstOrFail();
        $this->assertSame('6.5 Inch', $cartItem->options['size'] ?? null);

        // Historical order without size in options falls back to product's size_variants
        $order = Order::create([
            'order_reference'           => 'MR-2026-INCH01',
            'user_id'                   => $this->user->id,
            'email'                     => $this->user->email,
            'currency'                  => 'INR',
            'currency_symbol'           => '₹',
            'subtotal'                  => 123456,
            'tax'                       => 0,
            'grand_total'               => 123456,
            'status'                    => Order::STATUS_CONFIRMED,
            'payment_status'            => 'paid',
            'shipping_address_snapshot' => ['full_name' => 'Sandip', 'country' => 'United States'],
            'billing_address_snapshot'  => ['full_name' => 'Sandip', 'country' => 'United States'],
        ]);
        OrderItem::create([
            'order_id'     => $order->id,
            'product_id'   => $earring->id,
            'product_name' => $earring->name,
            'quantity'     => 1,
            'unit_price'   => 123456,
            'subtotal'     => 123456,
            'options'      => ['gold_purity' => '18KT Gold', 'metal_color' => 'Yellow Gold'],
        ]);

        $previewHtml = view('filament.orders.items-preview', ['order' => $order->load('items.product')])->render();
        $this->assertStringContainsString('Wrist Size:', $previewHtml);
        $this->assertStringContainsString('6.5 Inch', $previewHtml);
        $this->assertStringContainsString('dispatch-risk-card is-elevated', $previewHtml);
        $this->assertStringContainsString(':is(.dark) .dispatch-risk-card.is-elevated', $previewHtml);

        $pdfHtml = view('pdf.order_invoice', ['order' => $order])->render();
        $this->assertStringContainsString('Wrist Size: 6.5 Inch', $pdfHtml);
    }

    public function test_admin_site_settings_hides_duplicate_bullion_currency_and_invoice_keys(): void
    {
        $admin = User::factory()->create([
            'is_admin'          => true,
            'email_verified_at' => now(),
        ]);

        SiteSetting::set('footer_tagline', 'Fine Atelier Footer Tagline', 'footer', 'Footer Tagline');
        SiteSetting::set('gold_rate_10kt', '3166.67', 'general', 'Gold Rate 10Kt');
        SiteSetting::set('silver_rate_925', '95', 'general', 'Silver Rate 925');
        SiteSetting::set('diamond_rate_vvs1', '110000', 'general', 'Diamond Rate Vvs1');
        SiteSetting::set('currency_api_last_update_utc', 'Thu, 03 Dec 2026', 'general', 'Currency Api Last Update Utc');

        $res = $this->actingAs($admin, 'admin')->get('/admin/site-settings');
        $res->assertSuccessful();
        $res->assertSee('footer_tagline');
        $res->assertDontSee('gold_rate_10kt');
        $res->assertDontSee('silver_rate_925');
        $res->assertDontSee('diamond_rate_vvs1');
        $res->assertDontSee('currency_api_last_update_utc');
    }
}

