<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payments', function (Blueprint $table) {
            $table->id();

            $table->uuid('uuid')->unique();

            $table->foreignId('order_id')
                ->constrained()
                ->restrictOnDelete();

            $table->string('reference', 100)->unique();

            $table->string('gateway', 50);
            $table->string('environment', 20);

            $table->string('provider_reference', 150)
                ->nullable();

            $table->string('provider_transaction_id', 150)
                ->nullable();

            $table->string('provider_status', 100)
                ->nullable();

            $table->string('status', 30)->default('pending');

            $table->char('currency', 3);
            $table->unsignedBigInteger('amount_minor');

            $table->unsignedBigInteger('captured_amount_minor')
                ->nullable();

            $table->unsignedBigInteger('fee_minor')
                ->nullable();

            $table->unsignedBigInteger('tax_minor')
                ->nullable();

            $table->unsignedBigInteger('net_amount_minor')
                ->nullable();

            $table->unsignedBigInteger('refunded_amount_minor')
                ->default(0);

            $table->string('payment_method', 50)->nullable();

            $table->longText('verification_details')->nullable();

            $table->string('failure_code', 100)->nullable();

            $table->timestamp('verified_at')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->timestamp('failed_at')->nullable();
            $table->timestamp('expires_at')->nullable();

            $table->timestamps();

            $table->unique(
                ['gateway', 'environment', 'provider_reference'],
                'payments_provider_reference_unique'
            );

            $table->unique(
                ['gateway', 'environment', 'provider_transaction_id'],
                'payments_provider_transaction_unique'
            );

            $table->index(['order_id', 'status']);
            $table->index(['status', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payments');
    }
};
