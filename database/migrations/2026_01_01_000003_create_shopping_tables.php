<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('cart_items', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->foreignId('product_id')->constrained()->cascadeOnDelete();
            $t->foreignId('variant_id')->nullable()->constrained('product_variants')->cascadeOnDelete();
            $t->unsignedInteger('qty')->default(1);
            $t->timestamps();
            $t->unique(['user_id', 'product_id', 'variant_id']);
        });

        Schema::create('wishlist_items', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->foreignId('product_id')->constrained()->cascadeOnDelete();
            $t->timestamps();
            $t->unique(['user_id', 'product_id']);
        });

        Schema::create('user_addresses', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->string('address_line1');
            $t->string('address_line2')->nullable();
            $t->string('postal_code', 6);
            $t->boolean('is_default')->default(false);
            $t->timestamps();
        });

        Schema::create('pincode_zones', function (Blueprint $t) {
            $t->string('pincode', 6)->primary();
            $t->string('zone_type', 50)->default('Standard');
            $t->unsignedSmallInteger('delivery_days')->default(5);
            $t->decimal('shipping_charge', 8, 2)->default(0);
            $t->string('delivery_slots')->default('16:00-18:00,19:00-21:30');
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pincode_zones');
        Schema::dropIfExists('user_addresses');
        Schema::dropIfExists('wishlist_items');
        Schema::dropIfExists('cart_items');
    }
};
