<?php

use App\Enums\CrateEntityType;
use App\Livewire\Reviews\Setup\AlbumSetup;
use App\Models\Album;
use App\Models\Review;
use App\Models\SearchPick;
use App\Models\User;
use Livewire\Livewire;

describe('choosing what to review', function () {
    it('counts the subject chosen', function () {
        Livewire::actingAs(User::factory()->createOne())
            ->test(AlbumSetup::class)
            ->set('searchResults', [albumEntry()])
            ->call('chooseSubject', 'currents-id')
            ->assertSet('subject.id', 'currents-id');

        expect(SearchPick::query()->with('entity')->sole())
            ->domain->toBe(CrateEntityType::REVIEW)
            ->entity->entity_type->toBe('album')
            ->entity->spotify_id->toBe('currents-id');
    });

    it('counts nothing when the subject was already reviewed', function () {
        $user = User::factory()->createOne();
        $album = Album::factory()->createOne(['album_id' => 'currents-id']);
        Review::factory()->for($user)->createOne(['subject_id' => $album->getKey()]);

        Livewire::actingAs($user)
            ->test(AlbumSetup::class)
            ->set('searchResults', [albumEntry()])
            ->call('chooseSubject', 'currents-id')
            ->assertSet('subject', null);

        expect(SearchPick::query()->exists())->toBeFalse();
    });
});
