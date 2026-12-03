<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Official Payment Receipt &amp; Tax Invoice — {{ $invoice->invoice_number }}</title>
    @include('pdf.partials.invoice-styles')
</head>
<body>
<div class="page-container">

    @php
        $brand = \App\Services\InvoiceFormattingService::brandHeaderData();
        $brandName = $brand['brandName'];
        $brandTagline = $brand['brandTagline'];
        $address = $brand['address'];
        $email = $brand['email'];
        $phone = $brand['phone'];
        $website = $brand['website'];
        $gstin = $brand['gstin'];
        $authNote = $brand['authNote'];
        $footerNote = 'Thank you for choosing ' . $brandName . '. This is an official verified payment receipt & tax invoice.';
        $logoDataUri = $brand['logoDataUri'];

        $balanceDue  = max(0, (float) $invoice->total_amount - (float) $invoice->paid_amount);
        $statusLabel = match(strtolower((string) $invoice->payment_status)) {
            'fully_paid', 'paid' => 'PAID IN FULL',
            'advance_paid', 'partially_paid' => 'PARTIAL PAYMENT',
            'unpaid' => 'PAYMENT PENDING',
            default => str_replace('_', ' ', strtoupper((string) $invoice->payment_status)),
        };
        $isPaid     = in_array($invoice->payment_status, ['advance_paid', 'fully_paid', 'paid', 'partially_paid']);
        $docTitle   = $isPaid ? 'Payment Receipt' : 'Tax Invoice';

        $grandTotal = (float) $invoice->total_amount;
        $gstTax     = round(($grandTotal * 3) / 103, 2);
        $subtotal   = $grandTotal - $gstTax;
        $currSymbol = $invoice->currency_symbol ?: '₹';
        $amountWords = \App\Services\InvoiceFormattingService::amountInWords($grandTotal, $invoice->currency ?: 'INR');
    @endphp

    {{-- ── HEADER: BRAND IDENTITY & INVOICE METADATA ── --}}
    <table class="header-table" cellpadding="0" cellspacing="0">
        <tr>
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

            <td style="width: 45%;">
                <div class="invoice-title-bar">
                    <div class="invoice-title">{{ $docTitle }}</div>
                </div>
                <table class="meta-grid" cellpadding="0" cellspacing="0">
                    <tr>
                        <td class="meta-lbl">{{ $isPaid ? 'Receipt No.' : 'Invoice No.' }}</td>
                        <td class="meta-val">{{ $invoice->invoice_number }}</td>
                    </tr>
                    @if($invoice->customRequest)
                        <tr>
                            <td class="meta-lbl">Reference Code</td>
                            <td class="meta-val">{{ $invoice->customRequest->public_reference }}</td>
                        </tr>
                    @endif
                    <tr>
                        <td class="meta-lbl">Issue Date</td>
                        <td class="meta-val">{{ $invoice->invoice_date ? $invoice->invoice_date->format('d M Y') : now()->format('d M Y') }}</td>
                    </tr>
                    <tr>
                        <td class="meta-lbl">Payment Mode</td>
                        <td class="meta-val">{{ strtoupper($invoice->payment_method ?: 'Direct Transfer') }}</td>
                    </tr>
                    <tr>
                        <td class="meta-lbl">Payment Status</td>
                        <td class="meta-val">
                            <span class="badge-paid">{{ $statusLabel }}</span>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>

    {{-- ── BUYER & DELIVERY DESTINATION ── --}}
    <table class="info-container" cellpadding="0" cellspacing="0">
        <thead>
            <tr>
                <th>Billed To (Collector)</th>
                <th>Delivery &amp; Commission Details</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td>
                    <div class="person-name">{{ $invoice->client_name ?: 'Valued Collector' }}</div>
                    <div class="address-text">
                        @if($invoice->client_address)
                            {!! nl2br(e($invoice->client_address)) !!}<br>
                        @endif
                        @if($invoice->client_email)
                            <strong>Email:</strong> {{ $invoice->client_email }}<br>
                        @endif
                        @if($invoice->client_phone)
                            <strong>Phone:</strong> {{ $invoice->client_phone }}
                        @endif
                    </div>
                </td>
                <td>
                    <div class="person-name">{{ $invoice->client_name ?: 'Valued Collector' }}</div>
                    <div class="address-text">
                        <strong>Destination:</strong> {{ $invoice->client_address ?: 'Direct Concierge Delivery' }}<br>
                        @if($invoice->customRequest)
                            <strong>Commission Type:</strong> {{ ucfirst(str_replace('_', ' ', $invoice->customRequest->project_type ?? 'Bespoke Commission')) }}<br>
                            <strong>Custom Ref:</strong> {{ $invoice->customRequest->public_reference }}<br>
                        @endif
                        <strong>Logistics:</strong> Insured Fine Jewellery Delivery
                    </div>
                </td>
            </tr>
        </tbody>
    </table>

    {{-- ── LINE ITEMS TABLE ── --}}
    <table class="items-table" cellpadding="0" cellspacing="0">
        <thead>
            <tr>
                <th style="width: 24pt;" class="text-center">#</th>
                <th class="text-left">Jewellery Description</th>
                <th style="width: 38pt;" class="text-center">Qty</th>
                <th style="width: 82pt;" class="text-right">Unit Price</th>
                <th style="width: 86pt;" class="text-right">Subtotal</th>
            </tr>
        </thead>
        <tbody>
            @if(!empty($invoice->items) && is_array($invoice->items) && count($invoice->items) > 0)
                @foreach($invoice->items as $idx => $item)
                    @php
                        $qty = (float) ($item['qty'] ?? 1);
                        $unitPrice = (float) ($item['unit_price'] ?? 0);
                        $rowTotal = $qty * $unitPrice;
                    @endphp
                    <tr>
                        <td class="text-center text-muted">{{ $idx + 1 }}</td>
                        <td>
                            <div class="item-name">{{ $item['name'] ?? 'Bespoke Fine Jewellery Piece' }}</div>
                            @if(!empty($item['description']))
                                <div class="item-specs-list">{{ $item['description'] }}</div>
                            @endif
                        </td>
                        <td class="text-center font-bold">{{ (int) $qty }}</td>
                        <td class="text-right">{{ $currSymbol }} {{ number_format($unitPrice, 2) }}</td>
                        <td class="text-right font-bold">{{ $currSymbol }} {{ number_format($rowTotal, 2) }}</td>
                    </tr>
                @endforeach
            @else
                <tr>
                    <td class="text-center text-muted">1</td>
                    <td>
                        <div class="item-name">{{ $invoice->item_title ?: 'Bespoke Fine Jewellery Commission' }}</div>
                        <div class="item-specs-list">
                            {{ $invoice->item_description ?: 'Certified fine diamond jewellery creation handcrafted in our master atelier.' }}
                        </div>
                    </td>
                    <td class="text-center font-bold">1</td>
                    <td class="text-right">{{ $currSymbol }} {{ number_format($invoice->total_amount, 2) }}</td>
                    <td class="text-right font-bold">{{ $currSymbol }} {{ number_format($invoice->total_amount, 2) }}</td>
                </tr>
            @endif
        </tbody>
    </table>

    {{-- ── BOTTOM SPLIT ── --}}
    <table class="bottom-table" cellpadding="0" cellspacing="0">
        <tr>
            <td style="width: 49%; vertical-align: top; padding: 0;">
                <div class="cert-card">
                    <div class="cert-header">Authenticity &amp; Payment Verification</div>
                    <div class="cert-body">
                        {{ $authNote }}<br>
                        @if(!empty($invoice->payment_reference))
                            <strong>Transaction ID:</strong> {{ $invoice->payment_reference }}<br>
                        @endif
                        <strong>Payment Status:</strong> {{ $invoice->payment_status === 'fully_paid' ? 'PAID IN FULL (100%)' : 'ADVANCE / PARTIAL' }}
                    </div>
                    <div class="words-box">
                        <strong>Amount in Words:</strong><br>
                        {{ $amountWords }}
                    </div>
                    <div class="cert-icons-bar">
                        BIS Hallmarked &bull; Certified Diamonds &bull; Insured Delivery
                    </div>
                </div>
            </td>

            <td style="width: 4%; padding: 0;">&nbsp;</td>

            <td style="width: 47%; vertical-align: top; padding: 0;">
                <table class="totals-box" cellpadding="0" cellspacing="0">
                    <tr>
                        <td class="lbl">Taxable Value (Net)</td>
                        <td class="val">{{ $currSymbol }} {{ number_format($subtotal, 2) }}</td>
                    </tr>
                    <tr>
                        <td class="lbl">GST (3% Included)</td>
                        <td class="val">{{ $currSymbol }} {{ number_format($gstTax, 2) }}</td>
                    </tr>
                    @if($invoice->paid_amount > 0 && $invoice->paid_amount < $invoice->total_amount)
                        <tr>
                            <td class="lbl">Amount Paid to Date</td>
                            <td class="val" style="color: #7C613B;">- {{ $currSymbol }} {{ number_format($invoice->paid_amount, 2) }}</td>
                        </tr>
                        <tr>
                            <td class="lbl" style="font-weight: bold;">Outstanding Balance</td>
                            <td class="val" style="color: #991B1B;">{{ $currSymbol }} {{ number_format($balanceDue, 2) }}</td>
                        </tr>
                    @endif
                    <tr class="grand-total">
                        <td class="lbl">Grand Total ({{ $invoice->currency ?: 'INR' }})</td>
                        <td class="val">{{ $currSymbol }} {{ number_format($grandTotal, 2) }}</td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>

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
                <span class="text-muted">{{ !empty($brand['signatoryName']) ? $brand['signatoryName'] : 'Authorised Signatory' }} &mdash; {{ !empty($brand['signatureDataUri']) ? $docTitle : 'Computer-Generated Receipt' }}</span>
            </td>
        </tr>
    </table>

    <div class="footer-declaration">
        <strong>{{ $footerNote }}</strong><br>
        {{ $brandName }} &bull; {{ $website }} &bull; {{ $email }}
    </div>

</div>
</body>
</html>
