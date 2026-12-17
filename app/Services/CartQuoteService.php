<?php

namespace App\Services;

use App\Models\Coupon;
use App\Models\Product;
use App\Models\User;
use Illuminate\Validation\ValidationException;

class CartQuoteService
{
    public function __construct(
        private readonly OrderPricingService $pricing,
        private readonly CouponService $coupons,
    ) {}

    /**
     * Resolve cart items strictly against active database products and variants.
     *
     * @param  array<int, array{id: int|string, qty: int|string, unit?: string|null}>  $itemsInput
     * @return array{
     *   resolved_items: list<array<string, mixed>>,
     *   gst_lines: list<array{line_subtotal: int, gst_rate: float|null}>,
     *   mrp_total: int,
     *   subtotal: int,
     *   discount_total: int,
     *   unavailable_ids: list<int>
     * }
     */
    public function resolveItems(array $itemsInput, bool $strict = true): array
    {
        $productIds = collect($itemsInput)
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->filter(fn (int $id) => $id > 0)
            ->unique()
            ->values()
            ->all();

        $products = $productIds !== []
            ? Product::active()
                ->with('subcategory.category')
                ->whereIn('id', $productIds)
                ->get()
                ->keyBy('id')
            : collect();

        $resolvedItems = [];
        $gstLines = [];
        $mrpTotal = 0;
        $subtotal = 0;
        $unavailableIds = [];

        foreach ($itemsInput as $entry) {
            $productId = (int) ($entry['id'] ?? 0);
            $product = $products->get($productId);

            if (! $product || ! $product->subcategory?->is_active || ! $product->subcategory->category?->is_active) {
                if ($strict) {
                    throw ValidationException::withMessages([
                        'items' => ['One or more selected products are no longer available.'],
                    ]);
                }
                if ($productId > 0) {
                    $unavailableIds[] = $productId;
                }
                continue;
            }

            if ($product->price_on_request) {
                if ($strict) {
                    throw ValidationException::withMessages([
                        'items' => ["{$product->name} is priced on request and cannot be ordered online."],
                    ]);
                }
                $unavailableIds[] = $productId;
                continue;
            }

            $qty = max(1, min(99, (int) ($entry['qty'] ?? 1)));
            $requestedUnit = trim((string) ($entry['unit'] ?? ''));

            try {
                [$unitPrice, $unitLabel, $oldUnitPrice] = $this->resolvePriceAndUnit($product, $requestedUnit);
            } catch (ValidationException $e) {
                if ($strict) {
                    throw $e;
                }
                $unavailableIds[] = $productId;
                continue;
            }

            $effectiveMrp = $oldUnitPrice > $unitPrice ? $oldUnitPrice : $unitPrice;
            $lineSubtotal = $unitPrice * $qty;
            $mrpTotal += $effectiveMrp * $qty;
            $subtotal += $lineSubtotal;

            $gstRate = $product->gst_rate !== null ? (float) $product->gst_rate : null;

            $gstLines[] = [
                'line_subtotal' => $lineSubtotal,
                'gst_rate' => $gstRate,
            ];

            $resolvedItems[] = [
                'id' => $product->id,
                'name' => $product->name,
                'unit' => $unitLabel,
                'qty' => $qty,
                'price' => $unitPrice,
                'mrp' => $effectiveMrp,
                'gst_rate' => $gstRate,
                'image' => $product->image_url ?: '',
            ];
        }

        return [
            'resolved_items' => $resolvedItems,
            'gst_lines' => $gstLines,
            'mrp_total' => $mrpTotal,
            'subtotal' => $subtotal,
            'discount_total' => max(0, $mrpTotal - $subtotal),
            'unavailable_ids' => array_values(array_unique($unavailableIds)),
        ];
    }

    /**
     * Build an authoritative database-backed quote for Cart/Checkout display or Order creation.
     *
     * @param  array<int, array{id: int|string, qty: int|string, unit?: string|null}>  $itemsInput
     * @return array<string, mixed>
     */
    public function buildQuote(
        array $itemsInput,
        string $customerState = '',
        ?string $rawCouponCode = null,
        ?int $userId = null,
        ?string $phone = null,
        ?string $email = null,
        bool $lockCoupon = false,
        bool $strictItems = true,
        bool $strictCoupon = true,
    ): array {
        $resolved = $this->resolveItems($itemsInput, $strictItems);
        $subtotal = $resolved['subtotal'];
        $cleanState = trim($customerState);
        $cleanCode = trim((string) ($rawCouponCode ?? ''));

        $effectiveUserId = $userId;
        if ($effectiveUserId === null && filled($email)) {
            $normalizedEmail = strtolower(trim((string) $email));
            $matchedId = User::query()->whereRaw('LOWER(email) = ?', [$normalizedEmail])->value('id');
            $effectiveUserId = $matchedId ? (int) $matchedId : null;
        }

        /** @var Coupon|null $coupon */
        $coupon = null;
        $couponDiscount = 0;
        $couponError = null;
        $couponPayload = null;

        if ($cleanCode !== '' && $subtotal > 0) {
            try {
                $res = $this->coupons->validateForOrder(
                    $cleanCode,
                    $subtotal,
                    $effectiveUserId,
                    $phone,
                    $lockCoupon
                );
                $coupon = $res['coupon'];
                $couponDiscount = $res['discount'];
                $couponPayload = $this->serializeCoupon($coupon, $couponDiscount);
            } catch (ValidationException $e) {
                if ($strictCoupon) {
                    throw $e;
                }
                $couponError = collect($e->errors())->flatten()->first() ?? 'Coupon is not applicable.';
            }
        } elseif ($cleanCode !== '' && $strictCoupon) {
            throw ValidationException::withMessages([
                'items' => ['Your cart has no available items for this coupon.'],
            ]);
        }

        $pricingConfig = $this->pricing->getConfig();
        $totals = $this->pricing->calculateTotals(
            $resolved['gst_lines'],
            $subtotal,
            $couponDiscount,
            $cleanState,
            $pricingConfig
        );

        $netSubtotal = max(0, $subtotal - $couponDiscount);
        $deliveryInfo = $this->pricing->getDeliveryInfo($netSubtotal, $pricingConfig, $cleanState);

        $taxableAmount = (float) $totals['taxable_amount'];
        $gstRate = (float) $totals['gst_rate'];
        $isIntra = $totals['gst_type'] === 'intra';
        $cgstRate = $taxableAmount > 0 && $isIntra
            ? round(((float) $totals['cgst_amount'] / $taxableAmount) * 100, 2)
            : round($gstRate / 2, 2);
        $sgstRate = $taxableAmount > 0 && $isIntra
            ? round(((float) $totals['sgst_amount'] / $taxableAmount) * 100, 2)
            : round($gstRate - $cgstRate, 2);

        $displayGstType = $totals['gst_type'];
        if ($cleanState === '' && (float) $totals['gst_total'] > 0) {
            $displayGstType = 'pending';
        }

        $taxSummary = [
            'gstEnabled' => (bool) ($pricingConfig['gstEnabled'] ?? true) && $totals['gst_type'] !== 'none',
            'gstPriceInclusive' => (bool) ($pricingConfig['gstPriceInclusive'] ?? true),
            'gstType' => $displayGstType,
            'gstRate' => $gstRate,
            'cgstRate' => $cgstRate,
            'sgstRate' => $sgstRate,
            'igstRate' => $gstRate,
            'taxableAmount' => $taxableAmount,
            'cgstAmount' => (float) $totals['cgst_amount'],
            'sgstAmount' => (float) $totals['sgst_amount'],
            'igstAmount' => (float) $totals['igst_amount'],
            'gstTotal' => (float) $totals['gst_total'],
            'deliveryFee' => (int) $totals['delivery_fee'],
            'freeShippingThreshold' => $deliveryInfo['freeShippingThreshold'],
            'freeShippingRemaining' => $deliveryInfo['freeShippingRemaining'],
            'deliveryZone' => $deliveryInfo['zone'],
            'grandTotal' => (int) $totals['total_amount'],
        ];

        return [
            'items' => $resolved['resolved_items'],
            'gst_lines' => $resolved['gst_lines'],
            'mrp_total' => $resolved['mrp_total'],
            'subtotal' => $subtotal,
            'discount_total' => $resolved['discount_total'],
            'net_subtotal' => $netSubtotal,
            'coupon' => $coupon,
            'coupon_payload' => $couponPayload,
            'coupon_discount' => $couponDiscount,
            'coupon_error' => $couponError,
            'tax_and_shipping' => $totals,
            'tax_summary' => $taxSummary,
            'unavailable_ids' => $resolved['unavailable_ids'],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function serializeCoupon(Coupon $coupon, int $discount): array
    {
        return [
            'code' => $coupon->code,
            'description' => $coupon->description,
            'type' => $coupon->type,
            'value' => (int) $coupon->value,
            'max_discount' => $coupon->max_discount ? (int) $coupon->max_discount : null,
            'min_order_amount' => (int) $coupon->min_order_amount,
            'discount' => $discount,
        ];
    }

    /**
     * @return array{0: int, 1: string, 2: int}
     */
    public function resolvePriceAndUnit(Product $product, string $requestedUnit): array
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

