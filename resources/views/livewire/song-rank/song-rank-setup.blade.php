<div class="mt-4">
    @if ($type === \App\Enums\RankingType::ARTIST)
        <livewire:song-rank.setup.artist-setup :artist="$artist" :wire:key="$type->value" />
    @else
        <livewire:is :component="$this->setupComponent()" :wire:key="$type->value" />
    @endif
</div>
