<?php

use Symfony\Component\Finder\Finder;

describe('views', function () {
    it('System: restarts the support bubble after a wire:navigate visit, which skips the page load it starts on', function () {
        $navigatingViews = collect(Finder::create()->files()->in(resource_path('views'))->name('*.blade.php'))
            ->filter(fn (SplFileInfo $file) => str_contains(file_get_contents($file->getPathname()), 'wire:navigate'));

        expect($navigatingViews)->not->toBeEmpty()
            ->and(file_get_contents(resource_path('js/app.js')))->toContain("import './support-bubble';")
            ->and(file_get_contents(resource_path('js/support-bubble.js')))
            ->toContain('livewire:navigated')
            ->toContain('bootstrapSupportBubble');
    });
});
