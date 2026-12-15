<?php

namespace App\Providers\Filament;

use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Navigation\MenuItem;
use Filament\Navigation\NavigationGroup;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\Support\Enums\Width;
use Filament\Support\Icons\Heroicon;
use Filament\View\PanelsRenderHook;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Vite;
use Illuminate\View\Middleware\ShareErrorsFromSession;
use Kyledoesdev\Essentials\Middleware\IsDeveloper;

class AdminPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('admin')
            ->path('admin')
            ->login()
            ->colors([
                'primary' => Color::Violet,
                'gray' => Color::Slate,
            ])
            ->maxContentWidth(Width::Full)
            ->brandName('songrank.dev')
            ->navigationGroups([
                NavigationGroup::make('Billing')
                    ->collapsible(),
                NavigationGroup::make(config('app.name'))
                    ->collapsible(),
                NavigationGroup::make('Spotify Entities')
                    ->collapsible(),
                NavigationGroup::make('System')
                    ->collapsible(),
            ])
            ->renderHook(
                PanelsRenderHook::HEAD_END,
                fn (): string => '<script src="https://kit.fontawesome.com/07b7751319.js" crossorigin="anonymous"></script>',
            )
            ->renderHook(
                PanelsRenderHook::SCRIPTS_BEFORE,
                fn (): string => Vite::withEntryPoints(['resources/js/filament/chart-bar-images.js'])->toHtml(),
            )
            ->renderHook(
                PanelsRenderHook::GLOBAL_SEARCH_BEFORE,
                fn (): string => Blade::render('<x-environment-badge inline />'),
            )
            ->userMenuItems([
                MenuItem::make()
                    ->label('Application Health')
                    ->url(fn (): string => route('health').'?fresh', shouldOpenInNewTab: true)
                    ->icon(Heroicon::Heart),
            ])
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\\Filament\\Resources')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\\Filament\\Pages')
            ->discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\\Filament\\Widgets')
            ->middleware([
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                AuthenticateSession::class,
                ShareErrorsFromSession::class,
                PreventRequestForgery::class,
                SubstituteBindings::class,
                DisableBladeIconComponents::class,
                DispatchServingFilamentEvent::class,
            ])
            ->authMiddleware([
                Authenticate::class,
                IsDeveloper::class,
            ], isPersistent: true);
    }
}
