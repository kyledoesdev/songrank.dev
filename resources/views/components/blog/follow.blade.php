@use('App\Seo\Organization')

<section {{ $attributes->class(['rounded-xl bg-white p-4 shadow-md sm:p-6 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between']) }}>
    <div>
        <h2 class="font-semibold text-zinc-800">Follow along</h2>
        <p class="text-sm text-zinc-500">New features, music opinions and the occasional bad take.</p>
    </div>

    <div class="flex flex-wrap items-center gap-2">
        @foreach (Organization::profileLinks() as $profile)
            <a href="{{ $profile['url'] }}" target="_blank" rel="me noopener" class="inline-flex min-h-11 items-center gap-2 rounded-lg bg-zinc-100 px-3 text-sm font-medium text-zinc-700 transition-colors hover:bg-purple-100 hover:text-purple-700">
                <i class="{{ $profile['icon'] }}" aria-hidden="true"></i>
                {{ $profile['label'] }}
            </a>
        @endforeach
        <a href="https://discord.gg/zXe9kqyFEJ" target="_blank" rel="noopener" class="inline-flex min-h-11 items-center gap-2 rounded-lg bg-zinc-100 px-3 text-sm font-medium text-zinc-700 transition-colors hover:bg-purple-100 hover:text-purple-700">
            <i class="fa-brands fa-discord" aria-hidden="true"></i>
            Discord
        </a>
        <a href="{{ route('blog.feed') }}" class="inline-flex min-h-11 items-center gap-2 rounded-lg bg-zinc-100 px-3 text-sm font-medium text-zinc-700 transition-colors hover:bg-purple-100 hover:text-purple-700">
            <i class="fa-solid fa-rss" aria-hidden="true"></i>
            RSS
        </a>
    </div>
</section>
