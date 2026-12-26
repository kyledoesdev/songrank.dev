@props(['page', 'contributors' => collect()])

<ul class="flex flex-wrap justify-center sm:justify-start gap-x-4 gap-y-1 text-xs text-zinc-500">
    <li><flux:icon.ranking-star variant="mini" class="icon-inline text-primary-icon mr-1" />{{ number_format($page->public_rankings_count) }} {{ Str::plural('ranking', $page->public_rankings_count) }}</li>

    @if ($page->public_tierlists_count)
        <li><flux:icon.square-3-stack-3d variant="mini" class="icon-inline text-primary-icon mr-1" />{{ number_format($page->public_tierlists_count) }} {{ Str::plural('tier list', $page->public_tierlists_count) }}</li>
    @endif

    @if ($page->public_reviews_count)
        <li><flux:icon.pen-tool variant="mini" class="icon-inline text-primary-icon mr-1" />{{ number_format($page->public_reviews_count) }} {{ Str::plural('review', $page->public_reviews_count) }}</li>
    @endif

    <li>
        <x-artists.contributors :page="$page" :contributors="$contributors" />
    </li>

    @if (! is_null($page->average_review_stars))
        <li><flux:icon.star variant="mini" class="icon-inline text-primary-icon mr-1" />{{ $page->average_review_stars }}/10 from reviews</li>
    @endif

    @if ($page->built_at)
        <li>
            <flux:icon.clock variant="outline" class="icon-inline mr-1" />Updated
            <time datetime="{{ $page->built_at->toIso8601String() }}">{{ $page->built_at->diffForHumans() }}</time>
        </li>
    @endif
</ul>
