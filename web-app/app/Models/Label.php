<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Label extends Model
{
    public const SENTIMENTS = [
        'positive' => 'Positif',
        'neutral' => 'Netral',
        'negative' => 'Negatif',
    ];

    public const SOURCES = [
        'lexicon' => 'Leksikon (InSet)',
        'rating' => 'Rating Bintang',
        'manual' => 'Manual',
    ];

    protected $fillable = ['review_id', 'sentiment', 'source', 'labeled_by'];

    public function review(): BelongsTo
    {
        return $this->belongsTo(Review::class);
    }

    public function labeler(): BelongsTo
    {
        return $this->belongsTo(User::class, 'labeled_by');
    }
}
