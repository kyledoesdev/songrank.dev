@props(['sections'])

<nav
    {{ $attributes->class(['rounded-xl bg-white p-4 shadow-md']) }}
    x-data="{
        current: null,
        sections: @js(collect($sections)->pluck('id')),
        mark() {
            this.current = this.sections.findLast((id) => document.getElementById(id)?.getBoundingClientRect().top <= 120);
        },
    }"
    x-init="mark()"
    x-on:scroll.window.throttle.100ms="mark()"
    aria-labelledby="table-of-contents"
>
    <a href="{{ route('blog') }}" wire:navigate class="inline-flex items-center gap-1 text-sm font-medium text-purple-600 hover:underline">
        <flux:icon.chevron-left variant="mini" class="icon-inline" />
        All posts
    </a>

    <h2 id="table-of-contents" class="mt-4 text-xs font-semibold uppercase tracking-wider text-zinc-500">In this post</h2>

    <ol class="mt-2 border-l-2 border-zinc-200 text-sm">
        @foreach ($sections as $section)
            <li>
                <a
                    href="#{{ $section['id'] }}"
                    data-section="{{ $section['id'] }}"
                    class="-ml-0.5 block border-l-2 py-1.5 pl-3 transition-colors hover:text-purple-600"
                    x-bind:class="current === $el.dataset.section ? 'border-purple-500 font-medium text-purple-600' : 'border-transparent text-zinc-600'"
                    x-bind:aria-current="current === $el.dataset.section ? 'location' : null"
                >{{ $section['title'] }}</a>
            </li>
        @endforeach
    </ol>
</nav>
