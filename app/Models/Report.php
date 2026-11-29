<?php

namespace App\Models;

use App\Enums\ReportStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class Report extends Model
{
    public const REASONS = [
        'spam' => 'Spam or advertising',
        'abuse' => 'Harassment or abuse',
        'misleading' => 'False or misleading',
        'privacy' => 'Shares private information',
        'other' => 'Something else',
    ];

    protected $fillable = ['reason', 'details'];

    protected $attributes = ['status' => 'open'];

    protected function casts(): array
    {
        return [
            'status' => ReportStatus::class,
            'resolved_at' => 'datetime',
        ];
    }

    public function scopeOpen(Builder $query): Builder
    {
        return $query->where('status', ReportStatus::Open);
    }

    public function reportable(): MorphTo
    {
        return $this->morphTo();
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function resolver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'resolved_by');
    }

    public function close(ReportStatus $status, User $admin): void
    {
        $this->forceFill([
            'status' => $status,
            'resolved_by' => $admin->id,
            'resolved_at' => now(),
        ])->save();
    }

    /** Short human label of what was reported, for the admin queue. */
    public function subjectLabel(): string
    {
        $item = $this->reportable;

        return match (true) {
            $item instanceof Question => 'Question: '.$item->title,
            $item instanceof Comment => 'Comment on: '.($item->question?->title ?? 'deleted question'),
            $item instanceof JobPosting => 'Job: '.$item->title,
            $item instanceof Event => 'Event: '.$item->title,
            $item instanceof User => 'Member: '.$item->name,
            default => 'Deleted content',
        };
    }
}
