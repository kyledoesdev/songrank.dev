<?php

use Symfony\Component\Finder\Finder;

describe('views', function () {
    it('System: never swap pages with wire:navigate, which skips the page load the support bubble starts on', function () {
        $views = collect(Finder::create()->files()->in(resource_path('views'))->name('*.blade.php'))
            ->filter(fn (SplFileInfo $file) => str_contains(file_get_contents($file->getPathname()), 'wire:navigate'))
            ->map(fn (SplFileInfo $file) => $file->getRelativePathname())
            ->values()
            ->all();

        expect(collect(Finder::create()->files()->in(resource_path('views'))->name('*.blade.php')))->not->toBeEmpty()
            ->and($views)->toBe([]);
    });
});
