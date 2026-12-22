@props(['post', 'eager' => false])

@if ($post->coverUrl())
    <img
        src="{{ $post->coverUrl() }}"
        alt="{{ $post->cover_alt }}"
        loading="{{ $eager ? 'eager' : 'lazy' }}"
        {{ $attributes->class(['aspect-[1200/630] w-full object-cover']) }}
    >
@else
    <div {{ $attributes->class(['aspect-[1200/630] w-full flex items-center justify-center bg-linear-to-br from-purple-400 to-green-300']) }} aria-hidden="true">
        <i class="fa-solid {{ $post->type->icon() }} text-5xl text-white/80"></i>
    </div>
@endif
