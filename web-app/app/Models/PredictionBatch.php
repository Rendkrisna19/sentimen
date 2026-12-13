<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PredictionBatch extends Model
{
    protected $fillable = ['user_id', 'model_training_id', 'name', 'total', 'positive', 'neutral', 'negative', 'unpredictable'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function model(): BelongsTo
    {
        return $this->belongsTo(ModelTraining::class, 'model_training_id');
    }

    public function predictions(): HasMany
    {
        return $this->hasMany(Prediction::class, 'batch_id');
    }
}
