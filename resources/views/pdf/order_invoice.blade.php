@php
    $orderCurrency = $order->currency ?: 'INR';
    $orderSymbol   = $order->currency_symbol ?: ($orderCurrency === 'USD' ? '$' : ($orderCurrency === 'EUR' ? '€' : ($orderCurrency === 'GBP' ? '£' : ($orderCurrency === 'AED' ? 'AED ' : '₹'))));
    $brand = \App\Services\InvoiceFormattingService::brandHeaderData();
    $brandName = $brand['brandName'];
    $brandTagline = $brand['brandTagline'];
    $address = $brand['address'];
    $email = $brand['email'];
    $phone = $brand['phone'];
    $website = $brand['website'];
    $gstin = $brand['gstin'];
    $authNote = $brand['authNote'];
    $footerNote = $brand['footerNote'];
    $logoDataUri = $brand['logoDataUri'];

    $shipSnapshot = is_array($order->shipping_address_snapshot) ? $order->shipping_address_snapshot : [];
    $billSnapshot = is_array($order->billing_address_snapshot) ? $order->billing_address_snapshot : [];
    $billingAddr  = \App\Services\InvoiceFormattingService::resolvePartyAddress($billSnapshot, $shipSnapshot);
    $shippingAddr = \App\Services\InvoiceFormattingService::resolvePartyAddress($shipSnapshot, $billSnapshot);

    $isPaidOrder  = strtolower((string) ($order->payment_status ?? '')) === 'paid';
    $taxInfo      = \App\Services\InvoiceFormattingService::calculateOrderTaxBreakdown($order, $brand);
    $isDomestic   = (bool) $taxInfo['is_domestic'];
    $finalPayable = (float) $order->grand_total;
    $shippingVal  = (float) ($order->shipping_fee ?? 0);
    $discountVal  = (float) ($order->discount ?? 0);
    $taxVal       = (float) $taxInfo['tax_total'];
    $netTaxable   = (float) $taxInfo['net_taxable'];
    $amountWords  = \App\Services\InvoiceFormattingService::amountInWords($finalPayable, $orderCurrency);
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>{{ $taxInfo['doc_title'] }} — {{ $order->order_reference }}</title>
    @include('pdf.partials.invoice-styles')
</head>
<body>
<div class="page-container">

    {{-- ── HEADER: BRAND IDENTITY & INVOICE METADATA ── --}}
    <table class="header-table" cellpadding="0" cellspacing="0">
        <tr>
            {{-- Brand Identity Left --}}
            <td style="width: 55%;">
                @if($logoDataUri)
                    <div class="brand-logo-wrap">
                        <img src="{{ $logoDataUri }}" alt="{{ $brandName }}" class="brand-logo-img">
                    </div>
                @else
                    <div class="brand-title">{{ $brandName }}</div>
                    <div class="brand-tagline">{{ $brandTagline }}</div>
                @endif
                <div class="brand-meta">
                    {!! nl2br(e($address)) !!}<br>
                    @if(!empty($gstin))
                        <strong>GSTIN:</strong> {{ $gstin }}<br>
                    @endif
                    <strong>Tel:</strong> {{ $phone }} &nbsp;|&nbsp; <strong>Email:</strong> {{ $email }}<br>
                    <strong>Web:</strong> {{ $website }}
                </div>
            </td>

            {{-- Invoice Credentials Right --}}
            <td style="width: 45%;">
                <div class="invoice-title-bar">
                    <div class="invoice-title">{{ $taxInfo['doc_title'] }}</div>
                </div>
                <table class="meta-grid" cellpadding="0" cellspacing="0">
                    <tr>
                        <td class="meta-lbl">Invoice No.</td>
                        <td class="meta-val">INV-{{ str_replace('MR-', '', $order->order_reference) }}</td>
                    </tr>
                    <tr>
                        <td class="meta-lbl">Order Ref.</td>
                        <td class="meta-val">{{ $order->order_reference }}</td>
                    </tr>
                    <tr>
                        <td class="meta-lbl">Issue Date</td>
                        <td class="meta-val">{{ $order->created_at->format('d M Y') }}</td>
                    </tr>
                    <tr>
                        <td class="meta-lbl">Payment Mode</td>
                        <td class="meta-val">{{ strtoupper($order->payment_method ?? 'ONLINE VERIFIED') }}</td>
                    </tr>
                    <tr>
                        <td class="meta-lbl">Payment Status</td>
                        <td class="meta-val">
                            <span class="badge-paid">{{ strtoupper($order->payment_status ?: 'UNPAID') }}</span>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>

    {{-- ── BUYER & SHIPPING ADDRESS ── --}}
    <table class="info-container" cellpadding="0" cellspacing="0">
        <thead>
            <tr>
                <th>Billing Address</th>
                <th>Shipping Address</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td>
                    <div class="person-name">{{ $billingAddr['name'] }}</div>
                    <div class="address-text">
                        @if($billingAddr['street'] !== '')
                            {{ $billingAddr['street'] }}<br>
                        @endif
                        @if($billingAddr['cityLine'] !== '')
                            {{ $billingAddr['cityLine'] }}<br>
                        @endif
                        {{ $billingAddr['country'] }}<br>
                        <strong>Email:</strong> {{ $order->email }}
                        @if($billingAddr['phone'] !== '')
                            <br><strong>Phone:</strong> {{ $billingAddr['phone'] }}
                        @endif
                    </div>
                </td>
                <td>
                    <div class="person-name">{{ $shippingAddr['name'] }}</div>
                    <div class="address-text">
                        @if($shippingAddr['street'] !== '')
                            {{ $shippingAddr['street'] }}<br>
                        @endif
                        @if($shippingAddr['cityLine'] !== '')
                            {{ $shippingAddr['cityLine'] }}<br>
                        @endif
                        {{ $shippingAddr['country'] }}
                        @if($shippingAddr['phone'] !== '')
                            <br><strong>Contact:</strong> {{ $shippingAddr['phone'] }}
                        @endif
                        @if($order->courier)
                            <br><strong>Logistics:</strong> {{ $order->courier }} &nbsp;|&nbsp; <strong>AWB:</strong> {{ $order->tracking_number ?? 'In Transit' }}
                        @endif
                    </div>
                </td>
            </tr>
        </tbody>
    </table>

    {{-- ── ORDER ITEMS TABLE ── --}}
    <table class="items-table" cellpadding="0" cellspacing="0">
        <thead>
            <tr>
                <th style="width: 24pt;" class="text-center">#</th>
                <th class="text-left">Jewellery Particulars &amp; Specifications</th>
                <th style="width: 38pt;" class="text-center">Qty</th>
                <th style="width: 82pt;" class="text-right">Unit Rate</th>
                <th style="width: 86pt;" class="text-right">Total Amount</th>
            </tr>
        </thead>
        <tbody>
            @foreach($order->items as $idx => $item)
                <tr>
                    <td class="text-center text-muted">{{ $idx + 1 }}</td>
                    <td>
                        <div class="item-name">{{ $item->product_name }}</div>

                        @php
                            $opts = is_array($item->options) ? $item->options : (json_decode($item->options, true) ?: []);
                            if (empty($opts['diamond_clarity']) && empty($opts['clarity'])) {
                                $c = $item->product_snapshot['diamond_clarity'] ?? ($item->product?->diamond_clarities[0] ?? null);
                                if ($c) $opts['diamond_clarity'] = $c;
                            }
                            if (empty($opts['diamond_carat']) && empty($opts['carat'])) {
                                $cWeight = $item->product_snapshot['diamond_carat'] ?? (!empty($item->product?->diamond_carat_options) ? $item->product->diamond_carat_options[0] : ($item->product?->diamond_carat_weight > 0 ? $item->product->diamond_carat_weight . ' ct' : ($item->product?->diamond_carat ?? null)));
                                if ($cWeight) $opts['diamond_carat'] = $cWeight;
                            }
                            if (empty($opts['side_diamond_carat'])) {
                                $sWeight = $item->product_snapshot['side_diamond_carat'] ?? ($item->product?->side_diamond_carat_weight > 0 ? $item->product->side_diamond_carat_weight . ' ct' : null);
                                if ($sWeight) $opts['side_diamond_carat'] = $sWeight;
                            }
                            if (empty($opts['diamond_color'])) {
                                $dColor = $item->product_snapshot['diamond_color'] ?? ($item->product?->diamond_color ?? null);
                                if ($dColor) $opts['diamond_color'] = $dColor;
                            }
                            if (empty($opts['size'])) {
                                $sVal = $item->product_snapshot['size'] ?? \App\Services\InvoiceFormattingService::resolveDefaultProductSize($item->product);
                                if ($sVal) $opts['size'] = $sVal;
                            }
                            $sizeDisplayLabel = $item->product?->size_label ?: 'Size';
                            $hasCenterSpec = !empty($opts['diamond_carat']) || !empty($opts['carat']);
                            $hasSideSpec = !empty($opts['side_diamond_carat']);

                            $specPairs = [];
                            foreach ($opts as $k => $v) {
                                $displayKey = match(strtolower((string) $k)) {
                                    'gold_purity'        => 'Gold Purity',
                                    'metal_color'        => 'Metal Tone',
                                    'size'               => $sizeDisplayLabel,
                                    'diamond_carat', 'carat' => $hasSideSpec ? 'Center Diamond' : 'Diamond Size',
                                    'side_diamond_carat' => $hasCenterSpec ? 'Side Diamonds' : 'Diamond Size',
                                    'diamond_clarity', 'clarity' => str_contains(strtolower((string)$v), 'moissanite') ? 'Center Stone' : 'Diamond Clarity',
                                    'diamond_color'      => 'Diamond Color',
                                    default              => ucfirst(str_replace('_', ' ', (string) $k)),
                                };
                                $valStr = is_array($v) ? implode(', ', $v) : (string) $v;
                                if (trim($valStr) !== '') {
                                    $specPairs[] = $displayKey . ': ' . $valStr;
                                }
                            }
                        @endphp

                        @if(!empty($specPairs))
                            <div class="item-specs-list">
                                @foreach(array_chunk($specPairs, 2) as $pairRow)
                                    <div>{!! implode('<span class="spec-sep">&bull;</span>', array_map('e', $pairRow)) !!}</div>
                                @endforeach
                            </div>
                        @endif

                        @if($item->sku || $taxInfo['hsn_code'] !== '')
                            <div class="item-sku">
                                @if($item->sku)<strong>Atelier SKU:</strong> {{ $item->sku }}@endif
                                @if($item->sku && $taxInfo['hsn_code'] !== '') &nbsp;|&nbsp; @endif
                                @if($taxInfo['hsn_code'] !== '')<strong>HSN:</strong> {{ $taxInfo['hsn_code'] }}@endif
                            </div>
                        @endif
                    </td>
                    <td class="text-center font-bold">{{ $item->quantity }}</td>
                    <td class="text-right">{{ $orderSymbol }} {{ number_format($item->unit_price, 2) }}</td>
                    <td class="text-right font-bold">{{ $orderSymbol }} {{ number_format($item->subtotal, 2) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    {{-- ── PAYMENT DETAILS, AMOUNT IN WORDS & TAX SUMMARY ── --}}
    <table class="bottom-table" cellpadding="0" cellspacing="0">
        <tr>
            {{-- Left Side: Payment Verification, Words & Authenticity --}}
            <td style="width: 49%; vertical-align: top; padding: 0;">
                <div class="cert-card">
                    <div class="cert-header">Payment Verification &amp; Authenticity</div>
                    <div class="cert-body">
                        <strong>Transaction ID:</strong> {{ $order->payment_reference ?? 'VERIFIED_TXN' }}<br>
                        <strong>Payment Status:</strong> Confirmed via {{ strtoupper($order->payment_method ?? 'Online Gateway') }}<br>
                        @if($isDomestic)
                            {{ $authNote }}
                        @else
                            Every fine jewellery creation is accompanied by an official Certificate of Authenticity (IGI / GIA / Certified Gold).
                        @endif
                        @if(!$isDomestic && $taxInfo['supply_note'] !== '')
                            <br><span style="color: #7C613B;"><strong>Supply Note:</strong> {{ $taxInfo['supply_note'] }}</span>
                        @endif
                    </div>
                    <div class="words-box">
                        <strong>Amount in Words:</strong><br>
                        {{ $amountWords }}
                    </div>
                    <div class="cert-icons-bar">
                        @if($isDomestic)
                            BIS Hallmarked &bull; Certified Diamonds &bull; Insured Delivery
                        @else
                            Certified Gold &bull; Certified Diamonds &bull; Insured Delivery
                        @endif
                    </div>
                </div>
            </td>

            {{-- Physical Spacer Column (Guaranteed Gap in DomPDF) --}}
            <td style="width: 4%; padding: 0;">&nbsp;</td>

            {{-- Right Side: Framed Bill Summary --}}
            <td style="width: 47%; vertical-align: top; padding: 0;">
                <table class="totals-box" cellpadding="0" cellspacing="0">
                    <tr>
                        <td class="lbl">{{ $isDomestic ? 'Taxable Net Amount' : 'Net Export Value' }}</td>
                        <td class="val">{{ $orderSymbol }} {{ number_format($netTaxable, 2) }}</td>
                    </tr>
                    @if($discountVal > 0)
                        <tr>
                            <td class="lbl">Privilege Savings</td>
                            <td class="val" style="color: #7C613B;">- {{ $orderSymbol }} {{ number_format($discountVal, 2) }}</td>
                        </tr>
                    @endif
                    @if($isDomestic)
                        @if($taxInfo['gst_mode'] === 'CGST_SGST')
                            <tr>
                                <td class="lbl">CGST ({{ $taxInfo['half_rate_label'] }}% Included)</td>
                                <td class="val">{{ $orderSymbol }} {{ number_format($taxInfo['cgst'], 2) }}</td>
                            </tr>
                            <tr>
                                <td class="lbl">SGST ({{ $taxInfo['half_rate_label'] }}% Included)</td>
                                <td class="val">{{ $orderSymbol }} {{ number_format($taxInfo['sgst'], 2) }}</td>
                            </tr>
                        @elseif($taxInfo['gst_mode'] === 'CGST_UTGST')
                            <tr>
                                <td class="lbl">CGST ({{ $taxInfo['half_rate_label'] }}% Included)</td>
                                <td class="val">{{ $orderSymbol }} {{ number_format($taxInfo['cgst'], 2) }}</td>
                            </tr>
                            <tr>
                                <td class="lbl">UTGST ({{ $taxInfo['half_rate_label'] }}% Included)</td>
                                <td class="val">{{ $orderSymbol }} {{ number_format($taxInfo['utgst'], 2) }}</td>
                            </tr>
                        @elseif($taxInfo['gst_mode'] === 'IGST')
                            <tr>
                                <td class="lbl">IGST ({{ $taxInfo['rate_label'] }}% Included)</td>
                                <td class="val">{{ $orderSymbol }} {{ number_format($taxInfo['igst'], 2) }}</td>
                            </tr>
                        @else
                            <tr>
                                <td class="lbl">GST ({{ $taxInfo['rate_label'] }}% Included)</td>
                                <td class="val">{{ $orderSymbol }} {{ number_format($taxVal, 2) }}</td>
                            </tr>
                        @endif
                    @else
                        <tr>
                            <td class="lbl">{{ $taxInfo['lut_arn'] !== '' ? 'Export IGST (0% LUT)' : 'Export GST (Zero-Rated)' }}</td>
                            <td class="val">{{ $orderSymbol }} {{ number_format(0, 2) }}</td>
                        </tr>
                    @endif
                    <tr>
                        <td class="lbl">Insured Shipping</td>
                        <td class="val">
                            @if($shippingVal > 0)
                                {{ $orderSymbol }} {{ number_format($shippingVal, 2) }}
                            @else
                                <span style="color: #7C613B;">Complimentary</span>
                            @endif
                        </td>
                    </tr>
                    <tr class="grand-total">
                        <td class="lbl">{{ $isPaidOrder ? 'Total Paid' : 'Total Payable' }} ({{ $orderCurrency }})</td>
                        <td class="val">{{ $orderSymbol }} {{ number_format($finalPayable, 2) }}</td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>

    {{-- ── AUTHORISED SIGNATORY STRIP ── --}}
    <table class="signatory-row" cellpadding="0" cellspacing="0">
        <tr>
            <td style="width: 60%;"></td>
            <td style="width: 40%;" class="signatory-box">
                @if(!empty($brand['signatureDataUri']))
                    <div class="signature-wrap">
                        <img src="{{ $brand['signatureDataUri'] }}" alt="Authorised Signatory" class="signature-img">
                    </div>
                @endif
                <strong>For {{ $brandName }}</strong><br>
                @if(!empty($brand['signatoryName']))
                    <span class="text-muted">{{ $brand['signatoryName'] }} &mdash; {{ $taxInfo['doc_title'] }}</span>
                @else
                    <span class="text-muted">Authorised Signatory &mdash; {{ !empty($brand['signatureDataUri']) ? $taxInfo['doc_title'] : 'Electronic ' . $taxInfo['doc_title'] }}</span>
                @endif
            </td>
        </tr>
    </table>

    {{-- ── FOOTER DECLARATION ── --}}
    <div class="footer-declaration">
        @if($isDomestic)
            <strong>{{ $footerNote }}</strong><br>
            This is a computer-generated Tax Invoice and serves as valid proof of genuine fine jewellery purchase.<br>
        @else
            <strong>Thank you for choosing {{ $brandName }}.</strong><br>
            This is a computer-generated Export Invoice for Zero-Rated international supply (0% Indian GST).<br>
        @endif
        {{ $brandName }} &bull; {{ $website }} &bull; {{ $email }}
    </div>

</div>
</body>
</html>
