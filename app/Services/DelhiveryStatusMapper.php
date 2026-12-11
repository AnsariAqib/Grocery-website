<?php

namespace App\Services;

use App\Models\Order;

class DelhiveryStatusMapper
{
    /**
     * Map Delhivery Status.Status text + StatusType (and optional instructions)
     * to an internal Order::STATUS_* constant, or null if unknown/unmapped.
     */
    public function map(?string $rawStatus, ?string $rawStatusType = null, ?string $rawInstructions = null): ?string
    {
        $status = $this->normalize($rawStatus);
        $type = strtoupper(trim((string) $rawStatusType));
        $instructions = $this->normalize($rawInstructions);

        if ($status === '' && $type === '') {
            return null;
        }

        // 1. RTO / Return to Origin (highest priority — can co-occur with RT or text like "RTO Delivered")
        if (
            $type === 'RT'
            || $this->containsAny($status, [
                'rto',
                'return to origin',
                'returned',
                'dto',
            ])
        ) {
            return Order::STATUS_RTO;
        }

        // 2. Undelivered / Failed Delivery Attempt (must run BEFORE 'delivered' because 'undelivered' contains 'delivered')
        if ($this->containsAny($status, [
            'undelivered',
            'not delivered',
            'delivery failed',
            'failed attempt',
            'delivery attempt failed',
            'ndr',
        ])) {
            return Order::STATUS_DELIVERY_FAILED;
        }

        if ($status === 'pending' && $this->containsAny($instructions, ['undelivered', 'not delivered', 'ndr', 'attempt failed'])) {
            return Order::STATUS_DELIVERY_FAILED;
        }

        // 3. Delivered
        if ($status === 'delivered' || str_starts_with($status, 'delivered') || $type === 'DL') {
            return Order::STATUS_DELIVERED;
        }

        // 4. Out for Delivery / Dispatched / In Transit / Pending -> Shipped
        if (
            $type === 'OFD'
            || $this->containsAny($status, [
                'out for delivery',
                'in transit',
                'intransit',
                'dispatched',
                'picked up',
            ])
            || $status === 'pending'
        ) {
            return Order::STATUS_SHIPPED;
        }

        // 5. Manifested -> Packed
        if ($status === 'manifested' || str_starts_with($status, 'manifested')) {
            return Order::STATUS_PACKED;
        }

        // Unknown / unmapped Delhivery status: caller stores raw delhivery_status without changing order.status
        return null;
    }

    private function normalize(?string $value): string
    {
        $collapsed = preg_replace('/\s+/', ' ', strtolower(trim((string) $value)));

        return $collapsed ?? '';
    }

    /**
     * @param  list<string>  $needles
     */
    private function containsAny(string $haystack, array $needles): bool
    {
        if ($haystack === '') {
            return false;
        }

        foreach ($needles as $needle) {
            if (str_contains($haystack, $needle)) {
                return true;
            }
        }

        return false;
    }
}

