<?php

namespace App\Models;

use App\Models\Concerns\FullTextSearch;
use App\Models\Concerns\HasApprovalStatus;
use App\Support\Html;
use Database\Factories\QuestionFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;

class Question extends Model
{
    /** @use HasFactory<QuestionFactory> */
    use FullTextSearch, HasApprovalStatus, HasFactory;

    public const TAGS = [
        'Career', 'Internship', 'Further study', 'Scholarship', 'CV & interviews',
        'Courses', 'Research', 'Entrepreneurship', 'Campus life', 'Other',
    ];

    protected $fillable = ['title', 'body', 'tags', 'status', 'rejection_reason'];

    /** @var array<int, string> */
    protected array $searchable = ['title', 'body'];

    protected function casts(): array
    {
        return ['tags' => 'array'];
    }

    protected static function booted(): void
    {
        static::saving(fn (Question $question) => $question->body = Html::clean($question->body));
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** All visible comments, answers and replies. */
    public function comments(): HasMany
    {
        return $this->hasMany(Comment::class);
    }

    /** Top-level answers only. */
    public function answers(): HasMany
    {
        return $this->hasMany(Comment::class)->whereNull('parent_id')->where('is_hidden', false);
    }

    public function reports(): MorphMany
    {
        return $this->morphMany(Report::class, 'reportable');
    }
}
