@use('App\Enums\RankingType')
@use('Illuminate\Support\Facades\Auth')

{{-- Livewire partial: expects $type, $locked, and $placeholder from the including setup view. --}}

<div x-auto-animate>
    @if ($this->rankingLimitReached())
        <x-pro-upgrade-banner class="m-2">
            <h5 class="mt-3 font-semibold text-zinc-800">
                You've reached {{ Auth::user()->rankingLimit() }} rankings
            </h5>

            <p class="mt-2 text-sm text-zinc-600 max-w-lg mx-auto">
                Free accounts can keep up to {{ Auth::user()->rankingLimit() }} rankings. Delete one you're finished with, or go Pro for unlimited rankings of every type.
            </p>

            <x-slot:actions>
                <a href="{{ route('dashboard') }}" class="text-sm px-3 py-2 rounded-lg bg-white border border-zinc-200 hover:border-zinc-300">
                    Manage your rankings
                </a>
            </x-slot:actions>
        </x-pro-upgrade-banner>
    @else
        <x-card.header>
            <h5 class="text-sm text-zinc-600 mb-3">
                Choose a ranking type to get started. Enter in an artist name, or the playlist or show URL.
            </h5>

            <div class="flex flex-col md:flex-row md:items-center md:gap-4">
                <div class="flex flex-wrap gap-2 mb-4 md:mb-0 md:shrink-0">
                    @foreach (RankingType::cases() as $tab)
                        <button
                            type="button"
                            x-data
                            @if (! $locked && $tab !== $type)
                                @click="$dispatch('switch-ranking-type', { type: '{{ $tab->value }}' })"
                            @endif
                            @disabled($locked && $tab !== $type)
                            @class([
                                'flex items-center gap-2 px-4 py-2 rounded-full border-2 transition-all duration-300',
                                'shadow-md cursor-pointer' => $tab === $type,
                                'border-purple-500 bg-purple-100 text-purple-700' => $tab === $type && $tab === RankingType::ARTIST,
                                'border-green-500 bg-green-100 text-green-700' => $tab === $type && $tab === RankingType::PLAYLIST,
                                'border-blue-500 bg-blue-100 text-blue-700' => $tab === $type && $tab === RankingType::SHOW,
                                'border-zinc-200 bg-zinc-100 text-zinc-300 cursor-not-allowed opacity-50' => $locked && $tab !== $type,
                                'border-zinc-300 bg-white text-zinc-500 hover:border-zinc-400 cursor-pointer' => ! $locked && $tab !== $type,
                            ])
                        >
                            <flux:icon :name="$tab->icon()" variant="mini" class="icon-inline" />
                            <span class="font-medium text-sm">{{ $tab->label() }}</span>
                        </button>
                    @endforeach
                </div>

                <div class="flex-1 flex flex-col sm:flex-row items-center w-full space-y-2 sm:space-y-0 sm:space-x-2">
                    <input
                        wire:key="search-input"
                        class="w-full sm:flex-1 p-2 border border-zinc-800 rounded-lg transition-all duration-300 focus:ring-2 focus:ring-blue-400"
                        type="text"
                        placeholder="{{ $placeholder }}"
                        wire:model="searchTerm"
                        wire:keydown.enter="search"
                    />
                    <div class="flex space-x-2">
                        <button
                            type="button"
                            class="btn-primary inline-flex items-center justify-center p-1.5 cursor-pointer transform transition-all duration-300 hover:scale-110 active:scale-95"
                            x-data
                            @click="window.showLoader(); $wire.search().then(() => window.hideLoader())"
                            aria-label="Search"
                        >
                            <flux:icon.magnifying-glass variant="mini" class="icon-inline text-lg text-zinc-800" />
                        </button>
                        <button
                            type="button"
                            class="btn-secondary inline-flex items-center justify-center p-1.5 cursor-pointer transform transition-all duration-300 hover:scale-110 active:scale-95"
                            wire:click="resetSetup"
                            aria-label="Start over"
                        >
                            <flux:icon.rotate-ccw variant="mini" class="icon-inline text-lg text-zinc-800" />
                        </button>
                    </div>
                </div>
            </div>
        </x-card.header>
    @endif
</div>
