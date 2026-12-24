@use('App\Enums\ShareTarget')

@props(['url', 'text', 'embed' => null])

<div
    {{ $attributes->class(['relative']) }}
    x-data="{ open: false, copied: false, embedCopied: false }"
    @click.outside="open = false"
    @keydown.escape.window="open = false"
>
    <button type="button" class="btn-accent my-0 px-2 py-1" title="Share" @click="open = ! open">
        <flux:icon.share variant="mini" class="icon-inline text-sm" />
    </button>

    <div
        class="absolute right-0 z-20 mt-1 w-44 rounded-lg border border-zinc-200 bg-white py-1 text-sm shadow-lg"
        style="display: none"
        x-show="open"
        x-transition
    >
        @foreach (ShareTarget::cases() as $target)
            <a
                href="{{ $target->intentUrl($text, $url) }}"
                target="_blank"
                rel="noopener noreferrer"
                class="flex items-center gap-2 px-3 py-2 text-zinc-700 hover:bg-zinc-50"
                @click="open = false"
            >
                <flux:icon :name="$target->icon()" variant="mini" class="icon-inline" />
                Share on {{ $target->label() }}
            </a>
        @endforeach

        <button
            type="button"
            class="flex w-full items-center gap-2 px-3 py-2 text-zinc-700 hover:bg-zinc-50 cursor-pointer"
            @click="navigator.clipboard.writeText(@js($url)).then(() => { copied = true; setTimeout(() => { copied = false; open = false }, 1200) })"
        >
            <flux:icon.link variant="mini" class="icon-inline" x-show="! copied" />
            <flux:icon.check variant="mini" class="icon-inline text-green-500" style="display: none" x-show="copied" />
            <span x-text="copied ? 'Link copied' : 'Copy link'">Copy link</span>
        </button>

        @if ($embed)
            <button
                type="button"
                class="flex w-full items-center gap-2 px-3 py-2 text-zinc-700 hover:bg-zinc-50 cursor-pointer"
                @click="navigator.clipboard.writeText(@js($embed)).then(() => { embedCopied = true; setTimeout(() => { embedCopied = false; open = false }, 1200) })"
            >
                <flux:icon.code-bracket variant="mini" class="icon-inline" x-show="! embedCopied" />
                <flux:icon.check variant="mini" class="icon-inline text-green-500" style="display: none" x-show="embedCopied" />
                <span x-text="embedCopied ? 'Embed copied' : 'Copy embed code'">Copy embed code</span>
            </button>
        @endif
    </div>
</div>
