<?php

namespace App\Models;

use Database\Factories\TranslationKeyFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TranslationKey extends Model
{
    use HasFactory;

    protected $fillable = [
        'key',
        'description',
    ];

    /**
     * @return HasMany<Translation, $this>
     */
    public function translations(): HasMany
    {
        return $this->hasMany(Translation::class);
    }

    /**
     * @return BelongsToMany<Tag, $this>
     */
    public function tags(): BelongsToMany
    {
        return $this->belongsToMany(Tag::class, 'tag_translation_key');
    }

    /**
     * Scope: keys whose literal key string matches (partial, case-insensitive).
     *
     * @param  Builder<TranslationKey>  $query
     * @return Builder<TranslationKey>
     */
    public function scopeKeyLike(Builder $query, string $term): Builder
    {
        return $query->where('key', 'like', "%{$term}%");
    }

    /**
     * Scope: keys tagged with all of the given tag names.
     *
     * @param  Builder<TranslationKey>  $query
     * @param  array<int, string>  $tagNames
     * @return Builder<TranslationKey>
     */
    public function scopeWithAllTags(Builder $query, array $tagNames): Builder
    {
        foreach ($tagNames as $tagName) {
            $query->whereHas('tags', fn (Builder $q) => $q->where('name', $tagName));
        }

        return $query;
    }

    /**
     * Scope: keys that have at least one translation whose content matches
     * the given search term. Uses a FULLTEXT match on MySQL/MariaDB and
     * falls back to LIKE elsewhere (e.g. SQLite in tests).
     *
     * @param  Builder<TranslationKey>  $query
     * @return Builder<TranslationKey>
     */
    public function scopeContentLike(Builder $query, string $term): Builder
    {
        return $query->whereHas('translations', function (Builder $q) use ($term) {
            if ($q->getModel()->getConnection()->getDriverName() === 'mysql') {
                $q->whereFullText('content', $term);
            } else {
                $q->where('content', 'like', "%{$term}%");
            }
        });
    }
}
