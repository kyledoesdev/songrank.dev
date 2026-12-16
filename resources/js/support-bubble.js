/**
 * Spatie's support bubble starts itself on the window's `load` event, which a
 * wire:navigate visit never fires. Livewire also sends `livewire:navigated` on
 * the first full load, when `load` has done the work, so that one is skipped.
 */
let isFirstLoad = true;

document.addEventListener('livewire:navigated', () => {
    if (isFirstLoad) {
        isFirstLoad = false;

        return;
    }

    if (typeof window.bootstrapSupportBubble !== 'function') {
        return;
    }

    document
        .querySelectorAll('.spatie-support-bubble')
        .forEach((bubble) => window.bootstrapSupportBubble(bubble));
});
