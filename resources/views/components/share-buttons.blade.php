@use('App\Enums\ShareTarget')

{{-- `labeled` is a wider button that starts a line, so its menu opens up and to the right --}}
@props(['url', 'text', 'embed' => null, 'labeled' => false])

<div
    {{ $attributes->class(['relative']) }}
    x-data="{ open: false, copied: false, embedCopied: false }"
    @click.outside="open = false"
    @keydown.escape.window="open = false"
>
    <button
        type="button"
        @class([
            'btn-accent my-0 px-2 py-1' => ! $labeled,
            'inline-flex min-h-11 cursor-pointer items-center gap-2 rounded-full border border-zinc-200 px-4 text-sm font-medium text-zinc-700 transition-colors hover:bg-zinc-50' => $labeled,
        ])
        title="Share"
        @click="open = ! open"
    >
        <flux:icon.share variant="mini" class="icon-inline text-sm" />
        @if ($labeled)
            Share
        @endif
    </button>

    <div
        @class([
            'absolute z-20 w-44 rounded-lg border border-zinc-200 bg-white py-1 text-sm shadow-lg',
            'right-0 mt-1' => ! $labeled,
            'bottom-full left-0 mb-1' => $labeled,
        ])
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
