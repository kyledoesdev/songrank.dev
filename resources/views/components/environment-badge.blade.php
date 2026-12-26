{{-- Only on local, so a page full of prod data is never mistaken for the live site --}}
@use('App\Models\ApplicationDashboard')

@props(['inline' => false])

@if (app()->isLocal() && ApplicationDashboard::showEnvironmentBadge())
    @if ($inline)
        {{-- Filament's stylesheet has none of the app's utilities, so the admin copy is styled inline --}}
        <div style="display: inline-flex; align-items: center; gap: 0.25rem; border-radius: 9999px; background: rgb(24 24 27 / 0.9); padding: 0.25rem 0.75rem; font-size: 0.75rem; font-weight: 600; text-transform: uppercase; letter-spacing: 0.025em; color: white; white-space: nowrap;" data-environment-badge>
            <flux:icon.laptop variant="mini" class="icon-inline" /> App env: {{ app()->environment() }}
        </div>
    @else
        <div class="pointer-events-none fixed left-1/2 top-2 z-[100] -translate-x-1/2 rounded-full bg-ink/90 px-3 py-1 text-xs font-semibold uppercase tracking-wide text-white shadow-lg" data-environment-badge>
            <flux:icon.laptop variant="mini" class="icon-inline mr-1" /> App env: {{ app()->environment() }}
        </div>
    @endif
@endif
