@use('App\Enums\CrateEntityType')
@use('App\Enums\TierlistType')

<x-card>
    <x-card.header>
        <h4 class="flex items-center gap-2 font-semibold text-gray-800">
            <flux:icon :name="CrateEntityType::TIERLIST->icon()" variant="mini" class="icon-inline text-purple-500" />
            Tier Lists
        </h4>
        <p class="text-xs text-zinc-500 mt-0.5">
            Sort artists, albums or tracks into a classic tier list.
        </p>
    </x-card.header>

    <div class="grid grid-cols-1 gap-3 p-4">
        @foreach (TierlistType::cases() as $type)
            @if ($this->canCreate($type))
                <a
                    href="{{ route('tierlists.create', ['type' => $type->value]) }}"
                    wire:key="create-{{ $type->value }}"
                    @class([
                        'flex items-center gap-3 p-3 rounded-xl border-2 transition-all duration-300 hover:scale-101 hover:shadow-lg',
                        'border-purple-300 bg-purple-50 hover:border-purple-500' => $type === TierlistType::ARTIST,
                        'border-green-300 bg-green-50 hover:border-green-500' => $type === TierlistType::ALBUM,
                        'border-blue-300 bg-blue-50 hover:border-blue-500' => $type === TierlistType::TRACK,
                    ])
                >
                    <flux:icon :name="$type->icon()" variant="mini" class="icon-inline text-xl text-zinc-600" />
                    <p class="font-medium text-sm text-zinc-800">By {{ $type->label() }}</p>
                </a>
            @else
                <a
                    href="{{ route('billing') }}"
                    wire:key="upgrade-{{ $type->value }}"
                    class="flex items-center gap-3 p-3 rounded-xl border-2 border-zinc-200 bg-zinc-50 transition-all duration-300 hover:border-purple-300"
                    title="You have used your {{ $type->label() }} tier list allowance"
                >
                    <flux:icon.star variant="mini" class="icon-inline text-xl text-purple-400" />
                    <p class="font-medium text-sm text-zinc-500">By {{ $type->label() }}</p>
                </a>
            @endif
        @endforeach
    </div>

    <x-card.footer>
        <p class="text-xs text-zinc-500">
            @if ($this->totalLimit() === 'unlimited')
                Unlimited tier lists
            @else
                {{ $this->totalCount() }} / {{ $this->totalLimit() }} used across all types
                @unless ($this->canCreateAny())
                    &mdash; <a href="{{ route('billing') }}" class="text-purple-600 hover:underline">go Pro for more</a>
                @endunless
            @endif
        </p>
    </x-card.footer>
</x-card>
