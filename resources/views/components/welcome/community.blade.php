@props(['content'])

@php
    $items = [
        ['key' => 'explore', 'icon' => 'globe-alt'],
        ['key' => 'share', 'icon' => 'share'],
        ['key' => 'embed', 'icon' => 'code-bracket'],
        ['key' => 'comment', 'icon' => 'chat-bubble-left-right'],
        ['key' => 'react', 'icon' => 'face-smile'],
    ];
@endphp

<section class="py-10 md:py-16 px-4">
    <div class="max-w-6xl mx-auto">
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-8 items-center">
            <div>
                <h2 class="text-3xl md:text-4xl font-bold text-gray-900 mb-5 text-center lg:text-left">{{ $content->get('community-title') }}</h2>
                <div class="space-y-4 md:space-y-5">
                    @foreach ($items as $item)
                        <div class="flex gap-3 items-start">
                            <div class="shrink-0 w-8 h-8 rounded-lg bg-white/20 flex items-center justify-center">
                                <flux:icon :name="$item['icon']" variant="mini" class="icon-inline text-sm text-gray-900" />
                            </div>
                            <div>
                                <h4 class="text-sm font-bold text-gray-900">{{ $content->get("community-{$item['key']}-title") }}</h4>
                                <p class="text-sm text-gray-800/60">{{ $content->get("community-{$item['key']}-text") }}</p>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>

            <div class="rounded-2xl border border-white/10 shadow-xl overflow-hidden">
                <video
                    x-data
                    x-intersect.once="
                        $el.querySelectorAll('source').forEach(source => source.src = source.dataset.src);
                        $el.load();
                        matchMedia('(prefers-reduced-motion: reduce)').matches ? $el.controls = true : $el.play();
                    "
                    poster="{{ asset('videos/ranking-demo-poster.webp') }}"
                    aria-label="{{ config('app.name') }} ranking demo"
                    class="w-full h-auto aspect-video"
                    muted
                    loop
                    playsinline
                    preload="none"
                >
                    <source data-src="{{ asset('videos/ranking-demo.webm') }}" type="video/webm">
                    <source data-src="{{ asset('videos/ranking-demo.mp4') }}" type="video/mp4">
                </video>
            </div>
        </div>
    </div>
</section>
