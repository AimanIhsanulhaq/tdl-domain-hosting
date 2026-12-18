<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('domain_registrations', function (Blueprint $table) {
            $table->id();

            $table->uuid('uuid')->unique();

            $table->foreignId('order_item_id')
                ->unique()
                ->constrained()
                ->restrictOnDelete();

            $table->foreignId('domain_contact_id')
                ->nullable()
                ->constrained()
                ->nullOnDelete();

            $table->string('domain_name', 253);

            $table->string('environment', 20);
            $table->string('registrar', 50);

            $table->string('provider_reference', 191)
                ->nullable();

            $table->string('provider_contact_reference', 191)
                ->nullable();

            $table->string('status', 30)
                ->default('pending');

            $table->string('provider_status', 100)
                ->nullable();

            $table->uuid('provisioning_key')->unique();

            $table->unsignedSmallInteger('registration_years')
                ->default(1);

            $table->longText('contact_snapshot');

            $table->json('nameservers')->nullable();

            $table->boolean('auto_renew')->default(false);

            $table->boolean('privacy_enabled')->nullable();

            $table->boolean('registrar_locked')->nullable();

            $table->unsignedInteger('provisioning_attempts')
                ->default(0);

            $table->string('failure_code', 100)->nullable();

            $table->timestamp('last_attempt_at')->nullable();
            $table->timestamp('last_synced_at')->nullable();

            $table->timestamp('registered_at')->nullable();
            $table->timestamp('expires_at')->nullable();

            $table->timestamp('next_retry_at')->nullable();

            $table->timestamps();

            $table->unique(
                ['registrar', 'environment', 'provider_reference'],
                'domain_registrations_provider_unique'
            );

            $table->index(['environment', 'domain_name']);
            $table->index(['status', 'next_retry_at']);
            $table->index(['status', 'expires_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('domain_registrations');
    }
};
