<?php

namespace App\Services;

use App\Models\Coupon;
use App\Models\CouponUsage;
use App\Models\Order;
use Illuminate\Validation\ValidationException;

class CouponService
{
    /**
     * Validate a coupon code and calculate its discount against the order subtotal.
     *
     * @return array{coupon: Coupon, discount: int}
     */
    public function validateForOrder(string $rawCode, int $subtotal, ?int $userId = null, ?string $phone = null, bool $lock = false): array
    {
        $code = strtoupper(trim($rawCode));
        if ($code === '') {
            throw ValidationException::withMessages([
                'coupon_code' => ['Please enter a coupon code.'],
            ]);
        }

        $query = Coupon::query()->where('code', $code);
        if ($lock) {
            $query->lockForUpdate();
        }
        $coupon = $query->first();

        if (! $coupon || ! $coupon->is_active) {
            throw ValidationException::withMessages([
                'coupon_code' => ['This coupon code is invalid or inactive.'],
            ]);
        }

        $now = now();
        if ($coupon->starts_at && $coupon->starts_at->isAfter($now)) {
            throw ValidationException::withMessages([
                'coupon_code' => ['This coupon is not active yet.'],
            ]);
        }

        if ($coupon->expires_at && $coupon->expires_at->isBefore($now)) {
            throw ValidationException::withMessages([
                'coupon_code' => ['This coupon has expired.'],
            ]);
        }

        if ($subtotal < (int) $coupon->min_order_amount) {
            throw ValidationException::withMessages([
                'coupon_code' => ["Minimum order subtotal of ₹{$coupon->min_order_amount} is required to use this coupon."],
            ]);
        }

        if ($coupon->usage_limit !== null && (int) $coupon->used_count >= (int) $coupon->usage_limit) {
            throw ValidationException::withMessages([
                'coupon_code' => ['This coupon has reached its maximum usage limit.'],
            ]);
        }

        if ($coupon->per_user_limit !== null && ($userId !== null || filled($phone))) {
            $usedByCustomer = CouponUsage::query()
                ->where('coupon_id', $coupon->id)
                ->where(function ($q) use ($userId, $phone): void {
                    if ($userId !== null) {
                        $q->where('user_id', $userId);
                    }
                    if (filled($phone)) {
                        $normalized = preg_replace('/\D+/', '', (string) $phone);
                        if ($userId !== null) {
                            $q->orWhere('phone', $normalized);
                        } else {
                            $q->where('phone', $normalized);
                        }
                    }
                })
                ->count();

            if ($usedByCustomer >= (int) $coupon->per_user_limit) {
                throw ValidationException::withMessages([
                    'coupon_code' => ['You have already used this coupon the maximum number of times.'],
                ]);
            }
        }

        $discount = $coupon->calculateDiscount($subtotal);
        if ($discount <= 0) {
            throw ValidationException::withMessages([
                'coupon_code' => ['This coupon does not provide a discount for your current cart.'],
            ]);
        }

        return [
            'coupon' => $coupon,
            'discount' => $discount,
        ];
    }

    public function redeem(Coupon $coupon, Order $order, int $discountAmount): void
    {
        CouponUsage::create([
            'coupon_id' => $coupon->id,
            'user_id' => $order->user_id,
            'order_id' => $order->id,
            'phone' => preg_replace('/\D+/', '', (string) $order->phone) ?: null,
            'discount_amount' => $discountAmount,
        ]);

        $coupon->increment('used_count');
    }

    public function releaseForOrder(Order $order): void
    {
        $usages = CouponUsage::query()->where('order_id', $order->id)->get();
        foreach ($usages as $usage) {
            Coupon::query()
                ->where('id', $usage->coupon_id)
                ->where('used_count', '>', 0)
                ->decrement('used_count');
            $usage->delete();
        }
    }
}
