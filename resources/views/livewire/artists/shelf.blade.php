<div>
    @if ($this->pages->isNotEmpty())
        <x-card>
            <x-card.header class="flex items-center justify-between gap-3">
                <h2 class="font-semibold text-gray-800">
                    <flux:icon :name="$shelf->icon()" variant="outline" class="icon-inline mr-1 {{ $shelf->iconColor() }}" />
                    {{ $shelf->label() }}
                </h2>

                <a href="{{ $shelf->seeAllUrl() }}" wire:navigate class="text-xs font-medium text-primary-icon whitespace-nowrap">
                    See all <flux:icon.chevron-right variant="mini" class="icon-inline ml-0.5" />
                </a>
            </x-card.header>

            <div class="p-4 flex items-start gap-3 overflow-x-auto snap-x snap-mandatory">
                @foreach ($this->pages as $page)
                    <x-artists.poster-card
                        :page="$page"
                        :eager="$first && $loop->index < 2"
                        class="w-36 sm:w-40 shrink-0 snap-start"
                        wire:key="shelf-{{ $shelf->value }}-{{ $page->getKey() }}"
                    />
                @endforeach

                @if ($this->canLoadMore)
                    <button
                        type="button"
                        wire:click="loadMore"
                        class="w-36 sm:w-40 shrink-0 snap-start aspect-[3/4] rounded-lg border-2 border-dashed border-gray-300 text-sm font-medium text-zinc-500 hover:border-purple-400 hover:text-zinc-700 cursor-pointer"
                    >
                        <span wire:loading.remove wire:target="loadMore"><flux:icon.plus variant="mini" class="icon-inline mb-1 block mx-auto" /> Load more</span>
                        <span wire:loading wire:target="loadMore"><flux:icon.loading variant="mini" class="icon-inline" /></span>
                    </button>
                @endif
            </div>
        </x-card>
    @endif
</div>
