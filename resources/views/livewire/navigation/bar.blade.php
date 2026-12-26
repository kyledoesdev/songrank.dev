<div>
    <!-- Mobile sidebar overlay -->
    <div 
        x-data="{ sidebarOpen: false }"
        x-on:keydown.escape.prevent.stop="sidebarOpen = false"
    >
        <!-- Mobile sidebar backdrop -->
        <div 
            x-show="sidebarOpen" 
            x-transition:enter="transition-opacity ease-linear duration-300"
            x-transition:enter-start="opacity-0"
            x-transition:enter-end="opacity-100"
            x-transition:leave="transition-opacity ease-linear duration-300"
            x-transition:leave-start="opacity-100"
            x-transition:leave-end="opacity-0"
            class="fixed inset-0 bg-black/50 z-10 lg:hidden"
            x-on:click="sidebarOpen = false"
            style="display: none;"
        ></div>

        <!-- Mobile sidebar -->
        <div 
            x-show="sidebarOpen"
            x-transition:enter="transition ease-in-out duration-300 transform"
            x-transition:enter-start="-translate-x-full"
            x-transition:enter-end="translate-x-0"
            x-transition:leave="transition ease-in-out duration-300 transform"
            x-transition:leave-start="translate-x-0"
            x-transition:leave-end="-translate-x-full"
            class="fixed inset-y-0 left-0 flex flex-col w-64 bg-white shadow-lg z-50 lg:hidden"
            style="display: none;"
        >
            <div class="flex items-center justify-between h-16 px-4 border-b">
                <a href="{{ route('welcome') }}" class="flex items-center">
                    <img src="{{ logo() }}" alt="{{ config('app.name') }} Logo" class="h-8 w-8 rounded-lg" />
                    <span class="text-sm font-medium text-zinc-800 ml-2">{{ config('app.name') }}</span>
                </a>
                <button x-on:click="sidebarOpen = false" class="text-gray-500 hover:text-gray-700" aria-label="Close menu">
                    <flux:icon.x-mark variant="mini" class="icon-inline text-xl" />
                </button>
            </div>

            <nav class="flex-1 px-4 py-4 space-y-2">
                @if (Route::currentRouteName() !== 'explore')
                    <a href="{{ route('explore') }}" class="flex items-center px-3 py-2 text-sm font-medium text-zinc-800 rounded-md hover:bg-gray-100">
                        <flux:icon.compass variant="mini" class="icon-inline mr-3" />
                        Explore
                    </a>
                @endif
                @if (Route::currentRouteName() !== 'artists')
                    <a href="{{ route('artists') }}" class="flex items-center px-3 py-2 text-sm font-medium text-zinc-800 rounded-md hover:bg-gray-100">
                        <flux:icon.microphone-lines variant="outline" class="icon-inline mr-3" />
                        Artists
                    </a>
                @endif
                @if (Route::currentRouteName() !== 'leaderboards')
                    <a href="{{ route('leaderboards') }}" class="flex items-center px-3 py-2 text-sm font-medium text-zinc-800 rounded-md hover:bg-gray-100">
                        <flux:icon.trophy variant="outline" class="icon-inline mr-3" />
                        Leaderboards
                    </a>
                @endif
                @if (Route::currentRouteName() !== 'blog')
                    <a href="{{ route('blog') }}" class="flex items-center px-3 py-2 text-sm font-medium text-zinc-800 rounded-md hover:bg-gray-100">
                        <i class="fa fa-newspaper mr-3"></i>
                        Blog
                    </a>
                @endif
                @auth
                    @if (Route::currentRouteName() !== 'catalog')
                        <a href="{{ route('catalog') }}" class="flex items-center px-3 py-2 text-sm font-medium text-zinc-800 rounded-md hover:bg-gray-100">
                            <flux:icon.archive-box variant="mini" class="icon-inline mr-3" />
                            Catalog
                        </a>
                    @endif
                    @if (Route::currentRouteName() != 'billing')
                        <a href="{{ route('billing') }}" class="flex items-center px-3 py-2 text-sm font-medium text-zinc-800 rounded-md hover:bg-gray-100">
                            <flux:icon.credit-card variant="mini" class="icon-inline mr-3" />
                            Billing
                        </a>
                    @endif
                    @if (Route::currentRouteName() != 'settings')
                        <a href="{{ route('settings') }}" class="flex items-center px-3 py-2 text-sm font-medium text-zinc-800 rounded-md hover:bg-gray-100">
                            <flux:icon.cog-6-tooth variant="mini" class="icon-inline mr-3" />
                            Settings
                        </a>
                    @endif
                @endauth
            </nav>

            @auth
                <div class="border-t px-4 py-4">
                    <div class="flex items-center mb-4">
                        <img src="{{ auth()->user()->avatar }}" alt="User Avatar" class="h-10 w-10 rounded-2xl" />
                        <div class="ml-3">
                            <p class="flex items-center gap-1.5 text-sm font-medium text-zinc-800">
                                {{ auth()->user()->name }}
                                <x-pro-badge :user="auth()->user()" />
                            </p>
                        </div>
                    </div>
                    <div class="px-3 pb-3">
                        <livewire:navigation.appearance-toggle />
                    </div>
                    <a href="{{ route('logout') }}" class="flex items-center px-3 py-2 text-sm font-medium text-red-600 rounded-md hover:bg-red-50">
                        <flux:icon.arrow-right-start-on-rectangle variant="mini" class="icon-inline mr-3" />
                        Logout
                    </a>
                </div>
            @endauth
        </div>

        <!-- Desktop top navigation -->
        <div class="hidden lg:block w-full">
            <div class="flex justify-between items-center shadow-md bg-white rounded-lg py-4 px-4 w-full">
                <div class="flex items-center">
                    <a href="{{ route('welcome') }}" class="h-10 flex items-center me-4">
                        <div class="flex items-center justify-center h-8 rounded-sm overflow-hidden shrink-0">
                            <img src="{{ logo() }}" alt="{{ config('app.name') }} Logo" class="h-8 w-8 rounded-2xl" />
                        </div>
                    </a>

                    <a href="{{ auth()->check() ? route('dashboard') : route('welcome') }}" class="h-10 flex items-center me-4 rounded-lg cursor-pointer p-2 {{ Route::currentRouteName() == 'dashboard' ? 'bg-purple-100 border-b-3 border-purple-400' : 'bg-gray-100' }}">
                        <flux:icon.home variant="mini" class="icon-inline mr-1" />
                        <span class="text-xs font-medium text-zinc-800 mx-1">Home</span>
                    </a>

                    @auth
                        <a href="{{ route('catalog') }}" class="h-10 flex items-center me-4 rounded-lg cursor-pointer p-2 {{ in_array(Route::currentRouteName(), ['catalog', 'catalog.crate']) ? 'bg-purple-100 border-b-3 border-purple-400' : 'bg-gray-100' }}">
                            <flux:icon.archive-box variant="mini" class="icon-inline mr-1" />
                            <span class="text-xs font-medium text-zinc-800 mx-1">Catalog</span>
                        </a>
                    @endauth

                    <a href="{{ route('explore') }}" @if (Route::currentRouteName() == 'explore') aria-current="page" @endif class="h-10 flex items-center me-4 rounded-lg cursor-pointer p-2 {{ Route::currentRouteName() == 'explore' ? 'bg-purple-100 border-b-3 border-purple-400' : 'bg-gray-100' }}">
                        <flux:icon.compass variant="mini" class="icon-inline mr-1" />
                        <span class="text-xs font-medium text-zinc-800 mx-1">Explore</span>
                    </a>

                    <a href="{{ route('artists') }}" @if (in_array(Route::currentRouteName(), ['artists', 'artist'])) aria-current="page" @endif class="h-10 flex items-center me-4 rounded-lg cursor-pointer p-2 {{ in_array(Route::currentRouteName(), ['artists', 'artist']) ? 'bg-purple-100 border-b-3 border-purple-400' : 'bg-gray-100' }}">
                        <flux:icon.microphone-lines variant="outline" class="icon-inline mr-1" />
                        <span class="text-xs font-medium text-zinc-800 mx-1">Artists</span>
                    </a>

                    <a href="{{ route('leaderboards') }}" @if (Route::currentRouteName() == 'leaderboards') aria-current="page" @endif class="h-10 flex items-center me-4 rounded-lg cursor-pointer p-2 {{ Route::currentRouteName() == 'leaderboards' ? 'bg-purple-100 border-b-3 border-purple-400' : 'bg-gray-100' }}">
                        <flux:icon.trophy variant="outline" class="icon-inline mr-1" />
                        <span class="text-xs font-medium text-zinc-800 mx-1">Leaderboards</span>
                    </a>

                    <a href="{{ route('blog') }}" @if (in_array(Route::currentRouteName(), ['blog', 'blog.post'])) aria-current="page" @endif class="h-10 flex items-center me-4 rounded-lg cursor-pointer p-2 {{ in_array(Route::currentRouteName(), ['blog', 'blog.post']) ? 'bg-purple-100 border-b-3 border-purple-400' : 'bg-gray-100' }}">
                        <i class="fa fa-newspaper mr-1"></i>
                        <span class="text-xs font-medium text-zinc-800 mx-1">Blog</span>
                    </a>
                </div>
                
                <div class="flex items-center">
                    @auth
                        <livewire:notifications.bell />

                        <div
                            x-data="{
                                open: false,
                                toggle() {
                                    if (this.open) {
                                        return this.close()
                                    }
                                    this.$refs.button.focus()
                                    this.open = true
                                },
                                
                                close(focusAfter) {
                                    if (! this.open) return
                                    this.open = false
                                    focusAfter && focusAfter.focus()
                                }
                            }"
                            x-on:keydown.escape.prevent.stop="close($refs.button)"
                            x-on:focusin.window="! $refs.panel.contains($event.target) && close()"
                            x-id="['dropdown-button']"
                            class="relative z-100"
                        >
                            <button
                                x-ref="button"
                                x-on:click="toggle()"
                                :aria-expanded="open"
                                type="button"
                                class="h-10 flex items-center"
                            >
                                <div class="flex items-center justify-center h-8 rounded-2xl overflow-hidden shrink-0 cursor-pointer">
                                    <img src="{{ auth()->user()->avatar }}" alt="User Actions" class="h-8 w-8" />
                                </div>
                                <div class="text-sm font-medium truncate text-zinc-800 mx-2 cursor-pointer">
                                    {{ auth()->user()->name }}
                                </div>
                                <x-pro-badge :user="auth()->user()" />
                                <flux:icon.chevron-down variant="mini" class="icon-inline ml-2 cursor-pointer" />
                            </button>
                            <div
                                x-ref="panel"
                                x-show="open"
                                x-transition.origin.top.right
                                x-on:click.outside="close($refs.button)"
                                style="display: none;"
                                class="absolute right-0 mt-2 w-40 rounded-md bg-white shadow-md"
                            >
                                @if (Route::currentRouteName() != 'profile' || (Route::currentRouteName() == 'profile' && Route::current()->parameter('id') != auth()->user()?->spotify_id))
                                    <a href="{{ route('profile', ['id' => auth()->user()->spotify_id ]) }}" class="flex items-center gap-2 w-full first-of-type:rounded-t-md last-of-type:rounded-b-md px-4 py-2.5 text-left text-sm hover:bg-gray-50 disabled:text-gray-500">
                                        <flux:icon.user variant="mini" class="icon-inline" />
                                        Profile
                                    </a>
                                @endif
                                @if (Route::currentRouteName() != 'billing')
                                    <a href="{{ route('billing') }}" class="flex items-center gap-2 w-full first-of-type:rounded-t-md last-of-type:rounded-b-md px-4 py-2.5 text-left text-sm hover:bg-gray-50 disabled:text-gray-500">
                                        <flux:icon.credit-card variant="mini" class="icon-inline" />
                                        Billing
                                    </a>
                                @endif
                                @if (Route::currentRouteName() != 'settings')
                                    <a href="{{ route('settings') }}" class="flex items-center gap-2 w-full first-of-type:rounded-t-md last-of-type:rounded-b-md px-4 py-2.5 text-left text-sm hover:bg-gray-50 disabled:text-gray-500">
                                        <flux:icon.cog-6-tooth variant="mini" class="icon-inline" />
                                        Settings
                                    </a>
                                @endif
                                <div class="px-3 py-2 border-t border-gray-100">
                                    <livewire:navigation.appearance-toggle />
                                </div>
                                <a href="{{ route('logout') }}" class="flex items-center gap-2 w-full first-of-type:rounded-t-md last-of-type:rounded-b-md px-4 py-2.5 text-left text-sm hover:bg-gray-50 disabled:text-gray-500">
                                    <flux:icon.arrow-right-start-on-rectangle variant="mini" class="icon-inline" />
                                    Logout
                                </a>
                            </div>
                        </div>
                    @else
                        <div>
                            <a href="{{ route('welcome') }}" class="btn-primary p-2" aria-label="Home">
                                <flux:icon.home variant="mini" class="icon-inline" />
                            </a>
                        </div>
                    @endauth
                </div>
            </div>
        </div>

        <!-- Mobile top bar with hamburger -->
        <div class="lg:hidden flex justify-between items-center shadow-md bg-white p-4 rounded-lg">
            <button x-on:click="sidebarOpen = true" class="text-zinc-800" aria-label="Open menu">
                <flux:icon.bars-3 variant="mini" class="icon-inline text-xl" />
            </button>
            
            <a href="{{ auth()->check() ? route('dashboard') : route('welcome') }}" class="flex items-center">
                <img src="{{ logo() }}" alt="{{ config('app.name') }} Logo" class="h-8 w-8 rounded-2xl" />
                <span class="text-sm font-medium text-zinc-800 ml-2">{{ config('app.name') }}</span>
            </a>

            @auth
                <div class="flex items-center gap-3">
                    <livewire:notifications.bell />
                    <a href="{{ route('profile', ['id' => auth()->user()->spotify_id ]) }}">
                        <img src="{{ auth()->user()->avatar }}" alt="User Avatar" class="h-8 w-8 rounded-full" />
                    </a>
                </div>
            @else
                <a href="{{ route('welcome') }}" class="btn-primary p-2" aria-label="Home">
                    <flux:icon.home variant="mini" class="icon-inline" />
                </a>
            @endauth
        </div>
    </div>
</div>