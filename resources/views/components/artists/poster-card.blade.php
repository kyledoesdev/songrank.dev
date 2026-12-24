@props(['page', 'eager' => false])

@php
    $artist = $page->artist;
@endphp

<a
    href="{{ $artist->pageRoute() }}"
    wire:navigate
    {{ $attributes->class(['group relative block aspect-[3/4] overflow-hidden rounded-lg bg-gray-200 shadow-md']) }}
>
    <img
        src="{{ spotify_image($artist->artist_img, 320) }}"
        srcset="{{ spotify_image($artist->artist_img, 320) }} 320w, {{ $artist->artist_img }} 640w"
        sizes="(min-width: 1024px) 25vw, 50vw"
        width="320"
        height="427"
        loading="{{ $eager ? 'eager' : 'lazy' }}"
        decoding="async"
        alt="{{ $artist->artist_name }}"
        class="absolute inset-0 h-full w-full object-cover transition-transform duration-300 group-hover:scale-105"
    >
    <div class="absolute inset-0 bg-linear-to-t from-black/85 via-black/20 to-transparent"></div>

    <span class="absolute left-2 top-2 rounded-full bg-black/60 px-2 py-0.5 text-[10px] font-bold text-white backdrop-blur-sm">
        <flux:icon.ranking-star variant="mini" class="icon-inline mr-0.5" />{{ short_number($page->public_rankings_count) }}
    </span>

    <div class="absolute inset-x-0 bottom-0 p-2.5 text-white">
        <p class="truncate text-sm font-bold">{{ $artist->artist_name }}</p>
        <p class="truncate text-[11px] text-white/75">
            {{ number_format($page->public_rankings_count) }} {{ Str::plural('ranking', $page->public_rankings_count) }}
            by {{ number_format($page->rankers_count) }} {{ Str::plural('person', $page->rankers_count) }}
        </p>

        @if ($page->topTrack)
            <p class="mt-1.5 truncate rounded bg-black/40 px-1.5 py-0.5 text-[11px]">
                <span class="font-bold text-green-300">#1</span> {{ $page->topTrack->title }}
            </p>
        @endif
    </div>
</a>
