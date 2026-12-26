@blaze(fold: true)

{{-- Our own drawing: a winners' podium with a star over first place. --}}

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
@endphp

<svg {{ $attributes->class($classes) }} data-flux-icon xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true" data-slot="icon">
  <path stroke="currentColor" stroke-width="0.8" stroke-linejoin="round" d="M12.00 1.00L13.23 3.90L16.37 4.18L14.00 6.25L14.70 9.32L12.00 7.70L9.30 9.32L10.00 6.25L7.63 4.18L10.77 3.90Z"/>
  <rect x="1.75" y="14.5" width="6.25" height="7.5" rx="1.25"/>
  <rect x="8.875" y="11.75" width="6.25" height="10.25" rx="1.25"/>
  <rect x="16" y="17" width="6.25" height="5" rx="1.25"/>
</svg>
