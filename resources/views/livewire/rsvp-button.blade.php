<div class="flex flex-col items-end gap-1">
    @if ($canRsvp)
        <button type="button" wire:click="toggle" wire:loading.attr="disabled" @class(['btn', 'btn-primary' => $going, 'btn-secondary' => ! $going]) aria-pressed="{{ $going ? 'true' : 'false' }}">
            @if ($going)
                <svg aria-hidden="true" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><path d="M20 6 9 17l-5-5"/></svg> Going
            @else
                RSVP
            @endif
        </button>
    @endif
    @unless ($compact)
        <span class="muted text-[13px]">{{ $count }} going{{ $event->capacity ? ' · '.max(0, $event->capacity - $count).' places left' : '' }}</span>
    @endunless
    @error('rsvp') <span class="error">{{ $message }}</span> @enderror
</div>
