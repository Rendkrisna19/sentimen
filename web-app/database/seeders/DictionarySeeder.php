<?php

namespace Database\Seeders;

use App\Models\NormalizationEntry;
use App\Models\Stopword;
use Illuminate\Database\Seeder;

/**
 * Mengisi kamus awal (rancangan 3.6). Aman dijalankan berulang: data yang sudah diubah
 * admin tidak ditimpa, hanya kata yang belum ada yang ditambahkan.
 */
class DictionarySeeder extends Seeder
{
    public function run(): void
    {
        $now = now();
        $dir = database_path('seeders/data');

        $normalization = json_decode(file_get_contents("$dir/normalization.json"), true);
        NormalizationEntry::insertOrIgnore(collect($normalization)->map(fn ($to, $word) => [
            'word' => $word, 'replacement' => $to, 'created_at' => $now, 'updated_at' => $now,
        ])->values()->all());

        $stopwords = json_decode(file_get_contents("$dir/stopwords.json"), true);
        Stopword::insertOrIgnore(collect($stopwords)->map(fn ($word) => [
            'word' => $word, 'created_at' => $now, 'updated_at' => $now,
        ])->all());
    }
}
