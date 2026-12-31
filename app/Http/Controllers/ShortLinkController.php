<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;

class ShortLinkController extends Controller
{
    public function __invoke(string $character): RedirectResponse
    {
        return redirect('/?'.http_build_query(array_filter([
            'utm_source' => config('analytics.short_links')[$character] ?? null,
            'utm_campaign' => 'social',
            'utm_content' => $character,
        ], fn (?string $value) => $value !== null)));
    }
}
