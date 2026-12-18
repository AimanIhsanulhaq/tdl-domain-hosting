<?php

namespace App\Models;

use App\Enums\CommerceEnvironment;
use App\Enums\HostingAccountStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HostingAccount extends Model
{
    protected $guarded = ['*'];

    protected $hidden = [
        'provider_server',
        'provider_reference',
        'provider_package',
        'provisioning_key',
        'failure_code',
    ];

    protected function casts(): array
    {
        return [
            'environment' => CommerceEnvironment::class,
            'status' => HostingAccountStatus::class,
            'billing_period_months' => 'integer',
            'auto_renew' => 'boolean',
            'provisioning_attempts' => 'integer',
            'last_attempt_at' => 'datetime',
            'last_synced_at' => 'datetime',
            'activated_at' => 'datetime',
            'expires_at' => 'datetime',
            'suspended_at' => 'datetime',
            'terminated_at' => 'datetime',
        ];
    }

    public function orderItem(): BelongsTo
    {
        return $this->belongsTo(OrderItem::class);
    }

    public function hostingPackage(): BelongsTo
    {
        return $this->belongsTo(HostingPackage::class);
    }
}
