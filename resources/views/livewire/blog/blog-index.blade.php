@use('App\Enums\Blog\BlogPostType')

<div class="py-4">
    <div class="mx-auto w-full max-w-6xl space-y-4">
        <header class="flex flex-col gap-4 rounded-xl bg-white p-4 shadow-md sm:flex-row sm:items-center sm:justify-between sm:p-6">
            <div>
                <h1 class="text-2xl font-semibold text-zinc-800">Blog</h1>
                <p class="text-sm text-zinc-500">What's new, what's next and what we're ranking.</p>
            </div>

            <nav class="flex gap-2 overflow-x-auto" aria-label="Filter posts">
                @foreach ([null, ...BlogPostType::cases()] as $case)
                    <a
                        href="{{ route('blog', array_filter(['type' => $case?->value])) }}"
                        wire:navigate
                        @if ($type === $case) aria-current="page" @endif
                        @class([
                            'inline-flex items-center gap-1.5 px-3 sm:px-4 py-2 rounded-lg text-sm font-medium whitespace-nowrap transition-colors',
                            'bg-zinc-100 text-zinc-800' => $type === $case,
                            'text-zinc-500 hover:text-zinc-700 hover:bg-zinc-50' => $type !== $case,
                        ])
                    >
                        <flux:icon :name="$case?->icon() ?? 'squares-2x2'" variant="mini" class="icon-inline" />
                        {{ $case?->pluralLabel() ?? 'All' }}
                    </a>
                @endforeach
            </nav>
        </header>

        @if ($this->posts->isEmpty())
            <p class="rounded-xl bg-white p-8 text-center text-zinc-500 shadow-md">Nothing here yet. Check back soon.</p>
        @else
            <div class="grid grid-cols-1 gap-4 md:grid-cols-2 lg:grid-cols-3">
                @foreach ($this->posts as $post)
                    @php($featured = $loop->first && $this->posts->onFirstPage())

                    <x-blog.card :post="$post" :featured="$featured" @class(['md:col-span-full' => $featured]) wire:key="post-{{ $post->getKey() }}" />
                @endforeach
            </div>

            {{ $this->posts->links() }}
        @endif

        <x-blog.follow />
    </div>
</div>
