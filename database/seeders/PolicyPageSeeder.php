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
                'hero_label'       => '100% Insured armored & express dispatch from our bench to your hands.',
                'meta_title'       => 'Shipping & Delivery Policy — Aelina Jewel',
                'meta_description' => 'Aelina Jewel provides 100% free insured express shipping worldwide on bespoke natural and CVD diamond jewellery orders.',
                'content'          => '<h2>100% Free Worldwide Insured Shipping</h2>
<p>At Aelina Jewel, we believe acquiring bespoke fine diamond and gold jewellery should be effortless and transparent from inception to handover. We provide <strong>100% complimentary, fully insured express shipping on every order worldwide</strong> — with zero shipping charges, zero handling surcharges, and zero hidden fees across India and international destinations including the United States, United Kingdom, United Arab Emirates, Europe, Singapore, Australia, and Canada.</p>

<h2>Bespoke Made-to-Order Production Timeline</h2>
<p>Every creation from Aelina Jewel is <strong>individually made to order</strong> — never pulled from mass-produced warehouse shelves. Your piece is commissioned specifically to your exact finger size, gold purity (10KT, 14KT, 18KT, or 22KT), metal hue (Yellow, White, or Rose Gold), and diamond selection (Certified Natural or Lab-Grown CVD).</p>
<ul>
    <li><strong>Bench Crafting &amp; Quality Inspection:</strong> Please allow <strong>7 to 12 business days</strong> for precision 3D CAD engineering, lost-wax casting, microscopic diamond setting, BIS hallmark HUID laser engraving, and final 40x gemological inspection.</li>
    <li><strong>Domestic Transit (India):</strong> Dispatched via specialized fine-jewellery armored and priority couriers (Sequel Logistics, BVC, or Blue Dart Apex), typically delivered within <strong>2 to 4 business days</strong> after dispatch.</li>
    <li><strong>International Transit:</strong> Dispatched via insured global express logistics (Malca-Amit, Brinks, DHL Express, or FedEx Priority International), typically delivered within <strong>4 to 7 business days</strong> after dispatch.</li>
</ul>

<h2>100% Door-to-Door Transit Insurance</h2>
<p>Every parcel is 100% insured by Aelina Jewel under fine-jewellery bullion coverage from the moment it leaves our dispatch vault until it is signed for at your doorstep. In the rare event of transit loss or courier misplacement prior to verified handover, Aelina Jewel assumes full financial responsibility.</p>

<h2>Tamper-Evident Security Vault Packaging</h2>
<p>To ensure privacy and protect your jewel in transit, all orders arrive inside a plain, unbranded exterior security box displaying no mention of diamonds, gold, or jewellery.</p>
<p>Inside each sealed security vault box, you will find:</p>
<ul>
    <li>Our signature velvet presentation case enclosed in an heirloom outer box.</li>
    <li>The original physical Gemological Certificate issued by an independent laboratory (<strong>IGI</strong>, <strong>GIA</strong>, or <strong>SGL</strong>) matching your diamond’s laser girdle inscription.</li>
    <li>The official <strong>BIS Hallmark</strong> purity guarantee card bearing your 6-digit HUID verification code.</li>
    <li>A complimentary optical micro-fiber polishing cloth and care guide.</li>
    <li>An individually numbered tamper-evident security pouch sealed on camera at our dispatch bench.</li>
</ul>

<h2>Mandatory Adult Signature, Photo ID &amp; OTP Verification</h2>
<p>For your safety and transit insurance compliance, every shipment strictly requires a valid government-issued photo ID and adult signature upon handover. Domestic Indian orders also require a one-time verification code (<strong>OTP</strong>) sent to your registered mobile number. Couriers are strictly prohibited from leaving packages unattended, in mailboxes, or with third parties without authorization.</p>

<h2>Delivery Inspection &amp; Mandatory Unboxing Video Notice</h2>
<p>Before signing for your shipment, inspect the outer box and tamper-evident seal carefully:</p>
<ul>
    <li>If the outer shipping carton or security seal appears torn, crushed, opened, or re-taped, <strong>refuse delivery immediately</strong> and contact our Support Team.</li>
    <li>Once accepted, please record a <strong>continuous, unedited 360-degree unboxing video</strong> starting from the sealed shipping label all the way through revealing the jewellery inside. Refer to our <a href="/legal/return">Return, Exchange &amp; Cancellation Policy</a> for full support and resolution details.</li>
</ul>

<h2>International Customs &amp; Import Duties</h2>
<p>International orders ship with full diamond export declarations, commercial invoices, and gemological dossier copies for smooth customs clearance. Any destination import tariffs, VAT, or local customs clearance fees levied by the receiving country are borne by the recipient unless confirmed otherwise prior to dispatch.</p>

<h2>Real-Time Tracking &amp; Support Concierge</h2>
<p>Once your jewel passes final inspection, you will receive automated dispatch notifications with live courier tracking via Email and WhatsApp, and you can track your milestone anytime on our <a href="/track-order">Order Tracking</a> page or reach our support team at <a href="mailto:concierge@aelinajewel.com">concierge@aelinajewel.com</a>.</p>',
            ],
            [
                'slug'             => 'return',
                'title'            => 'Return, Exchange & Cancellation Policy',
                'hero_badge'       => 'BESPOKE MADE-TO-ORDER POLICY',
                'hero_label'       => 'Custom crafted to order — Strict 3-Hour cancellation window & unboxing video support protocol.',
                'meta_title'       => 'Return, Cancellation & Refund Policy — Aelina Jewel',
                'meta_description' => 'Aelina Jewel made-to-order policy: 3-hour cancellation window, final-sale bespoke terms, continuous unboxing video verification, and support resolution.',
                'content'          => '<h2>Bespoke Made-to-Order Standard (Sell-Only / Final Sale)</h2>
<p>Aelina Jewel operates as a dedicated fine-jewellery atelier. Every ring, necklace, bracelet, and pair of earrings in our catalog is <strong>strictly made to order</strong> — individually engineered, cast in hallmarked gold, and handset with certified Natural or Lab-Grown (CVD) diamonds specifically for your order.</p>
<p>Because every creation is crafted to your exact ring size, gold karat (10KT, 14KT, 18KT, or 22KT), metal tone (Yellow, White, or Rose Gold), and stone selection, <strong>WE DO NOT ACCEPT RETURNS, EXCHANGES, OR REFUNDS. ALL SALES ARE FINAL.</strong></p>
<p>We operate on a pure sell-only model. Unlike commercial chains that stock shelf inventory or re-circulate returned items, every patron receives a brand-new jewel poured and finished exclusively for them.</p>

<h2>Strict Order Cancellation &amp; Modification Window (3 Hours)</h2>
<p>Because our master bench begins CAD preparation and metal allocation shortly after order confirmation, we offer a strict <strong>3 Hours</strong> window from the exact timestamp of order placement during which you may cancel or modify an order without penalty.</p>
<ul>
    <li><strong>How to Cancel Within 3 Hours:</strong> Immediately contact our Support Team via Email at <a href="mailto:concierge@aelinajewel.com">concierge@aelinajewel.com</a>, via our <a href="/contact">Support &amp; Contact Form</a>, or via our official WhatsApp Concierge quoting your <strong>Order Reference Number</strong> (e.g., <code>MR-2026-XXXX</code>).</li>
    <li><strong>Refund Timeline (Approved 3-Hour Cancellations):</strong> Refunds for orders cancelled within the 3-hour window are processed back to the original payment source (UPI, Credit/Debit Card, or NetBanking) within <strong>5 to 7 business days</strong>, subject to standard banking clearance cycles.</li>
    <li><strong>After 3 Hours:</strong> Precious gold alloys are allocated to the crucible, custom 3D CAD parameters are locked, and certified stones are assigned from our vault. Once crafting begins after the 3-hour cutoff, orders <strong>cannot be cancelled, altered, or refunded</strong> under any circumstances.</li>
</ul>

<h2>Mandatory Unboxing Video Requirement (Transit Damage, Missing Item or Issue Resolution)</h2>
<p>Every finished creation is inspected under 40x magnification, weighed, photographed, and sealed inside an individually numbered tamper-evident vault pouch prior to dispatch. If you ever experience a concern upon delivery — such as transit damage, seal tampering, incorrect specifications, or a manufacturing discrepancy — our Support Team is committed to resolving it swiftly through our verified video inspection protocol:</p>
<ul>
    <li><strong>1. Check Seal Before Accepting:</strong> Inspect the exterior parcel before signing or sharing your delivery OTP. If the package or security tape is damaged or visibly tampered with, <strong>refuse delivery immediately</strong>.</li>
    <li><strong>2. Record a Continuous, Uncut Unboxing Video:</strong> When opening your parcel, film a <strong>single, continuous, unedited video</strong> in clear lighting with zero cuts or pauses. The video must clearly show:
        <ul>
            <li>All sides of the sealed outer courier box with the shipping airway bill and order number clearly legible.</li>
            <li>Breaking the outer security seal and opening the inner velvet jewellery box.</li>
            <li>Inspecting the jewel, physical diamond certificate (IGI/GIA/SGL), and BIS HUID card clearly inside the frame.</li>
        </ul>
    </li>
    <li><strong>3. Report Within 24 Hours to Support Team:</strong> Email the uncut unboxing video, high-resolution photos of the issue, and your Order Reference Number to <a href="mailto:concierge@aelinajewel.com">concierge@aelinajewel.com</a> (or submit via <a href="/account/support">Account Support Tickets</a> / <a href="/contact">Contact Us</a>) within <strong>24 hours of delivery</strong>.</li>
    <li><strong>4. Dedicated Support Verification &amp; Complimentary Resolution:</strong> Our Gemological &amp; Quality Assurance Support Team will review your unboxing footage against our pre-dispatch vault recordings within <strong>24–48 business hours</strong>. Upon verification of a transit issue, wrong delivery, or genuine bench defect, Aelina Jewel will arrange complimentary insured reverse pickup and repair, re-set, or freshly re-craft your jewel to exact perfection at zero cost to you.</li>
    <li><em>Important Notice:</em> Claims for missing items, stone damage, or wrong shipments submitted without a continuous outer-seal-to-jewel unboxing video cannot be validated under transit insurance terms and cannot be accepted.</li>
</ul>

<h2>Ring Sizing &amp; Post-Delivery Care Assistance</h2>
<p>We strongly encourage confirming your exact ring size before placing your commission. If an adjustment is needed after delivery, please contact our Support Team — eligible solitaire bands can be professionally resized by our atelier bench (nominal metal/bench charges apply if significant size expansion is required). Notice that heavily engraved or full eternity bands cannot be resized once cast.</p>

<h2>Lifetime Authenticity &amp; BIS Hallmarking Guarantee</h2>
<p>While bespoke pieces remain final sale under our pure sell-only model, every acquisition is protected by our unconditional <strong>Lifetime Authenticity &amp; BIS Hallmarking Guarantee</strong>:</p>
<ul>
    <li><strong>100% Certified Diamonds (Natural &amp; CVD):</strong> Every centre diamond solitaire is accompanied by an independent laboratory certificate (<strong>IGI</strong>, <strong>GIA</strong>, or <strong>SGL</strong>) verifying exact carat weight, cut, color, clarity, and origin (Natural or Lab-Grown CVD) with matching laser girdle inscription.</li>
    <li><strong>100% BIS Hallmarked Gold (HUID):</strong> Every gold creation carries the official Bureau of Indian Standards (BIS) Hallmark and unique 6-digit alphanumeric HUID code guaranteeing assayed metal fineness.</li>
    <li><strong>Complimentary Lifetime Inspection &amp; Cleaning:</strong> Contact our concierge anytime to schedule complimentary studio ultrasonic cleaning, steam polishing, and microscopic prong security checks.</li>
</ul>',
            ],
            [
                'slug'             => 'warranty',
                'title'            => 'Authenticity, Warranty & Care Policy',
                'hero_badge'       => 'CERTIFICATION & LIFETIME CARE',
                'hero_label'       => 'Independent diamond certification, BIS HUID hallmarking, and craftsmanship protection.',
                'meta_title'       => 'Authenticity, Warranty & Jewellery Care — Aelina Jewel',
                'meta_description' => 'Learn about Aelina Jewel IGI/GIA diamond certifications (Natural & CVD), BIS Hallmark HUID verification, 1-year manufacturing warranty, and care guide.',
                'content'          => '<h2>100% Certified Natural &amp; Lab-Grown (CVD) Diamonds</h2>
<p>Transparency is the cornerstone of Aelina Jewel. Whether you choose an earth-mined <strong>Natural Diamond</strong> or an ethically cultivated <strong>Lab-Grown CVD Diamond</strong>, every primary solitaire and fine jewel ships with its original, tamper-sealed gemological dossier from world-renowned independent laboratories including <strong>IGI</strong> (International Gemological Institute), <strong>GIA</strong> (Gemological Institute of America), or <strong>SGL</strong>.</p>
<ul>
    <li>Every solitaire report certifies exact 4Cs grading — <strong>Carat Weight</strong>, <strong>Color</strong>, <strong>Clarity</strong>, and <strong>Cut Proportion</strong> — alongside explicit disclosure of diamond origin.</li>
    <li>Certificate numbers are micro-laser inscribed onto the diamond girdle and cross-verified by our senior gemologists before dispatch.</li>
</ul>

<h2>BIS Hallmarked Gold &amp; HUID Verification</h2>
<p>Every 14KT, 18KT, and 22KT gold jewel from Aelina Jewel is officially assayed and stamped under the <strong>Bureau of Indian Standards (BIS)</strong> hallmarking framework:</p>
<ul>
    <li><strong>BIS Triangle Mark:</strong> Authenticates government-approved gold testing at an accredited Assaying &amp; Hallmarking Centre.</li>
    <li><strong>Fineness Grade Stamp:</strong> Clearly marks karat purity (e.g., <code>14K585</code>, <code>18K750</code>, or <code>22K916</code>).</li>
    <li><strong>6-Digit HUID Code:</strong> A unique Hallmark Unique Identification code laser-engraved on each piece that patrons can independently verify anytime through the official <em>BIS Care</em> mobile application.</li>
</ul>

<h2>1-Year Atelier Craftsmanship Warranty</h2>
<p>Every Aelina Jewel creation carries a <strong>1-Year Manufacturing Craftsmanship Warranty</strong> from the date of delivery, covering genuine bench and structural defects:</p>
<ul>
    <li>Complimentary tightening of diamond prongs or pavé micro-settings that loosen under normal gentle wear.</li>
    <li>Complimentary rhodium flash re-plating on 14KT/18KT White Gold pieces (once within the first 12 months).</li>
    <li>Repair of defective clasps, hinge tolerances, or structural solder joints verified by our studio bench.</li>
</ul>
<p><strong>Exclusions:</strong> This warranty does not cover loss or theft, accidental crushing or bending from heavy impact, chemical corrosion from chlorine/bleach/perfumes, natural surface scratches accumulated through daily wear, lost centre/side stones resulting from external trauma, or any piece repaired, resized, or altered by an unauthorized third-party jeweller.</p>

<h2>How to Claim Warranty or Support Assistance</h2>
<p>If your piece requires a prong check, polishing, or craftsmanship inspection, please email <a href="mailto:concierge@aelinajewel.com">concierge@aelinajewel.com</a> or raise a ticket under <a href="/account/support">Account Support</a> with your <strong>Order Reference Number</strong>, clear close-up photos, and a brief description. Our support specialists will guide you through insured studio drop-off or white-glove pickup options.</p>

<h2>Fine Jewellery Care &amp; Storage Guidelines</h2>
<ul>
    <li>Store each jewel separately inside its lined velvet compartment or individual soft pouch so harder diamonds do not scratch softer gold bands.</li>
    <li>Always remove rings and bracelets before gym workouts, swimming in chlorinated pools, gardening, or applying lotions, hairsprays, and household cleaners.</li>
    <li>Clean gently at home using lukewarm water, a drop of mild pH-neutral soap, and an ultra-soft bristle brush, then pat dry with our complimentary micro-fiber cloth.</li>
</ul>',
            ],
            [
                'slug'             => 'privacy',
                'title'            => 'Privacy & Client Confidentiality',
                'hero_badge'       => 'CLIENT CONFIDENTIALITY & DPDP COMPLIANCE',
                'hero_label'       => 'Safeguarding your personal, KYC, and financial details with bank-grade discretion.',
                'meta_title'       => 'Privacy Policy — Aelina Jewel',
                'meta_description' => 'Aelina Jewel privacy policy aligned with India DPDP Act 2023, encrypted Razorpay checkout, surprise protection, and grievance contact.',
                'content'          => '<h2>Our Commitment to Absolute Discretion &amp; Data Protection</h2>
<p>At Aelina Jewel, acquiring bespoke diamonds and fine gold jewellery often marks life’s most intimate milestones and private surprises. We treat your personal information with strict statutory care aligned with India’s <strong>Digital Personal Data Protection (DPDP) Act, 2023</strong> and global privacy standards. We never sell, rent, trade, or monetize client details to third-party marketers.</p>

<h2>Information We Collect &amp; Purpose</h2>
<p>We collect only the personal data strictly necessary to engineer, insure, clear customs for, and deliver your bespoke order:</p>
<ul>
    <li><strong>Identity &amp; Contact Information:</strong> Full name, email address, phone number, billing address, and insured delivery address.</li>
    <li><strong>Bespoke Specifications:</strong> Ring sizing, metal purity preferences, engraving text, and inquiry notes.</li>
    <li><strong>Statutory Compliance &amp; KYC:</strong> PAN Card details or valid Government Photo ID strictly when mandated by Indian Income Tax / Prevention of Money Laundering Act (<strong>PMLA</strong>) thresholds for high-value precious jewellery transactions, or by armored couriers/customs for delivery verification.</li>
    <li><strong>Support &amp; Verification Records:</strong> Order history, support correspondence, and any unboxing video evidence voluntarily submitted for transit or craftsmanship resolution.</li>
</ul>

<h2>Surprise Order &amp; Discreet Packaging Privacy</h2>
<p>For engagement rings or milestone gifts, you may specify alternate contact coordinates or delivery instructions during checkout or via concierge. To prevent unwanted attention in transit, external courier labels and outer boxes never display the words &ldquo;Diamonds&rdquo;, &ldquo;Gold&rdquo;, or &ldquo;Jewellery&rdquo;.</p>

<h2>Bank-Grade Transaction Security</h2>
<p>All payments are processed over encrypted <strong>256-bit TLS/SSL</strong> connections through PCI-DSS Level 1 compliant payment gateways (Razorpay for UPI, Cards, NetBanking, and Wallets). Aelina Jewel never views, processes, or stores raw card numbers, CVV security codes, or banking PINs on its servers.</p>

<h2>Your Rights as a Data Principal</h2>
<p>Under applicable Indian data protection law, you retain full rights to:</p>
<ul>
    <li>Request access to a summary of personal data maintained on your account.</li>
    <li>Request correction or updating of inaccurate contact, billing, or shipping profiles.</li>
    <li>Withdraw marketing consent or request deletion of non-statutory personal records (note that tax invoices and statutory bullion/PMLA transaction logs must be retained for mandatory legal audit periods).</li>
</ul>

<h2>Data Protection &amp; Grievance Officer</h2>
<p>For any privacy questions, data correction requests, or statutory grievance escalation, please contact our designated Grievance &amp; Data Protection Officer:</p>
<ul>
    <li><strong>Email:</strong> <a href="mailto:privacy@aelinajewel.com">privacy@aelinajewel.com</a> / <a href="mailto:concierge@aelinajewel.com">concierge@aelinajewel.com</a></li>
    <li><strong>Support Portal:</strong> <a href="/contact">Contact Concierge</a> (Acknowledged within <strong>48 hours</strong> and resolved within statutory timelines).</li>
</ul>',
            ],
            [
                'slug'             => 'terms',
                'title'            => 'Terms & Conditions',
                'hero_badge'       => 'MAISON USER AGREEMENT',
                'hero_label'       => 'Terms governing bespoke jewellery commissions, compliance, and orders at Aelina Jewel.',
                'meta_title'       => 'Terms & Conditions — Aelina Jewel',
                'meta_description' => 'Terms and conditions for Aelina Jewel fine diamond and gold jewellery orders, GST pricing, PMLA PAN rules, 3-hour cancellations, and jurisdiction.',
                'content'          => '<h2>1. Acceptance of Terms &amp; Eligibility</h2>
<p>By accessing, browsing, or commissioning any creation on Aelina Jewel, you agree to be legally bound by these Terms &amp; Conditions, our <a href="/legal/shipping">Shipping &amp; Delivery Policy</a>, <a href="/legal/return">Return, Exchange &amp; Cancellation Policy</a>, <a href="/legal/warranty">Authenticity &amp; Warranty Policy</a>, and <a href="/legal/privacy">Privacy Policy</a>. You confirm that you are at least 18 years of age and legally competent to contract under the <strong>Indian Contract Act, 1872</strong>.</p>

<h2>2. Bespoke Made-to-Order Nature of Goods &amp; 3-Hour Cancellation</h2>
<p>All jewellery pieces showcased on Aelina Jewel are individually crafted to order upon payment confirmation. Submitting an order establishes a custom manufacturing commission. Because raw gold and certified diamonds are permanently allocated to your specifications, cancellations or modifications are accepted strictly within <strong>3 Hours</strong> of order placement. Beyond 3 hours, all sales are final, non-cancellable, non-returnable, and non-exchangeable (subject only to verified transit/defect resolution accompanied by an unbroken unboxing video under our Return Policy).</p>

<h2>3. Diamond (Natural &amp; CVD) &amp; BIS Gold Specifications</h2>
<p>Every diamond solitaire is independently graded by <strong>IGI</strong>, <strong>GIA</strong>, or <strong>SGL</strong> with transparent origin disclosure (Natural or Lab-Grown CVD), and all gold items carry <strong>BIS Hallmarking with HUID</strong>. Because every creation is hand-finished by master bench goldsmiths, minor artisanal tolerances in finished gold weight (<code>±0.15g</code>) and carat weight (<code>±0.02ct</code>) are natural industry standards and do not constitute a defect or variance claim.</p>

<h2>4. Dynamic Pricing, Jewellery GST &amp; Typographical Errors</h2>
<p>Domestic Indian prices are displayed in Indian Rupees (₹) inclusive of applicable Goods and Services Tax (<strong>GST</strong>, currently 3% on fine gold &amp; diamond jewellery under Indian tax regulations). Due to live fluctuations in global gold bullion and diamond markets, catalog pricing is subject to update without prior notice prior to order checkout. In the rare event of a clear technical pricing or stock listing error, Aelina Jewel reserves the right to cancel the affected order prior to production and issue a full 100% refund.</p>

<h2>5. High-Value Transaction Compliance (PMLA &amp; Income Tax Act)</h2>
<p>In compliance with Indian statutory regulations including the <strong>Prevention of Money Laundering Act (PMLA)</strong> and the Income Tax Act, 1961:</p>
<ul>
    <li>Valid <strong>PAN Card</strong> documentation (or applicable statutory declaration with government photo ID) is mandatory for precious jewellery orders exceeding statutory INR thresholds (₹2,00,000 and above).</li>
    <li>Cash transactions beyond permitted statutory caps are strictly prohibited.</li>
    <li>For high-value online card or international payments, Aelina Jewel’s security team may request brief identity/billing verification prior to releasing the order into gold casting to protect cardholders against unauthorized transactions.</li>
</ul>

<h2>6. Intellectual Property Rights</h2>
<p>All jewellery designs, proprietary prong settings, 3D CAD geometry, product photography, logos, SVG crests, trademarks, and editorial copy on this website remain the sole intellectual property of Aelina Jewel. Unauthorized scraping, mirroring, CAD replication, or commercial reproduction is strictly prohibited under applicable intellectual property statutes.</p>

<h2>7. Limitation of Liability &amp; Force Majeure</h2>
<p>Aelina Jewel’s maximum aggregate liability arising out of any bespoke commission shall in no event exceed the actual purchase price paid for that specific order. Aelina Jewel shall not be liable for indirect or consequential delays caused by force majeure events, armored courier disruptions, customs holds, natural calamities, or statutory regulatory lockdowns.</p>

<h2>8. Support Escalation &amp; Governing Jurisdiction</h2>
<p>For order assistance, unboxing claims, or grievances, write to our Support Team at <a href="mailto:concierge@aelinajewel.com">concierge@aelinajewel.com</a> or visit <a href="/contact">Contact Us</a>. These Terms &amp; Conditions shall be governed by and construed exclusively under the laws of India, with exclusive jurisdiction vested in the competent courts of Mumbai, Maharashtra, India.</p>',
            ],
        ];

        foreach ($pages as $page) {
            PolicyPage::updateOrCreate(
                ['slug' => $page['slug']],
                $page
            );
        }
    }
}
