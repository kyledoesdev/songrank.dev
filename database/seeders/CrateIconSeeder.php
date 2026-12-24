<?php

namespace Database\Seeders;

use App\Models\CrateIcon;
use Illuminate\Database\Seeder;

class CrateIconSeeder extends Seeder
{
    /**
     * Names of Flux icons: Heroicons, or one of our own in resources/views/flux/icon.
     *
     * @var list<array{name: string, icon: string}>
     */
    protected array $icons = [
        ['name' => 'Folder', 'icon' => 'folder'],
        ['name' => 'Open Folder', 'icon' => 'folder-open'],
        ['name' => 'Folder Tree', 'icon' => 'folder-tree'],
        ['name' => 'Archive', 'icon' => 'archive-box'],
        ['name' => 'Vinyl', 'icon' => 'disc'],
        ['name' => 'Compact Disc', 'icon' => 'disc-3'],
        ['name' => 'Music', 'icon' => 'musical-note'],
        ['name' => 'Headphones', 'icon' => 'headphones'],
        ['name' => 'Microphone', 'icon' => 'microphone'],
        ['name' => 'Guitar', 'icon' => 'guitar'],
        ['name' => 'Star', 'icon' => 'star'],
        ['name' => 'Heart', 'icon' => 'heart'],
        ['name' => 'Fire', 'icon' => 'fire'],
        ['name' => 'Crown', 'icon' => 'crown'],
    ];

    /**
     * Only seeds an empty table, so a re-run never undoes what was arranged in
     * the admin panel.
     */
    public function run(): void
    {
        if (CrateIcon::query()->exists()) {
            return;
        }

        foreach ($this->icons as $position => $icon) {
            CrateIcon::query()->create([...$icon, 'position' => $position]);
        }
    }
}
