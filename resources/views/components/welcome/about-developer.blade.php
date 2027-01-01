{{-- `solid` swaps the frosted glass for a regular card, on pages where everything else is one --}}
@props(['content', 'solid' => false])

@php
    $linkClasses = 'inline-flex items-center gap-2 px-4 py-2 rounded-lg text-sm font-medium text-gray-900 transition-colors '
        .($solid ? 'bg-zinc-100 hover:bg-zinc-200' : 'bg-gray-900/10 hover:bg-gray-900/20');
@endphp

<section @class(['px-4', 'pt-4' => $solid, 'py-10 md:py-16' => ! $solid])>
    <div class="max-w-4xl mx-auto" @unless ($solid) data-theme="{{ (auth()->user()?->appearance() ?? App\Enums\UI\Appearance::LIGHT)->value }}" @endunless>
        <div @class(['bg-white rounded-xl shadow-md p-6 md:p-8' => $solid, 'glass-card p-6 md:p-12' => ! $solid])>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-5 md:gap-8 items-center">
                <div class="flex justify-center">
                    <img src="{{ asset('images/me.jpg') }}" alt="Kyle" class="w-32 h-32 md:w-56 md:h-56 rounded-2xl border-4 border-ink object-cover shadow-lg">
                </div>
                {{-- Bio --}}
                <div class="md:col-span-2 text-center md:text-left">
                    <h2 class="text-2xl md:text-3xl font-bold text-gray-900 mb-3">{{ $content->get('about-dev-title') }}</h2>
                    <p class="text-gray-800/80 leading-relaxed mb-4">
                        {{ $content->get('about-dev-text') }}
                    </p>
                    <div class="flex flex-wrap gap-3 justify-center md:justify-start">
                        <a href="https://kyledoes.dev" class="{{ $linkClasses }}" target="_blank">
                            <flux:icon.globe-alt variant="mini" class="icon-inline" /> My Website
                        </a>
                        <a target="_blank" href="https://github.com/kyledoesdev" class="{{ $linkClasses }}">
                            <flux:icon.brand.github variant="mini" class="icon-inline" /> GitHub
                        </a>
                        <a target="_blank" href="https://ko-fi.com/spacelampsix" class="{{ $linkClasses }}">
                            <flux:icon.coffee variant="mini" class="icon-inline" /> Ko-fi
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>
