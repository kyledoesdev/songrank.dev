@use('App\Enums\CrateEntityType')
@use('App\Enums\Artists\RankingsInterval')

@php
    $artist = $page->artist;
@endphp

<div class="py-4">
    <article class="w-full max-w-6xl mx-auto space-y-4 pb-24 sm:pb-0" x-data="{ sticky: false }">
        <x-artists.header :artist="$artist" :page="$page" :tracks="$this->tracks" :contributors="$this->contributors" />

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-4 items-start">
            <div class="lg:col-span-2 space-y-4">
                <x-artists.track-list :tracks="$this->tracks" :rankings="$page->public_rankings_count" />

                @if (count($this->topTenFinishes))
                    <x-card wire:key="chart-top-ten">
                        <x-card.header>
                            <h2 class="font-semibold text-gray-800">
                                <i class="fa-solid fa-chart-bar text-primary-icon mr-1"></i>
                                Most top 10 finishes
                            </h2>
                        </x-card.header>

                        <div class="p-4">
                            <flux:chart :value="$this->topTenFinishes" horizontal class="h-72">
                                <flux:chart.svg>
                                    <flux:chart.bar field="finishes" class="text-purple-400" radius="4" />
                                    <flux:chart.axis axis="y" field="title">
                                        <flux:chart.axis.tick />
                                    </flux:chart.axis>
                                    <flux:chart.axis axis="x" tick-count="4">
                                        <flux:chart.axis.grid />
                                        <flux:chart.axis.tick />
                                    </flux:chart.axis>
                                </flux:chart.svg>

                                <flux:chart.tooltip>
                                    <flux:chart.tooltip.heading field="title" />
                                    <flux:chart.tooltip.value field="finishes" label="Top 10 finishes" />
                                </flux:chart.tooltip>
                            </flux:chart>
                        </div>
                    </x-card>
                @endif

                @if (collect($page->monthly_rankings)->sum('rankings') > 0)
                    <x-card wire:key="chart-monthly" x-data="{ interval: @js(RankingsInterval::MONTH->value) }">
                        <x-card.header class="flex items-center justify-between gap-3">
                            <h2 class="font-semibold text-gray-800">
                                <i class="fa-solid fa-chart-line text-primary-icon mr-1"></i>
                                Rankings over time
                            </h2>

                            <div class="flex gap-1 text-xs" role="group">
                                @foreach (RankingsInterval::cases() as $interval)
                                    <button
                                        type="button"
                                        x-on:click="interval = @js($interval->value)"
                                        x-bind:aria-pressed="interval === @js($interval->value)"
                                        x-bind:class="interval === @js($interval->value) ? 'bg-purple-400 text-ink font-medium' : 'bg-zinc-100 text-zinc-600 hover:bg-zinc-200'"
                                        class="px-3 py-1 rounded-full whitespace-nowrap cursor-pointer transition-colors"
                                        data-rankings-interval="{{ $interval->value }}"
                                    >
                                        {{ $interval->label() }}
                                    </button>
                                @endforeach
                            </div>
                        </x-card.header>

                        <div class="p-4">
                            @foreach (RankingsInterval::cases() as $interval)
                                @php($points = $this->rankingsOverTime[$interval->value])

                                {{-- Mounted fresh on each switch, so every chart draws at full size with its own axis. --}}
                                <template x-if="interval === @js($interval->value)">
                                    <flux:chart :value="$points" class="aspect-[3/1]">
                                        <flux:chart.svg>
                                            @if ($interval->drawsBars())
                                                <flux:chart.bar field="rankings" class="text-purple-400" radius="3" />
                                            @else
                                                <flux:chart.area field="rankings" class="text-purple-200" />
                                                <flux:chart.line field="rankings" class="text-purple-500" />
                                            @endif
                                            <flux:chart.axis axis="x" field="label" :tick-count="$interval->tickCount(count($points))">
                                                <flux:chart.axis.line />
                                                <flux:chart.axis.tick />
                                            </flux:chart.axis>
                                            <flux:chart.axis axis="y" tick-count="3">
                                                <flux:chart.axis.grid />
                                                <flux:chart.axis.tick />
                                            </flux:chart.axis>
                                        </flux:chart.svg>

                                        <flux:chart.tooltip>
                                            <flux:chart.tooltip.heading field="heading" />
                                            <flux:chart.tooltip.value field="rankings" label="Rankings" />
                                        </flux:chart.tooltip>
                                    </flux:chart>
                                </template>
                            @endforeach
                        </div>
                @endif
            </div>

            <x-artists.insights :artist="$artist" :insights="$this->insights" class="lg:sticky lg:top-4" />
        </div>

        @foreach (CrateEntityType::cases() as $kind)
            <livewire:artists.artist-records :page="$page" :kind="$kind" :key="'records-'.$kind->value" />
        @endforeach

        {{-- Sticky call to action on phones, once the one in the header has scrolled away --}}
        <div
            x-show="sticky"
            x-cloak
            x-transition.opacity
            class="fixed inset-x-0 bottom-0 z-40 sm:hidden bg-white shadow-md border-t border-gray-200 pl-3 pr-20 pt-3 pb-[calc(0.75rem+env(safe-area-inset-bottom))]"
        >
            <x-artists.cta :artist="$artist" class="w-full" />
        </div>
    </article>
</div>
