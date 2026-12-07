<?php

namespace App\Filament\Pages;

use App\Models\PaymentSetting;
use App\Models\PaymentSettingAuditLog;
use App\Services\PaymentEncryptionService;
use App\Services\RazorpayService;
use BackedEnum;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;

/**
 * Dedicated admin page under "System -> Payment Gateway" for managing
 * Razorpay API credentials, mode (Test/Live), and active status.
 *
 * @property-read Schema $form
 */
class PaymentGatewaySettingsPage extends Page
{
    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-credit-card';

    protected static string|\UnitEnum|null $navigationGroup = 'System';

    protected static ?string $navigationLabel = 'Payment Gateway';

    protected static ?int $navigationSort = 3;

    protected static ?string $title = 'Payment Gateway Settings (Razorpay)';

    protected static ?string $slug = 'payment-gateway';

    protected string $view = 'filament.pages.payment-gateway-settings';

    /** @var array<string, mixed>|null */
    public ?array $data = [];

    public static function canAccess(): bool
    {
        return (bool) auth('admin')->user()?->is_admin;
    }

    public function mount(): void
    {
        $setting = PaymentSetting::query()
            ->where('provider', PaymentSetting::PROVIDER_RAZORPAY)
            ->first();

        $this->form->fill([
            'key_id' => (string) ($setting?->key_id ?? ''),
            'key_secret' => '', // Always mount empty; never expose saved secret
            'mode' => (string) ($setting?->mode ?? PaymentSetting::MODE_TEST),
            'is_active' => (bool) ($setting?->is_active ?? false),
        ]);
    }

    public function form(Schema $schema): Schema
    {
        $setting = PaymentSetting::query()
            ->where('provider', PaymentSetting::PROVIDER_RAZORPAY)
            ->first();

        $hasSecret = $setting?->hasSecret() ?? false;
        $masked = $setting?->maskedSecret() ?? '';

        return $schema
            ->components([
                Section::make('Razorpay Configuration')
                    ->description('Manage Razorpay API keys and gateway mode. Key Secret is AES-256 encrypted before storing in the database.')
                    ->columnSpanFull()
                    ->schema([
                        TextInput::make('key_id')
                            ->label('Razorpay Key ID')
                            ->maxLength(100)
                            ->placeholder('rzp_test_xxxxxxxxxxxxxx')
                            ->required(),

                        TextInput::make('key_secret')
                            ->label('Razorpay Key Secret')
                            ->password()
                            ->revealable()
                            ->maxLength(255)
                            ->placeholder($hasSecret ? 'Leave blank to keep existing secret' : 'Enter Razorpay Key Secret')
                            ->helperText($hasSecret
                                ? "Current saved secret: {$masked}. Leave blank to keep it unchanged."
                                : 'Encrypted with AES-256-GCM before saving. Never shown again after saving.'),

                        Select::make('mode')
                            ->label('Gateway Mode')
                            ->options([
                                PaymentSetting::MODE_TEST => 'Test Mode (rzp_test_)',
                                PaymentSetting::MODE_LIVE => 'Live Mode (rzp_live_)',
                            ])
                            ->native(false)
                            ->required(),

                        Toggle::make('is_active')
                            ->label('Enable Razorpay on Checkout')
                            ->helperText('Can only be enabled when both Key ID and Key Secret are configured.')
                            ->inline(false),
                    ])
                    ->columns(2),
            ])
            ->statePath('data');
    }

    public function save(RazorpayService $razorpay, PaymentEncryptionService $encryption): void
    {
        $state = $this->form->getState();

        $keyId = trim((string) ($state['key_id'] ?? ''));
        $newSecret = trim((string) ($state['key_secret'] ?? ''));
        $mode = (string) ($state['mode'] ?? PaymentSetting::MODE_TEST);
        $isActive = (bool) ($state['is_active'] ?? false);

        // Rule 3: Validate key_id prefix matches mode before saving
        try {
            $razorpay->validateKeyModeMatch($keyId, $mode);
        } catch (InvalidArgumentException $e) {
            Notification::make()
                ->danger()
                ->title('Key ID & Mode Mismatch')
                ->body($e->getMessage())
                ->send();

            throw ValidationException::withMessages([
                'data.key_id' => $e->getMessage(),
            ]);
        }

        $existing = PaymentSetting::query()
            ->where('provider', PaymentSetting::PROVIDER_RAZORPAY)
            ->first();

        $hasEffectiveSecret = $newSecret !== '' || ($existing?->hasSecret() ?? false);

        // Rule 8: Allow is_active ON only when both key_id and secret exist
        if ($isActive && ($keyId === '' || ! $hasEffectiveSecret)) {
            $msg = 'Cannot enable Razorpay without both Key ID and Key Secret saved.';

            Notification::make()
                ->danger()
                ->title('Cannot Enable Gateway')
                ->body($msg)
                ->send();

            throw ValidationException::withMessages([
                'data.is_active' => $msg,
            ]);
        }

        $oldValues = [
            'key_id' => $existing?->key_id,
            'mode' => $existing?->mode,
            'is_active' => $existing ? (bool) $existing->is_active : null,
        ];

        $payload = [
            'key_id' => $keyId,
            'mode' => $mode,
            'is_active' => $isActive,
            'updated_by' => auth('admin')->id(),
        ];

        $secretUpdated = false;
        if ($newSecret !== '') {
            try {
                $payload['key_secret_encrypted'] = $encryption->encrypt($newSecret);
            } catch (\RuntimeException $e) {
                Notification::make()
                    ->danger()
                    ->title('Encryption Key Missing')
                    ->body($e->getMessage() . ' Please add PAYMENT_ENCRYPTION_KEY to your server .env file and run php artisan config:clear.')
                    ->send();

                return;
            }
            $payload['key_secret_last4'] = substr($newSecret, -4);
            $secretUpdated = true;
        }

        $setting = PaymentSetting::updateOrCreate(
            ['provider' => PaymentSetting::PROVIDER_RAZORPAY],
            $payload
        );

        // Rule 5: Audit log records only key_id, mode, is_active old/new and secret_updated flag
        PaymentSettingAuditLog::create([
            'user_id' => auth('admin')->id(),
            'provider' => PaymentSetting::PROVIDER_RAZORPAY,
            'action' => 'updated',
            'changes' => [
                'old' => $oldValues,
                'new' => [
                    'key_id' => $setting->key_id,
                    'mode' => $setting->mode,
                    'is_active' => (bool) $setting->is_active,
                ],
                'secret_updated' => $secretUpdated,
            ],
            'ip_address' => request()->ip(),
            'user_agent' => request()->userAgent(),
            'created_at' => now(),
        ]);

        // Re-fill form with empty key_secret and updated helper text
        $this->form->fill([
            'key_id' => $setting->key_id,
            'key_secret' => '',
            'mode' => $setting->mode,
            'is_active' => (bool) $setting->is_active,
        ]);

        Notification::make()
            ->success()
            ->title('Payment Gateway Settings Saved')
            ->body($secretUpdated
                ? 'Razorpay settings and encrypted Key Secret updated successfully.'
                : 'Razorpay settings updated (existing Key Secret preserved).')
            ->send();
    }

    public function testConnection(RazorpayService $razorpay): void
    {
        $keyId = trim((string) ($this->data['key_id'] ?? ''));
        $secret = trim((string) ($this->data['key_secret'] ?? ''));
        $mode = (string) ($this->data['mode'] ?? PaymentSetting::MODE_TEST);

        try {
            if ($keyId !== '') {
                $razorpay->validateKeyModeMatch($keyId, $mode);
            }
        } catch (InvalidArgumentException $e) {
            Notification::make()
                ->danger()
                ->title('Key ID & Mode Mismatch')
                ->body($e->getMessage())
                ->send();

            return;
        }

        $result = $razorpay->testConnection(
            $keyId !== '' ? $keyId : null,
            $secret !== '' ? $secret : null
        );

        if ($result['ok']) {
            Notification::make()
                ->success()
                ->title('Connection Successful')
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
