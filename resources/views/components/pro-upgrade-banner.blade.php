@blaze(fold: true)

<div {{ $attributes->merge(['class' => 'rounded-xl border border-purple-200 bg-purple-50 p-6 text-center']) }}>
    <flux:icon.star variant="mini" class="icon-inline text-2xl text-purple-400" />

    {{ $slot }}

    <div class="mt-4 flex flex-wrap items-center justify-center gap-2">
        <a href="{{ route('billing') }}" class="btn-primary p-3">
            <flux:icon.star variant="mini" class="icon-inline mr-1" />
            Go Pro &mdash; $10 once
        </a>

        {{ $actions ?? '' }}
    </div>
</div>
