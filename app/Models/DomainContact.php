<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DomainContact extends Model
{
    protected $guarded = ['*'];

    protected $hidden = [
        'contact_details',
    ];

    protected function casts(): array
    {
        return [
            'contact_details' => 'encrypted:array',
            'is_default' => 'boolean',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function domainRegistrations(): HasMany
    {
        return $this->hasMany(DomainRegistration::class);
    }
}
