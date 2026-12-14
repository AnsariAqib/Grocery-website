<?php

namespace App\Filament\Pages;

use App\Models\Setting;
use App\Models\ShippingSetting;
use BackedEnum;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

/**
 * Dedicated admin page under "System -> Delivery Charges" for configuring
 * Intra-State vs Inter-State delivery fees and free-delivery thresholds.
 *
 * @property-read Schema $form
 */
class DeliveryChargesPage extends Page
{
    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-banknotes';

    protected static string|\UnitEnum|null $navigationGroup = 'System';

    protected static ?string $navigationLabel = 'Delivery Charges';

    protected static ?int $navigationSort = 7;

    protected static ?string $title = 'Delivery Charges & Free Delivery Rules';

    protected static ?string $slug = 'delivery-charges';

    protected string $view = 'filament.pages.delivery-charges';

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

        $baseFee = $shipping && $shipping->shipping_fee !== null ? (int) $shipping->shipping_fee : 20;
        $baseThreshold = $shipping && $shipping->free_shipping_threshold !== null ? (int) $shipping->free_shipping_threshold : 499;

        $this->form->fill([
            'delivery_charges_enabled' => $shipping ? (bool) ($shipping->delivery_charges_enabled ?? true) : true,
            'intra_shipping_fee' => $shipping && $shipping->intra_shipping_fee !== null
                ? (int) $shipping->intra_shipping_fee
                : $baseFee,
            'intra_free_shipping_threshold' => $shipping && $shipping->intra_free_shipping_threshold !== null
                ? (int) $shipping->intra_free_shipping_threshold
                : $baseThreshold,
            'inter_shipping_fee' => $shipping && $shipping->inter_shipping_fee !== null
                ? (int) $shipping->inter_shipping_fee
                : $baseFee,
            'inter_free_shipping_threshold' => $shipping && $shipping->inter_free_shipping_threshold !== null
                ? (int) $shipping->inter_free_shipping_threshold
                : $baseThreshold,
        ]);
    }

    public function getSellerStateProperty(): string
    {
        $shipping = ShippingSetting::query()
            ->where('provider', ShippingSetting::PROVIDER_DELHIVERY)
            ->first();

        $configuredSellerState = trim((string) (Setting::val('seller_state') ?? ''));

        return $configuredSellerState !== ''
            ? $configuredSellerState
            : trim((string) ($shipping?->pickup_state ?: 'Gujarat'));
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Intra-State vs Inter-State Delivery Pricing')
                    ->description('Origin State is configured under GST & Tax -> GST Settings. Customers in that state receive Intra-State rates; all other states receive Inter-State rates.')
                    ->columnSpanFull()
                    ->schema([
                        Toggle::make('delivery_charges_enabled')
                            ->label('Enable Delivery Charges')
                            ->helperText('Turn OFF to give free delivery across all states regardless of order amount.')
                            ->inline(false)
                            ->live()
                            ->columnSpanFull(),

                        TextInput::make('intra_shipping_fee')
                            ->label('Intra-State Delivery Fee (₹)')
                            ->numeric()
                            ->minValue(0)
                            ->maxValue(10000)
                            ->required()
                            ->live()
                            ->helperText('Charged when customer state matches Origin State and net subtotal is below the Intra-State threshold.'),

                        TextInput::make('intra_free_shipping_threshold')
                            ->label('Intra-State Free Delivery Above (₹)')
                            ->numeric()
                            ->minValue(0)
                            ->maxValue(200000)
                            ->required()
                            ->live()
                            ->helperText('Orders at or above this subtotal get FREE Intra-State delivery. Set 0 to always charge.'),

                        TextInput::make('inter_shipping_fee')
                            ->label('Inter-State Delivery Fee (₹)')
                            ->numeric()
                            ->minValue(0)
                            ->maxValue(10000)
                            ->required()
                            ->live()
                            ->helperText('Charged when customer state differs from Origin State and net subtotal is below the Inter-State threshold.'),

                        TextInput::make('inter_free_shipping_threshold')
                            ->label('Inter-State Free Delivery Above (₹)')
                            ->numeric()
                            ->minValue(0)
                            ->maxValue(200000)
                            ->required()
                            ->live()
                            ->helperText('Orders at or above this subtotal get FREE Inter-State delivery. Set 0 to always charge.'),
                    ])
                    ->columns(2),
            ])
            ->statePath('data');
    }

    public function save(): void
    {
        $state = $this->form->getState();

        $deliveryEnabled = (bool) ($state['delivery_charges_enabled'] ?? true);
        $intraFee = max(0, (int) ($state['intra_shipping_fee'] ?? 20));
        $intraThreshold = max(0, (int) ($state['intra_free_shipping_threshold'] ?? 499));
        $interFee = max(0, (int) ($state['inter_shipping_fee'] ?? 20));
        $interThreshold = max(0, (int) ($state['inter_free_shipping_threshold'] ?? 499));

        $existing = ShippingSetting::query()
            ->where('provider', ShippingSetting::PROVIDER_DELHIVERY)
            ->first();

        ShippingSetting::updateOrCreate(
            ['provider' => ShippingSetting::PROVIDER_DELHIVERY],
            [
                'mode' => $existing?->mode ?? ShippingSetting::MODE_STAGING,
                'shipping_fee' => $intraFee,
                'free_shipping_threshold' => $intraThreshold > 0 ? $intraThreshold : null,
                'delivery_charges_enabled' => $deliveryEnabled,
                'intra_shipping_fee' => $intraFee,
                'intra_free_shipping_threshold' => $intraThreshold,
                'inter_shipping_fee' => $interFee,
                'inter_free_shipping_threshold' => $interThreshold,
                'updated_by' => auth('admin')->id(),
            ]
        );

        Notification::make()
            ->success()
            ->title('Delivery Charges Saved')
            ->body('Updated Intra-State and Inter-State delivery rules are live across Cart & Checkout.')
            ->send();
    }
}
