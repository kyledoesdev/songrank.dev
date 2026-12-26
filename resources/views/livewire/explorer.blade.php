<div>
    <div class="min-h-screen py-4">
        <div class="w-full max-w-6xl mx-auto">
            <div x-data="{ tab: 'rankings' }">
                {{-- Tab bar --}}
                <div class="bg-white rounded-lg shadow-md p-2 flex gap-2 mb-4">
                    <button
                        class="px-4 py-2 rounded-lg text-sm font-medium cursor-pointer transition-colors"
                        :class="tab === 'rankings' ? 'bg-zinc-100 text-zinc-800' : 'text-zinc-500 hover:text-zinc-700 hover:bg-zinc-50'"
                        @click="tab = 'rankings'"
                    >
                        <flux:icon.trophy variant="outline" class="icon-inline mr-1" />
                        Rankings
                    </button>
                    <button
                        class="px-4 py-2 rounded-lg text-sm font-medium cursor-pointer transition-colors"
                        :class="tab === 'tierlists' ? 'bg-zinc-100 text-zinc-800' : 'text-zinc-500 hover:text-zinc-700 hover:bg-zinc-50'"
                        @click="tab = 'tierlists'"
                    >
                        <flux:icon.squares-2x2 variant="mini" class="icon-inline mr-1" />
                        Tier Lists
                    </button>

                    <button
                        class="px-4 py-2 rounded-lg text-sm font-medium cursor-pointer transition-colors"
                        :class="tab === 'reviews' ? 'bg-zinc-100 text-zinc-800' : 'text-zinc-500 hover:text-zinc-700 hover:bg-zinc-50'"
                        @click="tab = 'reviews'"
                    >
                        <flux:icon.pen-tool variant="mini" class="icon-inline mr-1" />
                        Reviews
                    </button>
                </div>

                <div x-show="tab === 'rankings'" x-cloak>
                    <livewire:explorer.rankings-feed />
                </div>

                <div x-show="tab === 'tierlists'" x-cloak>
                    <livewire:explorer.tierlists-feed />
                </div>

                <div x-show="tab === 'reviews'" x-cloak>
                    <livewire:explorer.reviews-feed />
                </div>
            </div>
        </div>
    </div>
</div>
