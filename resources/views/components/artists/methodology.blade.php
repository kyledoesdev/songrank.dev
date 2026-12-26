<span
    class="inline-flex"
    x-data="{
        open: false,
        timer: null,
        show() { clearTimeout(this.timer); this.open = true },
        hide() { this.timer = setTimeout(() => this.open = false, 150) },
    }"
    x-on:mouseenter="show()"
    x-on:mouseleave="hide()"
    x-on:keydown.escape.window="open = false"
>
    <button
        type="button"
        x-ref="trigger"
        x-on:click="open = ! open"
        x-bind:aria-expanded="open"
        aria-label="How the community order works"
        class="cursor-pointer text-zinc-400 hover:text-purple-400 transition-colors"
        data-artist-methodology
    >
        <flux:icon.information-circle variant="mini" class="icon-inline" />
    </button>

    {{-- Teleported so the card never clips it. --}}
    <template x-if="open">
        <template x-teleport="body">
            <div
                x-anchor.bottom-end.offset.8="$refs.trigger"
                x-on:mouseenter="show()"
                x-on:mouseleave="hide()"
                x-on:click.outside="open = false"
                class="z-50 w-72 space-y-2 rounded-xl border border-gray-200 bg-white p-3 text-xs text-zinc-600 shadow-xl"
                role="tooltip"
            >
                <p>Every finished ranking of this artist places each song between first and last. A song ranked first scores 1 and a song ranked last scores 0, however long the ranking is.</p>
                <p>A song's score is the average of those places, pulled a little toward the middle so a song only one or two people ranked can't top the list on its own. Songs left out of a ranking don't count against it.</p>
                <p>The order is rebuilt a few minutes after a ranking is published, made private or deleted.</p>
            </div>
        </template>
    </template>
</span>
