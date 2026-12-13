<?php

namespace App\Http\Middleware;

use App\Seo\Organization;
use Closure;
use Illuminate\Http\Request;
use Laravel\Head\Facades\Head;
use Symfony\Component\HttpFoundation\Response;

class AddOrganizationToHead
{
    /**
     * Give every page the site description and SongRank's Organization, both edited
     * in App Settings. Added per request rather than in the head defaults, which run
     * at boot. A page that sets its own description overrides this one.
     */
    public function handle(Request $request, Closure $next): Response
    {
        rescue(function () {
            Head::description(Organization::description());
            Head::schema((new Organization)->schema());
        }, report: false);

        return $next($request);
    }
}
