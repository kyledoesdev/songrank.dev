@use('App\Enums\Artists\ArtistChartCard')

<div class="grid grid-cols-1 lg:grid-cols-3 gap-4 items-start">
    <div class="lg:col-span-2">
        <livewire:artists.chart />
    </div>

    <div class="space-y-4">
        @foreach (ArtistChartCard::cases() as $card)
            <livewire:artists.chart-card :card="$card" :key="'chart-card-'.$card->value" />
        @endforeach
    </div>
</div>
