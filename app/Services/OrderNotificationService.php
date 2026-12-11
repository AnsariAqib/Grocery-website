<?php

namespace App\Services;

use App\Mail\OrderStatusMail;
use App\Models\Order;
use App\Models\OrderStatusLog;
use App\Support\MailConfig;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class OrderNotificationService
{
    /**
     * Order statuses that trigger automatic customer email notifications.
     *
     * @var list<string>
     */
    public const NOTIFIABLE_STATUSES = [
        Order::STATUS_CONFIRMED,
        Order::STATUS_PACKED,
        Order::STATUS_SHIPPED,
        Order::STATUS_DELIVERED,
        Order::STATUS_CANCELLED,
        Order::STATUS_DELIVERY_FAILED,
        Order::STATUS_RTO,
    ];

    /**
     * Send an email for a specific OrderStatusLog entry with race-safe deduplication.
     * Never throws; logs warnings on SMTP/delivery failures.
     */
    public function sendForLog(int $orderId, int $logId): bool
    {
        $log = OrderStatusLog::find($logId);
        $order = Order::withTrashed()->with('user')->find($orderId);

        if (! $log || ! $order) {
            return false;
        }

        if ($log->source === OrderStatusLog::SOURCE_SUPER_ADMIN_OVERRIDE) {
            return false;
        }

        $targetStatus = (string) $log->to_status;
        if (! in_array($targetStatus, self::NOTIFIABLE_STATUSES, true)) {
            return false;
        }

        $email = trim((string) ($order->user?->email ?? ''));
        if ($email === '') {
            Log::info('Order status email skipped: customer has no email address.', [
                'order_id' => $order->id,
                'order_number' => $order->order_number,
                'status' => $targetStatus,
            ]);

            return false;
        }

        if (! MailConfig::isConfigured()) {
            Log::info('Order status email skipped: SMTP is not configured.', [
                'order_id' => $order->id,
                'order_number' => $order->order_number,
                'status' => $targetStatus,
            ]);

            return false;
        }

        $lock = Cache::lock("order:email_dedupe:{$order->id}:{$targetStatus}", 30);
        if (! $lock->get()) {
            return false;
        }

        try {
            return DB::transaction(function () use ($log, $order, $targetStatus, $email): bool {
                /** @var OrderStatusLog|null $lockedLog */
                $lockedLog = OrderStatusLog::query()
                    ->whereKey($log->id)
                    ->lockForUpdate()
                    ->first();

                if (! $lockedLog || $lockedLog->email_notified_at !== null) {
                    return false;
                }

                // Prevent duplicate emails for the same order + status across webhook retries & lazy sync
                $alreadySentForStatus = OrderStatusLog::query()
                    ->where('order_id', $order->id)
                    ->where('to_status', $targetStatus)
                    ->whereNotNull('email_notified_at')
                    ->exists();

                if ($alreadySentForStatus) {
                    return false;
                }

                try {
                    $payload = $this->buildEmailPayload($order, $targetStatus);
                    Mail::to($email)->send(new OrderStatusMail($payload));

                    $lockedLog->update([
                        'email_notified_at' => now(),
                    ]);

                    return true;
                } catch (\Throwable $e) {
                    Log::warning('Order status email delivery failed', [
                        'order_id' => $order->id,
                        'order_number' => $order->order_number,
                        'status' => $targetStatus,
                        'error' => $e->getMessage(),
                    ]);

                    return false;
                }
            });
        } finally {
            $lock->release();
        }
    }

    /**
     * Resend the customer notification email for the order's current status (Admin action).
     *
     * @return array{ok: bool, message: string}
     */
    public function resendForOrder(Order $order): array
    {
        $order->loadMissing('user');

        if (! in_array($order->status, self::NOTIFIABLE_STATUSES, true)) {
            return [
                'ok' => false,
                'message' => "Emails are not sent for orders in {$order->status_label} status.",
            ];
        }

        $email = trim((string) ($order->user?->email ?? ''));
        if ($email === '') {
            return [
                'ok' => false,
                'message' => 'Customer account has no email address.',
            ];
        }

        if (! MailConfig::isConfigured()) {
            return [
                'ok' => false,
                'message' => 'SMTP is not configured. Configure SMTP settings before sending emails.',
            ];
        }

        try {
            $payload = $this->buildEmailPayload($order, (string) $order->status);
            Mail::to($email)->send(new OrderStatusMail($payload));

            $latestLog = $order->statusLogs()
                ->where('to_status', $order->status)
                ->first();

            if ($latestLog) {
                $latestLog->update(['email_notified_at' => now()]);
            }

            return [
                'ok' => true,
                'message' => "Status email sent to {$email}.",
            ];
        } catch (\Throwable $e) {
            Log::warning('Admin resend order email failed', [
                'order_id' => $order->id,
                'order_number' => $order->order_number,
                'status' => $order->status,
                'error' => $e->getMessage(),
            ]);

            return [
                'ok' => false,
                'message' => 'Email delivery failed: '.$e->getMessage(),
            ];
        }
    }

    /**
     * Build strictly customer-safe English email data (never includes admin_notes, shipment_error, or internal flags).
     *
     * @return array<string, mixed>
     */
    private function buildEmailPayload(Order $order, string $status): array
    {
        $hasAwb = filled($order->awb_number);
        $trackingUrl = $hasAwb ? 'https://www.delhivery.com/track-v2/package/'.$order->awb_number : null;
        $isPrepaidPaid = $order->payment_method !== 'cod'
            && $order->payment_status === Order::PAYMENT_STATUS_PAID;

        $copy = match ($status) {
            Order::STATUS_CONFIRMED => [
                'subject' => "Order Confirmed - #{$order->order_number} | VIZORA FOODS",
                'badge' => 'Order Confirmed',
                'headline' => 'Thank you! Your order is confirmed.',
                'intro' => 'We have received your order and our team is preparing your items for dispatch.',
                'show_full_summary' => true,
                'refund_note' => null,
            ],
            Order::STATUS_PACKED => [
                'subject' => "Order Packed & Ready for Dispatch - #{$order->order_number} | VIZORA FOODS",
                'badge' => 'Order Packed',
                'headline' => 'Your order has been packed.',
                'intro' => 'Your parcel has been handed over for courier pickup with Delhivery. You can track live updates using the link below.',
                'show_full_summary' => false,
                'refund_note' => null,
            ],
            Order::STATUS_SHIPPED => [
                'subject' => "Out for Delivery - Order #{$order->order_number} | VIZORA FOODS",
                'badge' => 'In Transit / Out for Delivery',
                'headline' => 'Your order is on the way!',
                'intro' => 'Your VIZORA FOODS shipment is moving through the Delhivery network and will reach your doorstep soon.',
                'show_full_summary' => false,
                'refund_note' => null,
            ],
            Order::STATUS_DELIVERED => [
                'subject' => "Order Delivered - #{$order->order_number} | VIZORA FOODS",
                'badge' => 'Delivered',
                'headline' => 'Your order has been delivered.',
                'intro' => 'Your order was successfully delivered. We hope you enjoy our fresh spices and groceries!',
                'show_full_summary' => false,
                'refund_note' => null,
            ],
            Order::STATUS_CANCELLED => [
                'subject' => "Order Cancelled - #{$order->order_number} | VIZORA FOODS",
                'badge' => 'Order Cancelled',
                'headline' => 'Your order has been cancelled.',
                'intro' => 'This order has been cancelled and will not be dispatched.',
                'show_full_summary' => false,
                'refund_note' => $isPrepaidPaid
                    ? 'Since this was a prepaid order, your refund will be processed by our team shortly.'
                    : null,
            ],
            Order::STATUS_DELIVERY_FAILED => [
                'subject' => "Delivery Attempt Unsuccessful - Order #{$order->order_number} | VIZORA FOODS",
                'badge' => 'Delivery Update',
                'headline' => 'We missed you during delivery.',
                'intro' => 'The courier partner could not complete the delivery attempt for your shipment. They may re-attempt delivery soon — please keep your phone reachable.',
                'show_full_summary' => false,
                'refund_note' => null,
            ],
            Order::STATUS_RTO => [
                'subject' => "Shipment Returning to Origin - Order #{$order->order_number} | VIZORA FOODS",
                'badge' => 'Shipment Returned',
                'headline' => 'Your shipment is returning to our warehouse.',
                'intro' => 'After unsuccessful delivery attempts or refusal, the courier has initiated a return to origin for this parcel.',
                'show_full_summary' => false,
                'refund_note' => $isPrepaidPaid
                    ? 'Since this was a prepaid order, your refund will be processed by our team once the return is completed.'
                    : null,
            ],
            default => [
                'subject' => "Order Update - #{$order->order_number} | VIZORA FOODS",
                'badge' => 'Order Update',
                'headline' => "Your order status is now {$order->status_label}.",
                'intro' => 'You can view the latest status and details in your account.',
                'show_full_summary' => false,
                'refund_note' => null,
            ],
        };

        $items = [];
        foreach (is_array($order->items) ? $order->items : [] as $item) {
            $qty = max(1, (int) ($item['qty'] ?? 1));
            $price = (int) ($item['price'] ?? 0);
            $items[] = [
                'name' => (string) ($item['name'] ?? 'Item'),
                'unit' => (string) ($item['unit'] ?? $item['weight'] ?? ''),
                'qty' => $qty,
                'line_total' => $qty * $price,
            ];
        }

        $addressParts = array_filter([
            $order->address,
            filled($order->landmark) ? 'Near '.$order->landmark : null,
            $order->city,
            $order->state,
            $order->pincode,
        ]);

        return [
            'subject' => $copy['subject'],
            'badge' => $copy['badge'],
            'headline' => $copy['headline'],
            'intro' => $copy['intro'],
            'show_full_summary' => $copy['show_full_summary'],
            'refund_note' => $copy['refund_note'],
            'customer_name' => (string) $order->customer_name,
            'order_number' => (string) $order->order_number,
            'status_label' => Order::STATUSES[$status] ?? ucfirst($status),
            'payment_label' => $order->payment_label,
            'awb_number' => $order->awb_number,
            'tracking_url' => $trackingUrl,
            'location' => $order->delhivery_location,
            'reason' => $order->status_reason,
            'items' => $items,
            'subtotal' => (int) $order->subtotal,
            'delivery_fee' => (int) $order->delivery_fee,
            'total_amount' => (int) $order->total_amount,
            'full_address' => implode(', ', $addressParts),
            'account_url' => url('/account'),
        ];
    }
}

