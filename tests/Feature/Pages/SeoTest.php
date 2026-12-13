<?php

use App\Models\ApplicationDashboard;
use App\Models\User;
use App\Seo\Organization;
use Illuminate\Testing\TestResponse;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\get;

describe('page titles and descriptions', function () {
    test('every public page has a title search results show in full and one description of a useful length', function (string $route) {
        $response = get(route($route))->assertOk();

        expect(mb_strlen(seoTitle($response)))->toBeBetween(30, 60)
            ->and(seoDescriptions($response))->toHaveCount(1)
            ->and(mb_strlen(seoDescriptions($response)[0]))->toBeBetween(110, 160);
    })->with(['welcome', 'about', 'faq', 'pricing', 'explore', 'leaderboards', 'terms', 'privacy']);

    test('a profile names its owner in the title and description', function () {
        $user = User::factory()->create(['name' => 'Taylor']);

        $response = actingAs($user)->get(route('profile', ['id' => $user->spotify_id]))
            ->assertOk()
            ->assertSee('"@type":"ProfilePage"', escape: false);

        expect(seoTitle($response))->toContain($user->name)
            ->and(seoDescriptions($response)[0])->toContain($user->name)
            ->and(mb_strlen(seoTitle($response)))->toBeBetween(30, 60)
            ->and(mb_strlen(seoDescriptions($response)[0]))->toBeBetween(110, 160);
    });

    test('a long profile name still fits', function () {
        $user = User::factory()->create(['name' => str_repeat('a', 80)]);

        $response = get(route('profile', ['id' => $user->spotify_id]))->assertOk();

        expect(mb_strlen(seoTitle($response)))->toBeLessThanOrEqual(60)
            ->and(mb_strlen(seoDescriptions($response)[0]))->toBeLessThanOrEqual(160);
    });
});

describe('page schema', function () {
    test('explore and leaderboards describe their lists', function (string $route, string $type) {
        get(route($route))
            ->assertOk()
            ->assertSee('"@type":"'.$type.'"', escape: false);
    })->with([['explore', 'CollectionPage'], ['leaderboards', 'ItemList']]);

    test('every page carries the Organization behind the site', function (string $route) {
        $organization = collect(seoSchemas(get(route($route))->assertOk()))
            ->firstWhere('@type', 'Organization');

        expect($organization)->not->toBeNull()
            ->and($organization['name'])->toBe(config('app.name'))
            ->and($organization['url'])->toBe(config('app.url'))
            ->and($organization['sameAs'])->not->toBeEmpty()
            ->and($organization['founder']['@type'])->toBe('Person');
    })->with(['welcome', 'about', 'explore', 'terms']);

    test('the Organization lists the profiles saved in App Settings', function () {
        ApplicationDashboard::query()->first()->update([
            'organization_profiles' => ['https://x.com/songrank'],
            'founder_profiles' => ['https://kyledoes.dev'],
        ]);

        $organization = collect(seoSchemas(get(route('about'))))->firstWhere('@type', 'Organization');

        expect($organization['sameAs'])->toBe(['https://x.com/songrank'])
            ->and($organization['founder']['sameAs'])->toBe(['https://kyledoes.dev']);
    });

    test('a page without its own description uses the one saved in App Settings', function () {
        ApplicationDashboard::query()->first()->update(['site_description' => str_repeat('Rank songs two at a time. ', 5)]);

        expect(seoDescriptions(get(route('welcome')))[0])->toBe(str_repeat('Rank songs two at a time. ', 5));
    });

    test('a page with its own description keeps it', function (string $route) {
        expect(seoDescriptions(get(route($route))))->toHaveCount(1)
            ->and(seoDescriptions(get(route($route)))[0])->not->toBe(Organization::description());
    })->with(['about', 'faq', 'explore', 'privacy']);

    test('the homepage describes the app with the same words as the site', function () {
        $app = collect(seoSchemas(get(route('welcome'))))->firstWhere('@type', 'WebApplication');

        expect($app['description'])->toBe(Organization::description());
    });
});

describe('llms.txt link', function () {
    test('layout includes llms.txt link tag', function () {
        get(route('welcome'))
            ->assertOk()
            ->assertSee('<link rel="help" type="text/plain" href="/llms.txt">', escape: false);
    });
});

function seoTitle(TestResponse $response): string
{
    preg_match('/<title>(.*?)<\/title>/s', $response->getContent(), $matches);

    return html_entity_decode(trim($matches[1] ?? ''), ENT_QUOTES | ENT_HTML5);
}

/**
 * @return list<string>
 */
function seoDescriptions(TestResponse $response): array
{
    preg_match_all('/<meta name="description" content="([^"]*)"/', $response->getContent(), $matches);

    return array_map(fn (string $description) => html_entity_decode($description, ENT_QUOTES | ENT_HTML5), $matches[1]);
}

/**
 * @return list<array<string, mixed>>
 */
function seoSchemas(TestResponse $response): array
{
    preg_match_all('/<script type="application\/ld\+json">(.*?)<\/script>/s', $response->getContent(), $matches);

    return array_map(fn (string $json) => json_decode($json, true), $matches[1]);
}
