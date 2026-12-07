<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\Product;
use App\Services\RazorpayService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class OrderController extends Controller
{
    private const DELIVERY_FEE = 20;

    public function store(Request $request, RazorpayService $razorpay): JsonResponse
    {
        $user = $request->user();
        if (! $user) {
            return response()->json([
                'message' => 'Please login to place your order.',
            ], 401);
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:120'],
            'phone' => ['required', 'string', 'regex:/^[0-9+\s\-()]{7,20}$/'],
            'address' => ['required', 'string', 'min:5', 'max:500'],
            'landmark' => ['required', 'string', 'min:2', 'max:255'],
            'city' => ['required', 'string', 'max:100'],
            'state' => ['required', 'string', 'min:2', 'max:100'],
            'pincode' => ['required', 'string', 'regex:/^[0-9]{4,10}$/'],
            'payment' => ['required', 'string', 'in:cod,razorpay'],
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

            [$unitPrice, $unitLabel] = $this->resolvePriceAndUnit($product, $requestedUnit);
            $oldUnitPrice = $this->parsePrice($product->old_price);
            $effectiveMrp = $oldUnitPrice > $unitPrice ? $oldUnitPrice : $unitPrice;

            $mrpTotal += $effectiveMrp * $qty;
            $subtotal += $unitPrice * $qty;

            $resolvedItems[] = [
                'id' => $product->id,
                'name' => $product->name,
                'unit' => $unitLabel,
                'qty' => $qty,
                'price' => $unitPrice,
                'image' => $product->image_url ?: '',
            ];
        }

        $discountTotal = max(0, $mrpTotal - $subtotal);
        $deliveryFee = $subtotal === 0 ? 0 : self::DELIVERY_FEE;
        $totalAmount = $subtotal + $deliveryFee;

        if ($validated['payment'] === 'razorpay') {
            if (! $razorpay->isEnabled()) {
                return response()->json([
                    'message' => 'Online payment is currently unavailable. Please choose Cash on Delivery.',
                ], 422);
            }

            try {
                [$order, $payment, $keyId] = DB::transaction(function () use ($user, $validated, $resolvedItems, $mrpTotal, $subtotal, $discountTotal, $deliveryFee, $totalAmount, $razorpay): array {
                    $order = Order::create([
                        'order_number' => Order::generateOrderNumber(),
                        'user_id' => $user->id,
                        'customer_name' => trim($validated['name']),
                        'phone' => trim($validated['phone']),
                        'address' => trim($validated['address']),
                        'landmark' => trim($validated['landmark']),
                        'city' => trim($validated['city']),
                        'state' => trim($validated['state']),
                        'pincode' => trim($validated['pincode']),
                        'payment_method' => 'razorpay',
                        'payment_status' => Order::PAYMENT_STATUS_UNPAID,
                        'items' => $resolvedItems,
                        'mrp_total' => $mrpTotal,
                        'subtotal' => $subtotal,
                        'discount_total' => $discountTotal,
                        'delivery_fee' => $deliveryFee,
                        'total_amount' => $totalAmount,
                        'status' => Order::STATUS_PENDING,
                    ]);

                    $payment = $razorpay->createOrder($order);
                    [$keyId] = $razorpay->resolveActiveCredentials();

                    return [$order, $payment, $keyId];
                });
            } catch (\Throwable $e) {
                return response()->json([
                    'message' => 'Unable to initiate online payment right now. Please try again or use Cash on Delivery.',
                ], 502);
            }

            return response()->json([
                'ok' => true,
                'payment_required' => true,
                'order_number' => $order->order_number,
                'razorpay_order_id' => $payment->razorpay_order_id,
                'amount' => $payment->amount,
                'currency' => $payment->currency,
                'key_id' => $keyId,
            ], 201);
        }

        $order = Order::create([
            'order_number' => Order::generateOrderNumber(),
            'user_id' => $user->id,
            'customer_name' => trim($validated['name']),
            'phone' => trim($validated['phone']),
            'address' => trim($validated['address']),
            'landmark' => trim($validated['landmark']),
            'city' => trim($validated['city']),
            'state' => trim($validated['state']),
            'pincode' => trim($validated['pincode']),
            'payment_method' => $validated['payment'],
            'payment_status' => Order::PAYMENT_STATUS_UNPAID,
            'items' => $resolvedItems,
            'mrp_total' => $mrpTotal,
            'subtotal' => $subtotal,
            'discount_total' => $discountTotal,
            'delivery_fee' => $deliveryFee,
            'total_amount' => $totalAmount,
            'status' => Order::STATUS_PENDING,
        ]);

        return response()->json([
            'ok' => true,
            'order_number' => $order->order_number,
            'total_amount' => $order->total_amount,
        ], 201);
    }

    /**
     * @return array{0: int, 1: string}
     */
    private function resolvePriceAndUnit(Product $product, string $requestedUnit): array
    {
        $variants = is_array($product->variants) ? $product->variants : [];

        if ($requestedUnit !== '' && $variants !== []) {
            foreach ($variants as $variant) {
                if (($variant['is_active'] ?? true) && strcasecmp(trim((string) ($variant['size'] ?? '')), $requestedUnit) === 0) {
                    $variantPrice = $this->parsePrice($variant['price'] ?? null);
                    if ($variantPrice > 0) {
                        return [$variantPrice, (string) $variant['size']];
                    }
                }
            }
        }

        $basePrice = $this->parsePrice($product->price);
        $unit = $product->pack_size ?: ($variants[0]['size'] ?? 'Standard');

        return [$basePrice, (string) $unit];
    }

    private function parsePrice(?string $value): int
    {
        if (! is_string($value) || trim($value) === '') {
            return 0;
        }

        $cleaned = preg_replace('/[^0-9.]/', '', $value);

        return $cleaned !== '' ? (int) round((float) $cleaned) : 0;
    }
}
