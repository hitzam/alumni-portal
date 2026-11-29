<?php

namespace App\Policies;

use App\Models\JobPosting;
use App\Models\User;

class JobPostingPolicy
{
    public function view(User $user, JobPosting $job): bool
    {
        return ($job->isApproved() && ! $job->isExpired()) || $user->isAdmin() || $user->id === $job->user_id;
    }

    /** Alumni post jobs; admins may too. */
    public function create(User $user): bool
    {
        return $user->isApproved() && ($user->isAlumni() || $user->isAdmin());
    }

    public function update(User $user, JobPosting $job): bool
    {
        return $user->isAdmin() || $user->id === $job->user_id;
    }

    public function delete(User $user, JobPosting $job): bool
    {
        return $user->isAdmin() || $user->id === $job->user_id;
    }
}
