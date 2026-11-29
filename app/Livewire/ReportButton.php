<?php

namespace App\Livewire;

use App\Models\Comment;
use App\Models\Event;
use App\Models\JobPosting;
use App\Models\Question;
use App\Models\Report;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Livewire\Attributes\Locked;
use Livewire\Component;

/** "Report" link + small form. Reports land in the admin queue. */
class ReportButton extends Component
{
    /** Short keys so model class names never come from the browser. */
    public const TYPES = [
        'question' => Question::class,
        'comment' => Comment::class,
        'job' => JobPosting::class,
        'event' => Event::class,
        'member' => User::class,
    ];

    #[Locked]
    public string $type;

    #[Locked]
    public int $targetId;

    public bool $open = false;

    public bool $sent = false;

    public string $reason = '';

    public string $details = '';

    public function mount(string $type, int $targetId): void
    {
        abort_unless(isset(self::TYPES[$type]), 404);
        $this->type = $type;
        $this->targetId = $targetId;
    }

    protected function target(): Model
    {
        return (self::TYPES[$this->type])::query()->findOrFail($this->targetId);
    }

    public function submit(): void
    {
        $this->validate([
            'reason' => ['required', Rule::in(array_keys(Report::REASONS))],
            'details' => ['nullable', 'string', 'max:1000'],
        ]);

        $user = auth()->user();
        abort_unless($user?->isApproved(), 403);

        $target = $this->target();

        // One open report per member per item is enough.
        $exists = Report::query()->open()
            ->where('user_id', $user->id)
            ->whereMorphedTo('reportable', $target)
            ->exists();

        if (! $exists) {
            $report = new Report(['reason' => $this->reason, 'details' => $this->details ?: null]);
            $report->user()->associate($user);
            $report->reportable()->associate($target);
            $report->save();
        }

        $this->reset('open', 'reason', 'details');
        $this->sent = true;
    }

    public function render(): View
    {
        return view('livewire.report-button', ['reasons' => Report::REASONS]);
    }
}
