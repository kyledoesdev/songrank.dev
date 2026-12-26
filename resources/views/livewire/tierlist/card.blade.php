<div
    class="relative h-full"
    :key="'card-'.$tierlist->getKey()"
>
    <x-tierlists.card :tierlist="$tierlist" />

    @if (auth()->id() === $tierlist->user_id && Route::currentRouteName() === 'profile')
        <div class="absolute top-2 right-2 flex flex-col space-y-1 mr-1 mt-1" :key="'tierlist-quick-actions-'.$tierlist->getKey()">
            <a
                class="text-gray-500 hover:text-green-600 transition-colors p-1 text-sm cursor-pointer"
                href="{{ route('tierlist.edit', ['id' => $tierlist->getKey()]) }}"
                title="Edit"
                @click="event.stopPropagation()"
            >
                <flux:icon.pencil variant="mini" class="icon-inline text-sm md:text-lg" />
            </a>

            <button
                class="text-gray-500 hover:text-red-600 transition-colors p-1 text-sm cursor-pointer mt-1"
                @click="window.confirm({
                    title: 'Delete Tier List?',
                    message: 'Are you sure you want to delete this tier list?',
                    confirmText: 'Delete',
                    componentId: '{{ $this->getId() }}',
                    action: 'destroy',
                    destructive: true
                })"
                title="Delete Tier List"
            >
                <flux:icon.trash variant="mini" class="icon-inline text-sm md:text-lg" />
            </button>
        </div>
    @endif
</div>
