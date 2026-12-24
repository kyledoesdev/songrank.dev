@props(['user'])

<div class="bg-white rounded-lg shadow-md mb-4">
    <div class="flex items-center space-x-6 mx-2 py-1">
        <div class="flex-shrink-0">
            <div class="relative">
                <img 
                    class="w-20 h-20 rounded-full object-cover border-4 border-dark ml-1" 
                    src="{{ $user->avatar }}" 
                    alt="{{ $user->name }}"
                >
            </div>
        </div>
        
        <div class="flex-1 min-w-0">
            <div class="mb-1">
                <h2 class="flex items-center gap-2 text-xl font-bold text-gray-800 my-2">
                    {{ $user->name }}
                    <x-pro-badge :user="$user" />
                </h2>
            </div>
            
            <div class="flex space-x-4 overflow-x-auto pb-2">
                <div class="flex items-center space-x-2 py-2 px-3 bg-gray-50 rounded-lg flex-shrink-0">
                    <div class="w-8 h-8 bg-blue-100 rounded-full flex items-center justify-center">
                        <svg class="w-4 h-4 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"></path>
                        </svg>
                    </div>
                    <div>
                        <p class="text-sm font-medium text-gray-700">Joined</p>
                        <p class="text-xs text-gray-500">{{ $user->created_at->format('M Y') }}</p>
                    </div>
                </div>
                
                <div class="flex items-center space-x-2 py-2 px-3 bg-gray-50 rounded-lg flex-shrink-0">
                    <div class="w-8 h-8 bg-green-100 rounded-full flex items-center justify-center">
                        <svg class="w-4 h-4 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                        </svg>
                    </div>
                    <div>
                        <p class="text-sm font-medium text-gray-700">Rankings</p>
                        <p class="text-xs text-gray-500">{{ number_format($user->completedRankingCount()) }}</p>
                    </div>
                </div>

                <div class="flex items-center space-x-2 py-2 px-3 bg-gray-50 rounded-lg flex-shrink-0">
                    <div class="w-8 h-8 bg-purple-100 rounded-full flex items-center justify-center">
                        <flux:icon.squares-2x2 variant="mini" class="icon-inline text-sm text-purple-600" />
                    </div>
                    <div>
                        <p class="text-sm font-medium text-gray-700">Tier Lists</p>
                        <p class="text-xs text-gray-500">{{ number_format($user->completedTierlistCount()) }}</p>
                    </div>
                </div>

                <div class="flex items-center space-x-2 py-2 px-3 bg-gray-50 rounded-lg flex-shrink-0">
                    <div class="w-8 h-8 bg-blue-100 rounded-full flex items-center justify-center">
                        <flux:icon.pen-tool variant="mini" class="icon-inline text-sm text-blue-600" />
                    </div>
                    <div>
                        <p class="text-sm font-medium text-gray-700">Reviews</p>
                        <p class="text-xs text-gray-500">{{ number_format($user->publishedReviewCount()) }}</p>
                    </div>
                </div>
            </div>
        </div>
    </div>

    @if ($user->hasPublicCatalog())
        <x-card.footer class="flex justify-end rounded-b-lg">
            <livewire:catalog.catalog-modal :user="$user" wire:key="catalog-modal-{{ $user->getKey() }}" />
        </x-card.footer>
    @endif
</div>
