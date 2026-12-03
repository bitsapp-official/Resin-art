<style>
    @page {
        size: a4 portrait;
        margin: 0;
    }

    * {
        margin: 0;
        padding: 0;
        box-sizing: border-box;
    }

    html, body {
        font-family: 'DejaVu Sans', 'Helvetica Neue', Arial, sans-serif;
        background: #FFFFFF;
        color: #1A1615;
        font-size: 8.2pt;
        line-height: 1.45;
        -webkit-print-color-adjust: exact;
    }

    body {
        margin: 20pt 26pt 16pt 26pt;
    }

    .page-container {
        width: 100%;
    }

    /* ─── TYPOGRAPHY TOKENS ─── */
    .text-muted  { color: #78716C; }
    .text-dark   { color: #1A1615; }
    .text-gold   { color: #8A6A3E; }
    .font-bold   { font-weight: bold; }
    .uppercase   { text-transform: uppercase; }
    .text-right  { text-align: right; }
    .text-center { text-align: center; }

    /* ─── HEADER SECTION ─── */
    .header-table {
        width: 100%;
        border-collapse: collapse;
        margin-bottom: 9pt;
    }
    .header-table > tbody > tr > td {
        vertical-align: top;
        padding: 0;
    }

    .brand-logo-wrap {
        margin-bottom: 6pt;
    }
    .brand-logo-img {
        width: 112pt;
        height: 60pt;
    }
    .brand-title {
        font-size: 16pt;
        font-weight: bold;
        color: #5A0506;
        letter-spacing: 2.2pt;
        text-transform: uppercase;
        line-height: 1.15;
    }
    .brand-tagline {
        font-size: 6.8pt;
        font-weight: bold;
        color: #9A7B4F;
        letter-spacing: 1.3pt;
        text-transform: uppercase;
        margin-top: 2pt;
        margin-bottom: 5pt;
    }
    .brand-meta {
        font-size: 7.4pt;
        color: #44403C;
        line-height: 1.5;
    }
    .brand-meta strong {
        color: #1A1615;
    }

    .invoice-title-bar {
        width: 192pt;
        margin-left: auto;
        border-bottom: 1.25pt solid #9A7B4F;
        padding-bottom: 4pt;
        margin-bottom: 6pt;
        text-align: right;
    }
    .invoice-title {
        font-size: 16.5pt;
        font-weight: bold;
        color: #1A1615;
        letter-spacing: 1.8pt;
        text-transform: uppercase;
        line-height: 1.1;
    }
    .invoice-subtitle {
        font-size: 6.5pt;
        color: #78716C;
        letter-spacing: 1.2pt;
        text-transform: uppercase;
        margin-top: 2pt;
    }

    .meta-grid {
        width: 100%;
        border-collapse: collapse;
    }
    .meta-grid td {
        padding: 1.8pt 0;
        font-size: 7.6pt;
        line-height: 1.35;
    }
    .meta-grid td.meta-lbl {
        color: #78716C;
        text-align: right;
        padding-right: 10pt;
    }
    .meta-grid td.meta-val {
        color: #1A1615;
        font-weight: bold;
        text-align: right;
        width: 108pt;
    }

    .badge-paid {
        color: #1A1615;
        font-size: 7.6pt;
        font-weight: bold;
        letter-spacing: 0.4pt;
        text-transform: uppercase;
    }

    /* ─── FORMAL PARTY DETAILS BOX ─── */
    .info-container {
        width: 100%;
        border: 0.75pt solid #D9D0C1;
        background: #FFFFFF;
        margin-bottom: 10pt;
        border-collapse: collapse;
    }
    .info-container th {
        width: 50%;
        background: #F6F1E7;
        border-bottom: 0.75pt solid #D9D0C1;
        padding: 5pt 11pt;
        text-align: left;
        font-size: 6.5pt;
        font-weight: bold;
        text-transform: uppercase;
        letter-spacing: 1.4pt;
        color: #7C613B;
    }
    .info-container th:first-child,
    .info-container td:first-child {
        border-right: 0.75pt solid #D9D0C1;
    }
    .info-container td {
        width: 50%;
        padding: 7.5pt 11pt;
        vertical-align: top;
    }

    .person-name {
        font-size: 9pt;
        font-weight: bold;
        color: #1A1615;
        margin-bottom: 2.5pt;
    }
    .address-text {
        font-size: 7.6pt;
        color: #44403C;
        line-height: 1.48;
    }

    /* ─── LINE ITEMS BILL TABLE ─── */
    .items-table {
        width: 100%;
        border-collapse: collapse;
        margin-bottom: 10pt;
        border: 0.75pt solid #D9D0C1;
    }
    .items-table thead th {
        background: #F6F1E7;
        color: #7C613B;
        font-size: 6.5pt;
        font-weight: bold;
        text-transform: uppercase;
        letter-spacing: 1.1pt;
        padding: 6pt 8pt;
        text-align: left;
        border-bottom: 0.75pt solid #D9D0C1;
        border-right: 0.5pt solid #E5DEC9;
    }
    .items-table thead th.text-center { text-align: center; }
    .items-table thead th.text-right  { text-align: right; }
    .items-table thead th:last-child {
        border-right: none;
    }
    .items-table tbody td {
        padding: 7pt 8pt;
        border-bottom: 0.75pt solid #EAE4D8;
        border-right: 0.5pt solid #EFECE6;
        font-size: 8pt;
        color: #1A1615;
        vertical-align: top;
    }
    .items-table tbody td:last-child {
        border-right: none;
    }
    .items-table tbody tr:last-child td {
        border-bottom: none;
    }

    .item-name {
        font-size: 8.8pt;
        font-weight: bold;
        color: #1A1615;
        margin-bottom: 3pt;
    }
    .item-specs-list {
        font-size: 7.2pt;
        color: #57534E;
        line-height: 1.55;
    }
    .item-specs-list span.spec-sep {
        color: #B89452;
        padding: 0 4pt;
    }
    .item-sku {
        font-size: 6.8pt;
        color: #78716C;
        margin-top: 3pt;
    }

    /* ─── BOTTOM SPLIT: CERTIFICATION + AMOUNT IN WORDS + TOTALS ─── */
    .bottom-table {
        width: 100%;
        border-collapse: separate;
        border-spacing: 0;
        margin-bottom: 8pt;
    }
    .bottom-table > tbody > tr > td {
        vertical-align: top;
    }

    .cert-card {
        border: 0.75pt solid #D9D0C1;
        background: #FAF8F5;
        padding: 9pt 11pt;
    }
    .cert-header {
        font-size: 6.6pt;
        font-weight: bold;
        color: #7C613B;
        letter-spacing: 1.3pt;
        text-transform: uppercase;
        border-bottom: 0.5pt solid #E2D9C8;
        padding-bottom: 4pt;
        margin-bottom: 5pt;
    }
    .cert-body {
        font-size: 7.2pt;
        color: #44403C;
        line-height: 1.55;
    }
    .cert-body strong {
        color: #1A1615;
    }
    .words-box {
        margin-top: 6pt;
        padding-top: 5pt;
        border-top: 0.5pt dashed #D5CBB8;
        font-size: 7.1pt;
        color: #44403C;
        line-height: 1.45;
    }
    .cert-icons-bar {
        margin-top: 6pt;
        padding-top: 5pt;
        border-top: 0.5pt solid #E2D9C8;
        font-size: 6.3pt;
        color: #7C613B;
        font-weight: bold;
        letter-spacing: 0.7pt;
        text-transform: uppercase;
        white-space: nowrap;
    }

    .totals-box {
        width: 100%;
        border: 0.75pt solid #D9D0C1;
        background: #FFFFFF;
        border-collapse: collapse;
    }
    .totals-box td {
        padding: 5.5pt 10pt;
        font-size: 8pt;
        border-bottom: 0.5pt solid #EFECE6;
    }
    .totals-box td.lbl {
        text-align: left;
        color: #57534E;
    }
    .totals-box td.val {
        text-align: right;
        font-weight: bold;
        color: #1A1615;
        white-space: nowrap;
    }
    .totals-box tr.grand-total td {
        background: #F6F1E7;
        border-top: 1.25pt solid #1A1615;
        border-bottom: none;
        padding: 7.5pt 10pt;
        font-size: 9.5pt;
        font-weight: bold;
        color: #1A1615;
    }
    .totals-box tr.grand-total td.lbl {
        text-transform: uppercase;
        letter-spacing: 0.5pt;
    }

    /* ─── SIGNATORY & FOOTER DECLARATION ─── */
    .signatory-row {
        width: 100%;
        border-collapse: collapse;
        margin-top: 4pt;
        margin-bottom: 6pt;
    }
    .signatory-box {
        text-align: right;
        font-size: 7pt;
        color: #57534E;
        line-height: 1.45;
    }
    .signature-wrap {
        margin-bottom: 2pt;
    }
    .signature-img {
        max-width: 105pt;
        max-height: 28pt;
        width: auto;
        height: auto;
    }
    .footer-declaration {
        border-top: 0.75pt solid #D9D0C1;
        padding-top: 7pt;
        font-size: 6.7pt;
        color: #78716C;
        text-align: center;
        line-height: 1.5;
    }
    .footer-declaration strong {
        color: #44403C;
    }
</style>
