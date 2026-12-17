<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\CartQuoteService;
use App\Services\CouponService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CouponController extends Controller
{
    public function apply(Request $request, CouponService $coupons, CartQuoteService $quotes): JsonResponse
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'max:50'],
            'items' => ['nullable', 'array', 'min:1', 'max:50'],
            'items.*.id' => ['required_with:items', 'integer', 'exists:products,id'],
            'items.*.qty' => ['required_with:items', 'integer', 'min:1', 'max:99'],
            'items.*.unit' => ['nullable', 'string', 'max:80'],
            'subtotal' => ['required_without:items', 'nullable', 'integer', 'min:1'],
            'phone' => ['nullable', 'string', 'max:20'],
            'email' => ['nullable', 'string', 'email', 'max:255'],
        ]);

        // Always compute subtotal from DB products when cart items are provided.
        $subtotal = ! empty($validated['items'])
            ? $quotes->resolveItems($validated['items'], true)['subtotal']
            : (int) $validated['subtotal'];

        $userId = $request->user()?->id;
        if ($userId === null && filled($validated['email'] ?? null)) {
            $email = strtolower(trim((string) $validated['email']));
            $matchedId = User::query()->whereRaw('LOWER(email) = ?', [$email])->value('id');
            $userId = $matchedId ? (int) $matchedId : null;
        }

        $result = $coupons->validateForOrder(
            $validated['code'],
            $subtotal,
            $userId,
            $validated['phone'] ?? null,
        );

        $coupon = $result['coupon'];
        $discount = $result['discount'];

        return response()->json([
            'ok' => true,
            'message' => "Coupon {$coupon->code} applied! You save ₹{$discount}.",
            'coupon' => $quotes->serializeCoupon($coupon, $discount),
        ]);
    }
}
