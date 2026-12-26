<div class="mt-4 space-y-4">
    <div class="bg-white rounded-lg shadow-md overflow-hidden">
        <table class="w-full">
            <thead class="bg-gray-50 border-b border-gray-200">
                <tr>
                    <th class="px-4 py-3 text-left text-xs font-semibold text-zinc-500 uppercase tracking-wider">Notification</th>
                    <th class="px-4 py-3 text-left text-xs font-semibold text-zinc-500 uppercase tracking-wider hidden md:table-cell">Sent At</th>
                    <th class="px-4 py-3 text-left text-xs font-semibold text-zinc-500 uppercase tracking-wider hidden lg:table-cell">Read At</th>
                    <th class="px-4 py-3 text-center text-xs font-semibold text-zinc-500 uppercase tracking-wider">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @forelse ($notifications as $notification)
                    <tr class="odd:bg-white even:bg-gray-100">
                        <td class="px-4 py-3">
                            {{ $notification->description() }}
                        </td>
                        <td class="px-4 py-3 hidden md:table-cell">
                            <span title="{{ $notification->created_at->toDayDateTimeString() }}">
                                {{ $notification->created_at->diffForHumans() }}
                            </span>
                        </td>
                        <td class="px-4 py-3 hidden lg:table-cell">
                            <span title="{{ $notification->read_at?->toDayDateTimeString() }}">
                                {{ $notification->read_at?->diffForHumans() }}
                            </span>
                        </td>
                        <td class="px-2 py-3 text-right">
                            <div class="flex items-center justify-center gap-1">
                                <button
                                    wire:click="markAsRead('{{ $notification->id }}')"
                                    class="btn-primary text-xs"
                                    {{ ! $notification->isUnread() ? 'disabled' : '' }}
                                >
                                    <flux:icon.check variant="mini" class="icon-inline" />
                                </button>
                                <a
                                    href="{{ $notification->actionUrl() }}"
                                    class="btn-secondary text-xs"
                                    target="_blank"
                                    aria-label="Open"
                                    {{ is_null($notification->actionUrl()) ? 'disabled' : '' }}
                                >
                                    <flux:icon.eye variant="mini" class="icon-inline" />
                                </a>
                                <button
                                    wire:click="$dispatch('show-notification-details', { notificationId: '{{ $notification->id }}' })"
                                    class="btn-helper text-xs"
                                    aria-label="Details"
                                >
                                    <flux:icon.list-bullet variant="mini" class="icon-inline" />
                                </button>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="px-4 py-12 text-center">
                            <flux:icon.bell-slash variant="outline" class="icon-inline text-zinc-300 text-3xl mb-3" />
                            <p class="text-sm text-zinc-400">No notifications yet</p>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div>
        {{ $notifications->links() }}
    </div>

    <livewire:notifications.details />
</div>
