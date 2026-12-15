<?php

namespace App\Console\Commands;

use App\Actions\Artists\RebuildArtistPage;
use App\Models\Artist;
use App\Models\ArtistPage;
use Illuminate\Console\Command;

class RebuildArtistPages extends Command
{
    protected $signature = 'artist-pages:rebuild {--all : Rebuild every artist with a public record, not only the stale ones}';

    protected $description = 'Rebuild community artist pages from public rankings, tier lists and reviews';

    public function handle(): int
    {
        $artistIds = ($this->option('all')
            ? Artist::query()->withCommunityRecords()->reorder()->pluck('id')->merge(ArtistPage::query()->pluck('artist_id'))
            : ArtistPage::query()->stale()->pluck('artist_id'))->unique()->values();

        Artist::withTrashed()
            ->whereKey($artistIds)
            ->reorder()
            ->lazyById()
            ->each(fn (Artist $artist) => (new RebuildArtistPage)->handle($artist));

        $this->components->info("Rebuilt {$artistIds->count()} artist pages.");

        return self::SUCCESS;
    }
}
