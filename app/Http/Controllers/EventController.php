<?php

namespace App\Http\Controllers;

use App\Enums\ApprovalStatus;
use App\Models\Event;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class EventController extends Controller
{
    public function index(Request $request): View
    {
        $past = $request->boolean('past');

        $events = Event::approved()
            ->withCount('attendees')
            ->when($past,
                fn ($q) => $q->where('starts_at', '<', now()->startOfDay())->latest('starts_at'),
                fn ($q) => $q->upcoming())
            ->paginate(12)
            ->withQueryString();

        return view('events.index', [
            'events' => $events,
            'past' => $past,
            'mine' => $request->user()->events()->where('status', '!=', ApprovalStatus::Approved)->latest()->get(),
        ]);
    }

    public function create(): View
    {
        Gate::authorize('create', Event::class);

        return view('events.create');
    }

    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('create', Event::class);

        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'description' => ['required', 'string', 'max:10000'],
            'location' => ['required', 'string', 'max:255'],
            'starts_at' => ['required', 'date', 'after:now'],
            'ends_at' => ['nullable', 'date', 'after:starts_at'],
            'capacity' => ['nullable', 'integer', 'min:1', 'max:100000'],
        ]);

        $event = new Event($data);
        $event->user()->associate($request->user());
        // Admin events go live immediately; alumni events wait for review.
        $event->status = $request->user()->isAdmin() ? ApprovalStatus::Approved : ApprovalStatus::Pending;
        $event->save();

        return redirect()->route('events.show', $event)->with('status', $event->isApproved()
            ? 'Event published.'
            : 'Event submitted. An admin will review it before it appears on the portal.');
    }

    public function show(Request $request, Event $event): View
    {
        Gate::authorize('view', $event);

        $event->loadCount('attendees')->load('user');

        return view('events.show', ['event' => $event]);
    }

    public function destroy(Event $event): RedirectResponse
    {
        Gate::authorize('delete', $event);
        $event->delete();

        return redirect()->route('events.index')->with('status', 'Event deleted.');
    }
}
