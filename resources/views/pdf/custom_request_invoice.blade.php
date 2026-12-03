<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Bespoke Tax Invoice — {{ $customRequest->public_reference }}</title>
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
        $footerNote = 'Thank you for choosing ' . $brandName . '. This is an official bespoke fine jewellery tax invoice.';
        $logoDataUri = $brand['logoDataUri'];

        $cleanStatus = match(strtolower(str_replace(' ', '_', (string) $paymentStatus))) {
            'fully_paid', 'paid' => 'PAID IN FULL',
            'advance_paid', 'partially_paid' => 'ADVANCE PAID',
            'unpaid' => 'PAYMENT PENDING',
            default => strtoupper((string) $paymentStatus),
        };
        $currSymbol = $currencySymbol ?: '₹';
        $valTotal   = (float) $totalAmount;
        $amountWords = \App\Services\InvoiceFormattingService::amountInWords($valTotal, $currSymbol === '$' ? 'USD' : 'INR');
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
                    <div class="invoice-title">Bespoke Invoice</div>
                </div>
                <table class="meta-grid" cellpadding="0" cellspacing="0">
                    <tr>
                        <td class="meta-lbl">Invoice No.</td>
                        <td class="meta-val">INV-{{ str_replace('CR-', '', $customRequest->public_reference) }}</td>
                    </tr>
                    <tr>
                        <td class="meta-lbl">Reference Code</td>
                        <td class="meta-val">{{ $customRequest->public_reference }}</td>
                    </tr>
                    <tr>
                        <td class="meta-lbl">Issue Date</td>
                        <td class="meta-val">{{ $invoiceDate }}</td>
                    </tr>
                    <tr>
                        <td class="meta-lbl">Payment Mode</td>
                        <td class="meta-val">{{ strtoupper($paymentMode ?: 'Direct Transfer') }}</td>
                    </tr>
                    <tr>
                        <td class="meta-lbl" style="padding-top: 5pt;">Status</td>
                        <td class="meta-val" style="padding-top: 5pt;">
                            <span class="badge-paid">{{ $cleanStatus }}</span>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>

    {{-- ── BUYER & COMMISSION DETAILS ── --}}
    <table class="info-container" cellpadding="0" cellspacing="0">
        <thead>
            <tr>
                <th>Billed To (Collector)</th>
                <th>Commission &amp; Delivery Details</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td>
                    <div class="person-name">{{ $customRequest->name ?: 'Valued Client' }}</div>
                    <div class="address-text">
                        <strong>Email:</strong> {{ $customRequest->email }}<br>
                        <strong>Contact Phone:</strong> {{ $customRequest->whatsapp ?: ($customRequest->phone ?: 'N/A') }}<br>
                        @if($customRequest->shipping_address ?? false)
                            <strong>Address:</strong> {{ $customRequest->shipping_address }}<br>
                        @endif
                        <strong>Commission Type:</strong> Custom Private Bespoke
                    </div>
                </td>
                <td>
                    <div class="person-name">{{ ucfirst(str_replace('_', ' ', $customRequest->project_type ?: 'Bespoke Fine Jewellery')) }}</div>
                    <div class="address-text">
                        <strong>Destination:</strong> {{ $customRequest->city ?? 'Direct Concierge Delivery' }}<br>
                        @if($customRequest->budget_range)
                            <strong>Agreed Budget Range:</strong> {{ $customRequest->budget_range }}<br>
                        @endif
                        <strong>Delivery Standard:</strong> Insured Fine Jewellery Delivery
                    </div>
                </td>
            </tr>
        </tbody>
    </table>

    {{-- ── COMMISSION TABLE ── --}}
    <table class="items-table" cellpadding="0" cellspacing="0">
        <thead>
            <tr>
                <th style="width: 24pt;" class="text-center">#</th>
                <th class="text-left">Commission Description</th>
                <th style="width: 38pt;" class="text-center">Qty</th>
                <th style="width: 95pt;" class="text-right">Agreed Value</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td class="text-center text-muted">1</td>
                <td>
                    <div class="item-name">{{ $itemTitle ?: 'Bespoke Fine Jewellery Commission' }}</div>
                    @if($customRequest->idea_description)
                        <div class="item-specs-list">{{ $customRequest->idea_description }}</div>
                    @endif
                    <div class="item-sku">Bespoke Atelier &bull; Handcrafted &bull; Certified Gems</div>
                </td>
                <td class="text-center font-bold">1</td>
                <td class="text-right font-bold">{{ $currSymbol }} {{ number_format($valTotal, 2) }}</td>
            </tr>
        </tbody>
    </table>

    {{-- ── BOTTOM SPLIT ── --}}
    <table class="bottom-table" cellpadding="0" cellspacing="0">
        <tr>
            <td style="width: 49%; vertical-align: top; padding: 0;">
                <div class="cert-card">
                    <div class="cert-header">Atelier Authenticity &amp; Commission Notes</div>
                    <div class="cert-body">
                        {{ $authNote }}<br>
                        <strong>Payment Status:</strong> {{ $cleanStatus }}<br>
                        @if(!empty($invoiceNotes))
                            <strong>Atelier Note:</strong> {{ $invoiceNotes }}
                        @endif
                    </div>
                    <div class="words-box">
                        <strong>Total in Words:</strong><br>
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
                        <td class="lbl">Total Commission Value</td>
                        <td class="val">{{ $currSymbol }} {{ number_format($valTotal, 2) }}</td>
                    </tr>
                    @if($advanceAmount > 0)
                        <tr>
                            <td class="lbl">Advance Received</td>
                            <td class="val" style="color: #7C613B;">- {{ $currSymbol }} {{ number_format($advanceAmount, 2) }}</td>
                        </tr>
                    @endif
                    <tr class="grand-total">
                        <td class="lbl">{{ $balanceDue > 0 ? 'Balance Due' : 'Total Paid' }}</td>
                        <td class="val">{{ $currSymbol }} {{ number_format($balanceDue > 0 ? $balanceDue : $valTotal, 2) }}</td>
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
                <span class="text-muted">{{ !empty($brand['signatoryName']) ? $brand['signatoryName'] : 'Authorised Signatory' }} &mdash; Bespoke Commission Invoice</span>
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
