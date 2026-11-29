<div class="flex items-center gap-4 border-t border-slate-100 pt-4">
    <div class="w-14 flex-none rounded-lg bg-brand-50 py-2 text-center" aria-hidden="true">
        <div class="text-xs font-bold text-brand-600 uppercase">{{ $event->starts_at->format('M') }}</div>
        <div class="font-display text-[22px] font-bold">{{ $event->starts_at->format('d') }}</div>
    </div>
    <div class="min-w-0 flex-1">
        <h3 class="text-base font-bold"><a href="{{ route('events.show', $event) }}" class="text-ink no-underline hover:text-brand-600">{{ $event->title }}</a></h3>
        <p class="muted mt-1 text-sm"><time datetime="{{ $event->starts_at->toIso8601String() }}">{{ $event->starts_at->format('D d M Y · H:i') }}</time> · {{ $event->location }}</p>
    </div>
    <livewire:rsvp-button :event="$event" :compact="true" wire:key="rsvp-{{ $event->id }}" />
</div>
