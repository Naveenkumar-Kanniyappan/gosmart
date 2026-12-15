<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('wholesale_orders', function (Blueprint $table) {
            $table->foreignId('buyer_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('paypal_order_id', 64)->nullable();
            $table->string('paypal_capture_id', 64)->nullable();
            $table->string('currency', 3)->nullable();
            $table->unique(['paypal_order_id', 'seller_id']);
        });
    }

    public function down(): void
    {
        Schema::table('wholesale_orders', function (Blueprint $table) {
            $table->dropUnique(['paypal_order_id', 'seller_id']);
            $table->dropConstrainedForeignId('buyer_id');
            $table->dropColumn(['paypal_order_id', 'paypal_capture_id', 'currency']);
        });
    }
};
