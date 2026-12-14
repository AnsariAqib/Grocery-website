<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ShippingSetting extends Model
{
    public const PROVIDER_DELHIVERY = 'delhivery';

    public const MODE_STAGING = 'staging';
    public const MODE_PRODUCTION = 'production';

    protected $fillable = [
        'provider',
        'api_token_encrypted',
        'api_token_last4',
        'mode',
        'pickup_location_name',
        'pickup_address',
        'pickup_city',
        'pickup_state',
        'pickup_pin',
        'pickup_phone',
        'seller_name',
        'seller_gst_tin',
        'default_weight_grams',
        'shipping_fee',
        'free_shipping_threshold',
        'delivery_charges_enabled',
        'intra_shipping_fee',
        'intra_free_shipping_threshold',
        'inter_shipping_fee',
        'inter_free_shipping_threshold',
        'webhook_token',
        'is_active',
        'updated_by',
    ];

    protected $hidden = [
        'api_token_encrypted',
    ];

    protected $casts = [
        'api_token_encrypted' => 'encrypted',
        'default_weight_grams' => 'integer',
        'shipping_fee' => 'integer',
        'free_shipping_threshold' => 'integer',
        'delivery_charges_enabled' => 'boolean',
        'intra_shipping_fee' => 'integer',
        'intra_free_shipping_threshold' => 'integer',
        'inter_shipping_fee' => 'integer',
        'inter_free_shipping_threshold' => 'integer',
        'is_active' => 'boolean',
    ];

    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function hasToken(): bool
    {
        return filled($this->api_token_encrypted);
    }

    public function maskedToken(): string
    {
        if (! $this->hasToken()) {
            return '';
        }

        $suffix = $this->api_token_last4 ?: '••••';

        return 'dlv_••••'.$suffix;
    }

    public function baseUrl(): string
    {
        return $this->mode === self::MODE_PRODUCTION
            ? 'https://track.delhivery.com'
            : 'https://staging-express.delhivery.com';
    }

    public function webhookUrl(): ?string
    {
        if (blank($this->webhook_token)) {
            return null;
        }

        return url('/webhooks/delhivery/'.$this->webhook_token);
    }
}

