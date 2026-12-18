<?php

namespace App\Models;

use App\Enums\CommerceItemType;
use App\Enums\FulfillmentStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class OrderItem extends Model
{
    protected $guarded = ['*'];

    protected $hidden = [
        'provider_cost_minor',
        'provider_currency',
        'exchange_rate',
        'configuration',
    ];

    protected function casts(): array
    {
        return [
            'item_type' => CommerceItemType::class,
            'fulfillment_status' => FulfillmentStatus::class,
            'period_months' => 'integer',
            'unit_price_minor' => 'integer',
            'total_minor' => 'integer',
            'renewal_price_minor' => 'integer',
            'provider_cost_minor' => 'integer',
            'exchange_rate' => 'decimal:10',
            'configuration' => 'array',
            'fulfilled_at' => 'datetime',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function hostingPackage(): BelongsTo
    {
        return $this->belongsTo(HostingPackage::class);
    }

    public function domainRegistration(): HasOne
    {
        return $this->hasOne(DomainRegistration::class);
    }

    public function hostingAccount(): HasOne
    {
        return $this->hasOne(HostingAccount::class);
    }
    
}
