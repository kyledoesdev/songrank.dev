@use('App\Seo\Organization')

<footer class="bg-night">
    <div class="h-px bg-linear-to-r from-transparent via-purple-400/60 to-transparent" aria-hidden="true"></div>

    <div class="container mx-auto px-4 md:px-6">
        <div class="flex flex-col items-center gap-1 pt-4 pb-2 md:flex-row md:justify-between md:py-3">
            <a href="{{ route('welcome') }}" class="inline-flex min-h-11 items-center gap-2.5 font-semibold text-white">
                <img src="{{ logo() }}" alt="" class="size-7 rounded-lg">
                songrank.dev
            </a>

            <nav class="flex flex-wrap items-center justify-center" aria-label="Footer">
                @foreach (['about' => 'About', 'blog' => 'Blog', 'pricing' => 'Pricing', 'faq' => 'FAQ'] as $route => $label)
                    <a href="{{ route($route) }}" class="inline-flex min-h-11 items-center px-3 text-sm font-medium text-white/70 transition-colors hover:text-white">{{ $label }}</a>
                @endforeach
            </nav>

            <div class="flex items-center justify-center">
                @foreach (Organization::communityLinks() as $link)
                    <a href="{{ $link['url'] }}" target="_blank" rel="me noopener" class="inline-flex size-11 items-center justify-center rounded-lg text-white/60 transition-colors hover:text-purple-400" aria-label="{{ config('app.name') }} on {{ $link['label'] }}">
                        <flux:icon :name="$link['icon']" variant="mini" class="icon-inline text-lg" />
                    </a>
                @endforeach
            </div>
        </div>

        <div class="flex items-center justify-between border-t border-white/10 py-1 text-xs text-white/60">
            <p>
                &copy; {{ now()->format('Y') }} Built by
                <a href="https://kyledoes.dev" class="inline-flex min-h-11 items-center font-medium text-purple-400 transition-colors hover:text-purple-300">Kyle</a>
            </p>

            <div class="flex items-center">
                @foreach (['terms' => 'Terms', 'privacy' => 'Privacy'] as $route => $label)
                    <a href="{{ route($route) }}" @class(['inline-flex min-h-11 items-center px-3 transition-colors hover:text-white', '-mr-3' => $loop->last])>{{ $label }}</a>
                @endforeach
            </div>
        </div>
    </div>
</footer>
