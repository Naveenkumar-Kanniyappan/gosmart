<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('settings', function (Blueprint $table) {
            $table->string('custom_font_name', 60)->nullable()->after('font_family');
            $table->string('custom_font_path', 255)->nullable()->after('custom_font_name');
        });
    }

    public function down(): void
    {
        Schema::table('settings', function (Blueprint $table) {
            $table->dropColumn(['custom_font_name', 'custom_font_path']);
        });
    }
};
