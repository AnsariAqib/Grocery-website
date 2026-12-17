<?php

namespace App\Http\Controllers;

use App\Models\Coupon;
use App\Models\Order;
use App\Models\OrderStatusLog;
use App\Models\User;
use App\Services\CartQuoteService;
use App\Services\CouponService;
use App\Services\DelhiveryService;
use App\Services\RazorpayService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\URL;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class OrderController extends Controller
{
    public function checkPincode(Request $request, DelhiveryService $delhivery): JsonResponse
    {
        $validated = $request->validate([
            'pincode' => ['required', 'string', 'regex:/^[0-9]{6}$/'],
        ]);

        $serviceability = $delhivery->checkPincodeServiceability($validated['pincode']);

        return response()->json([
            'ok' => true,
            'pincode' => $validated['pincode'],
            'serviceable' => (bool) ($serviceability['serviceable'] ?? true),
            'cod' => (bool) ($serviceability['cod'] ?? true),
            'prepaid' => (bool) ($serviceability['prepaid'] ?? true),
            'fail_open' => (bool) ($serviceability['fail_open'] ?? false),
            'reason' => $serviceability['reason'] ?? null,
        ]);
    }

    public function quote(Request $request, CartQuoteService $quotes): JsonResponse
    {
        $validated = $request->validate([
            'items' => ['nullable', 'array', 'max:50'],
            'items.*.id' => ['required', 'integer', 'min:1'],
            'items.*.qty' => ['required', 'integer', 'min:1', 'max:99'],
            'items.*.unit' => ['nullable', 'string', 'max:80'],
            'state' => ['nullable', 'string', 'max:100'],
            'coupon_code' => ['nullable', 'string', 'max:50'],
            'phone' => ['nullable', 'string', 'max:20'],
            'email' => ['nullable', 'string', 'email', 'max:255'],
        ]);

        $quote = $quotes->buildQuote(
            $validated['items'] ?? [],
            (string) ($validated['state'] ?? ''),
            $validated['coupon_code'] ?? null,
            $request->user()?->id,
            $validated['phone'] ?? null,
            $validated['email'] ?? null,
            lockCoupon: false,
            strictItems: false,
            strictCoupon: false,
        );

        return response()->json([
            'ok' => true,
            'items' => $quote['items'],
            'mrp_total' => $quote['mrp_total'],
            'subtotal' => $quote['subtotal'],
            'discount_total' => $quote['discount_total'],
            'net_subtotal' => $quote['net_subtotal'],
            'coupon' => $quote['coupon_payload'],
            'coupon_discount' => $quote['coupon_discount'],
            'coupon_error' => $quote['coupon_error'],
            'tax_summary' => $quote['tax_summary'],
            'unavailable_ids' => $quote['unavailable_ids'],
        ]);
    }

    public function store(
        Request $request,
        RazorpayService $razorpay,
        DelhiveryService $delhivery,
        CouponService $coupons,
        CartQuoteService $quotes
    ): JsonResponse {
        $user = $request->user();

        $validated = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:120'],
            'email' => [Rule::requiredIf(! $user), 'nullable', 'string', 'email', 'max:255'],
            // Same rule the checkout form enforces: an Indian mobile, optionally
            // with +91. Courier booking and order tracking both need all ten digits.
            'phone' => ['required', 'string', 'regex:/^(?:\+?91[\s\-]?)?[6-9]\d{9}$/'],
            'address' => ['required', 'string', 'min:5', 'max:500'],
            'landmark' => ['required', 'string', 'min:2', 'max:255'],
            'city' => ['required', 'string', 'min:2', 'max:100'],
            'state' => ['required', 'string', 'min:2', 'max:100'],
            'pincode' => ['required', 'string', 'regex:/^[0-9]{6}$/'],
            'payment' => ['required', 'string', 'in:cod,razorpay'],
            'coupon_code' => ['nullable', 'string', 'max:50'],
            'items' => ['required', 'array', 'min:1', 'max:50'],
            'items.*.id' => ['required', 'integer', 'exists:products,id'],
            'items.*.qty' => ['required', 'integer', 'min:1', 'max:99'],
            'items.*.unit' => ['nullable', 'string', 'max:80'],
        ]);

        // Pre-validate items against active DB catalogue before checking pincode/payment
        $quotes->resolveItems($validated['items'], true);

        // Pincode serviceability check (24h cached, fail-open if Delhivery API is down)
        $serviceability = $delhivery->checkPincodeServiceability($validated['pincode']);
        if (! ($serviceability['serviceable'] ?? true)) {
            throw ValidationException::withMessages([
                'pincode' => [$serviceability['reason'] ?? 'Delivery is currently unavailable for this pincode.'],
            ]);
        }

        if (
            $validated['payment'] === 'cod'
            && ! ($serviceability['fail_open'] ?? false)
            && ! ($serviceability['cod'] ?? true)
        ) {
            throw ValidationException::withMessages([
                'pincode' => ['Cash on Delivery is not available for this pincode. Please choose Online Payment.'],
            ]);
        }

        if (
            $validated['payment'] === 'razorpay'
            && ! ($serviceability['fail_open'] ?? false)
            && ! ($serviceability['prepaid'] ?? true)
        ) {
            throw ValidationException::withMessages([
                'pincode' => ['Online prepaid delivery is not available for this pincode.'],
            ]);
        }

        $customerEmail = strtolower(trim((string) ($validated['email'] ?? $user?->email ?? '')));
        $ownerUserId = $user?->id;

        if ($ownerUserId === null && $customerEmail !== '') {
            $matchedUserId = User::query()
                ->whereRaw('LOWER(email) = ?', [$customerEmail])
                ->value('id');
            $ownerUserId = $matchedUserId ? (int) $matchedUserId : null;
        }

        $rawCouponCode = trim((string) ($validated['coupon_code'] ?? ''));

        if ($validated['payment'] === 'razorpay') {
            if (! $razorpay->isEnabled()) {
                return response()->json([
                    'message' => 'Online payment is currently unavailable. Please choose Cash on Delivery.',
                ], 422);
            }

            try {
                [$order, $payment, $keyId] = DB::transaction(function () use (
                    $ownerUserId,
                    $customerEmail,
                    $validated,
                    $rawCouponCode,
                    $quotes,
                    $coupons,
                    $razorpay
                ): array {
                    $quote = $quotes->buildQuote(
                        $validated['items'],
                        $validated['state'],
                        $rawCouponCode !== '' ? $rawCouponCode : null,
                        $ownerUserId,
                        $validated['phone'],
                        $customerEmail,
                        lockCoupon: true,
                        strictItems: true,
                        strictCoupon: true,
                    );

                    $order = Order::create($this->buildOrderPayload(
                        $ownerUserId,
                        $customerEmail,
                        $validated,
                        $quote['items'],
                        $quote['mrp_total'],
                        $quote['subtotal'],
                        $quote['discount_total'],
                        $quote['coupon'],
                        $quote['coupon_discount'],
                        $quote['tax_and_shipping'],
                        'razorpay'
                    ));

                    if ($quote['coupon']) {
                        $coupons->redeem($quote['coupon'], $order, $quote['coupon_discount']);
                    }

                    $payment = $razorpay->createOrder($order);
                    [$keyId] = $razorpay->resolveActiveCredentials();

                    return [$order, $payment, $keyId];
                });
            } catch (ValidationException $e) {
                throw $e;
            } catch (\Throwable $e) {
                Log::error('Online payment initiation failed', [
                    'user_id' => $ownerUserId,
                    'customer_email' => $customerEmail,
                    'error' => $e->getMessage(),
                    'exception' => get_class($e),
                ]);

                return response()->json([
                    'message' => 'Unable to connect to the payment gateway right now. Please try again or choose Cash on Delivery.',
                ], 502);
            }

            return response()->json([
                'ok' => true,
                'payment_required' => true,
                'order_number' => $order->order_number,
                'invoice_url' => URL::temporarySignedRoute('orders.invoice.signed', now()->addDays(7), ['order' => $order->id]),
                'razorpay_order_id' => $payment->razorpay_order_id,
                'payment_token' => $razorpay->generatePaymentToken($order, $payment),
                'amount' => $payment->amount,
                'currency' => $payment->currency,
                'key_id' => $keyId,
            ], 201);
        }

        try {
            $order = DB::transaction(function () use (
                $ownerUserId,
                $customerEmail,
                $validated,
                $rawCouponCode,
                $quotes,
                $coupons
            ): Order {
                $quote = $quotes->buildQuote(
                    $validated['items'],
                    $validated['state'],
                    $rawCouponCode !== '' ? $rawCouponCode : null,
                    $ownerUserId,
                    $validated['phone'],
                    $customerEmail,
                    lockCoupon: true,
                    strictItems: true,
                    strictCoupon: true,
                );

                $order = Order::create($this->buildOrderPayload(
                    $ownerUserId,
                    $customerEmail,
                    $validated,
                    $quote['items'],
                    $quote['mrp_total'],
                    $quote['subtotal'],
                    $quote['discount_total'],
                    $quote['coupon'],
                    $quote['coupon_discount'],
                    $quote['tax_and_shipping'],
                    $validated['payment']
                ));

                if ($quote['coupon']) {
                    $coupons->redeem($quote['coupon'], $order, $quote['coupon_discount']);
                }

                $order->transitionTo(
                    Order::STATUS_CONFIRMED,
                    OrderStatusLog::SOURCE_SYSTEM,
                    'COD order auto-confirmed'
                );

                return $order;
            });
        } catch (ValidationException $e) {
            throw $e;
        } catch (\Throwable $e) {
            Log::error('COD order creation failed', [
                'user_id' => $ownerUserId,
                'customer_email' => $customerEmail,
                'error' => $e->getMessage(),
                'exception' => get_class($e),
            ]);

            return response()->json([
                'message' => 'Unable to place your order right now. Please try again.',
            ], 500);
        }

        if ($delhivery->isEnabled()) {
            $orderId = $order->id;
            dispatch(function () use ($orderId): void {
                $freshOrder = Order::find($orderId);
                if ($freshOrder && blank($freshOrder->awb_number) && $freshOrder->status === Order::STATUS_CONFIRMED) {
                    app(DelhiveryService::class)->createShipment($freshOrder);
                }
            })->afterResponse();
        }

        return response()->json([
            'ok' => true,
            'order_number' => $order->order_number,
            'total_amount' => $order->total_amount,
            'status' => $order->status,
            'invoice_url' => URL::temporarySignedRoute('orders.invoice.signed', now()->addDays(7), ['order' => $order->id]),
        ], 201);
    }

    /**
     * Build the Order::create payload, populating legacy customer_phone if the column exists.
     */
    private function buildOrderPayload(
        ?int $userId,
        string $customerEmail,
        array $validated,
        array $resolvedItems,
        int $mrpTotal,
        int $subtotal,
        int $discountTotal,
        ?Coupon $coupon,
        int $couponDiscount,
        array $taxAndShipping,
        string $paymentMethod
    ): array {
        $phone = trim($validated['phone']);

        $payload = [
            'order_number' => Order::generateOrderNumber(),
            'user_id' => $userId,
            'customer_name' => trim($validated['name']),
            'customer_email' => $customerEmail !== '' ? $customerEmail : null,
            'phone' => $phone,
            'address' => trim($validated['address']),
            'landmark' => trim($validated['landmark']),
            'city' => trim($validated['city']),
            'state' => trim($validated['state']),
            'seller_state' => $taxAndShipping['seller_state'],
            'pincode' => trim($validated['pincode']),
            'payment_method' => $paymentMethod,
            'payment_status' => Order::PAYMENT_STATUS_UNPAID,
            'items' => $resolvedItems,
            'mrp_total' => $mrpTotal,
            'subtotal' => $subtotal,
            'discount_total' => $discountTotal,
            'coupon_id' => $coupon?->id,
            'coupon_code' => $coupon?->code,
            'coupon_discount' => $couponDiscount,
            'gst_type' => $taxAndShipping['gst_type'],
            'gst_rate' => $taxAndShipping['gst_rate'],
            'taxable_amount' => $taxAndShipping['taxable_amount'],
            'cgst_amount' => $taxAndShipping['cgst_amount'],
            'sgst_amount' => $taxAndShipping['sgst_amount'],
            'igst_amount' => $taxAndShipping['igst_amount'],
            'gst_total' => $taxAndShipping['gst_total'],
            'delivery_fee' => $taxAndShipping['delivery_fee'],
            'total_amount' => $taxAndShipping['total_amount'],
            'status' => Order::STATUS_PENDING,
        ];

        if (Schema::hasColumn('orders', 'customer_phone')) {
            $payload['customer_phone'] = $phone;
        }

        return $payload;
    }
}
