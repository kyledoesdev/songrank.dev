<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('application_dashboard', function (Blueprint $table) {
            $table->boolean('show_environment_badge')->default(true)->after('min_artist_page_rankings');
        });
    }

    public function down(): void
    {
        Schema::table('application_dashboard', function (Blueprint $table) {
            $table->dropColumn('show_environment_badge');
        });
    }
};
