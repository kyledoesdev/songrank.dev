<?php

use App\Models\ApplicationDashboard;
use App\Models\User;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\get;

describe('the HeyCatch identity tag', function () {
    it('identifies a free account by its id', function () {
        $user = User::factory()->createOne();

        actingAs($user)
            ->get(route('explore'))
            ->assertOk()
            ->assertSee(heycatchIdentityTag($user, 'free'), false);
    });

    it('marks a Pro account as Pro', function () {
        $user = proUser();

        actingAs($user)
            ->get(route('explore'))
            ->assertOk()
            ->assertSee(heycatchIdentityTag($user, 'pro'), false);
    });

    it('loads nothing when HeyCatch is switched off', function () {
        ApplicationDashboard::query()->first()->update(['heycatch_enabled' => false]);

        actingAs(User::factory()->createOne())
            ->get(route('explore'))
            ->assertOk()
            ->assertSee('<meta name="csrf-token"', false)
            ->assertDontSee('name="heycatch-project-key"', false)
            ->assertDontSee('name="heycatch-identity"', false);
    });

    it('identifies nobody for a guest', function () {
        get(route('explore'))
            ->assertOk()
            ->assertSee('<meta name="heycatch-project-key" content="'.config('heycatch.project_key').'">', false)
            ->assertDontSee('name="heycatch-identity"', false);
    });
});

function heycatchIdentityTag(User $user, string $plan): string
{
    return "content=\"{$user->id}\" data-plan=\"{$plan}\" data-signup-date=\"{$user->created_at->toDateString()}\"";
}
