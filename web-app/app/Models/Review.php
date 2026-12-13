<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Str;

class Review extends Model
{
    use HasFactory;

    protected $fillable = [
        'reviewer_name', 'reviewer_url', 'avatar_url', 'rating', 'review_text',
        'review_date', 'date_text', 'is_edited', 'is_local_guide', 'image_count',
        'source', 'content_hash',
    ];

    protected function casts(): array
    {
        return [
            'rating' => 'integer',
            'review_date' => 'date',
            'is_edited' => 'boolean',
            'is_local_guide' => 'boolean',
            'image_count' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        // Hash selalu dihitung ulang dari isi, sehingga input manual juga ikut dicek duplikatnya.
        static::saving(function (Review $review) {
            $review->content_hash = static::hashFor($review->reviewer_name, $review->review_text);
        });
    }

    public static function hashFor(string $name, string $text): string
    {
        $normalize = fn (string $v) => Str::of($v)->lower()->squish()->toString();

        return sha1($normalize($name).'|'.$normalize($text));
    }

    public function preprocessed(): HasOne
    {
        return $this->hasOne(PreprocessedReview::class);
    }

    public function aspects(): BelongsToMany
    {
        return $this->belongsToMany(Aspect::class, 'review_aspect');
    }

    public function label(): HasOne
    {
        return $this->hasOne(Label::class);
    }

    /**
     * Terapkan filter dari halaman Data Ulasan.
     *
     * @param  array{q?: ?string, sentiment?: ?string, rating?: ?string, from?: ?string, to?: ?string}  $filters
     */
    public function scopeFilter(Builder $query, array $filters): Builder
    {
        return $query
            ->when($filters['q'] ?? null, function (Builder $q, string $term) {
                $q->where(fn (Builder $w) => $w
                    ->where('review_text', 'like', "%{$term}%")
                    ->orWhere('reviewer_name', 'like', "%{$term}%"));
            })
            ->when($filters['rating'] ?? null, fn (Builder $q, $rating) => $q->where('rating', (int) $rating))
            ->when($filters['sentiment'] ?? null, function (Builder $q, string $sentiment) {
                $sentiment === 'unlabeled'
                    ? $q->doesntHave('label')
                    : $q->whereHas('label', fn (Builder $l) => $l->where('sentiment', $sentiment));
            })
            ->when($filters['from'] ?? null, fn (Builder $q, $from) => $q->whereDate('review_date', '>=', $from))
            ->when($filters['to'] ?? null, fn (Builder $q, $to) => $q->whereDate('review_date', '<=', $to));
    }
}
