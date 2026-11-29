<?php

namespace App\Http\Controllers;

use App\Models\News;
use Illuminate\View\View;

class NewsController extends Controller
{
    public function index(): View
    {
        return view('news.index', ['news' => News::published()->paginate(10)]);
    }

    public function show(News $news): View
    {
        abort_unless($news->published_at && $news->published_at->isPast(), 404);

        return view('news.show', ['news' => $news]);
    }
}
