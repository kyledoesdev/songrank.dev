@use('App\Enums\Artists\ArtistDirectorySort')

<div>
    <div class="mb-4 bg-white rounded-lg shadow-sm p-4 border border-gray-200 space-y-3">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div class="whitespace-nowrap">
                <h2 class="text-lg font-semibold text-zinc-800">
                    <i class="fa fa-microphone-lines text-primary-icon mr-1"></i>
                    All artists
                </h2>
                <p class="text-xs text-zinc-500 mt-0.5">
                    {{ number_format($this->total) }} {{ Str::plural('artist', $this->total) }} ranked by the community
                </p>
            </div>

            <form wire:submit="performSearch" class="flex items-center gap-2 w-full sm:w-auto">
                <div class="relative flex-1 sm:flex-none sm:w-80">
                    <i class="fa fa-magnifying-glass absolute left-3 top-1/2 -translate-y-1/2 text-zinc-400 text-sm"></i>
                    <input
                        class="w-full pl-9 pr-3 py-2 text-sm border border-zinc-300 rounded-full transition-all duration-300 focus:ring-2 focus:ring-purple-400 focus:border-purple-400 focus:outline-none"
                        type="text"
                        placeholder="Search artists"
                        wire:model="search"
                    />
                </div>

                <button
                    type="submit"
                    class="btn-primary px-3 py-1.5 cursor-pointer transform transition-all duration-300 hover:scale-110 active:scale-95"
                    title="Search"
                >
                    <i class="fa fa-magnifying-glass mt-1"></i>
                </button>

                <button
                    type="button"
                    class="btn-secondary px-3 py-1.5 cursor-pointer transform transition-all duration-300 hover:scale-110 active:scale-95"
                    wire:click="resetSearch"
                    title="Reset search"
                >
                    <i class="fa-solid fa-rotate-left mt-1"></i>
                </button>
            </form>
        </div>

        <div class="flex gap-2 overflow-x-auto text-xs">
            @foreach (ArtistDirectorySort::chips() as $chip)
                <button
                    type="button"
                    wire:click="setSort('{{ $chip->value }}')"
                    aria-pressed="{{ $sort === $chip ? 'true' : 'false' }}"
                    @class([
                        'px-3 py-1.5 rounded-full whitespace-nowrap cursor-pointer transition-colors',
                        'bg-purple-400 text-ink font-medium' => $sort === $chip,
                        'bg-zinc-100 text-zinc-600 hover:bg-zinc-200' => $sort !== $chip,
                    ])
                >
                    {{ $chip->label() }}
                </button>
            @endforeach
        </div>
    </div>

    @if ($this->pages->isNotEmpty())
        <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-3">
            @foreach ($this->pages as $page)
                <x-artists.poster-card :page="$page" :eager="$loop->index < 2" wire:key="poster-{{ $page->getKey() }}" />
            @endforeach
        </div>

        @if ($this->hasMorePages)
            <div wire:intersect="loadMore" class="mt-3 grid grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-3 animate-pulse">
                @foreach (range(1, 4) as $_)
                    <x-artists.poster-card-placeholder />
                @endforeach
            </div>
        @endif
    @else
        <div class="flex justify-center py-6 text-sm text-zinc-500">
            <span>No artists found.</span>
        </div>
    @endif
</div>
