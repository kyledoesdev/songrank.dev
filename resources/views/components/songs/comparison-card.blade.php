@props(['song', 'showEmbeds', 'wireKey', 'removable' => false])

<div {{ $attributes->class(['flex flex-col gap-3 min-w-0 rounded-xl border border-gray-200 bg-white p-3 sm:p-4 shadow-sm']) }}>
    @if ($showEmbeds)
        <iframe
            src="https://open.spotify.com/embed/{{ $song['is_podcast'] ? 'episode' : 'track' }}/{{ $song['spotify_song_id'] }}"
            class="w-full rounded-xl"
            height="232"
            frameborder="0"
            allowtransparency="true"
            allow="encrypted-media"
        ></iframe>
    @else
        <div class="flex justify-center rounded-lg bg-gray-50 p-3 sm:p-4">
            <img
                src="{{ $song['cover'] }}"
                alt="{{ $song['title'] }}"
                class="aspect-square w-full max-w-64 object-cover rounded-lg shadow-md"
            />
        </div>
    @endif

    <div class="flex items-stretch gap-2 mt-auto">
        <button
            class="flex-1 min-w-0 rounded-lg border-2 border-zinc-800 px-4 py-2 font-medium text-zinc-800 transition-colors cursor-pointer hover:bg-primary-soft disabled:opacity-50 disabled:cursor-not-allowed"
            title="{{ $song['title'] }}"
            wire:click="chooseSong({{ $song['id'] }})"
            wire:loading.attr="disabled"
            wire:target="chooseSong, removeInProgressSong, undoLastChoice"
            wire:key="{{ $wireKey }}"
        >
            <span wire:loading.remove wire:target="chooseSong" class="block truncate">{{ $song['title'] }}</span>
            <span wire:loading wire:target="chooseSong">
                <flux:icon.loading variant="mini" class="icon-inline" />
            </span>
        </button>

        @if ($removable)
            <button
                type="button"
                class="shrink-0 rounded-lg border border-gray-200 px-3 text-gray-500 transition-colors cursor-pointer hover:border-red-200 hover:bg-red-50 hover:text-red-600 disabled:opacity-50 disabled:cursor-not-allowed"
                title="Remove this song from your ranking"
                aria-label="Remove this song from your ranking"
                wire:key="remove-{{ $wireKey }}"
                wire:loading.attr="disabled"
                wire:target="chooseSong, removeInProgressSong, undoLastChoice"
                @click="window.confirm({
                    title: 'Remove this song?',
                    message: 'It will be removed from your ranking for good and can\'t be added back. Your progress will adjust to match.',
                    confirmText: 'Remove it',
                    componentId: $wire.$id,
                    action: 'removeInProgressSong',
                    entityId: {{ $song['id'] }},
                    destructive: true
                })"
            >
                <flux:icon.trash variant="mini" class="icon-inline" />
            </button>
        @endif
    </div>
</div>
