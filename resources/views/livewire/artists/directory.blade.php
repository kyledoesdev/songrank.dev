@use('App\Enums\Artists\ArtistsTab')

<div class="py-4">
    <div class="w-full max-w-6xl mx-auto space-y-4">
        <h1 class="sr-only">Artists</h1>

        <livewire:artists.spotlight />

        <nav class="bg-white rounded-lg shadow-md p-2 flex gap-2 overflow-x-auto" aria-label="Artists tabs">
            @foreach (ArtistsTab::cases() as $case)
                <a
                    href="{{ route('artists', ['tab' => $case->value]) }}"
                    wire:navigate
                    @if ($tab === $case) aria-current="page" @endif
                    @class([
                        'px-4 py-2 rounded-lg text-sm font-medium whitespace-nowrap transition-colors',
                        'bg-zinc-100 text-zinc-800' => $tab === $case,
                        'text-zinc-500 hover:text-zinc-700 hover:bg-zinc-50' => $tab !== $case,
                    ])
                >
                    <flux:icon :name="$case->icon()" variant="mini" class="icon-inline mr-1" />
                    {{ $case->label() }}
                </a>
            @endforeach
        </nav>

        <livewire:is :component="$tab->component()" :key="'tab-'.$tab->value" />
    </div>
</div>
