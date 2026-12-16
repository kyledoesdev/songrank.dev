@use('App\Enums\CrateEntityType')

<div>
    @if ($this->total > 0)
        <x-card>
            <x-card.header>
                <h2 class="font-semibold text-gray-800">
                    <i class="fa-solid {{ $kind->icon() }} text-primary-icon mr-1"></i>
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
                        <i class="fa-solid fa-plus mr-1"></i> Load more
                    </button>
                </x-card.footer>
            @endif
        </x-card>
    @endif
</div>
