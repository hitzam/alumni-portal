<?php

namespace App\Livewire;

use App\Actions\NotifyMentions;
use App\Enums\ApprovalStatus;
use App\Models\Comment;
use App\Models\Question;
use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\View\View;
use Livewire\Attributes\Locked;
use Livewire\Component;

/** Answers, replies and @mention autocomplete for one Ask Alumni question. */
class QuestionThread extends Component
{
    #[Locked]
    public int $questionId;

    public string $body = '';

    #[Locked]
    public ?int $replyTo = null;

    public string $replyBody = '';

    public function mount(Question $question): void
    {
        $this->questionId = $question->id;
    }

    protected function question(): Question
    {
        return Question::query()->findOrFail($this->questionId);
    }

    /**
     * Mention autocomplete, called from Alpine: approved members whose
     * username or name starts with the typed text.
     *
     * @return array<int, array{username: string, name: string, initials: string, line: string}>
     */
    public function searchMembers(string $term): array
    {
        $term = trim($term);

        if (mb_strlen($term) < 1 || mb_strlen($term) > 30) {
            return [];
        }

        $like = addcslashes($term, '%_\\').'%';

        return User::query()
            ->where('status', ApprovalStatus::Approved)
            ->where(fn ($q) => $q->where('username', 'like', $like)->orWhere('name', 'like', $like))
            ->orderBy('name')
            ->limit(6)
            ->get()
            ->map(fn (User $u) => [
                'username' => $u->username,
                'name' => $u->name,
                'initials' => $u->initials(),
                'line' => $u->roleLine(),
            ])
            ->all();
    }

    public function postAnswer(NotifyMentions $notifyMentions): void
    {
        $this->post($notifyMentions, 'body', null);
    }

    public function startReply(int $commentId): void
    {
        $this->replyTo = Comment::query()
            ->where('question_id', $this->questionId)
            ->whereNull('parent_id')
            ->findOrFail($commentId)->id;
        $this->replyBody = '';
    }

    public function cancelReply(): void
    {
        $this->reset('replyTo', 'replyBody');
    }

    public function postReply(NotifyMentions $notifyMentions): void
    {
        $this->post($notifyMentions, 'replyBody', $this->replyTo);
        $this->reset('replyTo');
    }

    protected function post(NotifyMentions $notifyMentions, string $field, ?int $parentId): void
    {
        $question = $this->question();
        Gate::authorize('comment', $question);

        $this->validate([$field => ['required', 'string', 'min:2', 'max:5000']], [], [$field => 'text']);

        $user = auth()->user();
        $key = 'comment:'.$user->id;

        if (RateLimiter::tooManyAttempts($key, 10)) {
            $this->addError($field, 'You are posting too fast. Try again in a minute.');

            return;
        }
        RateLimiter::hit($key, 60);

        $comment = new Comment(['body' => $this->{$field}, 'parent_id' => $parentId]);
        $comment->question()->associate($question);
        $comment->user()->associate($user);
        $comment->save();

        $notified = $notifyMentions($comment);

        $this->reset($field);
        session()->flash('thread-status', $notified
            ? "Posted. {$notified} mentioned ".str('member')->plural($notified).' will get an email.'
            : 'Posted.');
    }

    public function deleteComment(int $commentId): void
    {
        $comment = Comment::query()->where('question_id', $this->questionId)->findOrFail($commentId);
        Gate::authorize('delete', $comment);
        $comment->delete();
    }

    public function render(): View
    {
        $question = $this->question();

        $answers = $question->answers()
            ->with(['user', 'replies.user'])
            ->oldest()
            ->get();

        return view('livewire.question-thread', [
            'question' => $question,
            'answers' => $answers,
            'canComment' => auth()->user()->can('comment', $question),
        ]);
    }
}
