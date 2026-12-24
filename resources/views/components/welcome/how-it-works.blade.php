@props(['content'])

@php
    $modes = [
        ['key' => 'rankings', 'icon' => 'ranking-star', 'color' => 'purple'],
        ['key' => 'tierlists', 'icon' => 'square-3-stack-3d', 'color' => 'green'],
        ['key' => 'reviews', 'icon' => 'pen-tool', 'color' => 'blue'],
    ];
@endphp

<section class="py-10 md:py-16 px-4">
    <div class="max-w-6xl mx-auto">
        <div class="text-center mb-8 md:mb-12">
            <h2 class="text-3xl md:text-4xl font-bold text-gray-900">{{ $content->get('how-it-works-title') }}</h2>
            <p class="mt-2 md:mt-3 text-base md:text-lg text-gray-800/60">{{ $content->get('how-it-works-subtitle') }}</p>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
            @foreach ($modes as $mode)
                <div class="bg-white/15 backdrop-blur-sm rounded-2xl p-5 md:p-8 border border-white/20 shadow-lg text-center hover:bg-white/25 transition-all">
                    <div @class([
                        'w-12 h-12 md:w-16 md:h-16 mx-auto mb-3 md:mb-4 rounded-full flex items-center justify-center',
                        'bg-purple-400/20 text-purple-600' => $mode['color'] === 'purple',
                        'bg-green-400/20 text-green-600' => $mode['color'] === 'green',
                        'bg-blue-400/20 text-blue-600' => $mode['color'] === 'blue',
                    ])>
                        <flux:icon :name="$mode['icon']" variant="mini" class="icon-inline text-xl md:text-2xl" />
                    </div>
                    <h3 class="text-xl font-bold text-gray-900 mb-2">{{ $content->get("how-it-works-{$mode['key']}-title") }}</h3>
                    <p class="text-gray-800/60">{{ $content->get("how-it-works-{$mode['key']}-text") }}</p>
                </div>
            @endforeach
        </div>
    </div>
</section>
