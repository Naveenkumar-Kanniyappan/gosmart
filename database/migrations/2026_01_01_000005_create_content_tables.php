<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('banners', function (Blueprint $t) {
            $t->id();
            $t->string('title')->nullable();
            $t->string('image');
            $t->string('link')->nullable();
            $t->unsignedSmallInteger('sort_order')->default(0);
            $t->boolean('status')->default(true);
            $t->timestamps();
        });

        Schema::create('testimonials', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->text('message');
            $t->string('image')->nullable();
            $t->unsignedTinyInteger('rating')->default(5);
            $t->boolean('status')->default(true);
            $t->timestamps();
        });

        Schema::create('settings', function (Blueprint $t) {
            $t->id();
            $t->string('site_name')->default('Gosgmart');
            $t->string('logo')->nullable();
            $t->string('footer_logo')->nullable();
            $t->string('theme_color', 7)->default('#0d6efd');
            $t->string('contact_email')->nullable();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('settings');
        Schema::dropIfExists('testimonials');
        Schema::dropIfExists('banners');
    }
};
