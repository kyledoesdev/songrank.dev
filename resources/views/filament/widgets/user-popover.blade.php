@use('App\Filament\Resources\Users\UserResource')

{{-- "12 new this month", and the people behind it on hover, focus or tap --}}
<span
    x-data="{
        open: false,
        timer: null,
        position: {},
        show() {
            clearTimeout(this.timer);

            if (this.open) return;

            const trigger = this.$refs.trigger.getBoundingClientRect();
            const below = window.innerHeight - trigger.bottom - 24;
            const above = trigger.top - 24;
            const flip = below < 260 && above > below;

            this.position = {
                left: `${Math.max(8, Math.min(trigger.left, window.innerWidth - 328))}px`,
                top: flip ? 'auto' : `${trigger.bottom + 8}px`,
                bottom: flip ? `${window.innerHeight - trigger.top + 8}px` : 'auto',
                maxHeight: `${Math.min(440, flip ? above : below)}px`,
            };
            this.open = true;
        },
        hide() {
            clearTimeout(this.timer);
            this.timer = setTimeout(() => this.open = false, 200);
        },
    }"
    x-on:scroll.window="open = false"
    x-on:keydown.escape.window="open = false"
>
    <button
        type="button"
        class="user-popover-trigger"
        x-ref="trigger"
        x-on:mouseenter="show()"
        x-on:mouseleave="hide()"
        x-on:focus="show()"
        x-on:blur="hide()"
        x-on:click="show()"
        x-bind:aria-expanded="open"
    ><span class="user-popover-count">{{ $count }}</span> {{ $text }}</button>

    <template x-teleport="body">
        <div
            class="user-popover"
            x-show="open"
            x-cloak
            x-bind:style="position"
            x-on:mouseenter="show()"
            x-on:mouseleave="hide()"
            x-on:focusin="show()"
            x-on:focusout="hide()"
        >
            <p class="user-popover-title">{{ $title }}</p>

            <ul>
                @forelse ($users as $user)
                    <li>
                        <{{ $user->trashed() ? 'div' : 'a' }} class="user-popover-user" @unless ($user->trashed()) href="{{ UserResource::getUrl('view', ['record' => $user]) }}" @endunless>
                            @if ($user->avatar)
                                <img src="{{ $user->avatar }}" alt="" loading="lazy">
                            @else
                                <span class="user-popover-initial">{{ Str::upper(Str::substr($user->name, 0, 1)) }}</span>
                            @endif
                            <span class="user-popover-name">{{ $user->name }}</span>
                            <time datetime="{{ $user->{$dateColumn}->toIso8601String() }}">{{ $user->{$dateColumn}->tz($timezone)->format('M j, Y') }}</time>
                        </{{ $user->trashed() ? 'div' : 'a' }}>
                    </li>
                @empty
                    <li class="user-popover-empty">Nobody yet.</li>
                @endforelse
            </ul>
        </div>
    </template>
</span>
