<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('application_dashboard', function (Blueprint $table) {
            $table->string('site_description', 160)->nullable()->after('seo_terms');
            $table->json('organization_profiles')->nullable()->after('site_description');
            $table->json('founder_profiles')->nullable()->after('organization_profiles');
        });

        DB::table('application_dashboard')->update([
            'site_description' => 'SongRank turns any Spotify artist, playlist or podcast into a ranked list by comparing two songs at a time. Make tier lists and review music too.',
            'organization_profiles' => json_encode([
                'https://github.com/kyledoesdev/songrank.dev',
            ]),
            'founder_profiles' => json_encode([
                'https://kyledoes.dev',
                'https://github.com/kyledoesdev',
                'https://x.com/kyledoesdev',
            ]),
        ]);
    }

    public function down(): void
    {
        Schema::table('application_dashboard', function (Blueprint $table) {
            $table->dropColumn(['site_description', 'organization_profiles', 'founder_profiles']);
        });
    }
};
