<x-layouts.app title="Notifications">
    <x-page-header title="Notifications">
        @if (auth()->user()->unreadNotifications()->exists())
            <x-slot:actions>
                <form method="POST" action="{{ route('notifications.read-all') }}">
                    @csrf
                    <button type="submit" class="btn btn-secondary">Mark all as read</button>
                </form>
            </x-slot:actions>
        @endif
    </x-page-header>

    <section class="card flex flex-col divide-y divide-slate-100">
        @forelse ($notifications as $notification)
            <a href="{{ route('notifications.open', $notification->id) }}" class="flex items-start gap-3 px-5 py-4 text-ink no-underline hover:bg-slate-50 hover:text-ink">
                <span @class(['mt-1.5 size-2.5 flex-none rounded-full', 'bg-brand-600' => ! $notification->read_at, 'bg-transparent' => $notification->read_at])>
                    <span class="sr-only">{{ $notification->read_at ? 'Read' : 'Unread' }}</span>
                </span>
                <span class="flex-1">
                    <span @class(['block text-[15px]', 'font-semibold' => ! $notification->read_at])>{{ $notification->data['message'] ?? 'Notification' }}</span>
                    <span class="muted text-[13px]">{{ $notification->created_at->diffForHumans() }}</span>
                </span>
            </a>
        @empty
            <p class="muted p-8 text-center">No notifications yet.</p>
        @endforelse
    </section>

    {{ $notifications->links() }}
</x-layouts.app>
