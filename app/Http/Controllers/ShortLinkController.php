<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;

class ShortLinkController extends Controller
{
    public function __invoke(string $character): RedirectResponse
    {
        return redirect('/?'.http_build_query(array_filter([
            'utm_source' => config('heycatch.short_link_platforms')[$character] ?? null,
            'utm_campaign' => 'heycatch',
            'utm_content' => $character,
        ], fn (?string $value) => $value !== null)));
    }
}
