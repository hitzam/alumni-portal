<?php

namespace App\Models;

use App\Support\Html;
use Database\Factories\NewsFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class News extends Model
{
    /** @use HasFactory<NewsFactory> */
    use HasFactory;

    protected $table = 'news';

    protected $fillable = ['title', 'slug', 'excerpt', 'body', 'cover_image', 'published_at'];

    protected function casts(): array
    {
        return ['published_at' => 'datetime'];
    }

    protected static function booted(): void
    {
        static::saving(function (News $news) {
            $news->body = Html::clean($news->body, 'news');

            if (blank($news->slug)) {
                $slug = $base = Str::slug($news->title) ?: 'news';
                $i = 2;
                while (static::query()->where('slug', $slug)->whereKeyNot($news->getKey())->exists()) {
                    $slug = $base.'-'.$i++;
                }
                $news->slug = $slug;
            }
        });
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->whereNotNull('published_at')->where('published_at', '<=', now())->latest('published_at');
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
