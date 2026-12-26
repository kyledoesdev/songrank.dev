{{--
    `featured` runs wide from md up. `compact` sits inside another card, so it has a
    border instead of a shadow, and is a small row on phones.
--}}
@props(['post', 'featured' => false, 'compact' => false])

<a
    href="{{ $post->url() }}"
    wire:navigate
    {{ $attributes->class([
        'group flex overflow-hidden rounded-xl bg-white transition-shadow',
        'flex-col shadow-md hover:shadow-lg' => ! $compact,
        'items-center gap-3 border border-zinc-200 p-3 hover:shadow-md sm:flex-col sm:items-stretch sm:gap-0 sm:p-0' => $compact,
        'md:flex-row md:items-stretch' => $featured,
    ]) }}
>
    <x-blog.cover :post="$post" :eager="$featured" @class([
        'cursor-pointer',
        'max-w-32 shrink-0 rounded-lg sm:max-w-none sm:rounded-none' => $compact,
        'md:w-3/5 md:shrink-0' => $featured,
    ]) />

    <div @class([
        'flex min-w-0 flex-1 flex-col',
        'gap-2 p-4' => ! $compact,
        'gap-1 sm:gap-2 sm:p-4' => $compact,
        'md:justify-center md:p-8' => $featured,
    ])>
        <x-blog.type-badge :post="$post" @class(['self-start', 'max-sm:hidden' => $compact]) />

        <h2 @class([
            'font-semibold leading-snug text-zinc-800 group-hover:text-purple-600 transition-colors',
            'text-xl md:text-3xl' => $featured,
            'text-lg' => ! $featured && ! $compact,
            'text-sm sm:text-lg' => $compact,
        ])>
            {{ $post->title }}
        </h2>

        <p @class([
            'text-sm text-zinc-600',
            'md:text-base' => $featured,
            'line-clamp-3' => ! $featured,
            'max-sm:hidden' => $compact,
        ])>{{ $post->excerpt }}</p>

        <p @class(['text-xs text-zinc-500', 'pt-2' => ! $compact, 'sm:pt-2' => $compact, 'mt-auto' => ! $featured && ! $compact, 'sm:mt-auto' => $compact])>
            <time datetime="{{ $post->published_at->toDateString() }}">{{ $post->published_at->inUserTimezone()->format('F j, Y') }}</time>
            <span @class(['max-sm:hidden' => $compact])>
                <span class="mx-1 text-zinc-300">|</span>
                {{ $post->readingMinutes() }} min read
            </span>
        </p>
    </div>
</a>
