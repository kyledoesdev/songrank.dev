@use('App\Enums\Artists\ChartPeriod')

<div>
    <x-card>
        <x-card.header class="flex items-center justify-between gap-3">
            <h2 class="font-semibold text-gray-800">
                <flux:icon.chart-bar variant="mini" class="icon-inline text-primary-icon mr-1" />
                Top artists
            </h2>

            <div class="flex gap-1 text-xs">
                @foreach (ChartPeriod::cases() as $case)
                    <button
                        type="button"
                        wire:click="setPeriod('{{ $case->value }}')"
                        aria-pressed="{{ $period === $case ? 'true' : 'false' }}"
                        @class([
                            'px-3 py-1 rounded-full whitespace-nowrap cursor-pointer transition-colors',
                            'bg-purple-400 text-ink font-medium' => $period === $case,
                            'bg-zinc-100 text-zinc-600 hover:bg-zinc-200' => $period !== $case,
                        ])
                    >
                        {{ $case->label() }}
                    </button>
                @endforeach
            </div>
        </x-card.header>

        @if ($this->pages->isEmpty())
            <p class="p-6 text-center text-sm text-zinc-500">Nobody has ranked an artist this month yet.</p>
        @else
            <ol class="divide-y divide-gray-100">
                @foreach ($this->pages as $page)
                    @php
                        $artist = $page->artist;
                        $bars = $this->bars($page);
                    @endphp

                    <li wire:key="chart-{{ $period->value }}-{{ $page->getKey() }}" class="flex items-center gap-3 px-4 py-3">
                        <span class="w-6 shrink-0 text-right text-sm font-bold text-zinc-500">{{ $loop->iteration }}</span>

                        <a href="{{ $artist->pageRoute() }}" wire:navigate class="flex flex-1 min-w-0 items-center gap-3">
                            <img
                                src="{{ spotify_image($artist->artist_img, 160) }}"
                                alt=""
                                width="48"
                                height="48"
                                loading="lazy"
                                class="w-12 h-12 shrink-0 rounded-full object-cover border border-zinc-200"
                            >
                            <span class="min-w-0">
                                <span class="block truncate text-sm font-semibold text-zinc-800">{{ $artist->artist_name }}</span>
                                @if ($page->topTrack)
                                    <span class="block truncate text-xs text-zinc-500">#1 {{ $page->topTrack->title }}</span>
                                @endif
                            </span>
                        </a>

                        @if (array_sum($bars) > 0)
                            <div class="hidden md:block shrink-0">
                                <flux:chart :value="$bars" class="w-20 h-8" aria-hidden="true">
                                    <flux:chart.svg gutter="0">
                                        <flux:chart.bar class="text-purple-300" radius="2" />
                                    </flux:chart.svg>
                                </flux:chart>
                                <span class="sr-only">Rankings in each of the last {{ count($bars) }} months: {{ implode(', ', $bars) }}</span>
                            </div>
                        @endif

                        <span @class([
                            'shrink-0 rounded-full px-2 py-0.5 text-[11px] font-semibold whitespace-nowrap',
                            'bg-green-100 text-green-700' => $page->rankings_this_month > 0,
                            'bg-gray-100 text-zinc-400' => $page->rankings_this_month === 0,
                        ])>
                            +{{ $page->rankings_this_month }} this month
                        </span>

                        <ul class="hidden sm:flex shrink-0 gap-3 text-xs text-zinc-500">
                            <li title="Rankings"><flux:icon.ranking-star variant="mini" class="icon-inline mr-1" />{{ short_number($page->public_rankings_count) }}</li>
                            <li title="Tier lists"><flux:icon.square-3-stack-3d variant="mini" class="icon-inline mr-1" />{{ short_number($page->public_tierlists_count) }}</li>
                            <li title="Reviews"><flux:icon.pen-tool variant="mini" class="icon-inline mr-1" />{{ short_number($page->public_reviews_count) }}</li>
                            <li title="People who ranked"><flux:icon.users variant="mini" class="icon-inline mr-1" />{{ short_number($page->rankers_count) }}</li>
                        </ul>
                    </li>
                @endforeach
            </ol>

            @if ($this->canLoadMore)
                <x-card.footer class="text-center">
                    <button type="button" wire:click="loadMore" class="btn-primary text-sm px-3">
                        <flux:icon.plus variant="mini" class="icon-inline mr-1" /> Load more
                    </button>
                </x-card.footer>
            @endif
        @endif
    </x-card>
</div>
