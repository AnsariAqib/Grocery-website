<?php

namespace App\Services;

use RuntimeException;

class PaymentEncryptionService
{
    private const CIPHER = 'aes-256-gcm';
    private const IV_LENGTH = 12;
    private const TAG_LENGTH = 16;

    /**
     * Encrypt a plaintext secret using AES-256-GCM with PAYMENT_ENCRYPTION_KEY from .env.
     */
    public function encrypt(string $plaintext): string
    {
        $key = $this->resolveKey();
        $iv = random_bytes(self::IV_LENGTH);
        $tag = '';

        $ciphertext = openssl_encrypt(
            $plaintext,
            self::CIPHER,
            $key,
            OPENSSL_RAW_DATA,
            $iv,
            $tag,
            '',
            self::TAG_LENGTH
        );

        if ($ciphertext === false || strlen($tag) !== self::TAG_LENGTH) {
            throw new RuntimeException('Failed to encrypt payment secret.');
        }

        return base64_encode(json_encode([
            'v' => 1,
            'iv' => base64_encode($iv),
            'tag' => base64_encode($tag),
            'data' => base64_encode($ciphertext),
        ], JSON_THROW_ON_ERROR));
    }

    /**
     * Decrypt an AES-256-GCM encrypted payload.
     */
    public function decrypt(string $payload): string
    {
        $key = $this->resolveKey();
        $decoded = json_decode((string) base64_decode($payload, true), true);

        if (! is_array($decoded) || ! isset($decoded['iv'], $decoded['tag'], $decoded['data'])) {
            throw new RuntimeException('Invalid encrypted payment secret payload.');
        }

        $iv = base64_decode((string) $decoded['iv'], true);
        $tag = base64_decode((string) $decoded['tag'], true);
        $ciphertext = base64_decode((string) $decoded['data'], true);

        if ($iv === false || $tag === false || $ciphertext === false) {
            throw new RuntimeException('Corrupted payment secret payload.');
        }

        $plaintext = openssl_decrypt(
            $ciphertext,
            self::CIPHER,
            $key,
            OPENSSL_RAW_DATA,
            $iv,
            $tag
        );

        if ($plaintext === false) {
            throw new RuntimeException('Unable to decrypt payment secret. Check PAYMENT_ENCRYPTION_KEY.');
        }

        return $plaintext;
    }

    private function resolveKey(): string
    {
        $raw = (string) config('services.payment.encryption_key', '');
        if ($raw === '') {
            throw new RuntimeException('PAYMENT_ENCRYPTION_KEY is not configured in .env.');
        }

        if (str_starts_with($raw, 'base64:')) {
            $decoded = base64_decode(substr($raw, 7), true);
            if ($decoded !== false && strlen($decoded) === 32) {
                return $decoded;
            }
        }

        if (strlen($raw) === 32) {
            return $raw;
        }

        // Derive a consistent 32-byte key if a passphrase was provided
        return hash('sha256', $raw, true);
    }
}
