<?php

namespace App\Actions;

use App\Models\Comment;
use App\Models\Question;
use App\Models\User;
use App\Notifications\MentionedInComment;
use App\Support\Html;
use Illuminate\Support\Facades\Notification;

/**
 * Finds @username mentions in a question or comment and notifies each
 * mentioned, approved member once (never the author themselves).
 */
class NotifyMentions
{
    /** @return int number of members notified */
    public function __invoke(Question|Comment $source): int
    {
        $usernames = Html::mentions($source->body);

        if ($usernames->isEmpty()) {
            return 0;
        }

        $users = User::query()
            ->whereIn('username', $usernames)
            ->where('status', 'approved')
            ->whereKeyNot($source->user_id)
            ->get();

        Notification::send($users, new MentionedInComment($source));

        return $users->count();
    }
}
