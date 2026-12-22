<?php

use App\Models\BlogPostView;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schedule;
use Spatie\Health\Commands\ScheduleCheckHeartbeatCommand;
use Spatie\Health\Models\HealthCheckResultHistoryItem;

Schedule::command('artists:update-images')
    ->timezone('America/New_York')
    ->dailyAt('08:00') /* daily at 8am */
    ->onFailure(function () {
        Log::channel('discord_other_updates')->info('Something went wrong updating artist images. You may need to refresh SOP token.');
    });

Schedule::command('daily-digest:send')
    ->timezone('America/New_York')
    ->dailyAt('00:00') /* daily at 12an */
    ->onFailure(function () {
        Log::channel('discord_other_updates')->info('Something went wrong sending daily digest update.');
    });

Schedule::command('newsletter:send')
    ->timezone('America/New_York')
    ->monthlyOn(15, '3:00')
    ->onSuccess(function () {
        Log::channel('discord_other_updates')->info('Newsletter sent successfully.');
    })
    ->onFailure(function () {
        Log::channel('discord_other_updates')->info('Something went wrong sending news letter emails.');
    });

Schedule::command('artist-pages:rebuild')
    ->timezone('America/New_York')
    ->everyTenMinutes()
    ->withoutOverlapping()
    ->onFailure(function () {
        Log::channel('discord_other_updates')->info('Something went wrong rebuilding stale artist pages.');
    });

Schedule::command('artist-pages:rebuild', ['--all'])
    ->timezone('America/New_York')
    ->dailyAt('04:00') /* daily at 4am */
    ->withoutOverlapping()
    ->onFailure(function () {
        Log::channel('discord_other_updates')->info('Something went wrong rebuilding every artist page.');
    });

Schedule::command('artist-pages:rebuild', ['--all'])
    ->timezone('UTC')
    ->monthlyOn(1, '00:05') /* months are counted in UTC, so every page starts its new month at zero */
    ->withoutOverlapping()
    ->onFailure(function () {
        Log::channel('discord_other_updates')->info('Something went wrong rebuilding artist pages for the new month.');
    });

Schedule::command(ScheduleCheckHeartbeatCommand::class)->everyMinute();
Schedule::command('model:prune', [
    '--model' => [
        HealthCheckResultHistoryItem::class,
        BlogPostView::class,
    ],
])->daily();
