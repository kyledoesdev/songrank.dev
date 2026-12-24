<nav {{ $attributes->class(['flex flex-wrap items-center justify-center md:justify-end gap-2 px-4 pt-2']) }}>
    <a href="{{ route('explore') }}" class="inline-flex items-center gap-2 px-3 py-2 rounded-lg bg-white/20 hover:bg-white/30 text-sm font-medium text-gray-900 transition-all">
        <flux:icon.compass variant="mini" class="icon-inline" />
        Explore
    </a>
    @auth
        <a href="{{ route('dashboard') }}" class="btn-animated inline-flex items-center gap-2 px-4 py-2 text-sm font-semibold text-gray-900">
            <flux:icon.home variant="mini" class="icon-inline" />
            Dashboard
        </a>
    @else
        <a href="{{ route('spotify.login') }}" class="btn-animated inline-flex items-center gap-2 px-4 py-2 text-sm font-semibold text-gray-900">
            <flux:icon.brand.spotify variant="mini" class="icon-inline" />
            Sign in
        </a>
    @endauth
</nav>
