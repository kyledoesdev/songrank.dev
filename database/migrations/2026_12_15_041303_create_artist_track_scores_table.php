<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('artist_track_scores', function (Blueprint $table) {
            $table->id();
            $table->foreignId('artist_page_id')->constrained()->cascadeOnDelete();
            $table->char('track_key', 40);
            $table->string('title');
            $table->string('spotify_song_id');
            $table->string('cover')->nullable();
            $table->unsignedInteger('position');
            $table->decimal('score', 5, 4);
            $table->decimal('mean_percentile', 5, 4);
            $table->decimal('spread', 5, 4);
            $table->unsignedInteger('appearances');
            $table->unsignedInteger('top_ten_count');
            $table->unsignedInteger('top_ten_eligible');
            $table->unsignedInteger('bottom_ten_count');
            $table->unsignedInteger('first_count');
            $table->timestamps();

            $table->unique(['artist_page_id', 'track_key']);
            $table->index(['artist_page_id', 'position']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('artist_track_scores');
    }
};
