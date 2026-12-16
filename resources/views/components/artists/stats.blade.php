@props(['page', 'contributors' => collect()])

<ul class="flex flex-wrap justify-center sm:justify-start gap-x-4 gap-y-1 text-xs text-zinc-500">
    <li><i class="fa-solid fa-ranking-star text-primary-icon mr-1"></i>{{ number_format($page->public_rankings_count) }} {{ Str::plural('ranking', $page->public_rankings_count) }}</li>

    @if ($page->public_tierlists_count)
        <li><i class="fa-solid fa-layer-group text-primary-icon mr-1"></i>{{ number_format($page->public_tierlists_count) }} {{ Str::plural('tier list', $page->public_tierlists_count) }}</li>
    @endif

    @if ($page->public_reviews_count)
        <li><i class="fa-solid fa-pen-nib text-primary-icon mr-1"></i>{{ number_format($page->public_reviews_count) }} {{ Str::plural('review', $page->public_reviews_count) }}</li>
    @endif

    <li>
        <x-artists.contributors :page="$page" :contributors="$contributors" />
    </li>

    @if (! is_null($page->average_review_stars))
        <li><i class="fa-solid fa-star text-primary-icon mr-1"></i>{{ $page->average_review_stars }}/10 from reviews</li>
    @endif

    @if ($page->built_at)
        <li>
            <i class="fa-regular fa-clock mr-1"></i>Updated
            <time datetime="{{ $page->built_at->toIso8601String() }}">{{ $page->built_at->diffForHumans() }}</time>
        </li>
    @endif
</ul>
