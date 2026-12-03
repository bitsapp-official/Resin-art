<?php

namespace Database\Seeders;

use App\Models\PolicyPage;
use Illuminate\Database\Seeder;

class PolicyPageSeeder extends Seeder
{
    public function run(): void
    {
        $pages = [
            [
                'slug'             => 'shipping',
                'title'            => 'Shipping & Delivery Policy',
                'hero_badge'       => 'COMPLIMENTARY WORLDWIDE DELIVERY',
                'hero_label'       => '100% Insured courier dispatch on bespoke made-to-order fine jewellery.',
                'meta_title'       => 'Shipping & Delivery Policy — Aelina Jewel',
                'meta_description' => 'Aelina Jewel shipping and insured delivery policy for bespoke diamond and gold jewellery orders.',
                'content'          => '<h2>100% Free Worldwide Insured Shipping</h2>
<p>At Aelina Jewel, we provide <strong>100% complimentary, insured shipping</strong> on orders placed through our store — with zero extra shipping fees or hidden handling charges at checkout.</p>

<h2>Bespoke Made-to-Order Production Timeline</h2>
<p>Every piece from Aelina Jewel is <strong>crafted to order</strong> according to your selected ring size, gold purity (10KT, 14KT, 18KT, or 22KT), metal colour (Yellow Gold, White Gold, or Rose Gold), and diamond specifications rather than pulled from mass warehouse stock.</p>
<ul>
    <li><strong>Production &amp; Dispatch Updates:</strong> Once your order is confirmed, crafting begins promptly after the 3-hour cancellation window closes. You will receive email notifications and live status updates as your piece progresses from workshop completion to dispatch.</li>
    <li><strong>Order Tracking:</strong> You can check your order progress anytime using your Order Reference Number and checkout email on our <a href="/track-order">Order Tracking</a> page or inside your <a href="/account/orders">Account Orders</a> dashboard.</li>
</ul>

<h2>100% Door-to-Door Transit Insurance</h2>
<p>Every shipment is insured by Aelina Jewel during transit until physical handover at your delivery address. In the event of verified courier loss prior to delivery, our support team will coordinate directly with our logistics partner and resolve your order.</p>

<h2>Secure Packaging &amp; Delivery Inspection</h2>
<p>All orders are dispatched in discreet outer packaging bearing no visible mention of jewellery or diamonds inside, along with applicable product documentation and certificates inside the presentation box.</p>

<h2>Mandatory Signature &amp; Package Inspection</h2>
<p>For shipment security, deliveries require a recipient signature at the delivery address:</p>
<ul>
    <li><strong>Check Before Accepting:</strong> Examine the outer parcel and seal carefully upon handover. If the outer packaging appears torn, crushed, opened, or tampered with, <strong>refuse delivery immediately</strong> and contact our support team.</li>
    <li><strong>Record Unboxing Video:</strong> Upon accepting delivery, please record a <strong>continuous, unedited unboxing video</strong> from the sealed outer shipping label through opening the jewellery box inside, as detailed in our <a href="/legal/return">Return, Exchange &amp; Cancellation Policy</a>.</li>
</ul>

<h2>International Customs &amp; Duties</h2>
<p>For deliveries outside India, any local customs duties, import taxes, or destination clearance fees charged by the destination country’s customs authorities are the responsibility of the recipient.</p>

<h2>Support Contact</h2>
<p>For delivery questions or address assistance before dispatch, reach our team at <a href="mailto:concierge@aelinajewel.com">concierge@aelinajewel.com</a> or via our <a href="/contact">Contact Page</a>.</p>',
            ],
            [
                'slug'             => 'return',
                'title'            => 'Return, Exchange & Cancellation Policy',
                'hero_badge'       => 'BESPOKE MADE-TO-ORDER POLICY',
                'hero_label'       => 'Custom made to order — 3-hour cancellation window & unboxing video support process.',
                'meta_title'       => 'Return, Cancellation & Refund Policy — Aelina Jewel',
                'meta_description' => 'Aelina Jewel made-to-order policy: 3-hour cancellation window, final-sale bespoke terms, and continuous unboxing video support process.',
                'content'          => '<h2>Bespoke Made-to-Order Standard (Sell-Only / Final Sale)</h2>
<p>Aelina Jewel creates fine jewellery on a <strong>strictly made-to-order basis</strong>. Every ring, necklace, bracelet, and pair of earrings is crafted individually to your chosen finger size, gold purity, metal hue, and diamond selection upon order confirmation.</p>
<p>Because each creation is custom-made for your commission, <strong>WE DO NOT ACCEPT RETURNS, EXCHANGES, OR REFUNDS. ALL SALES ARE FINAL.</strong></p>
<p>We operate on a pure sell-only model so every patron receives a newly crafted piece made exclusively for their order.</p>

<h2>Order Cancellation &amp; Modification Window (3 Hours)</h2>
<p>You have a strict <strong>3 Hours</strong> window from the time of placing your order to cancel or request specification changes before crafting starts:</p>
<ul>
    <li><strong>How to Cancel Within 3 Hours:</strong> You may cancel directly from <a href="/account/orders">My Account &rarr; Orders</a> using the cancellation option, or write immediately to our Support Team at <a href="mailto:concierge@aelinajewel.com">concierge@aelinajewel.com</a> / via our <a href="/contact">Contact Form</a> with your <strong>Order Reference Number</strong>.</li>
    <li><strong>Refund on Approved 3-Hour Cancellations:</strong> Cancelled orders within the 3-hour window automatically log a refund request back to your original online payment method (processed via Razorpay). Refund credit timelines depend on your issuing bank or payment provider.</li>
    <li><strong>After 3 Hours:</strong> Bespoke production and material allocation commence after 3 hours, after which orders cannot be cancelled, modified, or refunded.</li>
</ul>

<h2>Mandatory Unboxing Video Requirement (Transit Damage, Missing Item or Issue Support)</h2>
<p>If there is any concern with your delivery — such as transit damage, seal tampering, missing documentation, or an incorrect item — please follow this process so our Support Team can verify and help resolve the issue promptly:</p>
<ul>
    <li><strong>1. Inspect Outer Seal:</strong> If the outer shipping parcel appears torn, crushed, or tampered with at the time of delivery, please refuse delivery and notify our support team right away.</li>
    <li><strong>2. Film a Continuous, Unedited Unboxing Video:</strong> While opening the parcel, record a <strong>single continuous video without cuts or pauses</strong> clearly showing:
        <ul>
            <li>All sides of the sealed outer package with the shipping label and order details visible.</li>
            <li>Breaking the outer seal and opening the inner jewellery box.</li>
            <li>The jewellery piece, tags, and accompanying documentation clearly inside the frame.</li>
        </ul>
    </li>
    <li><strong>3. Contact Our Support Team Promptly:</strong> Share your <strong>Order Reference Number</strong>, the uncut unboxing video, and clear photos of the issue with our Support Team via Email at <a href="mailto:concierge@aelinajewel.com">concierge@aelinajewel.com</a>, via our <a href="/contact">Contact Form</a>, or through <a href="/account/support">Account Support Tickets</a> so our team can review and assist you with the resolution process.</li>
    <li><em>Note:</em> Claims regarding missing items, physical damage upon arrival, or wrong items cannot be verified or processed without a complete, unedited outer-seal-to-product unboxing video.</li>
</ul>

<h2>Ring Sizing Advisory</h2>
<p>Because each piece is made to your exact requested ring size, please verify your measurements carefully before placing an order or contact our team on the <a href="/contact">Contact</a> or <a href="/inquiry">Bespoke Inquiry</a> page if you need sizing guidance prior to checkout.</p>

<h2>Lifetime Authenticity &amp; BIS Hallmarking Guarantee</h2>
<p>Every piece crafted by Aelina Jewel is backed by our <strong>Lifetime Authenticity &amp; BIS Hallmarking Guarantee</strong> confirming accurate diamond certification and gold purity as ordered.</p>',
            ],
            [
                'slug'             => 'privacy',
                'title'            => 'Privacy & Client Confidentiality',
                'hero_badge'       => 'DATA PRIVACY & ACCOUNT SECURITY',
                'hero_label'       => 'How we handle your account, order, inquiry, and Razorpay checkout information.',
                'meta_title'       => 'Privacy Policy — Aelina Jewel',
                'meta_description' => 'Privacy policy describing account signup, order checkout, Razorpay payment security, and customer support data practices at Aelina Jewel.',
                'content'          => '<h2>Our Commitment to Client Privacy</h2>
<p>At Aelina Jewel, we respect the privacy of every patron who visits, registers, or places an order on our website. We never sell, rent, or trade your personal information to third-party advertisers.</p>

<h2>Information We Collect on Our Website</h2>
<p>We collect only the information you directly submit while using features on our platform:</p>
<ul>
    <li><strong>Account Registration &amp; Login:</strong> When you create an account, we collect your name, email address, and encrypted password (verified via email confirmation link). Your saved delivery addresses, wishlist, and order history remain inside your private account. <em>Note: Aelina Jewel does not use mobile OTP login.</em></li>
    <li><strong>Checkout &amp; Order Delivery:</strong> When you place an order, we collect your full name, email address, phone number (for delivery and order coordination), shipping address, and optional billing address.</li>
    <li><strong>Custom Bespoke Inquiries &amp; Support:</strong> When you submit a <a href="/inquiry">Bespoke Inquiry</a>, <a href="/contact">Contact Form</a>, or <a href="/account/support">Support Ticket</a>, we collect your contact details, design preferences, any reference images you upload, and any unboxing video or photos you share with our Support Team to resolve a delivery issue.</li>
</ul>

<h2>Bank-Grade Transaction Security (Razorpay Payments)</h2>
<p>All online payments on Aelina Jewel (UPI, Debit/Credit Cards, NetBanking, and Wallets) are processed over encrypted <strong>HTTPS / TLS</strong> connections through <strong>Razorpay</strong>. Aelina Jewel never views, collects, or stores your full card numbers, CVV codes, or banking PINs on our website servers.</p>

<h2>Courier &amp; Order Notifications</h2>
<p>Your shipping name, phone number, and delivery address are shared strictly with our delivery partner to complete insured transit and send order status updates via email or WhatsApp where applicable.</p>

<h2>Managing Your Data &amp; Account Deletion</h2>
<p>You can update your profile details or saved addresses anytime from <a href="/account">My Account</a>, or delete your account profile directly inside your account settings. For privacy inquiries, data correction requests, or grievance assistance, please reach our team at <a href="mailto:concierge@aelinajewel.com">concierge@aelinajewel.com</a> or via our <a href="/contact">Contact Page</a>.</p>',
            ],
            [
                'slug'             => 'terms',
                'title'            => 'Terms & Conditions',
                'hero_badge'       => 'WEBSITE TERMS OF USE',
                'hero_label'       => 'Terms governing orders, made-to-order commissions, and website usage.',
                'meta_title'       => 'Terms & Conditions — Aelina Jewel',
                'meta_description' => 'Terms and conditions for orders, online payments, 3-hour cancellations, and bespoke commissions at Aelina Jewel.',
                'content'          => '<h2>1. Acceptance of Terms</h2>
<p>By accessing this website, creating an account, or placing an order with Aelina Jewel, you agree to these Terms &amp; Conditions along with our <a href="/legal/shipping">Shipping &amp; Delivery Policy</a>, <a href="/legal/return">Return, Exchange &amp; Cancellation Policy</a>, and <a href="/legal/privacy">Privacy Policy</a>.</p>

<h2>2. Account Registration &amp; Checkout Eligibility</h2>
<p>Purchases require a registered account created with your email and password, and accurate shipping and contact information at checkout. You agree to keep your account password confidential and notify us promptly of any unauthorized access.</p>

<h2>3. Bespoke Made-to-Order Nature of Goods &amp; 3-Hour Cancellation</h2>
<p>All jewellery pieces displayed on this website are crafted to order based on the metal purity, metal tone, ring size, and specifications chosen by you. Cancellations or modifications are accepted strictly within <strong>3 Hours</strong> of placing an order (via Account Orders or by contacting our support team). Beyond 3 hours, all sales are final and non-returnable, except for verified transit damage or item discrepancies reported with an unbroken unboxing video under our Return Policy.</p>

<h2>4. Pricing, Multi-Currency Display &amp; Payments</h2>
<p>Prices are displayed in the currency selected by you (base pricing in INR). All website payments are processed online through our Razorpay payment gateway. In the event of an inadvertent technical or pricing error on the site, Aelina Jewel reserves the right to cancel the affected order prior to crafting and issue a full refund.</p>

<h2>5. Product Imagery &amp; Craft Variations</h2>
<p>Each piece is handcrafted, so minor natural variations in finished metal weight or stone setting proportions are normal for bespoke jewellery. Product photographs and renders are provided for accurate visual representation across gold tones.</p>

<h2>6. Intellectual Property</h2>
<p>All designs, jewellery photography, brand marks, logos, and text displayed on Aelina Jewel belong exclusively to Aelina Jewel and may not be copied or reused commercially without written permission.</p>

<h2>7. Limitation of Liability</h2>
<p>To the maximum extent permitted by applicable law, Aelina Jewel’s liability relating to any order is limited to the purchase amount paid by the customer for that order.</p>

<h2>8. Support &amp; Governing Law</h2>
<p>For any order questions, support requests, or legal notices, please write to <a href="mailto:concierge@aelinajewel.com">concierge@aelinajewel.com</a> or visit our <a href="/contact">Contact Page</a>. These terms are governed by applicable Indian law.</p>',
            ],
        ];

        PolicyPage::whereNotIn('slug', ['shipping', 'return', 'privacy', 'terms'])->delete();

        foreach ($pages as $page) {
            PolicyPage::updateOrCreate(
                ['slug' => $page['slug']],
                $page
            );
        }
    }
}
