<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('application_dashboard', function (Blueprint $table) {
            $table->unsignedInteger('min_artist_page_rankings')->default(3)->after('max_artist_releases');
        });
    }

    public function down(): void
    {
        Schema::table('application_dashboard', function (Blueprint $table) {
            $table->dropColumn('min_artist_page_rankings');
        });
    }
};
