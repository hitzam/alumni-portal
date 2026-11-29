<?php

namespace App\Models\Concerns;

use Illuminate\Database\Eloquent\Builder;

/**
 * Uses MySQL FULLTEXT indexes in production and falls back to LIKE on
 * other drivers (SQLite in tests). Models list their indexed columns in
 * the $searchable property.
 */
trait FullTextSearch
{
    /** InnoDB ignores shorter tokens (innodb_ft_min_token_size). */
    protected int $minFullTextWord = 3;

    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        $term = trim((string) $term);

        if ($term === '') {
            return $query;
        }

        $columns = array_map(fn (string $column) => $this->qualifyColumn($column), $this->searchable);

        if ($query->getConnection()->getDriverName() === 'mysql' && ($boolean = $this->booleanQuery($term)) !== null) {
            // Boolean mode: every word must match, as a prefix ("nus" finds "Nusa").
            return $query->whereFullText($columns, $boolean, ['mode' => 'boolean']);
        }

        $like = '%'.addcslashes($term, '%_\\').'%';

        return $query->where(function (Builder $q) use ($columns, $like) {
            foreach ($columns as $column) {
                $q->orWhere($column, 'like', $like);
            }
        });
    }

    /** "data  sci+" -> "+data* +sci*"; null when no word is long enough for FULLTEXT. */
    protected function booleanQuery(string $term): ?string
    {
        $words = preg_split('/\s+/u', preg_replace('/[+\-<>()~*"@]+/u', ' ', $term), -1, PREG_SPLIT_NO_EMPTY);
        $words = array_filter($words, fn (string $w) => mb_strlen($w) >= $this->minFullTextWord);

        return $words ? implode(' ', array_map(fn (string $w) => '+'.$w.'*', $words)) : null;
    }
}
