@use('App\Enums\UI\Appearance')
@use('App\Contracts\AnalyticsProvider')

{{-- The landing page keeps its light look until its redesign gives it a dark one --}}
@php
    $appearance = Route::is('welcome') ? Appearance::LIGHT : (auth()->user()?->appearance() ?? Appearance::LIGHT);
@endphp
<!--
+++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++

(c){{ now()->format('Y') }} kyledoesdev. All rights reserved.

(c){{ now()->format('Y') }} songrank.dev All rights reserved.

+++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++
-->
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" data-theme="{{ $appearance->value }}">
    <head>
        <meta charset="utf-8">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        @head
        <link rel="help" type="text/plain" href="/llms.txt">

        @if (app(AnalyticsProvider::class)->isEnabled())
            <meta name="analytics-key" content="{{ config('analytics.key') }}">
            <meta name="analytics-host" content="{{ config('analytics.host') }}">

            @auth
                <meta name="analytics-identity" content="{{ auth()->id() }}" data-name="{{ auth()->user()->name }}" data-plan="{{ auth()->user()->is_pro ? 'pro' : 'free' }}" data-signup-date="{{ auth()->user()->created_at->toDateString() }}">
            @endauth
        @endif

        <!-- Fonts -->
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=fredoka:400,500,600" rel="stylesheet">
        <link href="https://fonts.bunny.net/css?family=inter:400,500,600&display=swap" rel="stylesheet" />
        <link href="https://fonts.bunny.net/css?family=pacifico:400&display=swap" rel="stylesheet" />

        <!-- Scripts -->
        @vite(['resources/css/app.css', 'resources/js/app.js'])

        @fluxAppearance
        <script>window.Flux.applyAppearance('light')</script>
    </head>
    <body class="flex flex-col min-h-screen gradient-background">
        <x-environment-badge />

        <main class="flex-1" id="app">
            <div class="container mx-auto p-4">
                <livewire:session-toasts />
                
                {{-- TODO - this sucks --}}
                @if (! in_array(Route::currentRouteName(), ['welcome']))
                    <livewire:navigation.bar />
                @endif

                {{ $slot }}
            </div>
        </main>

        <footer class="bg-dark text-light">
            @include('layouts.partials.footer')
            
            {{-- for now --}}
            @auth
                <x-support-bubble />
            @endauth
        </footer>

        @fluxScripts
    </body>
</html>
