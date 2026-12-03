<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Inquiry extends Model
{
    use HasFactory;

    public const STATUS_NEW = 'new';
    public const STATUS_RESOLVED = 'resolved';

    public const STATUSES = [
        self::STATUS_NEW => 'New',
        self::STATUS_RESOLVED => 'Resolved',
    ];

    public const TYPES = [
        'retail' => 'Retail Store',
        'b2b' => 'B2B Supply',
        'dealership' => 'Dealership / Brand',
    ];

    protected $fillable = [
        'name',
        'phone',
        'email',
        'company',
        'industry',
        'inquiry_type',
        'product_name',
        'category',
        'message',
        'status',
        'admin_notes',
    ];

    public function whatsappUrl(): string
    {
        $digits = preg_replace('/\D+/', '', (string) $this->phone);
        if (strlen($digits) === 10) {
            $digits = '91'.$digits;
        }

        $text = "Hello {$this->name}, thank you for contacting VIZORA FOODS regarding your inquiry.";

        return 'https://wa.me/'.$digits.'?text='.rawurlencode($text);
    }
}
