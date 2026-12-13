<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PreprocessedReview extends Model
{
    protected $fillable = [
        'review_id', 'case_folding', 'cleaning', 'normalization',
        'tokenizing', 'stopword_removal', 'stemming',
    ];

    protected function casts(): array
    {
        return ['tokenizing' => 'array'];
    }

    public function review(): BelongsTo
    {
        return $this->belongsTo(Review::class);
    }
}
