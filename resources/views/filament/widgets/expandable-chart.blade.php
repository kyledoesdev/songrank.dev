@use('Filament\Support\Icons\Heroicon')

{{-- Filament's own chart view, plus a button that grows the widget to fill the window --}}
<x-filament-widgets::widget
    x-data="{ expanded: false }"
    x-bind:class="{ 'expandable-chart-expanded': expanded }"
    x-effect="document.documentElement.classList.toggle('has-expanded-chart', expanded)"
    x-on:keydown.escape.window="expanded = false"
    class="expandable-chart"
>
    <button
        type="button"
        class="expandable-chart-toggle"
        x-on:click="expanded = ! expanded"
        x-bind:aria-pressed="expanded"
        x-bind:title="expanded ? 'Shrink' : 'Expand'"
        aria-label="Expand {{ $this->getHeading() }}"
    >
        <x-filament::icon :icon="Heroicon::ArrowsPointingOut" x-show="! expanded" />
        <x-filament::icon :icon="Heroicon::ArrowsPointingIn" x-show="expanded" x-cloak />
    </button>

    @include('filament-widgets::chart-widget')
</x-filament-widgets::widget>
