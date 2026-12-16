<?php

use App\Livewire\Artists\ArtistShow;
use App\Livewire\Artists\Directory;
use Illuminate\Support\Facades\Route;

Route::livewire('/artist/{spotifyId}/{slug?}', ArtistShow::class)
    ->where(['spotifyId' => '[A-Za-z0-9]{22}', 'slug' => '[a-z0-9-]+'])
    ->name('artist');

Route::livewire('/artists', Directory::class)
    ->name('artists')
    ->withHead(title: 'Top artists ranked by fans');
