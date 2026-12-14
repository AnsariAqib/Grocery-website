<?php

namespace App\Http\Controllers;

use App\Services\CouponService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CouponController extends Controller
{
    public function apply(Request $request, CouponService $coupons): JsonResponse
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'max:50'],
            'subtotal' => ['required', 'integer', 'min:1'],
            'phone' => ['nullable', 'string', 'max:20'],
        ]);

        $result = $coupons->validateForOrder(
            $validated['code'],
            (int) $validated['subtotal'],
            $request->user()?->id,
            $validated['phone'] ?? null,
        );

        $coupon = $result['coupon'];
        $discount = $result['discount'];

        return response()->json([
            'ok' => true,
            'message' => "Coupon {$coupon->code} applied! You save ₹{$discount}.",
            'coupon' => [
                'code' => $coupon->code,
                'description' => $coupon->description,
                'type' => $coupon->type,
                'value' => (int) $coupon->value,
                'max_discount' => $coupon->max_discount ? (int) $coupon->max_discount : null,
                'min_order_amount' => (int) $coupon->min_order_amount,
                'discount' => $discount,
            ],
        ]);
    }
}
