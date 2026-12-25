<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->string('payment_method')->default('paypal')->change();
            $table->string('razorpay_order_id', 64)->nullable()->unique();
            $table->string('razorpay_payment_id', 64)->nullable()->unique();
            $table->string('razorpay_signature', 128)->nullable();
        });

        Schema::create('razorpay_payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('razorpay_order_id', 64)->unique();
            $table->string('razorpay_payment_id', 64)->nullable()->unique();
            $table->string('razorpay_signature', 128)->nullable();
            $table->unsignedBigInteger('amount');
            $table->string('currency', 3);
            $table->json('snapshot');
            $table->string('status', 20)->default('created');
            $table->foreignId('order_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();
            $table->index(['user_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('razorpay_payments');
        Schema::table('orders', function (Blueprint $table) {
            $table->dropUnique(['razorpay_order_id']);
            $table->dropUnique(['razorpay_payment_id']);
            $table->dropColumn(['razorpay_order_id', 'razorpay_payment_id', 'razorpay_signature']);
            $table->enum('payment_method', ['paypal'])->default('paypal')->change();
        });
    }
};
