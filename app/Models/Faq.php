<?php

namespace App\Models;

use App\Support\Publishable;
use Illuminate\Database\Eloquent\Model;

class Faq extends Model
{
    use Publishable;

    protected $fillable = [
        'question',
        'answer',
        'sort_order',
        'is_active',
    ];

    protected $casts = [
        'sort_order' => 'integer',
        'is_active' => 'boolean',
    ];
}

