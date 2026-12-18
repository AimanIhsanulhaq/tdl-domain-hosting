<?php

namespace App\Models;

use App\Enums\CommerceEnvironment;
use App\Enums\DomainRegistrationStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DomainRegistration extends Model
{
    protected $guarded = ['*'];

    protected $hidden = [
        'contact_snapshot',
        'provider_reference',
        'provider_contact_reference',
        'provisioning_key',
        'failure_code',
    ];

    protected function casts(): array
    {
        return [
            'environment' => CommerceEnvironment::class,
            'status' => DomainRegistrationStatus::class,
            'contact_snapshot' => 'encrypted:array',
            'nameservers' => 'array',
            'registration_years' => 'integer',
            'auto_renew' => 'boolean',
            'privacy_enabled' => 'boolean',
            'registrar_locked' => 'boolean',
            'provisioning_attempts' => 'integer',
            'last_attempt_at' => 'datetime',
            'last_synced_at' => 'datetime',
            'registered_at' => 'datetime',
            'expires_at' => 'datetime',
            'next_retry_at' => 'datetime',
        ];
    }

    public function orderItem(): BelongsTo
    {
        return $this->belongsTo(OrderItem::class);
    }

    public function domainContact(): BelongsTo
    {
        return $this->belongsTo(DomainContact::class);
    }
}
