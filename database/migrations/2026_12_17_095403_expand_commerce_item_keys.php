<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('cart_items', function (Blueprint $table) {
            $table->string('item_key', 320)->change();
        });

        Schema::table('order_items', function (Blueprint $table) {
            $table->string('item_key', 320)->change();
        });
    }

    public function down(): void
    {
        Schema::table('cart_items', function (Blueprint $table) {
            $table->string('item_key', 191)->change();
        });

        Schema::table('order_items', function (Blueprint $table) {
            $table->string('item_key', 191)->change();
        });
    }
};
