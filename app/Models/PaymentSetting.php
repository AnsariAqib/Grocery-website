<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PaymentSetting extends Model
{
    public const PROVIDER_RAZORPAY = 'razorpay';

    public const MODE_TEST = 'test';
    public const MODE_LIVE = 'live';

    protected $fillable = [
        'provider',
        'key_id',
        'key_secret_encrypted',
        'key_secret_last4',
        'mode',
        'is_active',
        'updated_by',
    ];

    protected $hidden = [
        'key_secret_encrypted',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        // The column was named for encryption but stored the Razorpay secret
        // as plain text. The 2026_12_16_120000 migration encrypts old rows.
        'key_secret_encrypted' => 'encrypted',
    ];

    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function hasSecret(): bool
    {
        return filled($this->key_secret_encrypted);
    }

    public function maskedSecret(): string
    {
        if (! $this->hasSecret()) {
            return '';
        }

        $suffix = $this->key_secret_last4 ?: '••••';

        return 'rzp_••••' . $suffix;
    }
}
