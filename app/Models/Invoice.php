<?php

namespace App\Models;

use App\Enums\CommerceEnvironment;
use App\Enums\InvoiceStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Invoice extends Model
{
    protected $guarded = ['*'];

    protected $hidden = [
        'billing_details',
        'seller_details',
    ];

    protected function casts(): array
    {
        return [
            'environment' => CommerceEnvironment::class,
            'status' => InvoiceStatus::class,
            'subtotal_minor' => 'integer',
            'discount_minor' => 'integer',
            'tax_minor' => 'integer',
            'total_minor' => 'integer',
            'refunded_amount_minor' => 'integer',
            'billing_details' => 'encrypted:array',
            'seller_details' => 'encrypted:array',
            'line_items' => 'array',
            'issued_at' => 'datetime',
            'due_at' => 'datetime',
            'paid_at' => 'datetime',
            'voided_at' => 'datetime',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }
}
