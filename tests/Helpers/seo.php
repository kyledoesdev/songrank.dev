<?php

use Illuminate\Testing\TestResponse;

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
