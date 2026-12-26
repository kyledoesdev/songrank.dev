<div class="p-4">
    <p class="text-sm text-gray-600 mb-4">{{ $songs->count() }} tracks in this ranking</p>

    <div class="space-y-2">
        @foreach($songs as $song)
            <div class="flex items-center gap-2" wire:key="track-{{ $song->getKey() }}">
                <div class="flex-1 min-w-0">
                    <x-songs.ranked-item
                        :song="$song"
                        :ranking="$ranking"
                    />
                </div>

                @if ($canRemoveSongs)
                    <button
                        type="button"
                        class="shrink-0 rounded-lg border border-gray-200 px-3 py-2 text-gray-500 transition-colors cursor-pointer hover:border-red-200 hover:bg-red-50 hover:text-red-600"
                        title="Remove this song from your ranking"
                        aria-label="Remove this song from your ranking"
                        @click="window.confirm({
                            title: 'Remove this song?',
                            message: 'It will be removed from your ranking for good and can\'t be added back. Your progress will adjust to match.',
                            confirmText: 'Remove it',
                            destructive: true
                        }).then((confirmed) => confirmed && $wire.dispatch('remove-in-progress-song', { songId: {{ $song->getKey() }} }))"
                    >
                        <flux:icon.trash variant="mini" class="icon-inline" />
                    </button>
                @endif
            </div>
        @endforeach
    </div>
</div>
