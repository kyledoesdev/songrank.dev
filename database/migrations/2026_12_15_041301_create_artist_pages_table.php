<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('artist_pages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('artist_id')->unique()->constrained()->cascadeOnDelete();
            $table->unsignedInteger('public_rankings_count')->default(0)->index();
            $table->unsignedInteger('public_tierlists_count')->default(0);
            $table->unsignedInteger('public_reviews_count')->default(0);
            $table->unsignedInteger('contributors_count')->default(0);
            $table->unsignedInteger('rankers_count')->default(0);
            $table->decimal('average_review_stars', 3, 1)->nullable();
            $table->decimal('agreement', 5, 4)->nullable()->index();
            $table->unsignedInteger('rankings_this_month')->default(0)->index();
            $table->json('monthly_rankings')->nullable();
            $table->foreignId('typical_ranking_id')->nullable()->constrained('rankings')->nullOnDelete();
            $table->json('insights')->nullable();
            $table->timestamp('last_ranked_at')->nullable()->index();
            $table->timestamp('stale_at')->nullable()->index();
            $table->timestamp('built_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('artist_pages');
    }
};
