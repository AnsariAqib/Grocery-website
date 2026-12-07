<?php

namespace App\Console\Commands;

use App\Models\Payment;
use App\Services\RazorpayService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

class SyncPendingPayments extends Command
{
    protected $signature = 'payments:sync-pending';

    protected $description = 'Sync pending Razorpay payments (15m–24h old) and expire payments older than 24 hours.';

    public function handle(RazorpayService $razorpay): int
    {
        $expired = $razorpay->expireStalePayments(24);
        $this->info("Expired {$expired} stale payment(s) older than 24 hours.");

        if (! $razorpay->isEnabled()) {
            $this->warn('Razorpay gateway is disabled or unconfigured; skipping API sync.');

            return self::SUCCESS;
        }

        $windowEnd = now()->subMinutes(15);
        $windowStart = now()->subHours(24);

        $synced = 0;
        $updated = 0;

        Payment::query()
            ->where('status', Payment::STATUS_CREATED)
            ->where('created_at', '<=', $windowEnd)
            ->where('created_at', '>', $windowStart)
            ->orderBy('id')
            ->chunkById(50, function ($payments) use ($razorpay, &$synced, &$updated): void {
                foreach ($payments as $payment) {
                    try {
                        $before = $payment->status;
                        $after = $razorpay->syncPaymentStatus($payment);
                        $synced++;

                        if ($after->status !== $before) {
                            $updated++;
                        }
                    } catch (\Throwable $e) {
                        Log::warning('Scheduled Razorpay sync failed', [
                            'payment_id' => $payment->id,
                            'razorpay_order_id' => $payment->razorpay_order_id,
                            'error' => $e->getMessage(),
                        ]);
                    }
                }
            });

        $this->info("Checked {$synced} pending payment(s); updated {$updated}.");

        return self::SUCCESS;
    }
}
