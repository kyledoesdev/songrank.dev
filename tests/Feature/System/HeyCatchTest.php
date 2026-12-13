<?php

use App\Actions\Analytics\SendHeyCatchEvent;
use App\Models\ApplicationDashboard;
use App\Models\User;
use Illuminate\Support\Facades\Http;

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

describe('the HeyCatch short links', function () {
    it('tags a platform letter with its source', function (string $character, string $platform) {
        get("/{$character}")->assertRedirect('/?'.http_build_query([
            'utm_source' => $platform,
            'utm_campaign' => 'heycatch',
            'utm_content' => $character,
        ]));
    })->with([['x', 'x'], ['r', 'reddit'], ['i', 'instagram'], ['h', 'threads']]);

    it('tags every other letter and digit with the campaign only', function (string $character) {
        get("/{$character}")->assertRedirect('/?'.http_build_query([
            'utm_campaign' => 'heycatch',
            'utm_content' => $character,
        ]));
    })->with(['a', 'q', 'z', '0', '9']);

    it('leaves the home page and longer paths alone', function () {
        get(route('welcome'))->assertOk();
        get('/ab')->assertNotFound();
    });
});

describe('server events', function () {
    it('sends nothing unless HeyCatch is switched on', function () {
        Http::fake();
        config(['heycatch.enabled' => false]);

        (new SendHeyCatchEvent)->handle(User::factory()->createOne(), 'pro_purchased');

        Http::assertNothingSent();
    });

    it('sends nothing when switched off in the admin dashboard', function () {
        Http::fake();
        config(['heycatch.enabled' => true]);
        ApplicationDashboard::query()->first()->update(['heycatch_enabled' => false]);

        (new SendHeyCatchEvent)->handle(User::factory()->createOne(), 'pro_purchased');

        Http::assertNothingSent();
    });

    it('sends nothing without its keys', function () {
        Http::fake();
        config(['heycatch.enabled' => true, 'heycatch.ingest_key' => null]);

        (new SendHeyCatchEvent)->handle(User::factory()->createOne(), 'pro_purchased');

        Http::assertNothingSent();
    });

    it('sends a server-tagged business event when switched on', function () {
        Http::fake();
        config(['heycatch.enabled' => true]);

        (new SendHeyCatchEvent)->handle(User::factory()->createOne(), 'pro_purchased');

        Http::assertSent(fn ($request) => $request['api_key'] === config('heycatch.ingest_key')
            && $request['properties']['$lib'] === 'heycatch-python'
            && $request['properties']['$groups']['project'] === config('heycatch.project_key'));
    });
});

function heycatchIdentityTag(User $user, string $plan): string
{
    return "content=\"{$user->id}\" data-plan=\"{$plan}\" data-signup-date=\"{$user->created_at->toDateString()}\"";
}
