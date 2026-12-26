<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * @var array<string, string>
     */
    private array $names = [
        'fa-folder' => 'folder',
        'fa-folder-open' => 'folder-open',
        'fa-folder-tree' => 'folder-tree',
        'fa-box-archive' => 'archive-box',
        'fa-record-vinyl' => 'disc',
        'fa-compact-disc' => 'disc-3',
        'fa-music' => 'musical-note',
        'fa-headphones' => 'headphones',
        'fa-microphone' => 'microphone',
        'fa-guitar' => 'guitar',
        'fa-star' => 'star',
        'fa-heart' => 'heart',
        'fa-fire' => 'fire',
        'fa-crown' => 'crown',
    ];

    /**
     * An icon added by hand keeps its old name and draws as a folder until it is renamed
     * in the admin panel.
     */
    public function up(): void
    {
        foreach ($this->names as $fontAwesome => $flux) {
            DB::table('crate_icons')->where('icon', $fontAwesome)->update(['icon' => $flux]);
        }
    }

    public function down(): void
    {
        foreach ($this->names as $fontAwesome => $flux) {
            DB::table('crate_icons')->where('icon', $flux)->update(['icon' => $fontAwesome]);
        }
    }
};
