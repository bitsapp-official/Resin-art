<?php

namespace App\Services;

use App\Models\Order;
use App\Models\Product;
use App\Models\SiteSetting;
use Illuminate\Support\Facades\Storage;

class InvoiceFormattingService
{
    /**
     * Indian Union Territories without their own legislature (intra-UT sales charge CGST + UTGST).
     * Delhi, Puducherry, and Jammu & Kashmir have legislatures and charge CGST + SGST.
     *
     * @var array<int, string>
     */
    private const UNION_TERRITORIES_WITHOUT_LEGISLATURE = [
        'andaman and nicobar islands',
        'chandigarh',
        'dadra and nagar haveli and daman and diu',
        'ladakh',
        'lakshadweep',
    ];

    /**
     * Indian states and union territories normalized from common variants/abbreviations.
     *
     * @var array<string, string>
     */
    private const INDIAN_STATE_ALIASES = [
        'andaman and nicobar islands'              => 'andaman and nicobar islands',
        'andaman and nicobar'                      => 'andaman and nicobar islands',
        'an'                                       => 'andaman and nicobar islands',
        'andhra pradesh'                           => 'andhra pradesh',
        'ap'                                       => 'andhra pradesh',
        'arunachal pradesh'                        => 'arunachal pradesh',
        'ar'                                       => 'arunachal pradesh',
        'assam'                                    => 'assam',
        'as'                                       => 'assam',
        'bihar'                                    => 'bihar',
        'br'                                       => 'bihar',
        'chandigarh'                               => 'chandigarh',
        'ch'                                       => 'chandigarh',
        'chhattisgarh'                             => 'chhattisgarh',
        'cg'                                       => 'chhattisgarh',
        'ct'                                       => 'chhattisgarh',
        'dadra and nagar haveli'                   => 'dadra and nagar haveli and daman and diu',
        'daman and diu'                            => 'dadra and nagar haveli and daman and diu',
        'dadra and nagar haveli and daman and diu' => 'dadra and nagar haveli and daman and diu',
        'daman'                                    => 'dadra and nagar haveli and daman and diu',
        'diu'                                      => 'dadra and nagar haveli and daman and diu',
        'silvassa'                                 => 'dadra and nagar haveli and daman and diu',
        'dn'                                       => 'dadra and nagar haveli and daman and diu',
        'dd'                                       => 'dadra and nagar haveli and daman and diu',
        'delhi'                                    => 'delhi',
        'new delhi'                                => 'delhi',
        'nct of delhi'                             => 'delhi',
        'delhi ncr'                                => 'delhi',
        'dl'                                       => 'delhi',
        'goa'                                      => 'goa',
        'ga'                                       => 'goa',
        'gujarat'                                  => 'gujarat',
        'gj'                                       => 'gujarat',
        'haryana'                                  => 'haryana',
        'hr'                                       => 'haryana',
        'himachal pradesh'                         => 'himachal pradesh',
        'hp'                                       => 'himachal pradesh',
        'jammu and kashmir'                        => 'jammu and kashmir',
        'jk'                                       => 'jammu and kashmir',
        'jharkhand'                                => 'jharkhand',
        'jh'                                       => 'jharkhand',
        'karnataka'                                => 'karnataka',
        'ka'                                       => 'karnataka',
        'kerala'                                   => 'kerala',
        'kl'                                       => 'kerala',
        'ladakh'                                   => 'ladakh',
        'la'                                       => 'ladakh',
        'lakshadweep'                              => 'lakshadweep',
        'ld'                                       => 'lakshadweep',
        'madhya pradesh'                           => 'madhya pradesh',
        'mp'                                       => 'madhya pradesh',
        'maharashtra'                              => 'maharashtra',
        'mh'                                       => 'maharashtra',
        'manipur'                                  => 'manipur',
        'mn'                                       => 'manipur',
        'meghalaya'                                => 'meghalaya',
        'ml'                                       => 'meghalaya',
        'mizoram'                                  => 'mizoram',
        'mz'                                       => 'mizoram',
        'nagaland'                                 => 'nagaland',
        'nl'                                       => 'nagaland',
        'odisha'                                   => 'odisha',
        'orissa'                                   => 'odisha',
        'od'                                       => 'odisha',
        'or'                                       => 'odisha',
        'puducherry'                               => 'puducherry',
        'pondicherry'                              => 'puducherry',
        'py'                                       => 'puducherry',
        'punjab'                                   => 'punjab',
        'pb'                                       => 'punjab',
        'rajasthan'                                => 'rajasthan',
        'rj'                                       => 'rajasthan',
        'sikkim'                                   => 'sikkim',
        'sk'                                       => 'sikkim',
        'tamil nadu'                               => 'tamil nadu',
        'tamilnadu'                                => 'tamil nadu',
        'tn'                                       => 'tamil nadu',
        'telangana'                                => 'telangana',
        'tg'                                       => 'telangana',
        'ts'                                       => 'telangana',
        'tripura'                                  => 'tripura',
        'tr'                                       => 'tripura',
        'uttar pradesh'                            => 'uttar pradesh',
        'up'                                       => 'uttar pradesh',
        'uttarakhand'                              => 'uttarakhand',
        'uttaranchal'                              => 'uttarakhand',
        'uk'                                       => 'uttarakhand',
        'ua'                                       => 'uttarakhand',
        'west bengal'                              => 'west bengal',
        'wb'                                       => 'west bengal',
    ];

    /**
     * Resolve shared Aelina Jewel invoice header metadata and base64 SVG logo data URI.
     */
    public static function brandHeaderData(): array
    {
        $logoFile = public_path('images/aelinajewel-logo.svg');
        $logoDataUri = file_exists($logoFile)
            ? 'data:image/svg+xml;base64,' . base64_encode(file_get_contents($logoFile))
            : null;

        return [
            'brandName'        => SiteSetting::get('invoice_brand_name', config('atelier.studio.name', 'Aelina Jewel')),
            'brandTagline'     => SiteSetting::get('invoice_brand_tagline', 'Fine Diamond & Gold Jewellery'),
            'address'          => SiteSetting::get('invoice_address', 'Atelier Plaza, Fine Arts Quarter, Mumbai, India'),
            'email'            => SiteSetting::get('invoice_email', config('atelier.studio.email', 'concierge@aelinajewel.com')),
            'phone'            => SiteSetting::get('invoice_phone', config('atelier.studio.phone', '+91 98201 45678')),
            'website'          => SiteSetting::get('invoice_website', 'www.aelinajewel.com'),
            'gstin'            => trim((string) SiteSetting::get('invoice_gstin', '')),
            'state'            => trim((string) SiteSetting::get('invoice_state', '')),
            'hsnCode'          => trim((string) SiteSetting::get('invoice_hsn_code', '7113')),
            'lutArn'           => trim((string) SiteSetting::get('invoice_lut_arn', '')),
            'taxRate'          => floatval(SiteSetting::get('invoice_tax_rate', '3')),
            'showTax'          => filter_var(SiteSetting::get('invoice_show_tax', '1'), FILTER_VALIDATE_BOOLEAN),
            'authNote'         => SiteSetting::get('invoice_authenticity_note', 'Every fine jewellery creation is accompanied by an official Certificate of Authenticity (IGI / GIA / BIS Hallmarked).'),
            'footerNote'       => SiteSetting::get('invoice_footer_note', 'Thank you for choosing Aelina Jewel. Every diamond is certified and BIS hallmarked.'),
            'logoDataUri'      => $logoDataUri,
            'signatureDataUri' => self::resolveSignatureDataUri(),
            'signatoryName'    => trim((string) SiteSetting::get('invoice_signatory_name', '')),
        ];
    }

    /**
     * Resolve the uploaded Authorised Signatory signature image as a base64 data URI for DomPDF.
     */
    public static function resolveSignatureDataUri(): ?string
    {
        $sigPath = trim((string) SiteSetting::get('invoice_signature_image', ''));
        if ($sigPath === '') {
            return null;
        }

        $candidatePaths = [
            Storage::disk('public')->path($sigPath),
            public_path($sigPath),
            public_path('storage/' . ltrim($sigPath, '/')),
        ];

        foreach ($candidatePaths as $fullPath) {
            if (!is_string($fullPath) || !is_file($fullPath) || !is_readable($fullPath)) {
                continue;
            }

            $mime = @mime_content_type($fullPath) ?: 'image/png';
            if (!in_array($mime, ['image/png', 'image/jpeg', 'image/jpg', 'image/webp', 'image/svg+xml'], true)) {
                continue;
            }

            $bytes = @file_get_contents($fullPath);
            if ($bytes === false || $bytes === '') {
                continue;
            }

            return 'data:' . $mime . ';base64,' . base64_encode($bytes);
        }

        return null;
    }

    /**
     * Determine whether an order shipping destination qualifies as a domestic Indian supply.
     * Blank or legacy country values default to India; any foreign country resolves to Export (0% GST).
     */
    public static function isDomesticIndiaDelivery(?string $country): bool
    {
        $raw = strtolower(trim((string) $country));
        if ($raw === '') {
            return true;
        }

        $alphaOnly = preg_replace('/[^a-z]/', '', $raw) ?? '';

        return in_array($alphaOnly, ['india', 'in', 'ind', 'bharat', 'republicofindia'], true);
    }

    /**
     * Normalize an Indian state or union territory string for CGST/SGST vs IGST matching.
     */
    public static function normalizeIndianState(?string $state): string
    {
        $clean = strtolower(trim((string) $state));
        if ($clean === '') {
            return '';
        }

        $clean = preg_replace('/[&.,-]+/', ' ', $clean) ?? $clean;
        $clean = preg_replace('/\s+/', ' ', trim($clean)) ?? $clean;

        return self::INDIAN_STATE_ALIASES[$clean] ?? $clean;
    }

    /**
     * Resolve the seller dispatch state from an explicit setting or fallback atelier address.
     */
    public static function resolveSellerState(string $address, ?string $configuredState = null): string
    {
        $explicit = self::normalizeIndianState($configuredState);
        if ($explicit !== '') {
            return $explicit;
        }

        $haystack = strtolower($address);
        if ($haystack === '') {
            return '';
        }

        $cityHints = [
            'new delhi' => 'delhi',
            'delhi'     => 'delhi',
            'mumbai'    => 'maharashtra',
            'pune'      => 'maharashtra',
            'surat'     => 'gujarat',
            'ahmedabad' => 'gujarat',
            'jaipur'    => 'rajasthan',
            'bengaluru' => 'karnataka',
            'bangalore' => 'karnataka',
            'chennai'   => 'tamil nadu',
            'kolkata'   => 'west bengal',
            'hyderabad' => 'telangana',
            'gurugram'  => 'haryana',
            'gurgaon'   => 'haryana',
            'noida'     => 'uttar pradesh',
        ];

        $candidates = array_unique(array_values(self::INDIAN_STATE_ALIASES));
        foreach ($candidates as $stateName) {
            if (preg_match('/\b' . preg_quote($stateName, '/') . '\b/i', $haystack)) {
                return $stateName;
            }
        }

        foreach ($cityHints as $city => $mappedState) {
            if (preg_match('/\b' . preg_quote($city, '/') . '\b/i', $haystack)) {
                return $mappedState;
            }
        }

        return '';
    }

    /**
     * Compute Indian GST (CGST+SGST / IGST 3%) or Zero-Rated Export (0% GST) breakdown for an order invoice.
     *
     * @return array<string, mixed>
     */
    public static function calculateOrderTaxBreakdown(Order $order, ?array $brand = null): array
    {
        $brand ??= self::brandHeaderData();

        $shipSnapshot = is_array($order->shipping_address_snapshot) ? $order->shipping_address_snapshot : [];
        $billSnapshot = is_array($order->billing_address_snapshot) ? $order->billing_address_snapshot : [];

        $shippingCountry = trim((string) ($shipSnapshot['country'] ?? ($billSnapshot['country'] ?? 'India')));
        $isDomestic = self::isDomesticIndiaDelivery($shippingCountry);

        $finalPayable   = (float) $order->grand_total;
        $shippingVal    = (float) ($order->shipping_fee ?? 0);
        $discountVal    = (float) ($order->discount ?? 0);
        $storedTax      = (float) ($order->tax ?? 0);
        $configuredRate = (float) ($brand['taxRate'] ?? 3.0);
        $gstRate        = $configuredRate > 0 ? $configuredRate : 3.0;
        $hsnCode        = trim((string) ($brand['hsnCode'] ?? '7113'));
        $lutArn         = trim((string) ($brand['lutArn'] ?? ''));

        if (!$isDomestic) {
            $netExportValue = max(0, round($finalPayable - $shippingVal + $discountVal, 2));

            return [
                'is_domestic'     => false,
                'doc_title'       => 'Export Invoice',
                'doc_subtitle'    => 'Zero-Rated Supply for Export of Fine Jewellery',
                'gst_mode'        => 'EXPORT_ZERO_RATED',
                'gst_rate'        => 0.0,
                'rate_label'      => '0',
                'half_rate_label' => '0',
                'place_of_supply' => $shippingCountry !== '' ? $shippingCountry : 'International Export',
                'hsn_code'        => $hsnCode,
                'lut_arn'         => $lutArn,
                'net_taxable'     => $netExportValue,
                'tax_total'       => 0.0,
                'cgst'            => 0.0,
                'sgst'            => 0.0,
                'utgst'           => 0.0,
                'igst'            => 0.0,
                'supply_note'     => $lutArn !== ''
                    ? "Zero-Rated Export Supply under LUT (ARN: {$lutArn}) without payment of IGST. Destination import duties or local taxes, if applicable, are payable by the recipient."
                    : 'Zero-Rated Export Supply (0% Indian GST). Destination customs duties, clearance fees, or local import taxes, if applicable, are payable by the recipient.',
            ];
        }

        $taxVal = $storedTax;
        if (($taxVal >= $finalPayable || $taxVal <= 0) && $finalPayable > 0 && $gstRate > 0) {
            $taxVal = round($finalPayable - ($finalPayable / (1 + ($gstRate / 100))), 2);
        }

        $netTaxable    = max(0, round($finalPayable - $taxVal - $shippingVal + $discountVal, 2));
        $sellerState   = self::resolveSellerState((string) ($brand['address'] ?? ''), $brand['state'] ?? null);
        $buyerRawState = trim((string) ($shipSnapshot['state'] ?? ($billSnapshot['state'] ?? '')));
        $buyerState    = self::normalizeIndianState($buyerRawState);

        $cgst  = 0.0;
        $sgst  = 0.0;
        $utgst = 0.0;
        $igst  = 0.0;

        if ($sellerState !== '' && $buyerState !== '') {
            if ($sellerState === $buyerState) {
                $cgst = round($taxVal / 2, 2);
                if (in_array($sellerState, self::UNION_TERRITORIES_WITHOUT_LEGISLATURE, true)) {
                    $gstMode = 'CGST_UTGST';
                    $utgst = round($taxVal - $cgst, 2);
                } else {
                    $gstMode = 'CGST_SGST';
                    $sgst = round($taxVal - $cgst, 2);
                }
            } else {
                $gstMode = 'IGST';
                $igst = $taxVal;
            }
        } else {
            $gstMode = 'GST';
        }

        $rateStr     = rtrim(rtrim(number_format($gstRate, 2), '0'), '.');
        $halfRateStr = rtrim(rtrim(number_format($gstRate / 2, 2), '0'), '.');

        return [
            'is_domestic'     => true,
            'doc_title'       => 'Tax Invoice',
            'doc_subtitle'    => 'Official Proof of Fine Jewellery Purchase',
            'gst_mode'        => $gstMode,
            'gst_rate'        => $gstRate,
            'rate_label'      => $rateStr,
            'half_rate_label' => $halfRateStr,
            'place_of_supply' => $buyerRawState !== '' ? ($buyerRawState . ', India') : 'India',
            'hsn_code'        => $hsnCode,
            'lut_arn'         => '',
            'net_taxable'     => $netTaxable,
            'tax_total'       => $taxVal,
            'cgst'            => $cgst,
            'sgst'            => $sgst,
            'utgst'           => $utgst,
            'igst'            => $igst,
            'supply_note'     => '',
        ];
    }

    /**
     * Assess dispatch verification and chargeback-prevention checks for luxury orders in Admin.
     *
     * @return array<string, mixed>|null
     */
    public static function assessOrderDispatchRisk(Order $order): ?array
    {
        $ship = is_array($order->shipping_address_snapshot) ? $order->shipping_address_snapshot : [];
        $bill = is_array($order->billing_address_snapshot) ? $order->billing_address_snapshot : [];

        $shipCountry = trim((string) ($ship['country'] ?? ''));
        $billCountry = trim((string) ($bill['country'] ?? ''));
        $isDomestic  = self::isDomesticIndiaDelivery($shipCountry);

        $orderCurrency = strtoupper((string) ($order->currency ?: 'INR'));
        $inrValuation  = (float) ($order->inr_grand_total ?: ($orderCurrency === 'INR'
            ? $order->grand_total
            : round((float) $order->grand_total * CurrencyService::getEffectiveRate($orderCurrency), 2)));

        $countryMismatch = $shipCountry !== '' && $billCountry !== ''
            && self::isDomesticIndiaDelivery($shipCountry) !== self::isDomesticIndiaDelivery($billCountry);

        $checks = [];
        $level  = 'standard';

        if (!$isDomestic) {
            $level = 'elevated';
            $checks[] = 'Export Shipment (' . ($shipCountry ?: 'International') . '): Confirm Razorpay 3DS / Risk Clear & attach Export Invoice (0% GST).';
            if ($inrValuation >= 50000) {
                $checks[] = 'High-Value Export (>= ₹50,000 eq.): Verify recipient Govt Photo ID matches cardholder/collector before dispatch.';
            }
            $checks[] = 'Ship strictly with Adult Signature Required insured international courier (FedEx / DHL / Malca-Amit / BVC).';
        } elseif ($inrValuation >= 200000) {
            $checks[] = 'High-Value Domestic Order (>= ₹2,00,000): Verify customer PAN compliance & dispatch via insured armored courier with OTP/ID handover.';
        }

        if ($countryMismatch) {
            $level = 'elevated';
            $checks[] = "Cross-Border Billing/Shipping Mismatch (Billed: {$billCountry} -> Delivery: {$shipCountry}): Confirm cardholder authorization via email/call before dispatch.";
        }

        if (empty($checks)) {
            return null;
        }

        return [
            'level'  => $level,
            'title'  => $level === 'elevated'
                ? 'Dispatch Security & Chargeback Protection Protocol'
                : 'High-Value Insured Dispatch Protocol',
            'checks' => $checks,
        ];
    }

    /**
     * Resolve the default configured size value (e.g., "6.5 Inch", "Size 12") from a Product's variants/sizes.
     */
    public static function resolveDefaultProductSize(?Product $product): ?string
    {
        if (!$product) {
            return null;
        }

        $attrs = is_array($product->attributes) ? $product->attributes : [];
        $sizeVariants = $attrs['size_variants'] ?? null;
        if (is_string($sizeVariants)) {
            $sizeVariants = json_decode($sizeVariants, true);
        }
        if (is_array($sizeVariants) && !empty($sizeVariants)) {
            foreach ($sizeVariants as $variant) {
                if (is_array($variant) && !empty(trim((string) ($variant['size'] ?? '')))) {
                    return trim((string) $variant['size']);
                }
                if (is_string($variant) && trim($variant) !== '') {
                    return trim($variant);
                }
            }
        }

        foreach ([$attrs['sizes'] ?? null, $product->sizes ?? null, $product->ring_sizes ?? null] as $list) {
            if (is_string($list)) {
                $list = json_decode($list, true);
            }
            if (is_array($list) && !empty($list)) {
                $first = reset($list);
                if (is_string($first) && trim($first) !== '') {
                    return trim($first);
                }
            }
        }

        return null;
    }

    /**
     * Format a billing or shipping address snapshot cleanly without stray commas or missing line 1.
     */
    public static function resolvePartyAddress(?array $primary, ?array $fallback = null): array
    {
        $primary = is_array($primary) ? $primary : [];
        $fallback = is_array($fallback) ? $fallback : [];

        $line1 = trim((string) ($primary['address_line_1'] ?? ''));
        $line2 = trim((string) ($primary['address_line_2'] ?? ''));
        if ($line1 === '' && $line2 === '') {
            $line1 = trim((string) ($fallback['address_line_1'] ?? ''));
            $line2 = trim((string) ($fallback['address_line_2'] ?? ''));
        } elseif ($line1 === '' && !empty($fallback['address_line_1'])) {
            $line1 = trim((string) $fallback['address_line_1']);
        }

        $city = trim((string) ($primary['city'] ?? ($fallback['city'] ?? '')));
        $state = trim((string) ($primary['state'] ?? ($fallback['state'] ?? '')));
        $postal = trim((string) ($primary['postal_code'] ?? ($fallback['postal_code'] ?? '')));

        $statePin = trim(implode(' - ', array_filter([$state, $postal], fn ($v) => $v !== '')));
        $cityStatePin = implode(', ', array_filter([$city, $statePin], fn ($v) => $v !== ''));

        return [
            'name'     => trim((string) ($primary['full_name'] ?? ($fallback['full_name'] ?? 'Valued Collector'))),
            'street'   => implode(', ', array_filter([$line1, $line2], fn ($v) => $v !== '')),
            'cityLine' => $cityStatePin,
            'country'  => trim((string) ($primary['country'] ?? ($fallback['country'] ?? 'India'))),
            'phone'    => trim((string) ($primary['phone'] ?? ($fallback['phone'] ?? ''))),
        ];
    }

    /**
     * Convert a numeric invoice amount into formal currency words (Indian numbering for INR, International otherwise).
     */
    public static function amountInWords(float $amount, string $currency = 'INR'): string
    {
        $whole = (int) round(max(0, $amount));
        if ($whole === 0) {
            return strtoupper($currency) . ' Zero Only';
        }

        if (strtoupper($currency) === 'INR') {
            $words = self::indianWords($whole);
            return 'Rupees ' . $words . ' Only';
        }

        $words = self::internationalWords($whole);
        return strtoupper($currency) . ' ' . $words . ' Only';
    }

    private static function twoDigitWords(int $num): string
    {
        $ones = [
            0 => '', 1 => 'One', 2 => 'Two', 3 => 'Three', 4 => 'Four', 5 => 'Five',
            6 => 'Six', 7 => 'Seven', 8 => 'Eight', 9 => 'Nine', 10 => 'Ten',
            11 => 'Eleven', 12 => 'Twelve', 13 => 'Thirteen', 14 => 'Fourteen', 15 => 'Fifteen',
            16 => 'Sixteen', 17 => 'Seventeen', 18 => 'Eighteen', 19 => 'Nineteen',
        ];
        $tens = [
            2 => 'Twenty', 3 => 'Thirty', 4 => 'Forty', 5 => 'Fifty',
            6 => 'Sixty', 7 => 'Seventy', 8 => 'Eighty', 9 => 'Ninety',
        ];

        if ($num < 20) {
            return $ones[$num] ?? '';
        }

        return trim(($tens[(int) floor($num / 10)] ?? '') . ' ' . ($ones[$num % 10] ?? ''));
    }

    private static function threeDigitWords(int $num): string
    {
        $parts = [];
        $hundreds = (int) floor($num / 100);
        if ($hundreds > 0) {
            $parts[] = self::twoDigitWords($hundreds) . ' Hundred';
        }
        $rem = $num % 100;
        if ($rem > 0) {
            $parts[] = self::twoDigitWords($rem);
        }

        return implode(' ', $parts);
    }

    private static function indianWords(int $num): string
    {
        $parts = [];
        $crore = (int) floor($num / 10000000);
        $num %= 10000000;
        if ($crore > 0) {
            $parts[] = ($crore >= 100 ? self::threeDigitWords($crore) : self::twoDigitWords($crore)) . ' Crore';
        }

        $lakh = (int) floor($num / 100000);
        $num %= 100000;
        if ($lakh > 0) {
            $parts[] = self::twoDigitWords($lakh) . ' Lakh';
        }

        $thousand = (int) floor($num / 1000);
        $num %= 1000;
        if ($thousand > 0) {
            $parts[] = self::twoDigitWords($thousand) . ' Thousand';
        }

        if ($num > 0) {
            $parts[] = self::threeDigitWords($num);
        }

        return implode(' ', $parts);
    }

    private static function internationalWords(int $num): string
    {
        $scales = ['', 'Thousand', 'Million', 'Billion'];
        $parts = [];
        $scaleIdx = 0;

        while ($num > 0) {
            $chunk = $num % 1000;
            if ($chunk > 0) {
                $chunkWords = self::threeDigitWords($chunk);
                if ($scales[$scaleIdx] !== '') {
                    $chunkWords .= ' ' . $scales[$scaleIdx];
                }
                array_unshift($parts, $chunkWords);
            }
            $num = (int) floor($num / 1000);
            $scaleIdx++;
        }

        return implode(' ', $parts);
    }
}
