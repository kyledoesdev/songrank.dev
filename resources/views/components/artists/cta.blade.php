@use('App\Enums\RankingType')

@props(['artist'])

<a
    href="{{ route('rankings.create', ['type' => RankingType::ARTIST->value, 'artist' => $artist->artist_id]) }}"
    {{ $attributes->class(['btn-primary inline-flex items-center justify-center gap-2 mx-0 px-4 py-2 text-sm font-semibold']) }}
>
    <flux:icon.ranking-star variant="mini" class="icon-inline" />
    Rank {{ $artist->artist_name }} yourself
</a>
