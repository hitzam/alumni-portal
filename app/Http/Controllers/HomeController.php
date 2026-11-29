<?php

namespace App\Http\Controllers;

use App\Models\Event;
use App\Models\JobPosting;
use App\Models\News;
use App\Models\Question;
use Illuminate\Http\Request;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function __invoke(Request $request): View
    {
        $user = $request->user();
        $news = News::published()->limit(3)->get();

        if (! $user || ! $user->isApproved() || ! $user->hasVerifiedEmail()) {
            return view('home.guest', ['news' => $news]);
        }

        $ownPending = collect()
            ->concat($user->jobPostings()->pending()->latest()->get())
            ->concat($user->questions()->pending()->latest()->get())
            ->concat($user->events()->pending()->latest()->get());

        return view('home.member', [
            'news' => $news,
            'events' => Event::approved()->upcoming()->withCount('attendees')->limit(3)->get(),
            'questions' => Question::approved()->with('user')->withCount('answers')->latest()->limit(3)->get(),
            'jobs' => JobPosting::approved()->open()->latest()->limit(3)->get(),
            'notifications' => $user->unreadNotifications()->limit(4)->get(),
            'ownPending' => $ownPending,
        ]);
    }
}
