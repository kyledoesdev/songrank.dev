@props(['artist', 'insights'])

@if ($insights->isNotEmpty())
    <div {{ $attributes }}>
    <x-card>
        <x-card.header>
            <h2 class="font-semibold text-gray-800">
                <flux:icon.light-bulb variant="mini" class="icon-inline text-primary-icon mr-1" />
                What the rankings say
            </h2>
        </x-card.header>

        <ul class="divide-y divide-gray-100">
            @foreach ($insights as $insight)
                <li wire:key="insight-{{ $insight['type']->value }}" class="flex gap-3 p-4">
                    @if ($insight['track']?->cover)
                        <img
                            src="{{ spotify_image($insight['track']->cover, 64) }}"
                            alt=""
                            width="48"
                            height="48"
                            loading="lazy"
                            class="w-12 h-12 shrink-0 rounded-md object-cover border border-zinc-200"
                        >
                    @else
                        <span class="w-12 h-12 shrink-0 rounded-md flex items-center justify-center {{ $insight['type']->badgeClasses() }}">
                            <flux:icon :name="$insight['type']->icon()" variant="mini" class="icon-inline" />
                        </span>
                    @endif

                    <div class="min-w-0">
                        <span class="inline-flex items-center gap-1 text-[10px] px-2 py-0.5 rounded-full {{ $insight['type']->badgeClasses() }}">
                            <flux:icon :name="$insight['type']->icon()" variant="mini" class="icon-inline" />
                            {{ $insight['type']->label() }}
                        </span>
                        <p class="mt-1 text-sm text-zinc-700">{{ $insight['type']->sentence($artist, $insight['track'], $insight['numbers']) }}</p>
                    </div>
                </li>
            @endforeach
        </ul>
    </x-card>
    </div>
@endif
