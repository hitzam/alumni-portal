<?php

namespace App\Livewire;

use App\Models\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Livewire\Component;

class RsvpButton extends Component
{
    public Event $event;

    public bool $compact = false;

    public function toggle(): void
    {
        $user = auth()->user();
        Gate::authorize('rsvp', $this->event);

        if ($this->event->attendees()->whereKey($user->id)->exists()) {
            $this->event->attendees()->detach($user->id);

            return;
        }

        if ($this->event->isFull()) {
            $this->addError('rsvp', 'This event is full.');

            return;
        }

        $this->event->attendees()->attach($user->id);
    }

    public function render(): View
    {
        $user = auth()->user();

        return view('livewire.rsvp-button', [
            'going' => $this->event->attendees()->whereKey($user->id)->exists(),
            'count' => $this->event->attendees()->count(),
            'canRsvp' => $user->can('rsvp', $this->event),
        ]);
    }
}
