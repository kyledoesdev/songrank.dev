<?php

use App\Models\Artist;

use function Pest\Laravel\travelTo;

describe('monthly ranking counts', function () {
    it('counts the rankings finished this month', function () {
        travelTo('2026-12-15 12:00:00');
        $artist = Artist::factory()->createOne();
        $finishedOn = ['2026-12-02', '2026-12-10', '2026-11-20', '2026-06-01'];

        collect($finishedOn)->each(fn (string $date) => publicArtistRanking($artist, ['One', 'Two'], ['completed_at' => $date]));

        expect(rebuiltArtistPage($artist)->rankings_this_month)
            ->toBe(collect($finishedOn)->filter(fn (string $date) => str_starts_with($date, '2026-12'))->count());
    });

    it('counts a ranking in the UTC month it was finished in', function () {
        travelTo('2026-12-15 12:00:00');
        $artist = Artist::factory()->createOne();
        publicArtistRanking($artist, ['One', 'Two'], ['completed_at' => '2026-11-30 23:30:00']);

        $page = rebuiltArtistPage($artist);

        expect($page->rankings_this_month)->toBe(0)
            ->and(collect($page->monthly_rankings)->firstWhere('date', '2026-11-01')['rankings'])->toBe(1);
    });

    it('keeps one entry per month, oldest first, ending this month', function () {
        travelTo('2026-12-15 12:00:00');
        $artist = Artist::factory()->createOne();
        publicArtistRanking($artist, ['One', 'Two']);

        $dates = collect(rebuiltArtistPage($artist)->monthly_rankings)->pluck('date');

        expect($dates)->toHaveCount(config('artist-pages.monthly_rankings_months'))
            ->and($dates->last())->toBe(now()->startOfMonth()->toDateString())
            ->and($dates->all())->toBe($dates->sort()->values()->all());
    });

    it('starts a quiet artist at zero once a new month begins', function () {
        travelTo('2026-11-15 12:00:00');
        $artist = Artist::factory()->createOne();
        publicArtistRanking($artist, ['One', 'Two']);

        expect(rebuiltArtistPage($artist)->rankings_this_month)->toBe(1);

        travelTo('2026-12-01 00:05:00');

        expect(rebuiltArtistPage($artist)->rankings_this_month)->toBe(0);
    });
});
