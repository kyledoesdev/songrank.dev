@props(['post', 'featured' => false])

<a
    href="{{ $post->url() }}"
    wire:navigate
    {{ $attributes->class([
        'group flex flex-col overflow-hidden rounded-xl bg-white shadow-md transition-shadow hover:shadow-lg',
        'md:flex-row md:items-stretch' => $featured,
    ]) }}
>
    <x-blog.cover :post="$post" :eager="$featured" @class(['cursor-pointer', 'md:w-3/5 md:shrink-0' => $featured]) />

    <div @class(['flex flex-1 flex-col gap-2 p-4', 'md:justify-center md:p-8' => $featured])>
        <x-blog.type-badge :post="$post" class="self-start" />

        <h2 @class([
            'font-semibold leading-snug text-zinc-800 group-hover:text-purple-600 transition-colors',
            'text-xl md:text-3xl' => $featured,
            'text-lg' => ! $featured,
        ])>
            {{ $post->title }}
        </h2>

        <p @class(['text-sm text-zinc-600', 'md:text-base' => $featured, 'line-clamp-3' => ! $featured])>{{ $post->excerpt }}</p>

        <p @class(['pt-2 text-xs text-zinc-500', 'mt-auto' => ! $featured])>
            <time datetime="{{ $post->published_at->toDateString() }}">{{ $post->published_at->inUserTimezone()->format('F j, Y') }}</time>
            <span class="mx-1 text-zinc-300">|</span>
            {{ $post->readingMinutes() }} min read
        </p>
    </div>
</a>
