<?php

namespace App\Filament\Pages;

use App\Models\ShippingSetting;
use App\Models\ShippingSettingAuditLog;
use App\Services\DelhiveryService;
use BackedEnum;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Dedicated admin page under "System -> Delhivery Shipping" for managing
 * Delhivery B2C API credentials, pickup warehouse, mode, and webhook URL.
 *
 * @property-read Schema $form
 */
class DelhiverySettingsPage extends Page
{
    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-truck';

    protected static string|\UnitEnum|null $navigationGroup = 'System';

    protected static ?string $navigationLabel = 'Delhivery Shipping';

    protected static ?int $navigationSort = 6;

    protected static ?string $title = 'Delhivery Shipping Settings';

    protected static ?string $slug = 'delhivery-shipping';

    protected string $view = 'filament.pages.delhivery-settings';

    /** @var array<string, mixed>|null */
    public ?array $data = [];

    public static function canAccess(): bool
    {
        return (bool) auth('admin')->user()?->is_admin;
    }

    public function mount(): void
    {
        $setting = ShippingSetting::query()
            ->where('provider', ShippingSetting::PROVIDER_DELHIVERY)
            ->first();

        $webhookToken = (string) ($setting?->webhook_token ?? '');
        if ($webhookToken === '') {
            $webhookToken = Str::random(40);
        }

        $this->form->fill([
            'api_token' => '', // Never expose saved token
            'mode' => (string) ($setting?->mode ?? ShippingSetting::MODE_STAGING),
            'is_active' => (bool) ($setting?->is_active ?? false),
            'pickup_location_name' => (string) ($setting?->pickup_location_name ?? ''),
            'pickup_phone' => (string) ($setting?->pickup_phone ?? ''),
            'pickup_address' => (string) ($setting?->pickup_address ?? ''),
            'pickup_city' => (string) ($setting?->pickup_city ?? 'Surat'),
            'pickup_state' => (string) ($setting?->pickup_state ?? 'Gujarat'),
            'pickup_pin' => (string) ($setting?->pickup_pin ?? ''),
            'seller_name' => (string) ($setting?->seller_name ?? 'VIZORA FOODS'),
            'seller_gst_tin' => (string) ($setting?->seller_gst_tin ?? ''),
            'default_weight_grams' => (int) ($setting?->default_weight_grams ?? 500),
            'shipping_fee' => (int) ($setting?->shipping_fee ?? 20),
            'free_shipping_threshold' => $setting?->free_shipping_threshold !== null ? (int) $setting->free_shipping_threshold : 499,
            'webhook_token' => $webhookToken,
        ]);
    }

    public function form(Schema $schema): Schema
    {
        $setting = ShippingSetting::query()
            ->where('provider', ShippingSetting::PROVIDER_DELHIVERY)
            ->first();

        $hasToken = $setting?->hasToken() ?? false;
        $masked = $setting?->maskedToken() ?? '';

        return $schema
            ->components([
                Section::make('Delhivery API Credentials')
                    ->description('Configure your Delhivery One / B2C API token and environment.')
                    ->columnSpanFull()
                    ->schema([
                        TextInput::make('api_token')
                            ->label('Delhivery API Token')
                            ->password()
                            ->revealable()
                            ->maxLength(255)
                            ->placeholder($hasToken ? 'Leave blank to keep existing token' : 'Paste API token from Delhivery One')
                            ->helperText($hasToken
                                ? "Current saved token: {$masked}. Leave blank to keep it unchanged."
                                : 'Stored encrypted in the database and never shown again after saving.'),

                        Select::make('mode')
                            ->label('Environment Mode')
                            ->options([
                                ShippingSetting::MODE_STAGING => 'Staging (staging-express.delhivery.com)',
                                ShippingSetting::MODE_PRODUCTION => 'Production (track.delhivery.com)',
                            ])
                            ->native(false)
                            ->required(),

                        Toggle::make('is_active')
                            ->label('Enable Automatic Delhivery Shipments')
                            ->helperText('Requires API Token, Pickup Warehouse Name, and Webhook Token.')
                            ->inline(false),

                        TextInput::make('default_weight_grams')
                            ->label('Default Package Weight (grams)')
                            ->numeric()
                            ->minValue(50)
                            ->maxValue(50000)
                            ->default(500)
                            ->required()
                            ->helperText('Used when item units do not specify weight.'),
                    ])
                    ->columns(2),

                Section::make('Delivery Charges & Free Shipping')
                    ->description('Default delivery charges (used as fallback). For separate Intra-State vs Inter-State delivery fees use System -> Delivery Charges; for GST rules use GST & Tax -> GST Settings.')
                    ->columnSpanFull()
                    ->schema([
                        TextInput::make('shipping_fee')
                            ->label('Standard Delivery Charge (₹)')
                            ->numeric()
                            ->minValue(0)
                            ->maxValue(5000)
                            ->default(20)
                            ->required()
                            ->helperText('Charged when the net order subtotal is below the free-delivery threshold.'),

                        TextInput::make('free_shipping_threshold')
                            ->label('Free Delivery Above (₹)')
                            ->numeric()
                            ->minValue(0)
                            ->maxValue(100000)
                            ->default(499)
                            ->helperText('Orders at or above this net subtotal get FREE delivery. Leave blank or 0 to always charge the delivery fee.'),
                    ])
                    ->columns(2),

                Section::make('Pickup Warehouse & Seller Details')
                    ->description('Pickup location name must match your registered warehouse name in Delhivery One (case-sensitive).')
                    ->columnSpanFull()
                    ->schema([
                        TextInput::make('pickup_location_name')
                            ->label('Registered Warehouse / Pickup Name')
                            ->maxLength(120)
                            ->placeholder('e.g. VIZORA_SURAT_WH'),

                        TextInput::make('pickup_phone')
                            ->label('Pickup Contact Phone')
                            ->maxLength(30)
                            ->placeholder('10-digit mobile number'),

                        Textarea::make('pickup_address')
                            ->label('Pickup Warehouse Address')
                            ->rows(2)
                            ->maxLength(500)
                            ->columnSpanFull(),

                        TextInput::make('pickup_city')
                            ->label('Pickup City')
                            ->maxLength(100),

                        TextInput::make('pickup_state')
                            ->label('Pickup State')
                            ->maxLength(100),

                        TextInput::make('pickup_pin')
                            ->label('Pickup Pincode')
                            ->maxLength(20)
                            ->placeholder('6-digit pincode'),

                        TextInput::make('seller_name')
                            ->label('Seller Name')
                            ->maxLength(120),

                        TextInput::make('seller_gst_tin')
                            ->label('Seller GSTIN (Optional)')
                            ->maxLength(30),
                    ])
                    ->columns(2),

                Section::make('Webhook Security')
                    ->description('Configure this secret token and copy the Webhook URL below into your Delhivery One webhook settings.')
                    ->columnSpanFull()
                    ->schema([
                        TextInput::make('webhook_token')
                            ->label('Webhook Secret Token')
                            ->required()
                            ->minLength(16)
                            ->maxLength(100)
                            ->live()
                            ->helperText('Requests to /webhooks/delhivery/{token} without a matching token receive 403.'),
                    ]),
            ])
            ->statePath('data');
    }

    public function getWebhookPreviewUrlProperty(): string
    {
        $token = trim((string) ($this->data['webhook_token'] ?? ''));

        return $token !== '' ? url('/webhooks/delhivery/'.$token) : '';
    }

    public function regenerateWebhookToken(): void
    {
        $newToken = Str::random(40);
        $existing = ShippingSetting::query()
            ->where('provider', ShippingSetting::PROVIDER_DELHIVERY)
            ->first();

        ShippingSetting::updateOrCreate(
            ['provider' => ShippingSetting::PROVIDER_DELHIVERY],
            [
                'webhook_token' => $newToken,
                'updated_by' => auth('admin')->id(),
            ]
        );

        ShippingSettingAuditLog::create([
            'user_id' => auth('admin')->id(),
            'provider' => ShippingSetting::PROVIDER_DELHIVERY,
            'action' => 'webhook_token_regenerated',
            'changes' => [
                'had_previous_token' => filled($existing?->webhook_token),
            ],
            'ip_address' => request()->ip(),
            'user_agent' => request()->userAgent(),
            'created_at' => now(),
        ]);

        $this->data['webhook_token'] = $newToken;

        Notification::make()
            ->success()
            ->title('Webhook Token Regenerated')
            ->body('New webhook URL is active immediately. Copy and update it in Delhivery One.')
            ->send();
    }

    public function save(): void
    {
        $state = $this->form->getState();

        $existing = ShippingSetting::query()
            ->where('provider', ShippingSetting::PROVIDER_DELHIVERY)
            ->first();

        $newToken = trim((string) ($state['api_token'] ?? ''));
        $hasEffectiveToken = $newToken !== '' || ($existing?->hasToken() ?? false);
        $isActive = (bool) ($state['is_active'] ?? false);
        $pickupName = trim((string) ($state['pickup_location_name'] ?? ''));
        $webhookToken = trim((string) ($state['webhook_token'] ?? ''));

        if ($isActive && (! $hasEffectiveToken || $pickupName === '' || $webhookToken === '')) {
            $msg = 'Cannot enable Delhivery without API Token, Registered Warehouse Name, and Webhook Token.';

            Notification::make()
                ->danger()
                ->title('Cannot Enable Delhivery')
                ->body($msg)
                ->send();

            throw ValidationException::withMessages([
                'data.is_active' => $msg,
            ]);
        }

        $oldValues = [
            'mode' => $existing?->mode,
            'is_active' => $existing ? (bool) $existing->is_active : null,
            'pickup_location_name' => $existing?->pickup_location_name,
            'pickup_pin' => $existing?->pickup_pin,
        ];

        $payload = [
            'mode' => (string) ($state['mode'] ?? ShippingSetting::MODE_STAGING),
            'is_active' => $isActive,
            'pickup_location_name' => $pickupName !== '' ? $pickupName : null,
            'pickup_phone' => trim((string) ($state['pickup_phone'] ?? '')) ?: null,
            'pickup_address' => trim((string) ($state['pickup_address'] ?? '')) ?: null,
            'pickup_city' => trim((string) ($state['pickup_city'] ?? '')) ?: null,
            'pickup_state' => trim((string) ($state['pickup_state'] ?? '')) ?: null,
            'pickup_pin' => trim((string) ($state['pickup_pin'] ?? '')) ?: null,
            'seller_name' => trim((string) ($state['seller_name'] ?? '')) ?: null,
            'seller_gst_tin' => trim((string) ($state['seller_gst_tin'] ?? '')) ?: null,
            'default_weight_grams' => max(50, (int) ($state['default_weight_grams'] ?? 500)),
            'shipping_fee' => max(0, (int) ($state['shipping_fee'] ?? 20)),
            'free_shipping_threshold' => filled($state['free_shipping_threshold'] ?? null) && (int) $state['free_shipping_threshold'] > 0
                ? (int) $state['free_shipping_threshold']
                : null,
            'webhook_token' => $webhookToken,
            'updated_by' => auth('admin')->id(),
        ];

        $tokenUpdated = false;
        if ($newToken !== '') {
            $payload['api_token_encrypted'] = $newToken;
            $payload['api_token_last4'] = substr($newToken, -4);
            $tokenUpdated = true;
        }

        $setting = ShippingSetting::updateOrCreate(
            ['provider' => ShippingSetting::PROVIDER_DELHIVERY],
            $payload
        );

        ShippingSettingAuditLog::create([
            'user_id' => auth('admin')->id(),
            'provider' => ShippingSetting::PROVIDER_DELHIVERY,
            'action' => 'updated',
            'changes' => [
                'old' => $oldValues,
                'new' => [
                    'mode' => $setting->mode,
                    'is_active' => (bool) $setting->is_active,
                    'pickup_location_name' => $setting->pickup_location_name,
                    'pickup_pin' => $setting->pickup_pin,
                ],
                'token_updated' => $tokenUpdated,
                'webhook_token_updated' => $existing?->webhook_token !== $setting->webhook_token,
            ],
            'ip_address' => request()->ip(),
            'user_agent' => request()->userAgent(),
            'created_at' => now(),
        ]);

        $this->data['api_token'] = '';

        Notification::make()
            ->success()
            ->title('Delhivery Settings Saved')
            ->body($tokenUpdated
                ? 'Delhivery configuration and API token saved successfully.'
                : 'Delhivery settings updated (existing API token preserved).')
            ->send();
    }

    public function testConnection(DelhiveryService $delhivery): void
    {
        $token = trim((string) ($this->data['api_token'] ?? ''));
        $mode = (string) ($this->data['mode'] ?? ShippingSetting::MODE_STAGING);
        $pin = trim((string) ($this->data['pickup_pin'] ?? ''));

        $result = $delhivery->testConnection(
            $token !== '' ? $token : null,
            $mode,
            $pin !== '' ? $pin : null
        );

        if ($result['ok']) {
            Notification::make()
                ->success()
                ->title('Delhivery Connection Successful')
                ->body($result['message'])
                ->send();
        } else {
            Notification::make()
                ->danger()
                ->title('Connection Failed')
                ->body($result['message'])
                ->send();
        }
    }
}

