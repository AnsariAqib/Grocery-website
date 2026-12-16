<?php

namespace App\Http\Controllers;

use App\Models\Coupon;
use App\Models\Order;
use App\Models\OrderStatusLog;
use App\Models\Product;
use App\Services\CouponService;
use App\Services\DelhiveryService;
use App\Services\OrderPricingService;
use App\Services\RazorpayService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\URL;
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

    public function store(
        Request $request,
        RazorpayService $razorpay,
        DelhiveryService $delhivery,
        CouponService $coupons,
        OrderPricingService $pricing
    ): JsonResponse {
        $user = $request->user();
        if (! $user) {
            return response()->json([
                'message' => 'Please login to place your order.',
            ], 401);
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:120'],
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

        $productIds = collect($validated['items'])->pluck('id')->map(fn ($id) => (int) $id)->all();

        $products = Product::active()
            ->with('subcategory.category')
            ->whereIn('id', $productIds)
            ->get()
            ->keyBy('id');

        $resolvedItems = [];
        $gstLines = [];
        $mrpTotal = 0;
        $subtotal = 0;

        foreach ($validated['items'] as $entry) {
            $productId = (int) $entry['id'];
            $product = $products->get($productId);

            if (! $product || ! $product->subcategory?->is_active || ! $product->subcategory->category?->is_active) {
                throw ValidationException::withMessages([
                    'items' => ['One or more selected products are no longer available.'],
                ]);
            }

            if ($product->price_on_request) {
                throw ValidationException::withMessages([
                    'items' => ["{$product->name} is priced on request and cannot be ordered online."],
                ]);
            }

            $qty = (int) $entry['qty'];
            $requestedUnit = trim((string) ($entry['unit'] ?? ''));

            [$unitPrice, $unitLabel, $oldUnitPrice] = $this->resolvePriceAndUnit($product, $requestedUnit);
            $effectiveMrp = $oldUnitPrice > $unitPrice ? $oldUnitPrice : $unitPrice;

            $lineSubtotal = $unitPrice * $qty;
            $mrpTotal += $effectiveMrp * $qty;
            $subtotal += $lineSubtotal;

            $gstLines[] = [
                'line_subtotal' => $lineSubtotal,
                'gst_rate' => $product->gst_rate !== null ? (float) $product->gst_rate : null,
            ];

            $resolvedItems[] = [
                'id' => $product->id,
                'name' => $product->name,
                'unit' => $unitLabel,
                'qty' => $qty,
                'price' => $unitPrice,
                'mrp' => $effectiveMrp,
                'gst_rate' => $product->gst_rate !== null ? (float) $product->gst_rate : null,
                'image' => $product->image_url ?: '',
            ];
        }

        $discountTotal = max(0, $mrpTotal - $subtotal);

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

        $pricingConfig = $pricing->getConfig();
        $rawCouponCode = trim((string) ($validated['coupon_code'] ?? ''));

        if ($validated['payment'] === 'razorpay') {
            if (! $razorpay->isEnabled()) {
                return response()->json([
                    'message' => 'Online payment is currently unavailable. Please choose Cash on Delivery.',
                ], 422);
            }

            try {
                [$order, $payment, $keyId] = DB::transaction(function () use (
                    $user,
                    $validated,
                    $resolvedItems,
                    $gstLines,
                    $mrpTotal,
                    $subtotal,
                    $discountTotal,
                    $rawCouponCode,
                    $pricingConfig,
                    $pricing,
                    $coupons,
                    $razorpay
                ): array {
                    $coupon = null;
                    $couponDiscount = 0;
                    if ($rawCouponCode !== '') {
                        $res = $coupons->validateForOrder($rawCouponCode, $subtotal, $user->id, $validated['phone'], true);
                        $coupon = $res['coupon'];
                        $couponDiscount = $res['discount'];
                    }

                    $taxAndShipping = $pricing->calculateTotals(
                        $gstLines,
                        $subtotal,
                        $couponDiscount,
                        $validated['state'],
                        $pricingConfig
                    );

                    $order = Order::create($this->buildOrderPayload(
                        $user->id,
                        $validated,
                        $resolvedItems,
                        $mrpTotal,
                        $subtotal,
                        $discountTotal,
                        $coupon,
                        $couponDiscount,
                        $taxAndShipping,
                        'razorpay'
                    ));

                    if ($coupon) {
                        $coupons->redeem($coupon, $order, $couponDiscount);
                    }

                    $payment = $razorpay->createOrder($order);
                    [$keyId] = $razorpay->resolveActiveCredentials();

                    return [$order, $payment, $keyId];
                });
            } catch (ValidationException $e) {
                throw $e;
            } catch (\Throwable $e) {
                Log::error('Online payment initiation failed', [
                    'user_id' => $user->id,
                    'error' => $e->getMessage(),
                    'exception' => get_class($e),
                ]);

                $message = 'Unable to initiate online payment right now. Please try again or use Cash on Delivery.';
                if (app()->isLocal()) {
                    $message .= ' (' . $e->getMessage() . ')';
                }

                return response()->json([
                    'message' => $message,
                ], 502);
            }

            return response()->json([
                'ok' => true,
                'payment_required' => true,
                'order_number' => $order->order_number,
                'invoice_url' => URL::temporarySignedRoute('orders.invoice.signed', now()->addDays(7), ['order' => $order->id]),
                'razorpay_order_id' => $payment->razorpay_order_id,
                'amount' => $payment->amount,
                'currency' => $payment->currency,
                'key_id' => $keyId,
            ], 201);
        }

        $order = DB::transaction(function () use (
            $user,
            $validated,
            $resolvedItems,
            $gstLines,
            $mrpTotal,
            $subtotal,
            $discountTotal,
            $rawCouponCode,
            $pricingConfig,
            $pricing,
            $coupons
        ): Order {
            $coupon = null;
            $couponDiscount = 0;
            if ($rawCouponCode !== '') {
                $res = $coupons->validateForOrder($rawCouponCode, $subtotal, $user->id, $validated['phone'], true);
                $coupon = $res['coupon'];
                $couponDiscount = $res['discount'];
            }

            $taxAndShipping = $pricing->calculateTotals(
                $gstLines,
                $subtotal,
                $couponDiscount,
                $validated['state'],
                $pricingConfig
            );

            $order = Order::create($this->buildOrderPayload(
                $user->id,
                $validated,
                $resolvedItems,
                $mrpTotal,
                $subtotal,
                $discountTotal,
                $coupon,
                $couponDiscount,
                $taxAndShipping,
                $validated['payment']
            ));

            if ($coupon) {
                $coupons->redeem($coupon, $order, $couponDiscount);
            }

            $order->transitionTo(
                Order::STATUS_CONFIRMED,
                OrderStatusLog::SOURCE_SYSTEM,
                'COD order auto-confirmed'
            );

            return $order;
        });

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
        int $userId,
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

    /**
     * @return array{0: int, 1: string, 2: int}
     */
    private function resolvePriceAndUnit(Product $product, string $requestedUnit): array
    {
        $variants = is_array($product->variants) ? $product->variants : [];

        if ($requestedUnit !== '' && $variants !== []) {
            foreach ($variants as $variant) {
                if (! is_array($variant)) {
                    continue;
                }
                if (($variant['is_active'] ?? true) && strcasecmp(trim((string) ($variant['size'] ?? '')), $requestedUnit) === 0) {
                    if ($variant['price_on_request'] ?? false) {
                        throw ValidationException::withMessages([
                            'items' => ["{$product->name} ({$variant['size']}) is priced on request and cannot be ordered online."],
                        ]);
                    }
                    $variantPrice = Product::parseNumericPrice($variant['price'] ?? null);
                    if ($variantPrice <= 0) {
                        throw ValidationException::withMessages([
                            'items' => ["{$product->name} ({$variant['size']}) has an unavailable price."],
                        ]);
                    }
                    $variantOld = Product::parseNumericPrice($variant['old_price'] ?? $product->old_price);

                    return [$variantPrice, (string) $variant['size'], $variantOld];
                }
            }
        }

        $basePrice = Product::parseNumericPrice($product->price);
        if ($basePrice <= 0 && $variants !== []) {
            foreach ($variants as $variant) {
                if (! is_array($variant) || ! ($variant['is_active'] ?? true) || ($variant['price_on_request'] ?? false)) {
                    continue;
                }
                $variantPrice = Product::parseNumericPrice($variant['price'] ?? null);
                if ($variantPrice > 0) {
                    $variantOld = Product::parseNumericPrice($variant['old_price'] ?? $product->old_price);

                    return [$variantPrice, (string) ($variant['size'] ?? 'Standard'), $variantOld];
                }
            }
        }

        if ($basePrice <= 0) {
            throw ValidationException::withMessages([
                'items' => ["{$product->name} does not have a valid online selling price."],
            ]);
        }

        $unit = $product->pack_size ?: ($variants[0]['size'] ?? 'Standard');
        $baseOld = Product::parseNumericPrice($product->old_price);

        return [$basePrice, (string) $unit, $baseOld];
    }
}
