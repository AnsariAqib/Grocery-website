<?php

namespace App\Models;

use App\Events\OrderStatusChanged;
use App\Services\CouponService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class Order extends Model
{
    use SoftDeletes;

    public const MAX_TRACKING_SCANS = 30;

    public const STATUS_PENDING = 'pending';
    public const STATUS_CONFIRMED = 'confirmed';
    public const STATUS_PACKED = 'packed';
    public const STATUS_SHIPPED = 'shipped';
    public const STATUS_DELIVERY_FAILED = 'delivery_failed';
    public const STATUS_DELIVERED = 'delivered';
    public const STATUS_RTO = 'rto';
    public const STATUS_CANCELLED = 'cancelled';

    public const STATUSES = [
        self::STATUS_PENDING => 'Pending',
        self::STATUS_CONFIRMED => 'Confirmed',
        self::STATUS_PACKED => 'Packed',
        self::STATUS_SHIPPED => 'Out for Delivery',
        self::STATUS_DELIVERY_FAILED => 'Delivery Failed',
        self::STATUS_DELIVERED => 'Delivered',
        self::STATUS_RTO => 'Returned to Origin (RTO)',
        self::STATUS_CANCELLED => 'Cancelled / Rejected',
    ];

    public const TERMINAL_STATUSES = [
        self::STATUS_DELIVERED,
        self::STATUS_RTO,
        self::STATUS_CANCELLED,
    ];

    /**
     * Forward-only lifecycle graph.
     * Note: `shipped` <-> `delivery_failed` allows courier re-attempts before final delivery or RTO.
     *
     * @var array<string, list<string>>
     */
    public const ALLOWED_TRANSITIONS = [
        self::STATUS_PENDING => [
            self::STATUS_CONFIRMED,
            self::STATUS_PACKED,
            self::STATUS_SHIPPED,
            self::STATUS_DELIVERY_FAILED,
            self::STATUS_DELIVERED,
            self::STATUS_RTO,
            self::STATUS_CANCELLED,
        ],
        self::STATUS_CONFIRMED => [
            self::STATUS_PACKED,
            self::STATUS_SHIPPED,
            self::STATUS_DELIVERY_FAILED,
            self::STATUS_DELIVERED,
            self::STATUS_RTO,
            self::STATUS_CANCELLED,
        ],
        self::STATUS_PACKED => [
            self::STATUS_SHIPPED,
            self::STATUS_DELIVERY_FAILED,
            self::STATUS_DELIVERED,
            self::STATUS_RTO,
            self::STATUS_CANCELLED,
        ],
        self::STATUS_SHIPPED => [
            self::STATUS_DELIVERY_FAILED,
            self::STATUS_DELIVERED,
            self::STATUS_RTO,
        ],
        self::STATUS_DELIVERY_FAILED => [
            self::STATUS_SHIPPED,
            self::STATUS_DELIVERED,
            self::STATUS_RTO,
        ],
        self::STATUS_DELIVERED => [],
        self::STATUS_RTO => [],
        self::STATUS_CANCELLED => [],
    ];

    public const PAYMENT_STATUS_UNPAID = 'unpaid';
    public const PAYMENT_STATUS_PAID = 'paid';
    public const PAYMENT_STATUS_FAILED = 'failed';
    public const PAYMENT_STATUS_REFUNDED = 'refunded';
    public const PAYMENT_STATUS_EXPIRED = 'expired';

    public const PAYMENT_METHODS = [
        'cod' => 'Cash on Delivery',
        'razorpay' => 'Online Payment (Razorpay)',
        'card' => 'Credit / Debit Card',
    ];

    protected $fillable = [
        'order_number',
        'user_id',
        'customer_name',
        'customer_email',
        'customer_phone',
        'phone',
        'address',
        'landmark',
        'city',
        'state',
        'seller_state',
        'pincode',
        'payment_method',
        'payment_status',
        'items',
        'mrp_total',
        'subtotal',
        'discount_total',
        'coupon_id',
        'coupon_code',
        'coupon_discount',
        'gst_type',
        'gst_rate',
        'taxable_amount',
        'cgst_amount',
        'sgst_amount',
        'igst_amount',
        'gst_total',
        'delivery_fee',
        'total_amount',
        'status',
        'awb_number',
        'courier_name',
        'delhivery_status',
        'delhivery_status_type',
        'delhivery_location',
        'tracking_scans',
        'shipment_error',
        'status_reason',
        'admin_notes',
        'confirmed_at',
        'packed_at',
        'shipped_at',
        'delivered_at',
        'cancelled_at',
        'last_tracked_at',
    ];

    protected $casts = [
        'items' => 'array',
        'tracking_scans' => 'array',
        'mrp_total' => 'integer',
        'subtotal' => 'integer',
        'discount_total' => 'integer',
        'coupon_discount' => 'integer',
        'gst_rate' => 'float',
        'taxable_amount' => 'float',
        'cgst_amount' => 'float',
        'sgst_amount' => 'float',
        'igst_amount' => 'float',
        'gst_total' => 'float',
        'delivery_fee' => 'integer',
        'total_amount' => 'integer',
        'confirmed_at' => 'datetime',
        'packed_at' => 'datetime',
        'shipped_at' => 'datetime',
        'delivered_at' => 'datetime',
        'cancelled_at' => 'datetime',
        'last_tracked_at' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function coupon(): BelongsTo
    {
        return $this->belongsTo(Coupon::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function latestPayment(): HasOne
    {
        return $this->hasOne(Payment::class)->latestOfMany();
    }

    public function statusLogs(): HasMany
    {
        return $this->hasMany(OrderStatusLog::class)->latest('created_at')->latest('id');
    }

    public static function generateOrderNumber(): string
    {
        do {
            $code = 'VZ-'.random_int(100000, 999999);
        } while (self::withTrashed()->where('order_number', $code)->exists());

        return $code;
    }

    public function getStatusLabelAttribute(): string
    {
        return self::STATUSES[$this->status] ?? ucfirst((string) $this->status);
    }

    public function getPaymentLabelAttribute(): string
    {
        return self::PAYMENT_METHODS[$this->payment_method] ?? strtoupper((string) $this->payment_method);
    }

    public function notificationEmail(): ?string
    {
        $email = trim((string) ($this->customer_email ?: $this->user?->email ?? ''));

        return $email !== '' ? strtolower($email) : null;
    }

    public function getNeedsRefundReviewAttribute(): bool
    {
        return $this->needsRefundReview();
    }

    public function needsRefundReview(): bool
    {
        return $this->payment_status === self::PAYMENT_STATUS_PAID
            && in_array($this->status, [self::STATUS_CANCELLED, self::STATUS_RTO], true);
    }

    public function isTerminal(): bool
    {
        return in_array($this->status, self::TERMINAL_STATUSES, true);
    }

    public function canTransitionTo(string $targetStatus): bool
    {
        if (! array_key_exists($targetStatus, self::STATUSES)) {
            return false;
        }

        if ($this->status === $targetStatus || $this->isTerminal()) {
            return false;
        }

        return in_array($targetStatus, self::ALLOWED_TRANSITIONS[$this->status] ?? [], true);
    }

    /**
     * Forward-only lifecycle transition with row locking and audit logging.
     * Returns false when the status is unchanged, terminal, or disallowed.
     *
     * @param  array<string, mixed>  $meta
     * @param  array<string, mixed>  $extraAttributes
     */
    public function transitionTo(
        string $status,
        string $source,
        ?string $reason = null,
        array $meta = [],
        array $extraAttributes = [],
        ?int $actorUserId = null
    ): bool {
        if (! array_key_exists($status, self::STATUSES)) {
            throw new InvalidArgumentException("Invalid order status: {$status}");
        }

        return DB::transaction(function () use ($status, $source, $reason, $meta, $extraAttributes, $actorUserId): bool {
            /** @var self $locked */
            $locked = self::withTrashed()->whereKey($this->getKey())->lockForUpdate()->firstOrFail();

            if (! $locked->canTransitionTo($status)) {
                return false;
            }

            $fromStatus = (string) $locked->status;
            $updates = $this->prepareStatusAttributes($locked, $status, $reason, $extraAttributes);

            $locked->update($updates);

            $log = OrderStatusLog::create([
                'order_id' => $locked->id,
                'user_id' => $actorUserId,
                'from_status' => $fromStatus,
                'to_status' => $status,
                'source' => $source,
                'reason' => filled($reason) ? trim((string) $reason) : null,
                'meta' => $meta !== [] ? $meta : null,
                'created_at' => now(),
            ]);

            $this->syncFromLocked($locked);

            if ($status === self::STATUS_CANCELLED) {
                app(CouponService::class)->releaseForOrder($locked);
            }

            $orderId = $locked->id;
            $logId = $log->id;
            DB::afterCommit(function () use ($orderId, $logId, $fromStatus, $status, $source): void {
                OrderStatusChanged::dispatch($orderId, $logId, $fromStatus, $status, $source);
            });

            return true;
        });
    }

    /**
     * Super Admin override transition (allows moving out of terminal states or backwards).
     * Requires a non-empty reason and always writes an audit log entry.
     * When reopening a terminal (cancelled/rto) order back to pending/confirmed,
     * resets stale courier fields (awb_number, shipment_error, tracking snapshots) so a fresh shipment can be created.
     *
     * @param  array<string, mixed>  $meta
     * @param  array<string, mixed>  $extraAttributes
     */
    public function forceTransitionTo(
        string $status,
        int $adminUserId,
        string $reason,
        array $meta = [],
        array $extraAttributes = []
    ): bool {
        if (! array_key_exists($status, self::STATUSES)) {
            throw new InvalidArgumentException("Invalid order status: {$status}");
        }

        $cleanReason = trim($reason);
        if ($cleanReason === '') {
            throw new InvalidArgumentException('A reason is required for a Super Admin status override.');
        }

        return DB::transaction(function () use ($status, $adminUserId, $cleanReason, $meta, $extraAttributes): bool {
            /** @var self $locked */
            $locked = self::withTrashed()->whereKey($this->getKey())->lockForUpdate()->firstOrFail();

            if ($locked->status === $status) {
                return false;
            }

            $fromStatus = (string) $locked->status;
            $reopeningFromTerminal = in_array($fromStatus, [self::STATUS_CANCELLED, self::STATUS_RTO], true)
                && in_array($status, [self::STATUS_PENDING, self::STATUS_CONFIRMED], true);

            if ($reopeningFromTerminal) {
                if (filled($locked->awb_number)) {
                    $meta['previous_awb'] = $locked->awb_number;
                }
                $extraAttributes = array_merge([
                    'awb_number' => null,
                    'shipment_error' => null,
                    'delhivery_status' => null,
                    'delhivery_status_type' => null,
                    'delhivery_location' => null,
                    'tracking_scans' => null,
                    'packed_at' => null,
                    'shipped_at' => null,
                    'delivered_at' => null,
                    'cancelled_at' => null,
                    'last_tracked_at' => null,
                ], $extraAttributes);

                if ($locked->trashed()) {
                    $locked->restore();
                    $meta['restored_from_archive'] = true;
                }
            }

            $updates = $this->prepareStatusAttributes($locked, $status, $cleanReason, $extraAttributes);

            $locked->update($updates);

            OrderStatusLog::create([
                'order_id' => $locked->id,
                'user_id' => $adminUserId,
                'from_status' => $fromStatus,
                'to_status' => $status,
                'source' => OrderStatusLog::SOURCE_SUPER_ADMIN_OVERRIDE,
                'reason' => $cleanReason,
                'meta' => $meta !== [] ? $meta : null,
                'created_at' => now(),
            ]);

            $this->syncFromLocked($locked);

            return true;
        });
    }

    /**
     * Update Delhivery raw tracking snapshot without changing orders.status.
     *
     * @param  array<string, mixed>  $attributes
     */
    public function recordTrackingSnapshot(array $attributes): void
    {
        if (isset($attributes['tracking_scans']) && is_array($attributes['tracking_scans'])) {
            $attributes['tracking_scans'] = self::capTrackingScans($attributes['tracking_scans']);
        }

        DB::transaction(function () use ($attributes): void {
            /** @var self $locked */
            $locked = self::withTrashed()->whereKey($this->getKey())->lockForUpdate()->firstOrFail();
            $locked->update($attributes);
            $this->syncFromLocked($locked);
        });
    }

    /**
     * Keep only the latest N tracking scans to keep JSON column size bounded.
     *
     * @param  array<int, mixed>  $scans
     * @return array<int, mixed>
     */
    public static function capTrackingScans(array $scans, int $limit = self::MAX_TRACKING_SCANS): array
    {
        $list = array_values($scans);

        if (count($list) <= $limit) {
            return $list;
        }

        return array_slice($list, -$limit);
    }

    public function whatsappUrl(): string
    {
        $digits = preg_replace('/\D+/', '', (string) $this->phone);
        if (strlen($digits) === 10) {
            $digits = '91'.$digits;
        }

        $statusText = $this->status_label;
        $message = "Hello {$this->customer_name}, update for your VIZORA FOODS Order {$this->order_number}: Status is *{$statusText}*.";
        if (filled($this->status_reason)) {
            $message .= " Note: {$this->status_reason}";
        }

        return 'https://wa.me/'.$digits.'?text='.rawurlencode($message);
    }

    /**
     * @param  array<string, mixed>  $extraAttributes
     * @return array<string, mixed>
     */
    private function prepareStatusAttributes(self $locked, string $status, ?string $reason, array $extraAttributes): array
    {
        $updates = $extraAttributes;
        $updates['status'] = $status;

        if (isset($updates['tracking_scans']) && is_array($updates['tracking_scans'])) {
            $updates['tracking_scans'] = self::capTrackingScans($updates['tracking_scans']);
        }

        if (filled($reason)) {
            $updates['status_reason'] = trim((string) $reason);
        }

        $now = now();

        if ($status === self::STATUS_CONFIRMED && ! $locked->confirmed_at && ! isset($updates['confirmed_at'])) {
            $updates['confirmed_at'] = $now;
        }
        if ($status === self::STATUS_PACKED && ! $locked->packed_at && ! isset($updates['packed_at'])) {
            $updates['packed_at'] = $now;
        }
        if ($status === self::STATUS_SHIPPED && ! $locked->shipped_at && ! isset($updates['shipped_at'])) {
            $updates['shipped_at'] = $now;
        }
        if ($status === self::STATUS_DELIVERED) {
            if (! $locked->delivered_at && ! isset($updates['delivered_at'])) {
                $updates['delivered_at'] = $now;
            }
            // Keep COD payment_status consistent whether delivered by Delhivery or Super Admin override
            if ($locked->payment_method === 'cod' && $locked->payment_status !== self::PAYMENT_STATUS_PAID && ! isset($updates['payment_status'])) {
                $updates['payment_status'] = self::PAYMENT_STATUS_PAID;
            }
        }
        if ($status === self::STATUS_CANCELLED && ! $locked->cancelled_at && ! isset($updates['cancelled_at'])) {
            $updates['cancelled_at'] = $now;
        }

        return $updates;
    }

    private function syncFromLocked(self $locked): void
    {
        $this->setRawAttributes($locked->getAttributes(), true);
        $this->exists = $locked->exists;
    }
}
