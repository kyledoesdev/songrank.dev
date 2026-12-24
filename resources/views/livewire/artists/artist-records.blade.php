@use('App\Enums\CrateEntityType')

<div>
    @if ($this->total > 0)
        <x-card>
            <x-card.header>
                <h2 class="font-semibold text-gray-800">
                    <flux:icon :name="$kind->icon()" variant="mini" class="icon-inline text-primary-icon mr-1" />
                    {{ $kind->label() }}
                </h2>
            </x-card.header>

            <div class="p-3 flex gap-3 overflow-x-auto snap-x snap-mandatory lg:grid lg:grid-cols-2 lg:overflow-visible">
                @foreach ($this->records as $record)
                    <div class="w-[85%] shrink-0 snap-start lg:w-auto" wire:key="{{ $kind->value }}-{{ $record->getKey() }}">
                        @switch ($kind)
                            @case (CrateEntityType::RANKING)
                                <x-rankings.card :ranking="$record" />
                                @break
                            @case (CrateEntityType::TIERLIST)
                                <x-tierlists.card :tierlist="$record" />
                                @break
                            @case (CrateEntityType::REVIEW)
                                <x-reviews.card :review="$record" />
                                @break
                        @endswitch
                    </div>
                @endforeach
            </div>

            @if ($limit < $this->total)
                <x-card.footer class="text-center">
                    <button type="button" wire:click="loadMore" class="btn-primary text-sm px-3">
                        <flux:icon.plus variant="mini" class="icon-inline mr-1" /> Load more
                    </button>
                </x-card.footer>
            @endif
        </x-card>
    @else
        <x-card>
            <x-card.header>
                <h2 class="font-semibold text-gray-800">
                    <flux:icon :name="$kind->icon()" variant="mini" class="icon-inline text-primary-icon mr-1" />
                    {{ $kind->label() }}
                </h2>
            </x-card.header>

            <div class="p-6 flex flex-col sm:flex-row items-center justify-between gap-3 text-center sm:text-left">
                <p class="text-sm text-zinc-600">
                    @switch ($kind)
                        @case (CrateEntityType::RANKING)
                            Nobody has ranked {{ $this->page->artist->artist_name }} yet. You could be the first.
                            @break
                        @case (CrateEntityType::TIERLIST)
                            Nobody has made a tier list with {{ $this->page->artist->artist_name }} yet. You could be the first.
                            @break
                        @case (CrateEntityType::REVIEW)
                            Nobody has reviewed {{ $this->page->artist->artist_name }} yet. You could be the first.
                            @break
                    @endswitch
                </p>

                <a href="{{ $this->createUrl }}" class="btn-primary inline-flex items-center gap-2 mx-0 px-4 py-2 text-sm font-semibold whitespace-nowrap" data-artist-records-create>
                    <flux:icon :name="$kind->icon()" variant="mini" class="icon-inline" />
                    {{ match ($kind) {
                        CrateEntityType::RANKING => 'Rank them yourself',
                        CrateEntityType::TIERLIST => 'Make a tier list',
                        CrateEntityType::REVIEW => 'Write a review',
                    } }}
                </a>
            </div>
        </x-card>
    @endif
</div>
