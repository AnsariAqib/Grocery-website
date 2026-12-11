<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OrderStatusLog extends Model
{
    public const SOURCE_SYSTEM = 'system';
    public const SOURCE_CHECKOUT = 'checkout';
    public const SOURCE_RAZORPAY = 'razorpay';
    public const SOURCE_DELHIVERY_SHIPMENT = 'delhivery_shipment';
    public const SOURCE_DELHIVERY_WEBHOOK = 'delhivery_webhook';
    public const SOURCE_DELHIVERY_SYNC = 'delhivery_sync';
    public const SOURCE_CUSTOMER_CANCEL = 'customer_cancel';
    public const SOURCE_ADMIN = 'admin';
    public const SOURCE_SUPER_ADMIN_OVERRIDE = 'super_admin_override';

    public $timestamps = false;

    protected $fillable = [
        'order_id',
        'user_id',
        'from_status',
        'to_status',
        'source',
        'reason',
        'meta',
        'email_notified_at',
        'created_at',
    ];

    protected $casts = [
        'meta' => 'array',
        'email_notified_at' => 'datetime',
        'created_at' => 'datetime',
    ];

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class)->withTrashed();
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}

