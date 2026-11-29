<?php

namespace App\Models;

use App\Enums\EmploymentType;
use App\Models\Concerns\FullTextSearch;
use App\Models\Concerns\HasApprovalStatus;
use App\Support\Html;
use Database\Factories\JobPostingFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;

class JobPosting extends Model
{
    /** @use HasFactory<JobPostingFactory> */
    use FullTextSearch, HasApprovalStatus, HasFactory;

    protected $fillable = [
        'title', 'company', 'location', 'employment_type', 'description',
        'apply_url', 'apply_email', 'deadline', 'status', 'rejection_reason',
    ];

    /** @var array<int, string> */
    protected array $searchable = ['title', 'company', 'description'];

    protected function casts(): array
    {
        return [
            'employment_type' => EmploymentType::class,
            'deadline' => 'date',
        ];
    }

    protected static function booted(): void
    {
        static::saving(fn (JobPosting $job) => $job->description = Html::clean($job->description));
    }

    /** Jobs stop being listed automatically once their deadline has passed. */
    public function scopeOpen(Builder $query): Builder
    {
        return $query->whereDate('deadline', '>=', today());
    }

    public function isExpired(): bool
    {
        return $this->deadline->lt(today());
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function reports(): MorphMany
    {
        return $this->morphMany(Report::class, 'reportable');
    }
}
