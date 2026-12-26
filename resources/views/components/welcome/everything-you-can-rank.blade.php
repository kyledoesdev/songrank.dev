@props(['content'])

@php
    $groups = [
        ['key' => 'rankings', 'title' => 'Rankings', 'icon' => 'ranking-star', 'types' => App\Enums\RankingType::cases(), 'prefix' => ''],
        ['key' => 'tierlists', 'title' => 'Tier Lists', 'icon' => 'square-3-stack-3d', 'types' => App\Enums\TierlistType::cases(), 'prefix' => 'by '],
        ['key' => 'reviews', 'title' => 'Reviews', 'icon' => 'pen-tool', 'types' => App\Enums\ReviewType::cases(), 'prefix' => ''],
    ];
@endphp

<section class="py-10 md:py-16 px-4">
    <div class="max-w-6xl mx-auto">
        <div class="text-center mb-8 md:mb-12">
            <h2 class="text-3xl md:text-4xl font-bold text-gray-900">{{ $content->get('rank-types-title') }}</h2>
            <p class="mt-2 md:mt-3 text-base md:text-lg text-gray-800/60">{{ $content->get('rank-types-subtitle') }}</p>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            @foreach ($groups as $group)
                <div class="bg-white/15 backdrop-blur-sm rounded-2xl p-5 md:p-8 border border-white/20 shadow-lg">
                    <h3 class="flex items-center gap-2 text-xl font-bold text-gray-900 mb-4 md:mb-6">
                        <flux:icon :name="$group['icon']" variant="mini" class="icon-inline" />
                        {{ $group['title'] }}
                    </h3>

                    <ul class="grid grid-cols-3 gap-2 md:block md:space-y-5">
                        @foreach ($group['types'] as $type)
                            <li class="flex flex-col md:flex-row gap-1.5 md:gap-4 items-center md:items-start text-center md:text-left">
                                <div @class([
                                    'shrink-0 w-9 h-9 md:w-10 md:h-10 rounded-xl flex items-center justify-center',
                                    'bg-purple-400/20 text-purple-600' => $type->color() === 'purple',
                                    'bg-green-400/20 text-green-600' => $type->color() === 'green',
                                    'bg-blue-400/20 text-blue-600' => $type->color() === 'blue',
                                ])>
                                    <flux:icon :name="$type->icon()" variant="mini" class="icon-inline" />
                                </div>
                                <div>
                                    <p class="text-xs md:text-base font-semibold text-gray-900 leading-tight">{{ $group['prefix'] }}{{ $type->label() }}</p>
                                    <p class="hidden md:block text-sm text-gray-800/60">{{ $content->get("rank-types-{$group['key']}-{$type->value}") }}</p>
                                </div>
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endforeach
        </div>
    </div>
</section>
