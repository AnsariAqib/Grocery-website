<?php

use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * payment_settings.key_secret_encrypted held the Razorpay key secret as plain
 * text: the model had no `encrypted` cast. The cast is on now, so every
 * existing value has to be encrypted once or Razorpay calls would fail to
 * decrypt it. Values that already decrypt are left alone, so running this
 * twice is harmless.
 *
 * Encryption uses APP_KEY. If APP_KEY is ever changed, the secret has to be
 * entered again under Payment Gateway settings.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('payment_settings')) {
            return;
        }

        DB::table('payment_settings')
            ->whereNotNull('key_secret_encrypted')
            ->where('key_secret_encrypted', '!=', '')
            ->orderBy('id')
            ->get(['id', 'key_secret_encrypted'])
            ->each(function (object $row) {
                try {
                    Crypt::decryptString($row->key_secret_encrypted);

                    return; // already encrypted
                } catch (DecryptException) {
                    // plain text: encrypt below
                }

                DB::table('payment_settings')
                    ->where('id', $row->id)
                    ->update(['key_secret_encrypted' => Crypt::encryptString($row->key_secret_encrypted)]);
            });
    }

    public function down(): void
    {
        // Not reversed: writing the secret back as plain text is the bug.
    }
};
