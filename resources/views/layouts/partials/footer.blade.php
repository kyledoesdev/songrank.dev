<!-- Footer -->
<footer class="bg-night border-t border-white/10">
    <div class="container mx-auto px-4 py-4 md:px-6 md:py-8">
        <div class="grid grid-cols-1 md:grid-cols-3 gap-3 md:gap-8 text-center md:text-left">
            <!-- Brand -->
            <div class="flex flex-col items-center md:items-start gap-1 md:gap-2">
                <span class="text-base md:text-lg font-semibold bg-gradient-to-r from-purple-400 to-green-300 bg-clip-text text-transparent">
                    songrank.dev
                </span>
                <span class="text-xs md:text-sm text-white/60">
                    &copy; {{ now()->format('Y') }} Built by
                    <a class="font-medium text-purple-400 hover:text-purple-300 transition-colors" href="https://kyledoes.dev">Kyle</a>
                </span>
            </div>

            <!-- Links -->
            <div class="flex flex-col items-center gap-1 md:gap-2">
                <span class="text-xs font-semibold uppercase tracking-wider text-white/45 hidden md:block mb-1">Resources</span>
                <div class="flex flex-wrap items-center justify-center gap-x-1 md:gap-x-3">
                    @foreach (['about' => 'About', 'blog' => 'Blog', 'pricing' => 'Pricing', 'faq' => 'FAQ', 'terms' => 'Terms', 'privacy' => 'Privacy'] as $route => $label)
                        <a href="{{ route($route) }}" class="inline-flex items-center min-h-11 px-2 text-sm text-white/60 hover:text-white transition-colors">{{ $label }}</a>
                    @endforeach
                </div>
            </div>

            <!-- Social -->
            <div class="flex flex-col items-center md:items-end gap-1 md:gap-2">
                <span class="text-xs font-semibold uppercase tracking-wider text-white/45 hidden md:block mb-1 self-stretch text-center md:text-end">Connect</span>
                <div class="flex flex-wrap items-center justify-center md:justify-end gap-1">
                    @foreach (rescue(fn () => App\Seo\Organization::profileLinks(), collect(), false) as $profile)
                        <a target="_blank" rel="me noopener" href="{{ $profile['url'] }}" class="inline-flex items-center justify-center size-11 rounded-lg text-white/60 hover:text-purple-400 hover:bg-white/5 transition-colors" aria-label="{{ config('app.name') }} on {{ $profile['label'] }}">
                            <flux:icon :name="$profile['icon']" variant="mini" class="icon-inline text-lg" />
                        </a>
                    @endforeach
                    <a target="_blank" rel="noopener" href="https://discord.gg/zXe9kqyFEJ" class="inline-flex items-center justify-center size-11 rounded-lg text-white/60 hover:text-purple-400 hover:bg-white/5 transition-colors" aria-label="Discord">
                        <flux:icon.brand.discord variant="mini" class="icon-inline text-lg" />
                    </a>
                </div>
            </div>
        </div>
    </div>
</footer>