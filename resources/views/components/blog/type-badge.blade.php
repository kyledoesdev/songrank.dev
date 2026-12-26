@props(['post'])

<span {{ $attributes->class(['inline-flex items-center gap-1.5 rounded-full bg-purple-100 px-2.5 py-1 text-xs font-medium text-purple-700']) }}>
    <flux:icon :name="$post->type->icon()" variant="mini" class="icon-inline" />
    {{ $post->type->label() }}
    @if ($post->version)
        <span class="tabular-nums">{{ $post->version }}</span>
    @endif
</span>
