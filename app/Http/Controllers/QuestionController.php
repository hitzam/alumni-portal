<?php

namespace App\Http\Controllers;

use App\Actions\NotifyMentions;
use App\Enums\ApprovalStatus;
use App\Models\Question;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class QuestionController extends Controller
{
    public function index(Request $request): View
    {
        $tag = in_array($request->query('tag'), Question::TAGS, true) ? $request->query('tag') : null;

        $questions = Question::approved()
            ->with('user')
            ->withCount('answers')
            ->when($tag, fn ($q) => $q->whereJsonContains('tags', $tag))
            ->search($request->query('q'))
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return view('questions.index', [
            'questions' => $questions,
            'tag' => $tag,
            'q' => $request->query('q'),
            'mine' => $request->user()->questions()->where('status', '!=', ApprovalStatus::Approved)->latest()->get(),
        ]);
    }

    public function create(): View
    {
        Gate::authorize('create', Question::class);

        return view('questions.create');
    }

    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('create', Question::class);

        $data = $request->validate([
            'title' => ['required', 'string', 'min:10', 'max:200'],
            'body' => ['required', 'string', 'max:10000'],
            'tags' => ['nullable', 'array', 'max:3'],
            'tags.*' => [Rule::in(Question::TAGS)],
        ]);

        $question = new Question($data);
        $question->user()->associate($request->user());
        $question->status = $request->user()->isAdmin() ? ApprovalStatus::Approved : ApprovalStatus::Pending;
        $question->save();

        // Mentions in a question are sent once an admin approves it (see Filament QuestionResource).
        if ($question->isApproved()) {
            app(NotifyMentions::class)($question);
        }

        return redirect()->route('questions.show', $question)->with('status', $question->isApproved()
            ? 'Question posted.'
            : 'Question submitted. An admin will review it before alumni can answer.');
    }

    public function show(Question $question): View
    {
        Gate::authorize('view', $question);

        return view('questions.show', ['question' => $question->load('user')]);
    }

    public function destroy(Question $question): RedirectResponse
    {
        Gate::authorize('delete', $question);
        $question->delete();

        return redirect()->route('questions.index')->with('status', 'Question deleted.');
    }
}
