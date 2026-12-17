<?php

namespace App\Models;

use App\Enums\CommerceItemType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CartItem extends Model
{
    protected $guarded = ['*'];

    protected function casts(): array
    {
        return [
            'item_type' => CommerceItemType::class,
            'period_months' => 'integer',
            'unit_price_minor' => 'integer',
            'renewal_price_minor' => 'integer',
            'configuration' => 'array',
            'price_checked_at' => 'datetime',
        ];
    }

    public function cart(): BelongsTo
    {
        return $this->belongsTo(Cart::class);
    }

    public function hostingPackage(): BelongsTo
    {
        return $this->belongsTo(HostingPackage::class);
    }
}
