<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('hosting_accounts', function (Blueprint $table) {
            $table->id();

            $table->uuid('uuid')->unique();

            $table->foreignId('order_item_id')
                ->unique()
                ->constrained()
                ->restrictOnDelete();

            $table->foreignId('hosting_package_id')
                ->constrained()
                ->restrictOnDelete();

            $table->string('environment', 20);

            $table->string('provider', 50)
                ->default('manual');

            $table->string('provider_server', 100)
                ->nullable();

            $table->string('provider_reference', 191)
                ->nullable();

            $table->string('provider_package', 150)
                ->nullable();

            $table->string('domain_name', 253);

            $table->string('account_username', 100)
                ->nullable();

            $table->string('control_panel_url', 500)
                ->nullable();

            $table->string('status', 30)
                ->default('pending');

            $table->uuid('provisioning_key')->unique();

            $table->unsignedSmallInteger('billing_period_months');

            $table->boolean('auto_renew')->default(false);

            $table->unsignedInteger('provisioning_attempts')
                ->default(0);

            $table->string('failure_code', 100)->nullable();

            $table->timestamp('last_attempt_at')->nullable();
            $table->timestamp('last_synced_at')->nullable();

            $table->timestamp('activated_at')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->timestamp('suspended_at')->nullable();
            $table->timestamp('terminated_at')->nullable();

            $table->timestamps();

            $table->unique(
                [
                    'provider',
                    'environment',
                    'provider_server',
                    'provider_reference',
                ],
                'hosting_accounts_provider_unique'
            );

            $table->index(['environment', 'domain_name']);
            $table->index(['status', 'expires_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('hosting_accounts');
    }
};
