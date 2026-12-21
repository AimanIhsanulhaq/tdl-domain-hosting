<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('payment_webhook_events', function (Blueprint $table): void {
            $table->timestamp('next_attempt_at')->nullable();
            $table->index(
                ['gateway', 'environment', 'status', 'next_attempt_at'],
                'payment_webhook_automation_due'
            );
        });

        Schema::table('payments', function (Blueprint $table): void {
            $table->unsignedSmallInteger('reconciliation_attempts')->default(0);
            $table->timestamp('reconciliation_next_at')->nullable();
            $table->string('reconciliation_result', 40)->nullable();
            $table->index(
                ['gateway', 'environment', 'status', 'reconciliation_next_at'],
                'payment_reconciliation_due'
            );
        });
    }

    public function down(): void
    {
        Schema::table('payments', function (Blueprint $table): void {
            $table->dropIndex('payment_reconciliation_due');
            $table->dropColumn([
                'reconciliation_attempts', 'reconciliation_next_at', 'reconciliation_result',
            ]);
        });

        Schema::table('payment_webhook_events', function (Blueprint $table): void {
            $table->dropIndex('payment_webhook_automation_due');
            $table->dropColumn('next_attempt_at');
        });
    }
};
