<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payment_webhook_events', function (Blueprint $table) {
            $table->id();

            $table->string('gateway', 50);
            $table->string('environment', 20);

            $table->string('event_hash', 64);

            $table->string('event_type', 150)
                ->nullable();

            $table->string('provider_reference', 150)
                ->nullable();

            $table->longText('payload');

            $table->string('status', 30)
                ->default('pending');

            $table->unsignedInteger('attempts')
                ->default(0);

            $table->text('last_error')
                ->nullable();

            $table->timestamp('received_at');

            $table->timestamp('processed_at')
                ->nullable();

            $table->timestamps();

            $table->unique(
                ['gateway', 'environment', 'event_hash'],
                'payment_webhook_events_unique'
            );

            $table->index(['gateway', 'provider_reference']);

            $table->index(['status', 'received_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payment_webhook_events');
    }
};