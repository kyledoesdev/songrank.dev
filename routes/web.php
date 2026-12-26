<?php

use App\Http\Controllers\NewsletterUnsubscribeController;
use App\Http\Controllers\ShortLinkController;
use App\Http\Controllers\SitemapController;
use App\Http\Controllers\SpotifyAuthController;
use App\Livewire\About;
use App\Livewire\Dashboard\Dashboard;
use App\Livewire\Explorer;
use App\Livewire\Faq;
use App\Livewire\Leaderboards;
use App\Livewire\Legal\Privacy;
use App\Livewire\Legal\Terms;
use App\Livewire\Notifications\ShowAll as Notifications;
use App\Livewire\Pricing;
use App\Livewire\Profile\Profile;
use App\Livewire\Profile\Settings;
use App\Livewire\Welcome\Welcome;
use Illuminate\Auth\Middleware\Authenticate;
use Illuminate\Routing\Middleware\ValidateSignature;
use Illuminate\Support\Facades\Route;
use Kyledoesdev\Essentials\Middleware\IsDeveloper;
use Spatie\Comments\Http\Controllers\UnsubscribeFromNotificationsController;
use Spatie\Health\Http\Controllers\HealthCheckResultsController;

Route::livewire('/', Welcome::class)
    ->name('welcome');

Route::livewire('/about', About::class)
    ->name('about')
    ->withHead(title: 'About SongRank and the developer behind it');

Route::livewire('/terms', Terms::class)
    ->name('terms')
    ->withHead(title: 'Terms of Service for accounts and Pro');

Route::livewire('/privacy', Privacy::class)
    ->name('privacy')
    ->withHead(title: 'Privacy Policy: what we collect and why');

Route::livewire('/faq', Faq::class)
    ->name('faq')
    ->withHead(title: 'FAQ: rankings, tier lists, reviews and Pro');

Route::livewire('/pricing', Pricing::class)
    ->name('pricing')
    ->withHead(title: 'Pricing: free plan and one-time Pro upgrade');

Route::livewire('/explore', Explorer::class)
    ->name('explore')
    ->withHead(title: 'Explore song rankings, tier lists and reviews');

Route::livewire('/leaderboards', Leaderboards::class)
    ->name('leaderboards')
    ->withHead(title: 'Leaderboards: top artists, rankers and reviews');

Route::livewire('/profile/{id}', Profile::class)
    ->name('profile');

Route::get('/login/spotify', [SpotifyAuthController::class, 'login'])->name('spotify.login');
Route::get('/login/spotify/callback', [SpotifyAuthController::class, 'processLogin'])->name('spotify.process_login');
Route::get('/logout', [SpotifyAuthController::class, 'logout'])->name('logout');

Route::middleware(ValidateSignature::class)->group(function () {
    Route::get('/comment-subscription/{commentNotificationSubscription}/unsubscribe', [UnsubscribeFromNotificationsController::class, 'askConfirmation'])
        ->name('comments::notifications.unsubscribe');

    Route::post('/comment-subscription/{commentNotificationSubscription}/unsubscribe', [UnsubscribeFromNotificationsController::class, 'unsubscribe']);

    Route::get('/newsletter/{user}/unsubscribe', [NewsletterUnsubscribeController::class, 'create'])
        ->name('newsletter.unsubscribe')
        ->withHead(title: 'Unsubscribe', robots: 'noindex, nofollow');

    Route::post('/newsletter/{user}/unsubscribe', [NewsletterUnsubscribeController::class, 'store'])
        ->withHead(title: 'Unsubscribe', robots: 'noindex, nofollow');
});

Route::middleware(Authenticate::class)->group(function () {
    Route::livewire('/dashboard', Dashboard::class)
        ->name('dashboard')
        ->withHead(title: 'Dashboard');

    Route::livewire('/settings', Settings::class)
        ->name('settings')
        ->withHead(title: 'Settings');

    Route::livewire('/notifications', Notifications::class)
        ->name('notifications')
        ->withHead(title: 'Notifications');

    Route::supportBubble();

    Route::middleware(IsDeveloper::class)->group(function () {
        Route::get('health', HealthCheckResultsController::class)->name('health');
    });
});

Route::get('/sitemap.xml', SitemapController::class)->name('sitemap');

Route::get('/{character}', ShortLinkController::class)
    ->where('character', '[a-z0-9]')
    ->name('short-link');

require __DIR__.'/rankings.php';
require __DIR__.'/billing.php';
require __DIR__.'/tierlists.php';
require __DIR__.'/reviews.php';
require __DIR__.'/catalog.php';
require __DIR__.'/artists.php';
require __DIR__.'/blog.php';
