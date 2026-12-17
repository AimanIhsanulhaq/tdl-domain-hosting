<?php

namespace App\Models;

use App\Enums\CommerceEnvironment;
use App\Enums\PaymentStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Payment extends Model
{
    protected $guarded = ['*'];

    protected $hidden = [
        'verification_details',
        'provider_reference',
        'provider_transaction_id',
        'fee_minor',
        'tax_minor',
        'net_amount_minor',
        'failure_code',
    ];

    protected function casts(): array
    {
        return [
            'environment' => CommerceEnvironment::class,
            'status' => PaymentStatus::class,
            'amount_minor' => 'integer',
            'captured_amount_minor' => 'integer',
            'fee_minor' => 'integer',
            'tax_minor' => 'integer',
            'net_amount_minor' => 'integer',
            'refunded_amount_minor' => 'integer',
            'verification_details' => 'encrypted:array',
            'verified_at' => 'datetime',
            'paid_at' => 'datetime',
            'failed_at' => 'datetime',
            'expires_at' => 'datetime',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }
}
