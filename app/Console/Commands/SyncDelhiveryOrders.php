<?php

namespace App\Console\Commands;

use App\Models\Order;
use App\Services\DelhiveryService;
use Illuminate\Console\Command;

class SyncDelhiveryOrders extends Command
{
    protected $signature = 'orders:sync-delhivery';

    protected $description = 'Sync tracking status for active Delhivery shipments';

    public function handle(DelhiveryService $delhivery): int
    {
        if (! $delhivery->isEnabled()) {
            return self::SUCCESS;
        }

        $orders = Order::query()
            ->whereNotNull('awb_number')
            ->where('awb_number', '!=', '')
            ->whereIn('status', [
                Order::STATUS_PACKED,
                Order::STATUS_SHIPPED,
                Order::STATUS_DELIVERY_FAILED,
            ])
            ->orderBy('last_tracked_at')
            ->limit(50)
            ->get();

        $updated = 0;
        foreach ($orders as $order) {
            $res = $delhivery->syncOrderResult($order, false);
            if ($res['updated'] ?? false) {
                $updated++;
            }
        }

        $this->info("Checked {$orders->count()} active shipments; updated {$updated}.");

        return self::SUCCESS;
    }
}
