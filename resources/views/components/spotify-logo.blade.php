{{-- Spotify Logo Component --}}
@php
    $link = match (true) {
        isset($url) => $url,
        isset($artist) => "https://open.spotify.com/artist/{$artist}",
        isset($song) => "https://open.spotify.com/track/{$song}",
        isset($playlist) => "https://open.spotify.com/playlist/{$playlist}",
        isset($show) => "https://open.spotify.com/show/{$show}",
        default => null,
    };
@endphp

@if ($link)
    <div>
        <a
            href="{{ $link }}"
            target="_blank"
            class="inline-flex items-center gap-2"
            style="border-bottom: 2px solid #06D6A0; padding-bottom: 2px;"
            onclick="event.stopPropagation(); window.open('{{ $link }}', '_blank'); return false;"
        >
            <p class="inline text-[#06D6A0]">
                <img
                    src="/spotify-logo.png"
                    class="inline w-auto h-3.5 sm:h-4"
                    style="aspect-ratio: 3.15"
                    alt="Spotify"
                >
            </p>
            <flux:icon.arrow-top-right-on-square variant="mini" class="icon-inline text-xs" />
        </a>
    </div>
@endif
