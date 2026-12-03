<?php

namespace App\Filament\Pages;

use App\Models\SiteSetting;
use Filament\Actions\Action;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Grid;
use Filament\Forms\Components\Section;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Pages\Page;

class InvoiceGstSettings extends Page implements HasForms
{
    use InteractsWithForms;

    protected static ?string $navigationIcon = 'heroicon-o-document-text';

    protected static ?string $navigationGroup = 'Store Settings';

    protected static ?string $navigationLabel = 'Invoice & GST Settings';

    protected static ?string $title = 'Tax Invoice & GST Configuration';

    protected static ?int $navigationSort = 2;

    protected static string $view = 'filament.pages.invoice-gst-settings';

    protected static ?string $slug = 'invoice-gst-settings';

    // Form attributes
    public ?string $invoice_brand_name = null;
    public ?string $invoice_brand_tagline = null;
    public ?string $invoice_address = null;
    public ?string $invoice_email = null;
    public ?string $invoice_phone = null;
    public ?string $invoice_website = null;
    public ?string $invoice_gstin = null;
    public ?string $invoice_state = null;
    public ?string $invoice_hsn_code = null;
    public ?string $invoice_lut_arn = null;
    public ?string $invoice_tax_rate = null;
    public ?string $invoice_tax_label = null;
    public ?bool $invoice_show_tax = true;
    public $invoice_signature_image = null;
    public ?string $invoice_signatory_name = null;
    public ?string $invoice_footer_note = null;
    public ?string $invoice_authenticity_note = null;

    public function mount(): void
    {
        $this->form->fill([
            'invoice_brand_name'        => SiteSetting::get('invoice_brand_name', 'Aelina Jewel'),
            'invoice_brand_tagline'     => SiteSetting::get('invoice_brand_tagline', 'Luxury That Lasts Forever · Certified Fine Jewellery'),
            'invoice_address'           => SiteSetting::get('invoice_address', 'Flagship Atelier, Surat, Gujarat, India'),
            'invoice_email'             => SiteSetting::get('invoice_email', 'care@aelinajewel.com'),
            'invoice_phone'             => SiteSetting::get('invoice_phone', '+91 98201 45678'),
            'invoice_website'           => SiteSetting::get('invoice_website', 'www.aelinajewel.com'),
            'invoice_gstin'             => SiteSetting::get('invoice_gstin', ''),
            'invoice_state'             => SiteSetting::get('invoice_state', 'Gujarat'),
            'invoice_hsn_code'          => SiteSetting::get('invoice_hsn_code', '7113'),
            'invoice_lut_arn'           => SiteSetting::get('invoice_lut_arn', ''),
            'invoice_tax_rate'          => SiteSetting::get('invoice_tax_rate', '3'),
            'invoice_tax_label'         => SiteSetting::get('invoice_tax_label', 'GST (3% Jewellery)'),
            'invoice_show_tax'          => (bool) SiteSetting::get('invoice_show_tax', '1'),
            'invoice_signature_image'   => SiteSetting::get('invoice_signature_image', '') ?: null,
            'invoice_signatory_name'    => SiteSetting::get('invoice_signatory_name', ''),
            'invoice_footer_note'       => SiteSetting::get('invoice_footer_note', 'Thank you for choosing Aelina Jewel. Every diamond is certified and BIS hallmarked.'),
            'invoice_authenticity_note' => SiteSetting::get('invoice_authenticity_note', 'Accompanied by an official laboratory diamond certification & BIS Hallmarking guarantee.'),
        ]);
    }

    public function form(Form $form): Form
    {
        return $form
            ->schema([
                Section::make('Atelier Business Profile (Appears on Invoice Header)')
                    ->description('Configure the company name, address, and contact details shown on all customer tax invoices.')
                    ->schema([
                        Grid::make(2)
                            ->schema([
                                TextInput::make('invoice_brand_name')
                                    ->label('Brand / Company Name')
                                    ->required()
                                    ->placeholder('e.g. Aelina Jewel'),

                                TextInput::make('invoice_brand_tagline')
                                    ->label('Brand Subtitle / Tagline')
                                    ->placeholder('e.g. Luxury That Lasts Forever · Certified Fine Jewellery'),

                                TextInput::make('invoice_email')
                                    ->label('Official Billing Email')
                                    ->email()
                                    ->required()
                                    ->placeholder('e.g. care@aelinajewel.com'),

                                TextInput::make('invoice_phone')
                                    ->label('Official Contact / Support Phone')
                                    ->placeholder('e.g. +91 98201 45678'),

                                TextInput::make('invoice_website')
                                    ->label('Website URL')
                                    ->placeholder('e.g. www.aelinajewel.com')
                                    ->columnSpan(2),

                                Textarea::make('invoice_address')
                                    ->label('Atelier Registered Address')
                                    ->rows(2)
                                    ->required()
                                    ->placeholder('e.g. Flagship Atelier, Surat, Gujarat, India')
                                    ->columnSpan(2),
                            ]),
                    ]),

                Section::make('GST, Domestic Split & International Export Settings')
                    ->description('Domestic India deliveries automatically split 3% GST into CGST (1.5%) + SGST (1.5%) within your state, or IGST (3%) outside your state. International deliveries automatically generate 0% Zero-Rated Export Invoices.')
                    ->schema([
                        Grid::make(2)
                            ->schema([
                                TextInput::make('invoice_gstin')
                                    ->label('GSTIN Registration Number (Optional)')
                                    ->helperText('Leave empty if not GST-registered yet. When filled, appears on all invoices.')
                                    ->placeholder('e.g. 24AABCA1234F1ZQ'),

                                TextInput::make('invoice_state')
                                    ->label('Dispatch / Seller State (India)')
                                    ->helperText('Used to determine Intra-State (CGST + SGST) vs Inter-State (IGST) on Indian orders.')
                                    ->placeholder('e.g. Gujarat, Maharashtra, Delhi'),

                                TextInput::make('invoice_tax_rate')
                                    ->label('Domestic Jewellery GST Rate (%)')
                                    ->numeric()
                                    ->suffix('%')
                                    ->default('3')
                                    ->required()
                                    ->helperText('Applied inclusively on Indian orders (standard Indian gold/diamond GST is 3%). International orders are billed at 0% Zero-Rated Export.'),

                                TextInput::make('invoice_hsn_code')
                                    ->label('HSN Code (Jewellery)')
                                    ->default('7113')
                                    ->placeholder('7113')
                                    ->helperText('Standard HSN code for gold & diamond jewellery articles is 7113.'),

                                TextInput::make('invoice_lut_arn')
                                    ->label('Export LUT ARN Number (Optional)')
                                    ->placeholder('e.g. AD0704260123456')
                                    ->helperText('Optional Letter of Undertaking (LUT) ARN printed on Zero-Rated Export Invoices for international shipments.'),

                                TextInput::make('invoice_tax_label')
                                    ->label('Default Domestic Tax Label')
                                    ->default('GST (3% Jewellery)')
                                    ->placeholder('e.g. GST (3% Jewellery)'),

                                Toggle::make('invoice_show_tax')
                                    ->label('Enable Tax Calculation & Display on Invoices')
                                    ->default(true)
                                    ->helperText('Toggle whether tax breakdown rows appear on domestic invoices.')
                                    ->columnSpan(2),
                            ]),
                    ]),

                Section::make('Authorised Signatory, Signature Image & Footer')
                    ->description('Upload an optional Authorised Signatory signature scan (transparent PNG recommended) to print automatically on all customer and admin invoices.')
                    ->schema([
                        Grid::make(2)
                            ->schema([
                                FileUpload::make('invoice_signature_image')
                                    ->label('Authorised Signatory Signature Image (Optional)')
                                    ->image()
                                    ->acceptedFileTypes(['image/png', 'image/jpeg', 'image/webp', 'image/jpg'])
                                    ->maxSize(2048)
                                    ->disk('public')
                                    ->directory('invoice-signatures')
                                    ->helperText('Recommended: transparent PNG (~300x100 px). Displayed above "For Aelina Jewel". Leave empty for electronic-only text.')
                                    ->columnSpan(2),

                                TextInput::make('invoice_signatory_name')
                                    ->label('Signatory Designation / Name (Optional)')
                                    ->placeholder('e.g. Proprietor / Authorised Signatory')
                                    ->helperText('Printed below the signature/company name (defaults to Authorised Signatory).')
                                    ->columnSpan(2),
                            ]),

                        Textarea::make('invoice_authenticity_note')
                            ->label('Authenticity Box Note')
                            ->rows(2)
                            ->default('Accompanied by an official laboratory diamond certification & BIS Hallmarking guarantee.'),

                        Textarea::make('invoice_footer_note')
                            ->label('Footer Disclaimer Note')
                            ->rows(2)
                            ->default('Thank you for choosing Aelina Jewel. Every diamond is certified and BIS hallmarked.'),
                    ]),
            ]);
    }

    protected function getFormActions(): array
    {
        return [
            Action::make('save')
                ->label('Save Invoice Settings')
                ->submit('save')
                ->icon('heroicon-m-check'),
        ];
    }

    public function save(): void
    {
        $data = $this->form->getState();

        SiteSetting::set('invoice_brand_name', $data['invoice_brand_name'], 'invoice', 'Brand Name');
        SiteSetting::set('invoice_brand_tagline', $data['invoice_brand_tagline'], 'invoice', 'Brand Tagline');
        SiteSetting::set('invoice_address', $data['invoice_address'], 'invoice', 'Atelier Address');
        SiteSetting::set('invoice_email', $data['invoice_email'], 'invoice', 'Billing Email');
        SiteSetting::set('invoice_phone', $data['invoice_phone'], 'invoice', 'Contact Phone');
        SiteSetting::set('invoice_website', $data['invoice_website'], 'invoice', 'Website URL');
        SiteSetting::set('invoice_gstin', trim($data['invoice_gstin'] ?? ''), 'invoice', 'GSTIN Number');
        SiteSetting::set('invoice_state', trim($data['invoice_state'] ?? ''), 'invoice', 'Dispatch State (Origin)');
        SiteSetting::set('invoice_hsn_code', trim($data['invoice_hsn_code'] ?? '7113'), 'invoice', 'Fine Jewellery HSN Code');
        SiteSetting::set('invoice_lut_arn', trim($data['invoice_lut_arn'] ?? ''), 'invoice', 'Export LUT ARN (Optional)');
        SiteSetting::set('invoice_tax_rate', $data['invoice_tax_rate'] ?? '3', 'invoice', 'GST Tax Rate %');
        SiteSetting::set('invoice_tax_label', $data['invoice_tax_label'] ?? 'GST (3% Jewellery)', 'invoice', 'Tax Display Label');
        SiteSetting::set('invoice_show_tax', $data['invoice_show_tax'] ? '1' : '0', 'invoice', 'Enable Tax');

        $signatureImage = $data['invoice_signature_image'] ?? '';
        if (is_array($signatureImage)) {
            $signatureImage = reset($signatureImage) ?: '';
        }
        SiteSetting::set('invoice_signature_image', trim((string) $signatureImage), 'invoice', 'Authorised Signature Image');
        SiteSetting::set('invoice_signatory_name', trim((string) ($data['invoice_signatory_name'] ?? '')), 'invoice', 'Signatory Designation');

        SiteSetting::set('invoice_footer_note', $data['invoice_footer_note'], 'invoice', 'Footer Note');
        SiteSetting::set('invoice_authenticity_note', $data['invoice_authenticity_note'], 'invoice', 'Authenticity Note');

        Notification::make()
            ->title('Invoice & GST Settings Saved Successfully')
            ->success()
            ->send();
    }
}
