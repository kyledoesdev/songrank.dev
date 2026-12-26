<div>
    @if ($this->page)
        @php
            $artist = $this->page->artist;
        @endphp

        @if ($hidden)
            <div class="flex justify-end">
                <button type="button" wire:click="show" class="text-xs font-medium text-primary-icon cursor-pointer">
                    <flux:icon.star variant="mini" class="icon-inline mr-1" /> Show this month's spotlight
                </button>
            </div>
        @else
            <section
                @guest x-data="{ open: true }" x-show="open" @endguest
                class="relative overflow-hidden rounded-xl bg-ink text-white shadow-md"
                aria-label="Spotlight"
            >
                <img
                    src="{{ spotify_image($artist->artist_img, 640) }}"
                    alt=""
                    fetchpriority="high"
                    class="absolute inset-0 h-full w-full object-cover opacity-40"
                >
                <div class="absolute inset-0 bg-linear-to-r from-black/90 via-black/60 to-transparent"></div>

                <button
                    type="button"
                    @auth wire:click="hide" @else x-on:click="open = false" @endauth
                    class="absolute right-3 top-3 z-10 h-8 w-8 rounded-full bg-white/15 hover:bg-white/25 cursor-pointer"
                    aria-label="Hide the spotlight"
                >
                    <flux:icon.x-mark variant="mini" class="icon-inline" />
                </button>

                <div class="relative grid gap-5 p-5 sm:p-8 md:grid-cols-2">
                    <div class="space-y-3">
                        <p class="text-xs font-semibold uppercase tracking-wide text-white/70">
                            <flux:icon.star variant="mini" class="icon-inline mr-1" />
                            {{ $this->page->rankings_this_month > 0 ? 'Most ranked this month' : 'Most ranked of all time' }}
                        </p>

                        <h2 class="text-3xl sm:text-4xl font-bold">{{ $artist->artist_name }}</h2>

                        <p class="text-sm text-white/80" data-spotlight-count="{{ $this->page->rankings_this_month > 0 ? $this->page->rankings_this_month : $this->page->public_rankings_count }}">
                            @if ($this->page->rankings_this_month > 0)
                                {{ number_format($this->page->rankings_this_month) }} {{ Str::plural('ranking', $this->page->rankings_this_month) }} this month,
                                {{ number_format($this->page->public_rankings_count) }} in all
                            @else
                                {{ number_format($this->page->public_rankings_count) }} {{ Str::plural('ranking', $this->page->public_rankings_count) }}
                                by {{ number_format($this->page->rankers_count) }} {{ Str::plural('person', $this->page->rankers_count) }}
                            @endif
                        </p>

                        <div class="flex flex-wrap gap-2 pt-1">
                            <a href="{{ $artist->pageRoute() }}" class="btn-primary mx-0 px-4 py-2 text-sm font-semibold">
                                See the community order
                            </a>
                            <x-artists.cta :artist="$artist" class="bg-white/15 hover:bg-white/25 text-white shadow-none" />
                        </div>
                    </div>

                    @if ($this->topTracks->isNotEmpty())
                        <ol class="space-y-2 self-center">
                            @foreach ($this->topTracks as $track)
                                <li wire:key="spotlight-track-{{ $track->id }}" class="flex items-center gap-3">
                                    <span class="w-5 text-right text-sm font-bold text-white/70">{{ $track->position }}</span>
                                    <div class="flex-1 min-w-0">
                                        <p class="truncate text-sm font-medium">{{ $track->title }}</p>
                                        <div class="mt-1 h-1.5 rounded-full bg-white/10">
                                            <div class="h-1.5 rounded-full bg-green-300/80" style="width: {{ round($track->score * 100) }}%"></div>
                                        </div>
                                    </div>
                                </li>
                            @endforeach
                        </ol>
                    @endif
                </div>
            </section>
        @endif
    @endif
</div>
