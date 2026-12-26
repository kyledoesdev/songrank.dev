@props(['page', 'contributors'])

@php
    $label = number_format($page->contributors_count).' '.Str::plural('person', $page->contributors_count);
    $more = max($page->contributors_count - $contributors->count(), 0);
@endphp

@if ($contributors->isEmpty())
    <span><flux:icon.users variant="mini" class="icon-inline text-primary-icon mr-1" />{{ $label }}</span>
@else
    <span
        class="relative inline-flex"
        x-data="{
            open: false,
            name: null,
            timer: null,
            show() { clearTimeout(this.timer); this.open = true },
            hide() { this.timer = setTimeout(() => { this.open = false; this.name = null }, 150) },
        }"
        x-on:mouseenter="show()"
        x-on:mouseleave="hide()"
        x-on:keydown.escape.window="open = false"
    >
        <button
            type="button"
            x-ref="trigger"
            x-on:click="open = ! open"
            x-bind:aria-expanded="open"
            aria-haspopup="true"
            class="cursor-pointer underline decoration-dotted underline-offset-2 hover:text-zinc-700"
            data-artist-contributors
        >
            <flux:icon.users variant="mini" class="icon-inline text-primary-icon mr-1" />{{ $label }}
        </button>

        {{-- Teleported so the header card never clips it, and only drawn when open so the avatars load on demand. --}}
        <template x-if="open">
            <template x-teleport="body">
                <div
                    x-anchor.bottom-start.offset.8="$refs.trigger"
                    x-on:mouseenter="show()"
                    x-on:mouseleave="hide()"
                    x-on:click.outside="open = false"
                    class="z-50 w-72 rounded-xl border border-gray-200 bg-white p-3 shadow-xl"
                    role="dialog"
                    aria-label="{{ $label }}"
                >
                    <ul class="flex flex-wrap gap-1.5">
                        @foreach ($contributors as $contributor)
                            <li wire:key="contributor-{{ $contributor->getKey() }}">
                                <a
                                    href="{{ route('profile', ['id' => $contributor->spotify_id]) }}"
                                    wire:navigate
                                    x-on:mouseenter="name = @js($contributor->name)"
                                    x-on:focus="name = @js($contributor->name)"
                                    aria-label="{{ $contributor->name }}"
                                    class="block rounded-full ring-2 ring-white transition-transform hover:z-10 hover:scale-110 focus:scale-110"
                                >
                                    <img
                                        src="{{ $contributor->avatar }}"
                                        alt=""
                                        width="32"
                                        height="32"
                                        class="w-8 h-8 rounded-full object-cover bg-gray-200"
                                    >
                                </a>
                            </li>
                        @endforeach

                        @if ($more > 0)
                            <li class="flex w-8 h-8 items-center justify-center rounded-full bg-gray-100 text-[10px] font-semibold text-zinc-500">
                                +{{ short_number($more) }}
                            </li>
                        @endif
                    </ul>

                    <p class="mt-2 h-4 truncate text-xs font-medium text-zinc-700" x-text="name ?? @js($label)"></p>
                </div>
            </template>
        </template>
    </span>
@endif
