<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->decimal('subtotal', 10, 2);
            $t->decimal('shipping_charge', 10, 2)->default(0);
            $t->decimal('gst', 10, 2)->default(0);
            $t->decimal('grand_total', 10, 2);
            $t->string('currency', 3)->default('USD');
            $t->enum('status', ['pending', 'processing', 'shipped', 'delivered', 'cancelled'])->default('pending');
            $t->enum('payment_method', ['paypal'])->default('paypal');
            $t->enum('payment_status', ['pending', 'completed', 'failed'])->default('pending');
            $t->string('paypal_order_id')->nullable()->unique();
            $t->string('paypal_capture_id')->nullable()->unique();
            $t->text('shipping_address');
            $t->string('pincode', 6);
            $t->string('delivery_zone', 50)->default('Standard');
            $t->string('delivery_slot', 50)->nullable();
            $t->date('estimated_delivery_date');
            $t->date('actual_delivery_date')->nullable();
            $t->string('customer_phone', 30);
            $t->timestamps();
            $t->index('status');
        });

        Schema::create('order_items', function (Blueprint $t) {
            $t->id();
            $t->foreignId('order_id')->constrained()->cascadeOnDelete();
            $t->foreignId('product_id')->constrained()->restrictOnDelete();
            $t->foreignId('variant_id')->nullable()->constrained('product_variants')->nullOnDelete();
            $t->string('product_name');
            $t->string('variant_label')->nullable();
            $t->unsignedInteger('qty');
            $t->decimal('price', 10, 2);
            $t->timestamps();
        });

        // Records PayPal captures whose order could not be saved, so support
        // can refund or re-issue. Replaces the old "capture then rollback" gap.
        Schema::create('payment_incidents', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $t->string('paypal_order_id');
            $t->string('paypal_capture_id')->nullable();
            $t->decimal('amount', 10, 2)->nullable();
            $t->text('reason');
            $t->boolean('resolved')->default(false);
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payment_incidents');
        Schema::dropIfExists('order_items');
        Schema::dropIfExists('orders');
    }
};
