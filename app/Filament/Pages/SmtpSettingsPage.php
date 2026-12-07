<?php

namespace App\Filament\Pages;

use App\Models\Setting;
use App\Support\MailConfig;
use BackedEnum;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\Mail;

/**
 * Dedicated admin page under "System -> SMTP Configuration" for managing
 * outgoing email / OTP delivery settings dynamically from the database.
 *
 * @property-read Schema $form
 */
class SmtpSettingsPage extends Page
{
    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-envelope';

    protected static string|\UnitEnum|null $navigationGroup = 'System';

    protected static ?string $navigationLabel = 'SMTP Configuration';

    protected static ?int $navigationSort = 2;

    protected static ?string $title = 'SMTP & Email Delivery Configuration';

    protected static ?string $slug = 'smtp-configuration';

    protected string $view = 'filament.pages.smtp-settings';

    /** @var array<string, mixed> */
    public ?array $data = [];

    public string $testEmail = '';

    public function mount(): void
    {
        $scheme = (string) config('mail.mailers.smtp.scheme', 'smtp');
        $defaultEncryption = match ($scheme) {
            'smtps' => 'ssl',
            'smtp' => 'tls',
            default => 'none',
        };

        $this->form->fill([
            'smtp_mailer' => (string) (Setting::val('smtp_mailer') ?? config('mail.default', 'smtp')),
            'smtp_host' => (string) (Setting::val('smtp_host') ?? config('mail.mailers.smtp.host', '')),
            'smtp_port' => (string) (Setting::val('smtp_port') ?? config('mail.mailers.smtp.port', '587')),
            'smtp_encryption' => (string) (Setting::val('smtp_encryption') ?? $defaultEncryption),
            'smtp_username' => (string) (Setting::val('smtp_username') ?? config('mail.mailers.smtp.username', '')),
            'smtp_password' => '',
            'smtp_from_address' => (string) (Setting::val('smtp_from_address') ?? config('mail.from.address', '')),
            'smtp_from_name' => (string) (Setting::val('smtp_from_name') ?? config('mail.from.name', 'VIZORA FOODS')),
        ]);

        $this->testEmail = (string) (auth('admin')->user()?->email ?? '');
    }

    public function form(Schema $schema): Schema
    {
        $hasPassword = MailConfig::hasSavedPassword() || filled(config('mail.mailers.smtp.password'));

        return $schema
            ->components([
                Section::make('SMTP Configuration')
                    ->description('Configure outgoing SMTP & email delivery settings for OTP verification and system emails. Stored securely in the database.')
                    ->columnSpanFull()
                    ->schema([
                        Select::make('smtp_mailer')
                            ->label('Mail Driver')
                            ->options([
                                'smtp' => 'SMTP (Live Email Delivery)',
                                'log' => 'Log Only (Local Testing)',
                            ])
                            ->native(false)
                            ->required(),

                        TextInput::make('smtp_host')
                            ->label('SMTP Host')
                            ->maxLength(255)
                            ->placeholder('mail.ottomern.com or smtp.gmail.com')
                            ->required(),

                        TextInput::make('smtp_port')
                            ->label('SMTP Port')
                            ->numeric()
                            ->minValue(1)
                            ->maxValue(65535)
                            ->placeholder('587')
                            ->required(),

                        Select::make('smtp_encryption')
                            ->label('Encryption')
                            ->options([
                                'tls' => 'TLS (Recommended - Port 587)',
                                'ssl' => 'SSL (Port 465)',
                                'none' => 'None',
                            ])
                            ->native(false)
                            ->required(),

                        TextInput::make('smtp_username')
                            ->label('SMTP Username')
                            ->maxLength(255)
                            ->placeholder('shahe@ottomern.com')
                            ->required(),

                        TextInput::make('smtp_password')
                            ->label('SMTP Password / App Password')
                            ->password()
                            ->revealable()
                            ->maxLength(255)
                            ->placeholder($hasPassword ? '•••••••• (Leave blank to keep current password)' : 'Enter SMTP password')
                            ->helperText('Encrypted before saving. Leave blank if you do not want to change the saved password.'),

                        TextInput::make('smtp_from_address')
                            ->label('From Email Address')
                            ->email()
                            ->maxLength(255)
                            ->placeholder('shahe@ottomern.com')
                            ->required(),

                        TextInput::make('smtp_from_name')
                            ->label('From Name')
                            ->maxLength(120)
                            ->placeholder('VIZORA FOODS')
                            ->required(),
                    ])
                    ->columns(2),
            ])
            ->statePath('data');
    }

    public function save(): void
    {
        $state = $this->form->getState();

        $fields = [
            'smtp_mailer' => ['label' => 'Mail Driver', 'type' => 'select', 'sort' => 1],
            'smtp_host' => ['label' => 'SMTP Host', 'type' => 'text', 'sort' => 2],
            'smtp_port' => ['label' => 'SMTP Port', 'type' => 'text', 'sort' => 3],
            'smtp_encryption' => ['label' => 'SMTP Encryption', 'type' => 'select', 'sort' => 4],
            'smtp_username' => ['label' => 'SMTP Username', 'type' => 'text', 'sort' => 5],
            'smtp_from_address' => ['label' => 'From Email Address', 'type' => 'email', 'sort' => 7],
            'smtp_from_name' => ['label' => 'From Name', 'type' => 'text', 'sort' => 8],
        ];

        foreach ($fields as $key => $meta) {
            Setting::updateOrCreate(
                ['key' => $key],
                [
                    'value' => trim((string) ($state[$key] ?? '')),
                    'group' => 'smtp',
                    'type' => $meta['type'],
                    'label' => $meta['label'],
                    'sort_order' => $meta['sort'],
                ],
            );
        }

        $plainPassword = trim((string) ($state['smtp_password'] ?? ''));
        if ($plainPassword !== '') {
            Setting::updateOrCreate(
                ['key' => 'smtp_password'],
                [
                    'value' => MailConfig::encryptPassword($plainPassword),
                    'group' => 'smtp',
                    'type' => 'password',
                    'label' => 'SMTP Password',
                    'sort_order' => 6,
                ],
            );
        }

        Setting::forgetCache();
        MailConfig::apply();

        $this->data['smtp_password'] = '';

        Notification::make()
            ->title('SMTP configuration saved!')
            ->success()
            ->send();
    }

    public function sendTestEmail(): void
    {
        $this->validate([
            'testEmail' => ['required', 'email', 'max:255'],
        ]);

        $state = $this->form->getState();
        $plainPassword = trim((string) ($state['smtp_password'] ?? ''));

        $override = [
            'smtp_mailer' => $state['smtp_mailer'] ?? 'smtp',
            'smtp_host' => $state['smtp_host'] ?? '',
            'smtp_port' => $state['smtp_port'] ?? '587',
            'smtp_encryption' => $state['smtp_encryption'] ?? 'tls',
            'smtp_username' => $state['smtp_username'] ?? '',
            'smtp_password' => $plainPassword !== '' ? $plainPassword : Setting::val('smtp_password'),
            'smtp_from_address' => $state['smtp_from_address'] ?? '',
            'smtp_from_name' => $state['smtp_from_name'] ?? 'VIZORA FOODS',
        ];

        MailConfig::apply($override);

        try {
            $to = trim($this->testEmail);
            Mail::raw('This is a test email from VIZORA FOODS Admin Panel confirming your SMTP configuration works.', function ($message) use ($to): void {
                $message->to($to)->subject('SMTP Test Email - VIZORA FOODS');
            });

            Notification::make()
                ->title("Test email sent to {$to}!")
                ->success()
                ->send();
        } catch (\Throwable $e) {
            Notification::make()
                ->title('Test email failed')
                ->body($e->getMessage())
                ->danger()
                ->send();
        }
    }
}

