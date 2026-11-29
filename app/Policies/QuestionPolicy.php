<?php

namespace App\Policies;

use App\Models\Question;
use App\Models\User;

class QuestionPolicy
{
    /** Approved questions are visible to members; pending ones only to the author and admins. */
    public function view(User $user, Question $question): bool
    {
        return $question->isApproved() || $user->isAdmin() || $user->id === $question->user_id;
    }

    /** Students ask; admins may too. */
    public function create(User $user): bool
    {
        return $user->isApproved() && ($user->isStudent() || $user->isAdmin());
    }

    /** Alumni and students answer and reply, only on approved questions. */
    public function comment(User $user, Question $question): bool
    {
        return $user->isApproved() && $question->isApproved();
    }

    public function delete(User $user, Question $question): bool
    {
        return $user->isAdmin() || $user->id === $question->user_id;
    }
}
