<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('invoices', function (Blueprint $table) {
            $table->id();

            $table->uuid('uuid')->unique();

            $table->foreignId('order_id')
                ->unique()
                ->constrained()
                ->restrictOnDelete();

            $table->string('invoice_number', 50)
                ->unique();

            $table->string('environment', 20);

            $table->string('status', 30)
                ->default('draft');

            $table->char('currency', 3);

            $table->unsignedBigInteger('subtotal_minor');

            $table->unsignedBigInteger('discount_minor')
                ->default(0);

            $table->unsignedBigInteger('tax_minor')
                ->default(0);

            $table->unsignedBigInteger('total_minor');

            $table->unsignedBigInteger('refunded_amount_minor')
                ->default(0);

            $table->longText('billing_details');

            $table->longText('seller_details');

            $table->json('line_items');

            $table->timestamp('issued_at')->nullable();
            $table->timestamp('due_at')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->timestamp('voided_at')->nullable();

            $table->timestamps();

            $table->index(['environment', 'status']);
            $table->index(['status', 'issued_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('invoices');
    }
};
