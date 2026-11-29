<x-layouts.app title="Events">
    <x-page-header title="Events" subtitle="Reunions, talks and mentoring days. RSVP so organisers know you're coming.">
        @can('create', \App\Models\Event::class)
            <x-slot:actions>
                <a href="{{ route('events.create') }}" class="btn btn-primary">+ Create an event</a>
            </x-slot:actions>
        @endcan
    </x-page-header>

    @foreach ($mine as $item)
        <div class="card flex flex-wrap items-center gap-3 border-amber-200 bg-amber-50 px-5 py-4">
            <x-status-chip :status="$item->status" />
            <span class="flex-[1_1_300px] text-sm">Your event <strong>{{ $item->title }}</strong>
                {{ $item->isPending() ? 'is visible only to you until an admin approves it.' : 'was not approved.' }}
                @if ($item->rejection_reason) Reason: {{ $item->rejection_reason }} @endif
            </span>
            <a href="{{ route('events.show', $item) }}" class="text-sm font-semibold">View</a>
        </div>
    @endforeach

    <div role="group" aria-label="Show" class="flex gap-2">
        <a href="{{ route('events.index') }}" @class(['btn', 'btn-primary' => ! $past, 'btn-secondary' => $past]) @if (! $past) aria-current="page" @endif>Upcoming</a>
        <a href="{{ route('events.index', ['past' => 1]) }}" @class(['btn', 'btn-primary' => $past, 'btn-secondary' => ! $past]) @if ($past) aria-current="page" @endif>Past</a>
    </div>

    <section class="card flex flex-col gap-4 p-6">
        @forelse ($events as $event)
            @include('events._row', ['event' => $event])
        @empty
            <p class="muted py-8 text-center">{{ $past ? 'No past events.' : 'No upcoming events yet.' }}</p>
        @endforelse
    </section>

    {{ $events->links() }}
</x-layouts.app>
