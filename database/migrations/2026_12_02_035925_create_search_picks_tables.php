<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('searched_entities', function (Blueprint $table) {
            $table->id();
            $table->string('entity_type');
            $table->string('spotify_id');
            $table->string('name');
            $table->string('cover')->nullable();
            $table->unsignedInteger('release_count')->nullable()->index();
            $table->timestamps();

            $table->unique(['entity_type', 'spotify_id']);
        });

        Schema::create('search_picks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('searched_entity_id')->constrained()->cascadeOnDelete();
            $table->string('domain');
            $table->timestamp('created_at')->nullable();

            $table->index(['domain', 'created_at']);
            $table->index(['searched_entity_id', 'domain']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('search_picks');
        Schema::dropIfExists('searched_entities');
    }
};
