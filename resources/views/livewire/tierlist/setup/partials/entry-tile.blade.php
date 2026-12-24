{{-- Livewire partial: expects $entry and $action ('add' or 'remove'). --}}

@php($subtitle = $this->subtitleFor($entry))

<div class="flex items-center gap-3 p-2 rounded-lg hover:bg-gray-50 transition-all duration-300">
    <img
        src="{{ $entry['cover'] }}"
        alt="{{ $entry['name'] }}"
        class="w-12 h-12 sm:w-14 sm:h-14 rounded-xl border border-zinc-200 object-cover shadow-sm shrink-0"
    >

    <div class="min-w-0 flex-1">
        <h5 class="text-sm sm:text-base truncate" title="{{ $entry['name'] }}">
            {{ $entry['name'] }}
        </h5>

        @if ($subtitle)
            <p class="text-xs text-zinc-500 truncate">{{ $subtitle }}</p>
        @endif

        <div class="mt-1">
            <x-spotify-logo :url="$this->spotifyUrlFor($entry)" />
        </div>
    </div>

    @if ($action === 'add')
        <button
            type="button"
            class="btn-primary px-2 py-1 shrink-0 disabled:opacity-40"
            wire:click="addEntry('{{ $entry['id'] }}')"
            wire:key="add-{{ $entry['id'] }}"
            @disabled($this->holds($entry['id']))
            title="{{ $this->holds($entry['id']) ? 'Already on the board' : 'Add to the board' }}"
        >
            <flux:icon :name="$this->holds($entry['id']) ? 'check' : 'plus'" variant="mini" class="icon-inline" />
        </button>
    @else
        <button
            type="button"
            class="text-gray-500 hover:text-red-600 transition-all duration-200 p-1 shrink-0 cursor-pointer transform hover:scale-110"
            @click="removing = true; $dispatch('entry-removed', { id: @js($entry['id']) })"
            title="Take off the board"
        >
            <flux:icon.trash variant="mini" class="icon-inline" />
        </button>
    @endif
</div>
