<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('order_items', function (Blueprint $table) {
            $table->id();

            $table->foreignId('order_id')
                ->constrained()
                ->restrictOnDelete();

            $table->string('item_type', 30);
            $table->string('item_key', 191);

            $table->foreignId('hosting_package_id')
                ->nullable()
                ->constrained()
                ->restrictOnDelete();

            $table->string('domain_name', 253)->nullable();
            $table->string('description', 255);

            $table->unsignedSmallInteger('period_months');

            $table->char('currency', 3);
            $table->unsignedBigInteger('unit_price_minor');
            $table->unsignedBigInteger('total_minor');

            $table->unsignedBigInteger('renewal_price_minor')
                ->nullable();

            $table->string('provider', 50);

            $table->char('provider_currency', 3)->nullable();

            $table->unsignedBigInteger('provider_cost_minor')
                ->nullable();

            $table->decimal('exchange_rate', 20, 10)
                ->nullable();

            $table->json('configuration')->nullable();

            $table->string('fulfillment_status', 30)
                ->default('pending');

            $table->timestamp('fulfilled_at')->nullable();

            $table->timestamps();

            $table->unique(['order_id', 'item_key']);
            $table->index(['item_type', 'fulfillment_status']);
            $table->index('domain_name');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('order_items');
    }
};
