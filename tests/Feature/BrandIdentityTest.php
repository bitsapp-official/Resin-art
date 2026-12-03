<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\SiteSetting;
use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BrandIdentityTest extends TestCase
{
    use RefreshDatabase;

    public function test_aelina_jewel_logo_assets_exist_in_public_images(): void
    {
        $this->assertFileExists(public_path('images/aelinajewel-logo-original.svg'));
        $this->assertFileExists(public_path('images/aelinajewel-logo.svg'));
        $this->assertFileExists(public_path('images/aelinajewel-logo-light.svg'));
        $this->assertFileExists(public_path('images/aelinajewel-monogram.svg'));
        $this->assertFileExists(public_path('images/aelinajewel-monogram-light.svg'));
    }

    public function test_storefront_and_admin_render_aelina_jewel_branding_and_logos(): void
    {
        $home = $this->get('/');
        $home->assertStatus(200);
        $home->assertSee('Aelina Jewel');
        $home->assertSee('Luxury That Lasts Forever');
        $home->assertSee('data-brand-logo="aelinajewel-logo"', false);
        $home->assertSee('viewBox="60 148 380 205"', false);
        $home->assertSee('color: #5a0506;', false);
        $home->assertSee('color: #C7B69C;', false);
        $home->assertSee('aelinajewel-monogram.svg');
        $home->assertDontSee('Solitaire Fine Jewels');

        $shop = $this->get('/shop');
        $shop->assertStatus(200);
        $shop->assertSee('Aelina Jewel');
        $shop->assertSee('data-brand-logo="aelinajewel-logo"', false);
        $shop->assertDontSee('Solitaire Fine Jewels');

        $adminLogin = $this->get('/admin/login');
        $adminLogin->assertStatus(200);
        $adminLogin->assertSee('Aelina Jewel');
        $adminLogin->assertSee('data-brand-logo="aelinajewel-logo"', false);
        $adminLogin->assertSee('aelina-logo-auto', false);
    }

    public function test_order_invoice_pdf_and_emails_render_aelina_jewel_branding(): void
    {
        $order = Order::create([
            'order_reference' => 'ORD-AELINA-01',
            'email' => 'collector@aelinajewel.com',
            'subtotal' => 100000,
            'tax_amount' => 3000,
            'shipping_amount' => 0,
            'discount_amount' => 0,
            'grand_total' => 103000,
            'currency' => 'INR',
            'currency_symbol' => '₹',
            'status' => Order::STATUS_CONFIRMED,
            'payment_status' => 'paid',
            'payment_method' => 'card',
            'shipping_address_snapshot' => [
                'full_name' => 'Aelina Collector',
                'address_line_1' => 'Marine Drive',
                'city' => 'Mumbai',
                'state' => 'Maharashtra',
                'postal_code' => '400020',
                'phone' => '9876543210',
            ],
            'billing_address_snapshot' => [
                'full_name' => 'Aelina Collector',
                'address_line_1' => 'Marine Drive',
                'city' => 'Mumbai',
                'state' => 'Maharashtra',
                'postal_code' => '400020',
                'phone' => '9876543210',
            ],
        ]);

        OrderItem::create([
            'order_id' => $order->id,
            'product_name' => 'Signature Diamond Ring',
            'sku' => 'AJ-SIG-01',
            'quantity' => 1,
            'unit_price' => 103000,
            'subtotal' => 103000,
            'options' => ['gold_purity' => '18KT Gold'],
        ]);

        $invoiceHtml = view('pdf.order_invoice', ['order' => $order])->render();
        $expectedLogoUri = 'data:image/svg+xml;base64,' . base64_encode(file_get_contents(public_path('images/aelinajewel-logo.svg')));
        $this->assertStringContainsString('Aelina Jewel', $invoiceHtml);
        $this->assertStringContainsString($expectedLogoUri, $invoiceHtml);
        $this->assertStringContainsString('Total Paid (INR)', $invoiceHtml);
        $this->assertStringContainsString('Rupees One Lakh Three Thousand Only', $invoiceHtml);
        $this->assertStringContainsString('Marine Drive', $invoiceHtml);
        $this->assertStringNotContainsString('Solitaire Fine Jewels', $invoiceHtml);

        $pdf = Pdf::loadHTML($invoiceHtml)->output();
        $this->assertNotEmpty($pdf);
        $this->assertStringStartsWith('%PDF-', $pdf);

        $emailHtml = view('emails.orders.confirmation', ['order' => $order])->render();
        $this->assertStringContainsString('Aelina Jewel', $emailHtml);
        $this->assertStringNotContainsString('Solitaire Fine Jewels', $emailHtml);
    }

    public function test_rebrand_migration_preserves_existing_products_and_skus_untouched(): void
    {
        $product = Product::create([
            'name' => 'Solitaire Fine Jewels Heritage Ring',
            'slug' => 'solitaire-fine-jewels-heritage-ring',
            'sku' => 'SOL-CLIENT-999',
            'description' => 'Client live product description',
            'price' => 145000,
            'status' => 'published',
            'inventory_type' => 'READY_TO_SHIP',
            'stock' => 4,
            'attributes' => [
                'pricing_mode' => 'dynamic',
                'gold_weight_grams' => 4.2,
                'making_charge' => 750,
                'diamond_value' => 25000,
                'cut_price_percent' => 15,
            ],
        ]);

        SiteSetting::set('invoice_brand_name', 'Solitaire Fine Jewels');

        $migration = require database_path('migrations/2026_12_01_000001_rebrand_to_aelina_jewel.php');
        $migration->up();

        $freshProduct = Product::findOrFail($product->id);
        $this->assertSame('Solitaire Fine Jewels Heritage Ring', $freshProduct->name);
        $this->assertSame('solitaire-fine-jewels-heritage-ring', $freshProduct->slug);
        $this->assertSame('SOL-CLIENT-999', $freshProduct->sku);
        $this->assertEquals(145000, $freshProduct->price);
        $this->assertSame(15, $freshProduct->attributes['cut_price_percent']);
        $this->assertSame(
            'Aelina Jewel',
            SiteSetting::withoutGlobalScopes()->where('key', 'invoice_brand_name')->value('value')
        );
    }

    public function test_storefront_renders_custom_jewelry_scrollbar(): void
    {
        $response = $this->get(route('shop.index'));

        $response->assertStatus(200);
        $response->assertSee('atelier-custom-scroll', false);
        $response->assertSee('atelier-jewelry-scrollbar', false);
        $response->assertSee('atelier-chain-track', false);
        $response->assertSee('atelier-diamond-thumb', false);
        $response->assertSee('atelier-diamond-gem', false);
        $response->assertDontSee('diamond-marquee-track', false);
    }
}
