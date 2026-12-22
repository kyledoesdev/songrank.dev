<div class="py-4" @if ($post->isLive()) x-data="postView(@js(route('blog.views', ['slug' => $post->slug])), @js(config('blog.views.after_seconds')))" @endif>
    <div class="mx-auto w-full max-w-3xl space-y-4">
        @unless ($post->isLive())
            <p class="rounded-lg bg-amber-100 px-4 py-3 text-sm text-amber-800">
                <i class="fa-solid fa-eye mr-1" aria-hidden="true"></i>
                {{ $post->statusLabel() }}. Only you can see this.
            </p>
        @endunless

        <x-card>
            <x-blog.cover :post="$post" eager />

            <div class="p-4 sm:p-8">
                <header class="space-y-4">
                    <div class="flex items-center justify-between gap-3">
                        <x-blog.type-badge :post="$post" />

                        @if ($post->isLive())
                            <x-share-buttons :url="$post->url()" :text="$post->title" />
                        @endif
                    </div>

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

                @if ($sections->count() > 2)
                    <details class="mt-6 rounded-lg bg-zinc-50 px-4 py-3 text-sm">
                        <summary class="cursor-pointer font-medium text-zinc-700">In this post</summary>
                        <ol class="mt-2 space-y-1">
                            @foreach ($sections as $section)
                                <li><a href="#{{ $section['id'] }}" class="block py-1 text-zinc-600 hover:text-purple-600">{{ $section['title'] }}</a></li>
                            @endforeach
                        </ol>
                    </details>
                @endif

                <x-prose class="mt-6 prose-headings:scroll-mt-4 prose-img:cursor-default prose-img:rounded-lg prose-img:border prose-img:border-zinc-200">{!! $post->body_html !!}</x-prose>
            </div>
        </x-card>

        @if ($older || $newer)
            <nav class="grid grid-cols-1 gap-4 sm:grid-cols-2" aria-label="More posts">
                @foreach (array_filter(['Older' => $older, 'Newer' => $newer]) as $label => $neighbor)
                    <a href="{{ $neighbor->url() }}" wire:navigate @class(['rounded-xl bg-white p-4 shadow-md transition-shadow hover:shadow-lg', 'sm:col-start-2 sm:text-right' => $label === 'Newer'])>
                        <span class="text-xs text-zinc-500">{{ $label }}</span>
                        <span class="block font-medium text-zinc-800">{{ $neighbor->title }}</span>
                    </a>
                @endforeach
            </nav>
        @endif

        <x-blog.follow />

        @if ($post->isLive() && $post->comments_enabled)
            <x-card id="comments">
                <div class="px-4 pb-8 sm:px-8">
                    @guest
                        <p class="pt-6 text-sm text-zinc-600">
                            <a href="{{ route('spotify.login', ['post' => $post->slug]) }}" class="font-semibold text-purple-600 hover:underline">
                                <i class="fa-brands fa-spotify" aria-hidden="true"></i>
                                Sign in with Spotify
                            </a>
                            to join the conversation.
                        </p>
                    @endguest

                    <livewire:comments
                        :model="$post"
                        newest-first
                        no-comments-text="No comments yet. You could be the first!"
                    />
                </div>
            </x-card>
        @endif
    </div>
</div>
