<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cart_items', function (Blueprint $table) {
            $table->id();

            $table->foreignId('cart_id')
                ->constrained()
                ->cascadeOnDelete();

            $table->string('item_type', 30);
            $table->string('item_key', 191);

            $table->foreignId('hosting_package_id')
                ->nullable()
                ->constrained()
                ->restrictOnDelete();

            $table->string('domain_name', 253)->nullable();
            $table->string('description', 255);

            $table->unsignedSmallInteger('period_months')
                ->default(12);

            $table->unsignedBigInteger('unit_price_minor');

            $table->unsignedBigInteger('renewal_price_minor')
                ->nullable();

            $table->json('configuration')->nullable();

            $table->timestamp('price_checked_at')->nullable();

            $table->timestamps();

            $table->unique(['cart_id', 'item_key']);
            $table->index('item_type');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cart_items');
    }
};
