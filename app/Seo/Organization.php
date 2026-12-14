<?php

namespace App\Seo;

use App\Enums\Seo\ProfileSite;
use App\Models\ApplicationDashboard;
use Illuminate\Support\Collection;
use Illuminate\Support\Uri;

final class Organization
{
    /**
     * The site description, edited in App Settings and shared by the meta
     * description, the Organization and the homepage's WebApplication.
     */
    public static function description(): string
    {
        return ApplicationDashboard::organization()['description'];
    }

    /**
     * SongRank's own profiles from App Settings with the label and icon of each site,
     * for the footer's social links. A site the enum doesn't know gets a plain link.
     *
     * @return Collection<int, array{url: string, label: string, icon: string}>
     */
    public static function profileLinks(): Collection
    {
        return collect(ApplicationDashboard::organization()['profiles'])
            ->map(function (string $url): array {
                $site = ProfileSite::fromUrl($url);

                return [
                    'url' => $url,
                    'label' => $site?->label() ?? (string) Uri::of($url)->host(),
                    'icon' => $site?->icon() ?? 'fa-solid fa-link',
                ];
            });
    }

    /**
     * The Organization every page carries, binding the site to SongRank as one entity.
     * Its sameAs lists profiles SongRank itself owns. The developer's personal accounts
     * go on the founder, since sameAs says "this is the same entity as that one".
     *
     * @return array<string, mixed>
     */
    public function schema(): array
    {
        $organization = ApplicationDashboard::organization();

        return array_filter([
            '@context' => 'https://schema.org',
            '@type' => 'Organization',
            'name' => config('app.name'),
            'url' => config('app.url'),
            'logo' => asset('images/logo.png'),
            'description' => $organization['description'],
            'sameAs' => $organization['profiles'],
            'founder' => array_filter([
                '@type' => 'Person',
                'name' => 'Kyle Evangelisto',
                'url' => 'https://kyledoes.dev',
                'sameAs' => $organization['founder_profiles'],
            ], fn ($value) => filled($value)),
            'parentOrganization' => [
                '@type' => 'Organization',
                'name' => 'Space Lamp Studios LLC',
            ],
        ], fn ($value) => filled($value));
    }
}
