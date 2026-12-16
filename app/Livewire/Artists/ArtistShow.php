<?php

namespace App\Livewire\Artists;

use App\Enums\Artists\ArtistInsightType;
use App\Enums\Artists\RankingsInterval;
use App\Models\Artist;
use App\Models\ArtistPage;
use App\Models\ArtistTrackScore;
use App\Models\User;
use App\Seo\CommunityArtistPage;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Livewire\Attributes\Computed;
use Livewire\Component;

class ArtistShow extends Component
{
    public ArtistPage $page;

    public function mount(string $spotifyId, ?string $slug = null): void
    {
        $artist = Artist::query()
            ->where('artist_id', $spotifyId)
            ->where('is_podcast', false)
            ->firstOrFail();

        $this->page = $artist->page()->published()->firstOrFail();
        $this->page->setRelation('artist', $artist);

        if ($slug !== ($artist->slug() ?: null)) {
            throw new HttpResponseException(redirect($artist->pageRoute(), 301));
        }

        (new CommunityArtistPage)->handle($this->page, $this->tracks);
    }

    /**
     * Rankings over time at each interval, from the first whole quarter in range so quarters and quarter labels line up.
     *
     * @return array<string, list<array{label: string, heading: string, rankings: int}>>
     */
    #[Computed]
    public function rankingsOverTime(): array
    {
        $months = collect($this->page->monthly_rankings ?? [])
            ->map(fn (array $point) => ['month' => Carbon::parse($point['date']), 'rankings' => $point['rankings']])
            ->skipUntil(fn (array $point) => $point['month']->month % 3 === 1);

        return collect(RankingsInterval::cases())
            ->mapWithKeys(fn (RankingsInterval $interval) => [$interval->value => $months
                ->groupBy(fn (array $point) => $interval->axisLabel($point['month']))
                ->map(fn (Collection $points, string $label) => [
                    'label' => $label,
                    'heading' => $interval->heading($points->first()['month']),
                    'rankings' => $points->sum('rankings'),
                ])
                ->values()
                ->all()])
            ->all();
    }

    /**
     * @return Collection<int, User>
     */
    #[Computed]
    public function contributors(): Collection
    {
        return User::query()
            ->forArtistPageContributors($this->page->artist, config('artist-pages.page.contributors_shown'))
            ->get();
    }

    /**
     * @return Collection<int, ArtistTrackScore>
     */
    #[Computed]
    public function tracks(): Collection
    {
        return ArtistTrackScore::query()->forArtistPage($this->page)->get();
    }

    /**
     * @return Collection<int, array{type: ArtistInsightType, track: ?ArtistTrackScore, numbers: array<string, int|float>}>
     */
    #[Computed]
    public function insights(): Collection
    {
        $tracks = $this->tracks->keyBy('track_key');

        return collect($this->page->insights)->map(fn (array $insight) => [
            'type' => ArtistInsightType::from($insight['type']),
            'track' => ! is_null($insight['track_key']) ? $tracks->get($insight['track_key']) : null,
            'numbers' => $insight['numbers'],
        ]);
    }

    /**
     * @return list<array{title: string, finishes: int}>
     */
    #[Computed]
    public function topTenFinishes(): array
    {
        return $this->tracks
            ->where('top_ten_count', '>', 0)
            ->sortByDesc('top_ten_count')
            ->take(config('artist-pages.page.top_ten_chart'))
            ->map(fn (ArtistTrackScore $track) => ['title' => Str::limit($track->title, 18), 'finishes' => $track->top_ten_count])
            ->values()
            ->all();
    }

    public function render()
    {
        return view('livewire.artists.artist-show');
    }
}
