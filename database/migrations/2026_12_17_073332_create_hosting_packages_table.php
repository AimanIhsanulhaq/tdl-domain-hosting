<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('hosting_packages', function (Blueprint $table) {
            $table->id();

            $table->string('name', 150);
            $table->string('slug', 150)->unique();
            $table->text('description')->nullable();

            $table->string('provider', 50)->default('manual');
            $table->string('provider_package', 150)->nullable();

            $table->char('currency', 3);
            $table->unsignedBigInteger('price_minor');
            $table->unsignedBigInteger('renewal_price_minor')->nullable();

            $table->unsignedSmallInteger('billing_period_months')
                ->default(12);

            $table->json('features')->nullable();

            $table->boolean('is_active')->default(false);
            $table->unsignedInteger('sort_order')->default(0);

            $table->timestamps();

            $table->index(['is_active', 'sort_order']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('hosting_packages');
    }
};
