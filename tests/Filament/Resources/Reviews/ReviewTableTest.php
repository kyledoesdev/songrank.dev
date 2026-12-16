<?php

use App\Enums\ReviewType;
use App\Filament\Resources\Reviews\Pages\ListReviews;
use App\Models\Review;
use Livewire\Livewire;

describe('review table', function () {
    test('renders the table', function () {
        $review = Review::factory()->published()->createOne();

        Livewire::actingAs(kyle())
            ->test(ListReviews::class)
            ->assertCanSeeTableRecords([$review])
            ->assertOk();
    });

    test('shows the score out of ten and the subject', function () {
        $review = Review::factory()->published()->createOne(['stars' => 8.5]);

        Livewire::actingAs(kyle())
            ->test(ListReviews::class)
            ->assertTableColumnFormattedStateSet('stars', $review->score().'/10', $review)
            ->assertTableColumnStateSet('subject', $review->subject->name(), $review);
    });

    test('hides drafts by default', function () {
        $published = Review::factory()->published()->createOne();
        $draft = Review::factory()->createOne();

        Livewire::actingAs(kyle())
            ->test(ListReviews::class)
            ->assertCanSeeTableRecords([$published])
            ->assertCanNotSeeTableRecords([$draft]);
    });

    test('shows drafts when the filter is toggled off', function () {
        $published = Review::factory()->published()->createOne();
        $draft = Review::factory()->createOne();

        Livewire::actingAs(kyle())
            ->test(ListReviews::class)
            ->filterTable('hide_incomplete', false)
            ->assertCanSeeTableRecords([$published, $draft]);
    });

    test('filters by type', function () {
        $album = Review::factory()->published()->ofType(ReviewType::ALBUM)->createOne();
        $track = Review::factory()->published()->ofType(ReviewType::TRACK)->createOne();

        Livewire::actingAs(kyle())
            ->test(ListReviews::class)
            ->filterTable('type', ReviewType::ALBUM->value)
            ->assertCanSeeTableRecords([$album])
            ->assertCanNotSeeTableRecords([$track]);
    });

    test('shows deleted reviews through the trashed filter', function () {
        $review = Review::factory()->published()->createOne();
        $review->delete();

        Livewire::actingAs(kyle())
            ->test(ListReviews::class)
            ->assertCanNotSeeTableRecords([$review])
            ->filterTable('trashed', true)
            ->assertCanSeeTableRecords([$review]);
    });

    test('lists the newest reviews first', function () {
        $older = Review::factory()->published()->createOne(['created_at' => now()->subWeek()]);
        $newer = Review::factory()->published()->createOne(['created_at' => now()]);
        $oldest = Review::factory()->published()->createOne(['created_at' => now()->subMonth()]);

        Livewire::actingAs(kyle())
            ->test(ListReviews::class)
            ->assertCanSeeTableRecords([$newer, $older, $oldest], inOrder: true);
    });
});
