@props(['posts'])

<nav {{ $attributes }} aria-labelledby="keep-reading">
    <x-card class="space-y-2 p-4 sm:px-8 sm:pt-5 sm:pb-8">
        <div class="flex items-center justify-between gap-4">
            <h2 id="keep-reading" class="text-xl font-semibold text-zinc-800">Keep reading</h2>
            <a href="{{ route('blog') }}" wire:navigate class="inline-flex min-h-11 items-center gap-1 text-sm font-medium text-purple-600 hover:underline">
                All posts
                <flux:icon.chevron-right variant="mini" class="icon-inline" />
            </a>
        </div>

        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 sm:gap-4">
            @foreach ($posts as $post)
                <x-blog.card :post="$post" compact wire:key="nearby-{{ $post->getKey() }}" />
            @endforeach
        </div>
    </x-card>
</nav>
