@use('App\Models\BlogSettings')

@php($hasContents = $sections->count() > 2)

<div class="py-4" @if ($post->isLive()) x-data="postView(@js(route('blog.views', ['slug' => $post->slug])), @js(BlogSettings::current()->view_after_seconds))" @endif>
    <div @class(['mx-auto w-full max-w-3xl', 'lg:grid lg:max-w-5xl lg:grid-cols-[14rem_minmax(0,1fr)] lg:gap-6' => $hasContents])>
        @if ($hasContents)
            <aside class="hidden lg:block">
                <x-blog.table-of-contents :sections="$sections" class="sticky top-4 max-h-[calc(100vh-2rem)] overflow-y-auto" />
            </aside>
        @endif

        <div class="min-w-0 space-y-4">
            @unless ($post->isLive())
                <p class="rounded-lg bg-amber-100 px-4 py-3 text-sm text-amber-800">
                    <flux:icon.eye variant="mini" class="icon-inline mr-1" />
                    {{ $post->status->label() }}. Only you can see this.
                </p>
            @endunless

            <x-card>
                <x-blog.cover :post="$post" eager />

                <div class="p-4 sm:p-8">
                    <header class="space-y-4">
                        <x-blog.type-badge :post="$post" />

                        <h1 class="text-2xl font-semibold leading-tight text-zinc-800 sm:text-4xl">{{ $post->title }}</h1>

                        <div class="flex items-center gap-3 text-sm text-zinc-500">
                            @if ($post->user->avatar)
                                <img src="{{ $post->user->avatar }}" alt="" class="size-10 rounded-full object-cover">
                            @endif
                            <div>
                                <a href="{{ route('profile', ['id' => $post->user->spotify_id]) }}" rel="author" class="font-medium text-zinc-800 hover:text-purple-600">{{ $post->user->name }}</a>
                                <p class="text-xs">
                                    @if ($post->published_at)
                                        <time datetime="{{ $post->published_at->toDateString() }}">{{ $post->published_at->inUserTimezone()->format('F j, Y') }}</time>
                                        <span class="mx-1 text-zinc-300">|</span>
                                    @endif
                                    {{ $post->readingMinutes() }} min read
                                </p>
                            </div>
                        </div>
                    </header>

                    @if ($hasContents)
                        <details class="mt-6 rounded-lg bg-zinc-50 px-4 py-3 text-sm lg:hidden">
                            <summary class="cursor-pointer font-medium text-zinc-700">In this post</summary>
                            <ol class="mt-2 space-y-1">
                                @foreach ($sections as $section)
                                    <li><a href="#{{ $section['id'] }}" class="block py-1 text-zinc-600 hover:text-purple-600">{{ $section['title'] }}</a></li>
                                @endforeach
                            </ol>
                        </details>
                    @endif

                    <x-prose class="mt-6 prose-headings:scroll-mt-4 prose-img:cursor-default prose-img:rounded-lg prose-img:border prose-img:border-zinc-200">{!! $post->body_html !!}</x-prose>

                    @if ($post->isLive())
                        <x-share-buttons :url="$post->url()" :text="$post->title" labeled class="mt-8" />
                    @endif
                </div>

                @if ($post->isLive() && $post->comments_enabled)
                    <section id="comments" class="comments-flush space-y-2 border-t border-zinc-200 bg-zinc-50 p-4 sm:px-8 sm:py-6" aria-labelledby="comments-heading">
                        <div class="flex min-h-11 items-center justify-between gap-4">
                            <h2 id="comments-heading" class="text-xl font-semibold text-zinc-800">Comments</h2>

                            @guest
                                <a href="{{ route('spotify.login', ['post' => $post->slug]) }}" class="btn-primary mx-0 my-0 inline-flex min-h-11 items-center gap-2 px-4 text-sm font-medium">
                                    <flux:icon.brand.spotify variant="mini" class="icon-inline" />
                                    Sign in to comment
                                </a>
                            @endguest
                        </div>

                        <livewire:comments :model="$post" newest-first no-comments-text="Nobody has said anything yet." />
                    </section>
                @endif
            </x-card>

            @if ($nearby->isNotEmpty())
                <x-blog.keep-reading :posts="$nearby" />
            @endif
        </div>
    </div>
</div>
