<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('wholesale_business_name', 150)->nullable()->after('phone');
            $table->string('wholesale_buyer_status', 20)->nullable()->after('wholesale_business_name');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['wholesale_business_name', 'wholesale_buyer_status']);
        });
    }
};
