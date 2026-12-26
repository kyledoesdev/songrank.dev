<div>
    @if (! $tierlist->is_complete)
        <livewire:tierlist.tierlist-builder :tierlist="$tierlist" />
    @else
    <x-card class="mt-4">
        <x-card.header>
            <div class="flex justify-between items-center gap-3">
                <div class="min-w-0">
                    <h5 class="text-base sm:text-lg md:text-xl font-medium truncate">{{ $tierlist->name }}</h5>
                    <p class="text-xs text-zinc-500">
                        {{ $tierlist->items->count() }} {{ $tierlist->type->itemLabel() }}
                        <span class="text-zinc-300 mx-1">|</span>
                        {{ $tierlist->type->label() }} tier list
                    </p>
                </div>

                <div class="flex items-center shrink-0">
                    @if ($tierlist->is_public)
                        <x-share-buttons
                            :url="route('tierlist', ['id' => $tierlist->getKey()])"
                            :text="$tierlist->shareText()"
                            :embed="$tierlist->embedCode()"
                        />
                    @endif

                    @if (auth()->id() === $tierlist->user_id)
                        <a href="{{ route('tierlist.edit', ['id' => $tierlist->getKey()]) }}" class="btn-secondary my-0 px-2 py-1" title="Edit">
                            <flux:icon.pencil variant="mini" class="icon-inline text-sm" />
                        </a>

                        <livewire:catalog.crate-picker :entity="$tierlist" class="btn-helper my-0 px-2 py-1" wire:key="crate-picker" />
                    @endif

                    @auth
                        <a href="{{ route('dashboard') }}" class="btn-primary my-0 px-2 py-1" title="Dashboard">
                            <flux:icon.home variant="mini" class="icon-inline text-sm" />
                        </a>
                    @endauth
                </div>
            </div>
        </x-card.header>

        <div class="px-4 pb-4">
            @if (auth()->id() !== $tierlist->user_id)
                <div class="mx-2 md:mx-4 mt-4 bg-primary-soft border border-primary-soft rounded-lg p-3 flex items-center gap-3">
                    @if ($tierlist->user->avatar)
                        <img
                            src="{{ $tierlist->user->avatar }}"
                            alt="{{ $tierlist->user->name }}"
                            class="h-10 w-10 rounded-full object-cover shrink-0"
                        >
                    @else
                        <div class="h-10 w-10 rounded-full bg-primary-muted flex items-center justify-center shrink-0">
                            <flux:icon.user variant="outline" class="icon-inline text-primary-icon" />
                        </div>
                    @endif

                    <div class="min-w-0 flex-1">
                        <p class="text-sm font-medium text-zinc-800 truncate">
                            Tiered by
                            <a href="{{ route('profile', ['id' => $tierlist->user->spotify_id]) }}" class="text-primary hover:underline">
                                {{ $tierlist->user->name }}
                                <x-pro-badge :user="$tierlist->user" />
                                <flux:icon.arrow-top-right-on-square variant="mini" class="icon-inline text-blue-500 text-xs" />
                            </a>
                        </p>
                        <p class="text-xs text-zinc-500 truncate" title="{{ $tierlist->formatted_completed_at }}">
                            {{ $tierlist->items->count() }} {{ $tierlist->type->itemLabel() }}
                            <span class="text-zinc-300 mx-1">|</span>
                            <flux:icon.clock variant="outline" class="icon-inline mr-0.5" />
                            {{ $tierlist->completed_at }}
                        </p>
                    </div>
                </div>
            @endif

            {{-- The finished board. --}}
            <div class="mt-4 space-y-1">
                @foreach ($tierlist->placementTiers() as $tier)
                    <div class="flex items-stretch rounded-lg overflow-hidden border border-zinc-200" wire:key="tier-{{ $tier->getKey() }}">
                        <div
                            class="w-16 sm:w-24 shrink-0 flex items-center justify-center p-2 tier-label"
                            style="background-color: {{ $tier->color }}"
                        >
                            {{ $tier->name }}
                        </div>

                        <div class="flex-1 flex flex-wrap gap-2 p-2 bg-zinc-50 min-h-20 max-h-48 sm:max-h-56 overflow-y-auto">
                            @foreach ($tier->items as $item)
                                @include('livewire.tierlist.partials.board-tile', ['item' => $item])
                            @endforeach
                        </div>
                    </div>
                @endforeach
            </div>

            @if ($tierlist->bank->items->isNotEmpty())
                <div class="mt-4 rounded-lg border border-zinc-200 overflow-hidden" wire:key="tier-{{ $tierlist->bank->getKey() }}">
                    <div class="px-4 py-2 bg-gray-50 border-b border-zinc-200">
                        <h4 class="font-semibold text-gray-800 text-sm">
                            Unranked
                            <span class="text-xs font-normal text-zinc-500">
                                &mdash; {{ $tierlist->bank->items->count() }} still to place
                            </span>
                        </h4>
                    </div>

                    <div class="flex flex-wrap gap-2 p-2">
                        @foreach ($tierlist->bank->items as $item)
                            @include('livewire.tierlist.partials.board-tile', ['item' => $item])
                        @endforeach
                    </div>
                </div>
            @endif

            @if ($tierlist->is_complete && $tierlist->comments_enabled)
                <div class="mx-4 pb-8">
                    @if ($tierlist->comments_replies_enabled)
                        <livewire:comments
                            :model="$tierlist"
                            newest-first
                            no-comments-text="No comments yet - you could be the first!"
                        />
                    @else
                        <livewire:comments
                            :model="$tierlist"
                            newest-first
                            no-replies
                            no-comments-text="No comments yet - you could be the first!"
                        />
                    @endif
                </div>
            @endif
        </div>
    </x-card>
    @endif
</div>
