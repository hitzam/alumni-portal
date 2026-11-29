<?php

namespace App\Policies;

use App\Models\Event;
use App\Models\User;

class EventPolicy
{
    public function view(User $user, Event $event): bool
    {
        return $event->isApproved() || $user->isAdmin() || $user->id === $event->user_id;
    }

    /** Alumni and admins create events (alumni events need approval). */
    public function create(User $user): bool
    {
        return $user->isApproved() && ($user->isAlumni() || $user->isAdmin());
    }

    public function rsvp(User $user, Event $event): bool
    {
        return $user->isApproved() && $event->isApproved() && ! $event->isPast();
    }

    public function delete(User $user, Event $event): bool
    {
        return $user->isAdmin() || $user->id === $event->user_id;
    }
}
