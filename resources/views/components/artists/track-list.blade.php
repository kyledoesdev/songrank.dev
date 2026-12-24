@props(['tracks', 'rankings'])

@php
    $preview = config('artist-pages.page.tracks_preview');
@endphp

<x-card x-data="{ all: false }">
    <x-card.header class="flex items-center justify-between gap-3">
        <h2 class="font-semibold text-gray-800">
            <flux:icon.numbered-list variant="mini" class="icon-inline text-primary-icon mr-1" />
            Community order
        </h2>

        <x-artists.methodology />
    </x-card.header>

    @if ($tracks->isEmpty())
        <p class="p-6 text-sm text-zinc-500 text-center">Not enough overlap between rankings to order the songs yet.</p>
    @else
        <ol class="divide-y divide-gray-100">
            @foreach ($tracks as $track)
                <li
                    wire:key="track-{{ $track->id }}"
                    class="flex items-center gap-3 px-4 py-2"
                    @if ($loop->index >= $preview) x-show="all" x-cloak @endif
                >
                    <span class="w-6 shrink-0 text-right text-sm font-semibold text-zinc-500">{{ $track->position }}</span>

                    @if ($track->cover)
                        <img
                            src="{{ spotify_image($track->cover, 64) }}"
                            alt=""
                            width="40"
                            height="40"
                            loading="lazy"
                            class="w-10 h-10 shrink-0 rounded-md object-cover border border-zinc-200"
                        >
                    @endif

                    <div class="flex-1 min-w-0">
                        <p class="text-sm font-medium text-zinc-800 truncate" title="{{ $track->title }}">{{ $track->title }}</p>

                        <div class="mt-1 h-1.5 w-full rounded-full bg-gray-100">
                            <div
                                class="h-1.5 rounded-full bg-purple-400"
                                style="width: {{ round($track->score * 100) }}%"
                                role="img"
                                aria-label="Score {{ round($track->score * 100) }} out of 100"
                            ></div>
                        </div>

                        <p class="mt-1 text-[11px] text-zinc-400">
                            In {{ $track->appearances }} of {{ $rankings }} rankings
                            @if ($track->top_ten_eligible)
                                <span class="mx-1">|</span> top 10 in {{ $track->top_ten_count }} of {{ $track->top_ten_eligible }}
                            @endif
                        </p>
                    </div>
                </li>
            @endforeach
        </ol>

        @if ($tracks->count() > $preview)
            <x-card.footer class="text-center">
                <button
                    type="button"
                    class="text-sm font-medium text-primary-icon cursor-pointer"
                    x-on:click="all = ! all"
                    x-text="all ? 'Show fewer' : 'Show all {{ $tracks->count() }} songs'"
                ></button>
            </x-card.footer>
        @endif
    @endif
</x-card>
