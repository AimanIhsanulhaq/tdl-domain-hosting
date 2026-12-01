<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('activity_logs', function (Blueprint $table) {
            $table->id();

            // User who performed the action.
            // Keep the log if that user is later deleted.
            $table->foreignId('actor_id')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            // Example: user.created, user.updated, settings.updated
            $table->string('event', 100)->index();

            // Human-readable explanation of the action.
            $table->text('description');

            // Optional reference to the affected model/record.
            $table->nullableMorphs('subject');

            // Additional non-sensitive information.
            $table->json('properties')->nullable();

            // Request information for security investigations.
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();

            $table->timestamps();

            $table->index(['actor_id', 'created_at']);
            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('activity_logs');
    }
};
