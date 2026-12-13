<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class NormalizationEntry extends Model
{
    protected $table = 'normalization_dict';

    protected $fillable = ['word', 'replacement'];
}
