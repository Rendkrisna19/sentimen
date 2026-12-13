<?php

namespace App\Services\Dictionary;

use App\Models\NormalizationEntry;
use App\Models\PreprocessedReview;
use App\Models\Stopword;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

/**
 * Kamus preprocessing yang dikelola admin (rancangan 3.6): normalisasi kata tidak baku dan stopword.
 */
class DictionaryService
{
    public const TYPES = ['normalization', 'stopwords'];

    /** Kata negasi menentukan arah sentimen ("tidak puas"), jadi tidak boleh dibuang sebagai stopword. */
    public const NEGATIONS = ['tidak', 'tak', 'bukan', 'belum', 'kurang', 'tanpa', 'jangan'];

    private const CHANGED_KEY = 'dictionary.changed_at';

    /** @return class-string<NormalizationEntry|Stopword> */
    public static function model(string $type): string
    {
        return $type === 'stopwords' ? Stopword::class : NormalizationEntry::class;
    }

    /** Samakan bentuk kata dengan hasil cleaning preprocessing: huruf kecil dan satu spasi. */
    public static function clean(?string $value): string
    {
        return Str::of((string) $value)->lower()->squish()->toString();
    }

    public const WORD_RULE = '/^[a-z]+$/';

    public const PHRASE_RULE = '/^[a-z]+( [a-z]+)*$/';

    /**
     * Pecah isian "tambah banyak". Normalisasi: satu pasangan per baris (kata = baku, kata, baku, kata -> baku).
     * Stopword: kata dipisah baris, spasi, atau koma.
     *
     * @return array{valid: list<array<string, string>>, invalid: int}
     */
    public function parseBulk(string $type, string $text): array
    {
        $valid = [];
        $invalid = 0;

        if ($type === 'stopwords') {
            foreach (preg_split('/[\s,;]+/u', $text, -1, PREG_SPLIT_NO_EMPTY) as $raw) {
                $word = self::clean($raw);
                if (preg_match(self::WORD_RULE, $word) && ! in_array($word, self::NEGATIONS, true)) {
                    $valid[$word] = ['word' => $word];
                } else {
                    $invalid++;
                }
            }

            return ['valid' => array_values($valid), 'invalid' => $invalid];
        }

        foreach (preg_split('/\R/u', $text) as $line) {
            if (trim($line) === '') {
                continue;
            }

            if (! preg_match('/^(.+?)\s*(?:=>|->|=|,|;|\t)\s*(.+)$/u', trim($line), $m)) {
                $invalid++;

                continue;
            }

            [$word, $replacement] = [self::clean($m[1]), self::clean($m[2])];
            if (preg_match(self::WORD_RULE, $word) && preg_match(self::PHRASE_RULE, $replacement) && $word !== $replacement) {
                $valid[$word] = ['word' => $word, 'replacement' => $replacement];
            } else {
                $invalid++;
            }
        }

        return ['valid' => array_values($valid), 'invalid' => $invalid];
    }

    /** Tandai bahwa kamus berubah, supaya halaman Preprocessing bisa mengingatkan untuk memproses ulang. */
    public function markChanged(): void
    {
        Cache::forever(self::CHANGED_KEY, now()->timestamp);
    }

    public function changedAt(): ?Carbon
    {
        $timestamp = Cache::get(self::CHANGED_KEY);

        return $timestamp ? Carbon::createFromTimestamp($timestamp) : null;
    }

    /** Benar bila kamus diubah setelah preprocessing terakhir (dan sudah ada hasil preprocessing). */
    public function isStale(): bool
    {
        $changed = $this->changedAt();
        $last = PreprocessedReview::max('updated_at');

        return $changed !== null && $last !== null && $changed->gt(Carbon::parse($last));
    }
}
