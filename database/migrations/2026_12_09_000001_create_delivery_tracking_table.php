<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->unsignedSmallInteger('expected_delivery_days')->default(5);
        });

        Schema::create('delivery_tracking', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('status', 50);
            $table->string('current_location')->nullable();
            $table->text('notes')->nullable();
            $table->timestamp('tracked_at')->useCurrent();
            $table->timestamps();
            $table->index(['order_id', 'tracked_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('delivery_tracking');
        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn('expected_delivery_days');
        });
    }
};
