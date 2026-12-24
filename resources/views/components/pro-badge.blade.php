@props(['user'])

@if ($user?->is_pro)
    @php
        $since = $user->formattedProSince();
        $label = $since ? config('app.name')." Pro since {$since}" : config('app.name').' Pro';
    @endphp

    <span
        {{ $attributes->class(['relative inline-flex shrink-0 items-center justify-center align-middle']) }}
        x-data="{ open: false, badge: null }"
        x-init="badge = $el"
        x-on:mouseenter="open = true"
        x-on:mouseleave="open = false"
        role="img"
        aria-label="{{ $label }}"
        data-pro-badge
    >
        <flux:icon.check-badge variant="mini" class="icon-inline text-primary-icon" />

        {{-- Teleported, because most names sit in a truncated row that would clip it. --}}
        <template x-if="open">
            <template x-teleport="body">
                <span
                    x-anchor.top.offset.6="badge"
                    class="z-50 pointer-events-none whitespace-nowrap rounded-md bg-ink px-2 py-1 text-xs font-medium text-white shadow-lg"
                    role="tooltip"
                >
                    {{ $label }}
                </span>
            </template>
        </template>
    </span>
@endif
