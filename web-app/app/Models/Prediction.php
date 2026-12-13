<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Prediction extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['user_id', 'batch_id', 'model_training_id', 'text', 'sentiment', 'confidence', 'probabilities'];

    protected function casts(): array
    {
        return ['confidence' => 'float', 'probabilities' => 'array'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function batch(): BelongsTo
    {
        return $this->belongsTo(PredictionBatch::class, 'batch_id');
    }
}
