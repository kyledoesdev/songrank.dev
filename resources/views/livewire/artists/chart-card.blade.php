@use('App\Enums\Artists\ArtistChartCard')

<div>
    @if ($this->pages->isNotEmpty())
        <x-card>
            <x-card.header>
                <h2 class="font-semibold text-gray-800">
                    <flux:icon :name="$card->icon()" variant="mini" class="icon-inline mr-1 {{ $card->iconColor() }}" />
                    {{ $card->label() }}
                </h2>
            </x-card.header>

            <ol class="divide-y divide-gray-100">
                @foreach ($this->pages as $page)
                    <li wire:key="{{ $card->value }}-{{ $page->getKey() }}">
                        <a href="{{ $page->artist->pageRoute() }}" wire:navigate class="flex items-center gap-3 px-4 py-2 hover:bg-gray-50">
                            <img
                                src="{{ spotify_image($page->artist->artist_img, 160) }}"
                                alt=""
                                width="32"
                                height="32"
                                loading="lazy"
                                class="w-8 h-8 shrink-0 rounded-full object-cover border border-zinc-200"
                            >
                            <span class="flex-1 min-w-0 truncate text-sm text-zinc-800">{{ $page->artist->artist_name }}</span>
                            <span class="shrink-0 text-xs font-semibold text-zinc-500">
                                @if ($card === ArtistChartCard::TRENDING)
                                    +{{ $card->figure($page) }}
                                @else
                                    {{ short_number($card->figure($page)) }} <flux:icon.ranking-star variant="mini" class="icon-inline ml-0.5" />
                                @endif
                            </span>
                        </a>
                    </li>
                @endforeach
            </ol>

            @if ($this->canLoadMore)
                <x-card.footer class="text-center">
                    <button type="button" wire:click="loadMore" class="text-xs font-medium text-primary-icon cursor-pointer">
                        Load more
                    </button>
                </x-card.footer>
            @endif
        </x-card>
    @endif
</div>
