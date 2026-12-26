<div>
    <x-card class="mt-4">
        <x-card.header>
            <div class="flex justify-between items-center gap-3">
                <div class="min-w-0">
                    <h5 class="text-base sm:text-lg md:text-xl font-medium truncate">{{ $ranking->name }}</h5>
                    <p class="text-xs text-zinc-500">Progress will be saved automatically as you rank!</p>
                </div>

                <a href="{{ route('dashboard') }}" class="btn-primary shrink-0 my-0 px-2 py-1" title="Dashboard">
                    <flux:icon.home variant="mini" class="icon-inline text-sm" />
                </a>
            </div>
        </x-card.header>

        <div class="flex flex-col gap-4 p-3 sm:p-4">
            <div>
                <div class="flex justify-between items-center mb-1.5 text-sm">
                    <span class="font-medium text-zinc-800">Progress</span>
                    <span class="text-zinc-500">{{ $progressPercentage }}%</span>
                </div>
                <div class="w-full bg-gray-200 rounded-full h-2">
                    <div
                        class="bg-primary h-2 rounded-full transition-all duration-300"
                        style="width: {{ $progressPercentage }}%"
                    ></div>
                </div>
            </div>

            <p class="text-center text-sm text-zinc-600">
                Pick the song you like more.
                Don't want to rank one? Use <flux:icon.trash variant="mini" class="icon-inline text-xs" /> to remove it.
            </p>

            @if ($currentSong1 && $currentSong2)
                @php($canRemoveSongs = $ranking->songs->count() > \App\Models\Ranking::MIN_SONGS)

                <div class="group/duel relative grid grid-cols-1 sm:grid-cols-2 gap-3 sm:gap-6">
                    <x-songs.comparison-card :song="$currentSong1" :show-embeds="$showEmbeds" :removable="$canRemoveSongs" wire-key="song1-{{ $currentSong1['id'] }}" />

                    <span class="z-10 mx-auto -my-5 sm:my-0 sm:absolute sm:left-1/2 sm:top-1/2 sm:-translate-x-1/2 sm:-translate-y-1/2 flex items-center justify-center size-11 rounded-full bg-primary text-zinc-800 shadow-md ring-4 ring-white">
                        <flux:icon.swords class="size-5 group-hover/duel:animate-[swordClash_0.6s_ease-in-out] motion-reduce:animate-none" />
                    </span>

                    <x-songs.comparison-card :song="$currentSong2" :show-embeds="$showEmbeds" :removable="$canRemoveSongs" wire-key="song2-{{ $currentSong2['id'] }}" />
                </div>
            @endif
        </div>

        <x-card.footer class="py-3">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <span class="hidden lg:flex items-center text-sm text-zinc-500">
                    <flux:icon.coffee variant="mini" class="icon-inline mr-2" />
                    Get cozy, this may take a while. Enjoy the process!
                </span>

                <div class="flex flex-wrap items-center gap-2 w-full lg:w-auto justify-center lg:justify-end">
                    <button
                        class="btn-primary"
                        wire:click="undoLastChoice"
                        wire:loading.attr="disabled"
                        wire:target="undoLastChoice, chooseSong, removeInProgressSong"
                        @disabled(! $canUndo)
                    >
                        <span wire:loading.remove wire:target="undoLastChoice">
                            <flux:icon.rotate-ccw variant="mini" class="icon-inline mr-1" />
                            Undo
                        </span>
                        <span wire:loading wire:target="undoLastChoice" class="inline-flex items-center gap-2">
                            <flux:icon.loading variant="mini" class="icon-inline" />
                        </span>
                    </button>

                    <livewire:song-rank.song-rank-progress-modal
                        :ranking="$ranking"
                        :songs="$ranking->songs"
                        :sorting-state="$sortingState"
                        :key="'progress-modal-'.$ranking->getKey()"
                    />

                    @unless ($ranking->isShowType())
                        <label class="flex items-center cursor-pointer select-none bg-helper hover:bg-blue-400 transition-colors rounded-md shadow-md px-3 py-1">
                            <input
                                type="checkbox"
                                wire:model.live="showEmbeds"
                                class="w-4 h-4 text-blue-300 bg-white border-helper rounded-sm focus:ring-blue-400"
                            >
                            <span class="ml-2 text-sm text-zinc-800 whitespace-nowrap">Spotify Players</span>
                        </label>
                    @endunless
                </div>
            </div>
        </x-card.footer>
    </x-card>
</div>
