@props(['value', 'label', 'icon', 'color' => 'purple'])

@php
    $iconClasses = match ($color) {
        'green' => 'bg-green-100 text-green-600',
        'blue' => 'bg-blue-100 text-blue-600',
        default => 'bg-purple-100 text-purple-600',
    };

    $barClasses = match ($color) {
        'green' => 'from-green-300 to-cyan-300',
        'blue' => 'from-blue-300 to-purple-300',
        default => 'from-purple-400 to-blue-300',
    };
@endphp

<x-card
    x-data="{
        target: {{ $value }},
        shown: {{ $value }},
        countUp() {
            if (matchMedia('(prefers-reduced-motion: reduce)').matches) return;
            const start = performance.now();
            const step = (now) => {
                const progress = Math.min((now - start) / 1200, 1);
                this.shown = Math.round(this.target * (1 - Math.pow(1 - progress, 3)));
                if (progress < 1) requestAnimationFrame(step);
            };
            requestAnimationFrame(step);
        },
    }"
    x-intersect.once="countUp()"
    {{ $attributes->class(['relative px-3 pt-5 pb-4 md:p-6 shadow-xl! text-center']) }}
>
    <div class="absolute inset-x-0 top-0 h-1 bg-linear-to-r {{ $barClasses }}"></div>
    <div class="w-10 h-10 md:w-12 md:h-12 mx-auto mb-2 md:mb-3 rounded-full flex items-center justify-center {{ $iconClasses }}">
        <flux:icon :name="$icon" variant="mini" class="icon-inline md:text-xl" />
    </div>
    <p class="text-3xl md:text-5xl font-extrabold tracking-tight tabular-nums bg-linear-to-r from-purple-600 to-emerald-500 bg-clip-text text-transparent">
        <span x-text="shown.toLocaleString('en-US')">{{ number_format($value) }}</span>+
    </p>
    <p class="text-xs md:text-sm text-zinc-600 mt-1 font-semibold uppercase tracking-wide">{{ $label }}</p>
</x-card>
