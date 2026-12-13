<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ModelTraining extends Model
{
    public const ALGORITHMS = [
        'naive_bayes' => 'Naive Bayes',
        'svm' => 'Support Vector Machine',
    ];

    public const ALGORITHM_SHORT = [
        'naive_bayes' => 'NB',
        'svm' => 'SVM',
    ];

    protected $fillable = [
        'model_key', 'algorithm', 'train_ratio', 'ngram_max', 'balanced', 'n_train', 'n_test', 'n_features',
        'accuracy', 'precision', 'recall', 'f1', 'macro_f1', 'confusion_matrix', 'report', 'class_counts',
        'top_features', 'model_path', 'duration_seconds', 'is_active', 'trained_by',
    ];

    protected function casts(): array
    {
        return [
            'balanced' => 'boolean',
            'is_active' => 'boolean',
            'accuracy' => 'float',
            'precision' => 'float',
            'recall' => 'float',
            'f1' => 'float',
            'macro_f1' => 'float',
            'confusion_matrix' => 'array',
            'report' => 'array',
            'class_counts' => 'array',
            'top_features' => 'array',
        ];
    }

    public function trainer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'trained_by');
    }

    public function algorithmName(): string
    {
        return self::ALGORITHMS[$this->algorithm] ?? $this->algorithm;
    }

    /** Label singkat skenario, mis. "NB 80:20 · unigram · seimbang". */
    public function scenario(): string
    {
        return sprintf(
            '%s %d:%d · %s%s',
            self::ALGORITHM_SHORT[$this->algorithm] ?? $this->algorithm,
            $this->train_ratio,
            100 - $this->train_ratio,
            $this->ngram_max === 2 ? 'uni+bigram' : 'unigram',
            $this->balanced ? ' · seimbang' : '',
        );
    }
}
