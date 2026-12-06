@use('App\Enums\UI\Appearance')

<div>
    <flux:radio.group
        wire:model.live="appearance"
        x-init="$watch('$wire.appearance', value => document.documentElement.dataset.theme = value)"
        variant="segmented"
        :size="$withLabels ? null : 'sm'"
        aria-label="Appearance"
        data-appearance-toggle
    >
        @foreach (Appearance::cases() as $option)
            <flux:radio
                :value="$option->value"
                :icon="$option->icon()"
                :label="$withLabels ? $option->label() : null"
                :aria-label="$option->label()"
            />
        @endforeach
    </flux:radio.group>
</div>
