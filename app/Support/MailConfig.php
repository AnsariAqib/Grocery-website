<?php

namespace App\Support;

use App\Models\Setting;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;

class MailConfig
{
    public const KEYS = [
        'smtp_mailer',
        'smtp_host',
        'smtp_port',
        'smtp_encryption',
        'smtp_username',
        'smtp_password',
        'smtp_from_address',
        'smtp_from_name',
    ];

    /**
     * Apply dynamic SMTP settings stored in `settings` over `.env` defaults.
     *
     * @param  array<string, mixed>|null  $override  Optional unsaved values (e.g. from test email action).
     */
    public static function apply(?array $override = null): void
    {
        try {
            if ($override === null && ! Schema::hasTable('settings')) {
                return;
            }

            $map = $override ?? Setting::map();
        } catch (\Throwable) {
            return;
        }

        $mailer = trim((string) ($map['smtp_mailer'] ?? ''));
        $host = trim((string) ($map['smtp_host'] ?? ''));
        $port = trim((string) ($map['smtp_port'] ?? ''));
        $encryption = trim((string) ($map['smtp_encryption'] ?? ''));
        $username = trim((string) ($map['smtp_username'] ?? ''));
        $fromAddress = trim((string) ($map['smtp_from_address'] ?? ''));
        $fromName = trim((string) ($map['smtp_from_name'] ?? ''));
        $password = self::resolvePassword($map['smtp_password'] ?? null);

        if ($mailer !== '' && in_array($mailer, ['smtp', 'log'], true)) {
            config(['mail.default' => $mailer]);
        }

        if ($host !== '') {
            config(['mail.mailers.smtp.host' => $host]);
        }

        if ($port !== '' && is_numeric($port)) {
            config(['mail.mailers.smtp.port' => (int) $port]);
        }

        if ($encryption !== '') {
            config([
                'mail.mailers.smtp.scheme' => match (strtolower($encryption)) {
                    'ssl' => 'smtps',
                    'tls' => 'smtp',
                    default => null,
                },
            ]);
        }

        if ($username !== '') {
            config(['mail.mailers.smtp.username' => $username]);
        }

        if ($password !== null && $password !== '') {
            config(['mail.mailers.smtp.password' => $password]);
        }

        if ($fromAddress !== '') {
            config(['mail.from.address' => $fromAddress]);
        }

        if ($fromName !== '') {
            config(['mail.from.name' => $fromName]);
        }

        try {
            Mail::purge('smtp');
        } catch (\Throwable) {
            // Mail manager may not be resolved yet during early boot.
        }
    }

    public static function encryptPassword(string $plain): string
    {
        return Crypt::encryptString($plain);
    }

    public static function hasSavedPassword(): bool
    {
        try {
            return filled(Setting::val('smtp_password'));
        } catch (\Throwable) {
            return false;
        }
    }

    /**
     * Determine whether outgoing mail is configured via SmtpSettingsPage or environment.
     */
    public static function isConfigured(): bool
    {
        self::apply();

        $mailer = (string) config('mail.default');
        $isFake = Mail::getFacadeRoot() instanceof \Illuminate\Support\Testing\Fakes\MailFake;

        if ($mailer === 'log') {
            return true;
        }

        if ($mailer === 'array') {
            return $isFake;
        }

        if ($mailer === 'smtp') {
            $host = trim((string) config('mail.mailers.smtp.host', ''));
            $from = trim((string) config('mail.from.address', ''));

            if ($host === '' || $from === '') {
                return false;
            }

            // If SMTP settings were never saved in DB and .env still holds Laravel's bare 127.0.0.1 placeholder with no auth
            $dbHost = '';
            try {
                if (Schema::hasTable('settings')) {
                    $dbHost = trim((string) Setting::val('smtp_host'));
                }
            } catch (\Throwable) {
                $dbHost = '';
            }

            if (
                $dbHost === ''
                && in_array($host, ['127.0.0.1', 'localhost'], true)
                && blank(config('mail.mailers.smtp.username'))
                && ! $isFake
            ) {
                return false;
            }

            return true;
        }

        return false;
    }

    private static function resolvePassword(mixed $raw): ?string
    {
        if ($raw === null || trim((string) $raw) === '') {
            return null;
        }

        $str = (string) $raw;

        try {
            return Crypt::decryptString($str);
        } catch (\Throwable) {
            // Allow plain string when passed directly via unsaved $override (e.g. Test Email button).
            return $str;
        }
    }
}

