<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('blog_settings', function (Blueprint $table) {
            $table->id();
            $table->unsignedSmallInteger('posts_per_page');
            $table->unsignedSmallInteger('feed_posts');
            $table->unsignedSmallInteger('words_per_minute');
            $table->unsignedSmallInteger('view_after_seconds');
            $table->json('bots');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('blog_settings');
    }
};
