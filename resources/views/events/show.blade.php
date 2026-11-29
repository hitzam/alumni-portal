<x-layouts.app :title="$event->title">
    <a href="{{ route('events.index') }}" class="text-sm font-semibold">&larr; All events</a>

    <div class="flex flex-wrap items-start gap-6">
        <article class="card flex min-w-0 flex-[999_1_600px] flex-col gap-5 p-6 sm:p-8">
            @unless ($event->isApproved())
                <x-status-chip :status="$event->status" class="self-start" />
                @if ($event->rejection_reason)
                    <p class="text-sm"><strong>Reason:</strong> {{ $event->rejection_reason }}</p>
                @endif
            @endunless
            <h1 class="text-3xl leading-tight font-bold">{{ $event->title }}</h1>
            <dl class="grid gap-3 text-[15px] sm:grid-cols-2">
                <div><dt class="muted text-[13px] font-semibold">When</dt>
                    <dd><time datetime="{{ $event->starts_at->toIso8601String() }}">{{ $event->starts_at->format('l, d F Y · H:i') }}</time>@if ($event->ends_at) – {{ $event->ends_at->isSameDay($event->starts_at) ? $event->ends_at->format('H:i') : $event->ends_at->format('d F Y · H:i') }}@endif</dd></div>
                <div><dt class="muted text-[13px] font-semibold">Where</dt><dd>{{ $event->location }}</dd></div>
                <div><dt class="muted text-[13px] font-semibold">Organised by</dt><dd><a href="{{ route('members.show', $event->user) }}">{{ $event->user->name }}</a></dd></div>
                @if ($event->capacity)
                    <div><dt class="muted text-[13px] font-semibold">Capacity</dt><dd>{{ $event->capacity }} people</dd></div>
                @endif
            </dl>
            {{-- Description is sanitised with HTMLPurifier when saved (Event model). --}}
            <div class="prose-content">{!! $event->description !!}</div>
            <div class="flex flex-wrap items-center gap-2 border-t border-slate-100 pt-4">
                <livewire:report-button type="event" :target-id="$event->id" />
                @can('delete', $event)
                    <form method="POST" action="{{ route('events.destroy', $event) }}" onsubmit="return confirm('Delete this event?')">
                        @csrf @method('DELETE')
                        <button type="submit" class="btn-link text-red-700">Delete</button>
                    </form>
                @endcan
            </div>
        </article>

        <aside class="card flex flex-[1_1_280px] flex-col gap-4 p-6">
            <h2 class="text-base font-bold">Are you coming?</h2>
            @if ($event->isApproved())
                <livewire:rsvp-button :event="$event" />
            @else
                <p class="muted text-sm">RSVPs open once the event is approved.</p>
            @endif
        </aside>
    </div>
</x-layouts.app>
