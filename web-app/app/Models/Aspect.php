<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Aspect extends Model
{
    protected $fillable = ['name', 'keywords', 'threshold', 'recommendation', 'is_active', 'sort', 'analyzed_at'];

    protected function casts(): array
    {
        return [
            'keywords' => 'array',
            'is_active' => 'boolean',
            'threshold' => 'integer',
            'analyzed_at' => 'datetime',
        ];
    }

    public function reviews(): BelongsToMany
    {
        return $this->belongsToMany(Review::class, 'review_aspect');
    }
}
