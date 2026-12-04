<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class Order extends Model
{
    use SoftDeletes;

    public const STATUS_PENDING = 'pending';
    public const STATUS_CONFIRMED = 'confirmed';
    public const STATUS_PACKED = 'packed';
    public const STATUS_SHIPPED = 'shipped';
    public const STATUS_DELIVERED = 'delivered';
    public const STATUS_CANCELLED = 'cancelled';

    public const STATUSES = [
        self::STATUS_PENDING => 'Pending',
        self::STATUS_CONFIRMED => 'Confirmed',
        self::STATUS_PACKED => 'Packed',
        self::STATUS_SHIPPED => 'Out for Delivery',
        self::STATUS_DELIVERED => 'Delivered',
        self::STATUS_CANCELLED => 'Cancelled / Rejected',
    ];

    public const PAYMENT_METHODS = [
        'cod' => 'Cash on Delivery',
        'card' => 'Credit / Debit Card',
    ];

    protected $fillable = [
        'order_number',
        'user_id',
        'customer_name',
        'phone',
        'address',
        'landmark',
        'city',
        'state',
        'pincode',
        'payment_method',
        'items',
        'mrp_total',
        'subtotal',
        'discount_total',
        'delivery_fee',
        'total_amount',
        'status',
        'status_reason',
        'admin_notes',
        'confirmed_at',
        'cancelled_at',
    ];

    protected $casts = [
        'items' => 'array',
        'mrp_total' => 'integer',
        'subtotal' => 'integer',
        'discount_total' => 'integer',
        'delivery_fee' => 'integer',
        'total_amount' => 'integer',
        'confirmed_at' => 'datetime',
        'cancelled_at' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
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
}

