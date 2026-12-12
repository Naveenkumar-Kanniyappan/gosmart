<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('wholesale_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('business_name', 150);
            $table->string('contact_name', 100);
            $table->string('email');
            $table->string('phone', 30);
            $table->text('products');
            $table->string('estimated_quantity', 100);
            $table->text('delivery_location');
            $table->text('notes')->nullable();
            $table->enum('status', ['pending', 'approved', 'rejected'])->default('pending');
            $table->text('admin_notes')->nullable();
            $table->timestamps();
            $table->index(['status', 'created_at']);
        });

        Schema::create('wholesale_seller_profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('store_name', 150);
            $table->text('store_address');
            $table->string('store_image')->nullable();
            $table->timestamps();
        });

        Schema::create('wholesale_categories', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100);
            $table->string('slug')->unique();
            $table->boolean('status')->default(true);
            $table->timestamps();
        });

        Schema::create('wholesale_products', function (Blueprint $table) {
            $table->id();
            $table->foreignId('category_id')->nullable()->constrained('wholesale_categories')->nullOnDelete();
            $table->string('name');
            $table->string('sku')->unique();
            $table->text('description')->nullable();
            $table->decimal('wholesale_price', 10, 2)->default(0);
            $table->unsignedInteger('minimum_order_quantity')->default(1);
            $table->unsignedInteger('stock')->default(0);
            $table->boolean('status')->default(true);
            $table->timestamps();
            $table->index(['status', 'category_id']);
        });

        Schema::create('wholesale_product_images', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained('wholesale_products')->cascadeOnDelete();
            $table->string('image_path');
            $table->boolean('is_primary')->default(false);
            $table->timestamps();
        });

        Schema::create('wholesale_pricing_tiers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained('wholesale_products')->cascadeOnDelete();
            $table->unsignedInteger('min_quantity');
            $table->unsignedInteger('max_quantity')->nullable();
            $table->decimal('unit_price', 10, 2);
            $table->timestamps();
            $table->index(['product_id', 'min_quantity']);
        });

        Schema::create('wholesale_seller_products', function (Blueprint $table) {
            $table->id();
            $table->foreignId('seller_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('product_id')->constrained('wholesale_products')->cascadeOnDelete();
            $table->timestamps();
            $table->unique(['seller_id', 'product_id']);
        });

        Schema::create('wholesale_orders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('seller_id')->constrained('users')->restrictOnDelete();
            $table->string('order_number')->unique();
            $table->string('customer_name');
            $table->string('customer_email')->nullable();
            $table->string('customer_phone', 30)->nullable();
            $table->text('customer_address')->nullable();
            $table->decimal('subtotal', 10, 2)->default(0);
            $table->enum('status', ['pending', 'processing', 'shipped', 'delivered', 'cancelled'])->default('pending');
            $table->timestamps();
            $table->index(['seller_id', 'status']);
        });

        Schema::create('wholesale_order_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained('wholesale_orders')->cascadeOnDelete();
            $table->foreignId('product_id')->nullable()->constrained('wholesale_products')->nullOnDelete();
            $table->string('product_name');
            $table->string('sku')->nullable();
            $table->unsignedInteger('quantity');
            $table->decimal('unit_price', 10, 2);
            $table->decimal('line_total', 10, 2);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('wholesale_order_items');
        Schema::dropIfExists('wholesale_orders');
        Schema::dropIfExists('wholesale_seller_products');
        Schema::dropIfExists('wholesale_pricing_tiers');
        Schema::dropIfExists('wholesale_product_images');
        Schema::dropIfExists('wholesale_products');
        Schema::dropIfExists('wholesale_categories');
        Schema::dropIfExists('wholesale_seller_profiles');
        Schema::dropIfExists('wholesale_requests');
    }
};
