@blaze(fold: true)

{{-- Our own drawing: the Heroicons microphone outline with grille lines on it. --}}

@props([
    'variant' => 'outline',
])

@php
$classes = Flux::classes('shrink-0')
    ->add(match($variant) {
        'outline' => '[:where(&)]:size-6',
        'solid' => '[:where(&)]:size-6',
        'mini' => '[:where(&)]:size-5',
        'micro' => '[:where(&)]:size-4',
    });

$strokeWidth = match ($variant) {
    'outline', 'solid' => 1.5,
    'mini' => 1.75,
    'micro' => 2,
};
@endphp

<svg {{ $attributes->class($classes) }} data-flux-icon xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="{{ $strokeWidth }}" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" data-slot="icon">
  <path d="M12 18.75a6.5 6.5 0 0 0 6.5-6.5v-1.5M12 18.75a6.5 6.5 0 0 1-6.5-6.5v-1.5M12 18.75v3.5m-3.75 0h7.5"/>
  <rect x="8.25" y="1.75" width="7.5" height="14" rx="3.75"/>
  <path d="M12.5 6h3.25M12.5 8.75h3.25M12.5 11.5h3.25"/>
</svg>
