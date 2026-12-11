<?php

namespace App\Listeners;

use App\Events\OrderStatusChanged;
use App\Models\OrderStatusLog;
use App\Services\OrderNotificationService;

class SendOrderStatusEmailListener
{
    public function handle(OrderStatusChanged $event): void
    {
        if ($event->source === OrderStatusLog::SOURCE_SUPER_ADMIN_OVERRIDE) {
            return;
        }

        if (! in_array($event->toStatus, OrderNotificationService::NOTIFIABLE_STATUSES, true)) {
            return;
        }

        $orderId = $event->orderId;
        $logId = $event->logId;

        dispatch(function () use ($orderId, $logId): void {
            app(OrderNotificationService::class)->sendForLog($orderId, $logId);
        })->afterResponse();
    }
}

