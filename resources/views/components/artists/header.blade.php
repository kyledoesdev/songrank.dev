@props(['artist', 'page', 'tracks', 'contributors'])

<x-card class="p-4 sm:p-6">
    <div class="flex flex-col sm:flex-row items-center sm:items-start gap-4 text-center sm:text-left">
        <div class="shrink-0 flex flex-col items-center gap-2">
            <img
                src="{{ spotify_image($artist->artist_img, 320) }}"
                alt="{{ $artist->artist_name }}"
                width="128"
                height="128"
                fetchpriority="high"
                class="w-24 h-24 lg:w-32 lg:h-32 shrink-0 rounded-full object-cover border border-zinc-200 shadow-sm"
            >

            <x-spotify-logo :url="$artist->spotifyUrl()" />
        </div>

        <div class="flex-1 min-w-0 space-y-2">
            <h1 class="text-2xl lg:text-3xl font-bold text-zinc-800 truncate">{{ $artist->artist_name }}</h1>

            <p class="text-sm text-zinc-600">
                The community's order of {{ possessive($artist->artist_name) }} songs, from
                {{ number_format($page->public_rankings_count) }} {{ Str::plural('ranking', $page->public_rankings_count) }}.
                @if ($tracks->isNotEmpty())
                    Fans put {{ $tracks->take(3)->pluck('title')->join(', ', ' and ') }} at the top.
                @endif
            </p>

            <x-artists.stats :page="$page" :contributors="$contributors" />

            <div x-intersect:leave="sticky = true" x-intersect:enter="sticky = false" class="pt-1">
                <x-artists.cta :artist="$artist" />
            </div>
        </div>
    </div>
</x-card>
