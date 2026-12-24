<?php

use App\Enums\Artists\ArtistChartCard;
use App\Enums\Artists\ArtistInsightType;
use App\Enums\Artists\ArtistShelf;
use App\Enums\Artists\ArtistsTab;
use App\Enums\Billing\Plan;
use App\Enums\Billing\ProLicenseSource;
use App\Enums\Billing\ProLicenseStatus;
use App\Enums\CrateEntityType;
use App\Enums\LegalDocumentType;
use App\Enums\RankingType;
use App\Enums\ReviewType;
use App\Enums\Seo\ProfileSite;
use App\Enums\ShareTarget;
use App\Enums\TierlistType;
use Flux\Flux;
use Illuminate\Support\Facades\File;

describe('icons', function () {
    it('has a Flux icon for every enum case', function (string $enum) {
        foreach ($enum::cases() as $case) {
            expect(Flux::componentExists("icon.{$case->icon()}"))->toBeTrue("{$enum}::{$case->name} names an icon that does not exist: {$case->icon()}");
        }
    })->with([
        ArtistChartCard::class,
        ArtistInsightType::class,
        ArtistShelf::class,
        ArtistsTab::class,
        CrateEntityType::class,
        LegalDocumentType::class,
        Plan::class,
        ProfileSite::class,
        ProLicenseSource::class,
        ProLicenseStatus::class,
        RankingType::class,
        ReviewType::class,
        ShareTarget::class,
        TierlistType::class,
    ]);

    it('has a Flux icon for every one a view names', function () {
        $names = collect(File::allFiles(resource_path('views')))
            ->flatMap(fn (SplFileInfo $file) => str(File::get($file->getPathname()))->matchAll('/<flux:icon\.([a-z0-9.-]+)/'))
            ->unique();

        expect($names)->not->toBeEmpty()
            ->and($names->reject(fn (string $name) => Flux::componentExists("icon.{$name}"))->values()->all())->toBe([]);
    });

    it('never loads Font Awesome', function () {
        $offenders = collect([...File::allFiles(resource_path('views')), ...File::allFiles(app_path())])
            ->reject(fn (SplFileInfo $file) => str_contains($file->getPathname(), 'views/vendor/comments'))
            ->filter(fn (SplFileInfo $file) => preg_match('/kit\.fontawesome|[\s"\']fa-[a-z]/', File::get($file->getPathname())) === 1)
            ->map(fn (SplFileInfo $file) => $file->getRelativePathname())
            ->values();

        expect($offenders->all())->toBe([]);
    });
});
