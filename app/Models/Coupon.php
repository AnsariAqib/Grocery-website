<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Coupon extends Model
{
    public const TYPE_FIXED = 'fixed';
    public const TYPE_PERCENT = 'percent';

    protected $fillable = [
        'code',
        'description',
        'type',
        'value',
        'max_discount',
        'min_order_amount',
        'usage_limit',
        'per_user_limit',
        'used_count',
        'starts_at',
        'expires_at',
        'is_active',
    ];

    protected $casts = [
        'value' => 'integer',
        'max_discount' => 'integer',
        'min_order_amount' => 'integer',
        'usage_limit' => 'integer',
        'per_user_limit' => 'integer',
        'used_count' => 'integer',
        'starts_at' => 'datetime',
        'expires_at' => 'datetime',
        'is_active' => 'boolean',
    ];

    protected static function booted(): void
    {
        static::saving(function (self $coupon): void {
            $coupon->code = strtoupper(trim((string) $coupon->code));
        });
    }

    public function usages(): HasMany
    {
        return $this->hasMany(CouponUsage::class);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function calculateDiscount(int $subtotal): int
    {
        if ($subtotal <= 0 || $subtotal < (int) $this->min_order_amount) {
            return 0;
        }

        if ($this->type === self::TYPE_PERCENT) {
            $discount = (int) round(($subtotal * (int) $this->value) / 100);
            if ($this->max_discount !== null && (int) $this->max_discount > 0) {
                $discount = min($discount, (int) $this->max_discount);
            }
        } else {
            $discount = (int) $this->value;
        }

        return max(0, min($subtotal, $discount));
    }
}
