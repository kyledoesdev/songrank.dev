{{-- The landing page stays light, but a signed-in user's own appearance carries into these cards. --}}
<div class="max-w-6xl mx-auto space-y-3 md:space-y-4" data-theme="{{ $appearance->value }}">
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 md:gap-4">
        @foreach ($stats->take(4) as $stat)
            <x-welcome.stat-card :value="$stat['value']" :label="$stat['label']" :icon="$stat['icon']" :color="$stat['color']" />
        @endforeach
    </div>

    @if ($stats->count() > 4)
        <div class="flex flex-wrap justify-center gap-3 md:gap-4">
            @foreach ($stats->slice(4) as $stat)
                <x-welcome.stat-card
                    :value="$stat['value']"
                    :label="$stat['label']"
                    :icon="$stat['icon']"
                    :color="$stat['color']"
                    class="basis-[calc(50%-0.375rem)] md:basis-[calc(50%-0.5rem)] lg:basis-[calc(25%-0.75rem)]"
                />
            @endforeach
        </div>
    @endif
</div>
