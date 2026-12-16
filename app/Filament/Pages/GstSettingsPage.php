<?php

namespace App\Filament\Pages;

use App\Models\Setting;
use App\Models\ShippingSetting;
use App\Support\IndianStates;
use BackedEnum;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

/**
 * Dedicated admin page under "GST & Tax -> GST Settings" for configuring
 * Origin State, Seller GSTIN, Default GST Rate, Tax Mode (Inclusive/Exclusive),
 * and Intra-State (CGST + SGST) vs Inter-State (IGST) calculation rules.
 *
 * @property-read Schema $form
 */
class GstSettingsPage extends Page
{
    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-receipt-percent';

    protected static string|\UnitEnum|null $navigationGroup = 'GST & Tax';

    protected static ?string $navigationLabel = 'GST Settings';

    protected static ?int $navigationSort = 1;

    protected static ?string $title = 'GST Configuration (Intra-State & Inter-State)';

    protected static ?string $slug = 'gst-settings';

    protected string $view = 'filament.pages.gst-settings';

    /** @var array<string, mixed>|null */
    public ?array $data = [];

    public static function canAccess(): bool
    {
        return (bool) auth('admin')->user()?->is_admin;
    }

    public function mount(): void
    {
        $shipping = ShippingSetting::query()
            ->where('provider', ShippingSetting::PROVIDER_DELHIVERY)
            ->first();

        $settings = Setting::map();

        $configuredSellerState = trim((string) ($settings['seller_state'] ?? ''));
        $sellerState = $configuredSellerState !== ''
            ? $configuredSellerState
            : trim((string) ($shipping?->pickup_state ?? ''));

        $sellerGstIn = trim((string) ($shipping?->seller_gst_tin ?: ($settings['business_gst'] ?? '')));

        $configuredDefaultRate = (float) ($settings['gst_default_rate'] ?? 5);
        $igstRate = trim((string) ($settings['gst_igst_rate'] ?? ''));
        $cgstRate = trim((string) ($settings['gst_cgst_rate'] ?? ''));
        $sgstRate = trim((string) ($settings['gst_sgst_rate'] ?? ''));

        $this->form->fill([
            'gst_price_inclusive' => filter_var($settings['gst_price_inclusive'] ?? '1', FILTER_VALIDATE_BOOLEAN) ? '1' : '0',
            'seller_state' => $sellerState,
            'seller_gst_tin' => $sellerGstIn,
            'gst_igst_rate' => $igstRate !== '' ? $igstRate : (string) $configuredDefaultRate,
            'gst_cgst_rate' => $cgstRate !== '' ? $cgstRate : (string) round($configuredDefaultRate / 2, 2),
            'gst_sgst_rate' => $sgstRate !== '' ? $sgstRate : (string) round($configuredDefaultRate / 2, 2),
            'gst_enabled' => filter_var($settings['gst_enabled'] ?? '1', FILTER_VALIDATE_BOOLEAN),
            'gst_intra_enabled' => filter_var($settings['gst_intra_enabled'] ?? '1', FILTER_VALIDATE_BOOLEAN),
            'gst_inter_enabled' => filter_var($settings['gst_inter_enabled'] ?? '1', FILTER_VALIDATE_BOOLEAN),
        ]);
    }

    public function form(Schema $schema): Schema
    {
        $stateOptions = IndianStates::options();
        $currentSeller = trim((string) ($this->data['seller_state'] ?? ''));
        if ($currentSeller !== '' && ! isset($stateOptions[$currentSeller])) {
            $stateOptions = [$currentSeller => $currentSeller] + $stateOptions;
        }

        return $schema
            ->components([
                Section::make('GST Settings (Intra-State & Inter-State)')
                    ->description('Configure GST calculation mode, Seller Home State, and Inter-State (IGST) vs Intra-State (CGST + SGST) rates.')
                    ->columnSpanFull()
                    ->schema([
                        Select::make('gst_price_inclusive')
                            ->label('GST Calculation Mode')
                            ->options([
                                '1' => 'Include GST (Prices include all taxes, e.g. Product price before/after stays ₹100)',
                                '0' => 'Exclude GST (GST is added on top at checkout, e.g. ₹100 + tax)',
                            ])
                            ->native(false)
                            ->required()
                            ->live()
                            ->columnSpanFull(),

                        Select::make('seller_state')
                            ->label('SELLER HOME STATE')
                            ->options($stateOptions)
                            ->searchable()
                            ->native(false)
                            ->required()
                            ->live()
                            ->helperText('Same state as Seller Home State uses Intra-State (CGST + SGST); other states use Inter-State (IGST).'),

                        TextInput::make('seller_gst_tin')
                            ->label('SELLER GSTIN (OPTIONAL)')
                            ->maxLength(30)
                            ->placeholder('e.g. 24ABCDE1234F1Z5')
                            ->helperText('Printed on customer GST Tax Invoices and shipping labels.'),

                        TextInput::make('gst_igst_rate')
                            ->label('IGST RATE (%) - INTER-STATE')
                            ->numeric()
                            ->minValue(0)
                            ->maxValue(28)
                            ->step(0.01)
                            ->required()
                            ->live(),

                        TextInput::make('gst_cgst_rate')
                            ->label('CGST RATE (%) - INTRA-STATE')
                            ->numeric()
                            ->minValue(0)
                            ->maxValue(28)
                            ->step(0.01)
                            ->required()
                            ->live(),

                        TextInput::make('gst_sgst_rate')
                            ->label('SGST RATE (%) - INTRA-STATE')
                            ->numeric()
                            ->minValue(0)
                            ->maxValue(28)
                            ->step(0.01)
                            ->required()
                            ->live(),

                        Toggle::make('gst_enabled')
                            ->label('Enable GST Calculation')
                            ->helperText('Master switch for GST across checkout & invoices.')
                            ->inline(false)
                            ->live(),

                        Toggle::make('gst_intra_enabled')
                            ->label('Enable Intra-State GST (CGST + SGST)')
                            ->inline(false)
                            ->live(),

                        Toggle::make('gst_inter_enabled')
                            ->label('Enable Inter-State GST (IGST)')
                            ->inline(false)
                            ->live(),
                    ])
                    ->columns(2),
            ])
            ->statePath('data');
    }

    public function save(): void
    {
        $state = $this->form->getState();

        // Required in the form. There is deliberately no fallback: this state is
        // printed on GST invoices, and the old default (Gujarat) belonged to
        // the project this site was copied from.
        $sellerState = trim((string) ($state['seller_state'] ?? ''));
        $sellerGstIn = strtoupper(trim((string) ($state['seller_gst_tin'] ?? '')));

        $igstRate = max(0.0, min(28.0, (float) ($state['gst_igst_rate'] ?? 5)));
        $cgstRate = max(0.0, min(28.0, (float) ($state['gst_cgst_rate'] ?? 2.5)));
        $sgstRate = max(0.0, min(28.0, (float) ($state['gst_sgst_rate'] ?? 2.5)));
        $defaultCombined = max($igstRate, min(28.0, $cgstRate + $sgstRate));

        $fmt = static fn (float $n): string => rtrim(rtrim(number_format($n, 2, '.', ''), '0'), '.') ?: '0';

        $taxEntries = [
            'seller_state' => ['tax', 'text', 'Seller Home State', $sellerState],
            'gst_enabled' => ['tax', 'boolean', 'Enable GST Calculation', ($state['gst_enabled'] ?? true) ? '1' : '0'],
            'gst_intra_enabled' => ['tax', 'boolean', 'Enable Intra-State GST (CGST + SGST)', ($state['gst_intra_enabled'] ?? true) ? '1' : '0'],
            'gst_inter_enabled' => ['tax', 'boolean', 'Enable Inter-State GST (IGST)', ($state['gst_inter_enabled'] ?? true) ? '1' : '0'],
            'gst_igst_rate' => ['tax', 'text', 'IGST Rate (%) - Inter-State', $fmt($igstRate)],
            'gst_cgst_rate' => ['tax', 'text', 'CGST Rate (%) - Intra-State', $fmt($cgstRate)],
            'gst_sgst_rate' => ['tax', 'text', 'SGST Rate (%) - Intra-State', $fmt($sgstRate)],
            'gst_default_rate' => ['tax', 'text', 'Default GST Rate (%)', $fmt($defaultCombined)],
            'gst_price_inclusive' => ['tax', 'boolean', 'Prices Include GST', (($state['gst_price_inclusive'] ?? '1') === '1') ? '1' : '0'],
        ];

        foreach ($taxEntries as $key => [$group, $type, $label, $value]) {
            Setting::updateOrCreate(
                ['key' => $key],
                [
                    'group' => $group,
                    'type' => $type,
                    'label' => $label,
                    'value' => $value,
                ]
            );
        }

        if ($sellerGstIn !== '' || Setting::where('key', 'business_gst')->exists()) {
            Setting::updateOrCreate(
                ['key' => 'business_gst'],
                [
                    'group' => 'business',
                    'type' => 'text',
                    'label' => 'Business GSTIN',
                    'value' => $sellerGstIn,
                ]
            );
        }

        Setting::forgetCache();

        $existing = ShippingSetting::query()
            ->where('provider', ShippingSetting::PROVIDER_DELHIVERY)
            ->first();

        ShippingSetting::updateOrCreate(
            ['provider' => ShippingSetting::PROVIDER_DELHIVERY],
            [
                'mode' => $existing?->mode ?? ShippingSetting::MODE_STAGING,
                'pickup_state' => $existing?->pickup_state ?: $sellerState,
                'seller_gst_tin' => $sellerGstIn !== '' ? $sellerGstIn : null,
                'updated_by' => auth('admin')->id(),
            ]
        );

        Notification::make()
            ->success()
            ->title('GST Settings Saved')
            ->body('Intra-State (CGST+SGST) & Inter-State (IGST) rules updated across Checkout and PDF Invoices.')
            ->send();
    }
}
