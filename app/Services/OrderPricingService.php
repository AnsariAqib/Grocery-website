<?php

namespace App\Services;

use App\Models\Setting;
use App\Models\ShippingSetting;

class OrderPricingService
{
    public const DEFAULT_SHIPPING_FEE = 20;
    public const DEFAULT_FREE_THRESHOLD = 499;

    /**
     * @return array{
     *   deliveryChargesEnabled: bool,
     *   shippingFee: int,
     *   freeShippingThreshold: int,
     *   intraShippingFee: int,
     *   intraFreeShippingThreshold: int,
     *   interShippingFee: int,
     *   interFreeShippingThreshold: int,
     *   gstEnabled: bool,
     *   gstIntraEnabled: bool,
     *   gstInterEnabled: bool,
     *   gstDefaultRate: float,
     *   gstPriceInclusive: bool,
     *   sellerState: string
     * }
     */
    public function getConfig(): array
    {
        $shipping = ShippingSetting::query()
            ->where('provider', ShippingSetting::PROVIDER_DELHIVERY)
            ->first();

        $settings = Setting::map();

        $baseFee = $shipping && $shipping->shipping_fee !== null
            ? max(0, (int) $shipping->shipping_fee)
            : self::DEFAULT_SHIPPING_FEE;

        $baseThreshold = $shipping && $shipping->free_shipping_threshold !== null
            ? max(0, (int) $shipping->free_shipping_threshold)
            : self::DEFAULT_FREE_THRESHOLD;

        $deliveryChargesEnabled = $shipping ? (bool) ($shipping->delivery_charges_enabled ?? true) : true;
        $intraShippingFee = ($shipping && $shipping->intra_shipping_fee !== null)
            ? max(0, (int) $shipping->intra_shipping_fee)
            : $baseFee;
        $intraFreeThreshold = ($shipping && $shipping->intra_free_shipping_threshold !== null)
            ? max(0, (int) $shipping->intra_free_shipping_threshold)
            : $baseThreshold;
        $interShippingFee = ($shipping && $shipping->inter_shipping_fee !== null)
            ? max(0, (int) $shipping->inter_shipping_fee)
            : $baseFee;
        $interFreeThreshold = ($shipping && $shipping->inter_free_shipping_threshold !== null)
            ? max(0, (int) $shipping->inter_free_shipping_threshold)
            : $baseThreshold;

        $gstEnabled = filter_var($settings['gst_enabled'] ?? '1', FILTER_VALIDATE_BOOLEAN);
        $gstIntraEnabled = filter_var($settings['gst_intra_enabled'] ?? '1', FILTER_VALIDATE_BOOLEAN);
        $gstInterEnabled = filter_var($settings['gst_inter_enabled'] ?? '1', FILTER_VALIDATE_BOOLEAN);
        $gstDefaultRate = max(0.0, min(28.0, (float) ($settings['gst_default_rate'] ?? 5)));
        $gstIgstRate = isset($settings['gst_igst_rate']) && $settings['gst_igst_rate'] !== ''
            ? max(0.0, min(28.0, (float) $settings['gst_igst_rate']))
            : $gstDefaultRate;
        $gstCgstRate = isset($settings['gst_cgst_rate']) && $settings['gst_cgst_rate'] !== ''
            ? max(0.0, min(28.0, (float) $settings['gst_cgst_rate']))
            : round($gstDefaultRate / 2, 2);
        $gstSgstRate = isset($settings['gst_sgst_rate']) && $settings['gst_sgst_rate'] !== ''
            ? max(0.0, min(28.0, (float) $settings['gst_sgst_rate']))
            : round($gstDefaultRate / 2, 2);
        $gstPriceInclusive = filter_var($settings['gst_price_inclusive'] ?? '1', FILTER_VALIDATE_BOOLEAN);
        $configuredSellerState = trim((string) ($settings['seller_state'] ?? ''));
        $sellerState = $configuredSellerState !== ''
            ? $configuredSellerState
            : trim((string) ($shipping?->pickup_state ?? ''));

        return [
            'deliveryChargesEnabled' => $deliveryChargesEnabled,
            'shippingFee' => $intraShippingFee,
            'freeShippingThreshold' => $intraFreeThreshold,
            'intraShippingFee' => $intraShippingFee,
            'intraFreeShippingThreshold' => $intraFreeThreshold,
            'interShippingFee' => $interShippingFee,
            'interFreeShippingThreshold' => $interFreeThreshold,
            'gstEnabled' => $gstEnabled,
            'gstIntraEnabled' => $gstIntraEnabled,
            'gstInterEnabled' => $gstInterEnabled,
            'gstDefaultRate' => $gstDefaultRate,
            'gstIgstRate' => $gstIgstRate,
            'gstCgstRate' => $gstCgstRate,
            'gstSgstRate' => $gstSgstRate,
            'gstPriceInclusive' => $gstPriceInclusive,
            'sellerState' => $sellerState,
        ];
    }

    /**
     * @return array{deliveryFee: int, freeShippingThreshold: int, freeShippingRemaining: int, zone: string}
     */
    public function getDeliveryInfo(int $netSubtotal, array $config, string $customerState = ''): array
    {
        $sellerState = trim((string) ($config['sellerState'] ?? ''));
        $custState = trim($customerState);
        $hasCust = $custState !== '';
        $isIntra = $sellerState !== '' && $hasCust && strcasecmp($sellerState, $custState) === 0;

        if ($hasCust) {
            $fee = $isIntra
                ? (int) ($config['intraShippingFee'] ?? $config['shippingFee'] ?? self::DEFAULT_SHIPPING_FEE)
                : (int) ($config['interShippingFee'] ?? $config['shippingFee'] ?? self::DEFAULT_SHIPPING_FEE);
            $threshold = $isIntra
                ? (int) ($config['intraFreeShippingThreshold'] ?? $config['freeShippingThreshold'] ?? 0)
                : (int) ($config['interFreeShippingThreshold'] ?? $config['freeShippingThreshold'] ?? 0);
        } else {
            $fee = (int) ($config['intraShippingFee'] ?? $config['shippingFee'] ?? self::DEFAULT_SHIPPING_FEE);
            $threshold = (int) ($config['intraFreeShippingThreshold'] ?? $config['freeShippingThreshold'] ?? 0);
        }

        $zone = $hasCust ? ($isIntra ? 'intra' : 'inter') : 'default';

        if (! ($config['deliveryChargesEnabled'] ?? true) || $netSubtotal <= 0) {
            return [
                'deliveryFee' => 0,
                'freeShippingThreshold' => $threshold,
                'freeShippingRemaining' => 0,
                'zone' => $zone,
            ];
        }

        if ($threshold > 0 && $netSubtotal >= $threshold) {
            return [
                'deliveryFee' => 0,
                'freeShippingThreshold' => $threshold,
                'freeShippingRemaining' => 0,
                'zone' => $zone,
            ];
        }

        return [
            'deliveryFee' => max(0, $fee),
            'freeShippingThreshold' => $threshold,
            'freeShippingRemaining' => $threshold > 0 ? $threshold - $netSubtotal : 0,
            'zone' => $zone,
        ];
    }

    public function calculateDeliveryFee(int $netSubtotal, array $config, string $customerState = ''): int
    {
        return $this->getDeliveryInfo($netSubtotal, $config, $customerState)['deliveryFee'];
    }

    /**
     * Compute intra-state (CGST + SGST) vs inter-state (IGST) tax breakdown and grand total.
     *
     * @param  array<int, array{line_subtotal: int, gst_rate: float|null}>  $lineItems
     * @return array{
     *   seller_state: string,
     *   gst_type: string,
     *   gst_rate: float,
     *   taxable_amount: float,
     *   cgst_amount: float,
     *   sgst_amount: float,
     *   igst_amount: float,
     *   gst_total: float,
     *   delivery_fee: int,
     *   total_amount: int
     * }
     */
    public function calculateTotals(
        array $lineItems,
        int $subtotal,
        int $couponDiscount,
        string $customerState,
        ?array $config = null
    ): array {
        $config ??= $this->getConfig();

        $couponDiscount = max(0, min($subtotal, $couponDiscount));
        $netSubtotal = max(0, $subtotal - $couponDiscount);
        $sellerState = trim((string) $config['sellerState']);
        $custState = trim($customerState);
        $deliveryFee = $this->calculateDeliveryFee($netSubtotal, $config, $custState);

        $isIntra = $sellerState !== ''
            && $custState !== ''
            && strcasecmp($sellerState, $custState) === 0;

        $taxApplicable = (bool) ($config['gstEnabled'] ?? true)
            && $netSubtotal > 0
            && ($isIntra ? (bool) ($config['gstIntraEnabled'] ?? true) : (bool) ($config['gstInterEnabled'] ?? true));

        if (! $taxApplicable) {
            return [
                'seller_state' => $sellerState,
                'gst_type' => 'none',
                'gst_rate' => 0.0,
                'taxable_amount' => (float) $netSubtotal,
                'cgst_amount' => 0.0,
                'sgst_amount' => 0.0,
                'igst_amount' => 0.0,
                'gst_total' => 0.0,
                'delivery_fee' => $deliveryFee,
                'total_amount' => $netSubtotal + $deliveryFee,
            ];
        }

        $taxableSum = 0.0;
        $gstSum = 0.0;
        $cgstSum = 0.0;
        $sgstSum = 0.0;
        $weightedRateSum = 0.0;

        $configCgstRate = (float) ($config['gstCgstRate'] ?? ($config['gstDefaultRate'] / 2));
        $configSgstRate = (float) ($config['gstSgstRate'] ?? ($config['gstDefaultRate'] / 2));
        $configIgstRate = (float) ($config['gstIgstRate'] ?? $config['gstDefaultRate']);
        $configIntraTotalRate = max(0.0, min(28.0, $configCgstRate + $configSgstRate));

        foreach ($lineItems as $item) {
            $lineSub = (int) ($item['line_subtotal'] ?? 0);
            if ($lineSub <= 0) {
                continue;
            }

            // Allocate coupon discount proportionally across line items.
            $lineShare = $subtotal > 0 ? ($lineSub / $subtotal) : 0;
            $lineNet = max(0.0, $lineSub - ($couponDiscount * $lineShare));

            if ($item['gst_rate'] !== null) {
                $rate = max(0.0, min(28.0, (float) $item['gst_rate']));
                $cgstShare = 0.5;
            } elseif ($isIntra) {
                $rate = $configIntraTotalRate;
                $cgstShare = $rate > 0 ? ($configCgstRate / $rate) : 0.5;
            } else {
                $rate = max(0.0, min(28.0, $configIgstRate));
                $cgstShare = 0.5;
            }

            $weightedRateSum += $rate * $lineNet;

            if ($rate <= 0) {
                $taxableSum += $lineNet;
                continue;
            }

            if ($config['gstPriceInclusive']) {
                $taxable = $lineNet / (1 + ($rate / 100));
                $gst = $lineNet - $taxable;
            } else {
                $taxable = $lineNet;
                $gst = $lineNet * ($rate / 100);
            }

            $taxableSum += $taxable;
            $gstSum += $gst;

            if ($isIntra) {
                $lineCgst = $gst * $cgstShare;
                $cgstSum += $lineCgst;
                $sgstSum += $gst - $lineCgst;
            }
        }

        $taxableAmount = round($taxableSum, 2);
        $gstTotal = round($gstSum, 2);
        $effectiveRate = $netSubtotal > 0
            ? round($weightedRateSum / $netSubtotal, 2)
            : ($isIntra ? $configIntraTotalRate : $configIgstRate);

        if ($gstTotal <= 0) {
            $gstType = 'none';
            $cgst = 0.0;
            $sgst = 0.0;
            $igst = 0.0;
        } elseif ($isIntra) {
            $gstType = 'intra';
            $cgst = round($cgstSum, 2);
            $sgst = round($gstTotal - $cgst, 2);
            $igst = 0.0;
        } else {
            $gstType = 'inter';
            $cgst = 0.0;
            $sgst = 0.0;
            $igst = $gstTotal;
        }

        $totalAmount = $config['gstPriceInclusive']
            ? ($netSubtotal + $deliveryFee)
            : (int) round($netSubtotal + $gstTotal + $deliveryFee);

        return [
            'seller_state' => $sellerState,
            'gst_type' => $gstType,
            'gst_rate' => $effectiveRate,
            'taxable_amount' => $taxableAmount,
            'cgst_amount' => $cgst,
            'sgst_amount' => $sgst,
            'igst_amount' => $igst,
            'gst_total' => $gstTotal,
            'delivery_fee' => $deliveryFee,
            'total_amount' => $totalAmount,
        ];
    }
}
