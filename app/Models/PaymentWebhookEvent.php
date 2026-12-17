<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PaymentWebhookEvent extends Model
{
    protected $fillable = [
        'gateway',
        'environment',
        'event_hash',
        'event_type',
        'provider_reference',
        'payload',
        'status',
        'attempts',
        'last_error',
        'received_at',
        'processed_at',
    ];

    protected $hidden = [
        'payload',
        'last_error',
    ];

    protected function casts(): array
    {
        return [
            'payload' => 'encrypted',
            'received_at' => 'datetime',
            'processed_at' => 'datetime',
            'attempts' => 'integer',
        ];
    }
}