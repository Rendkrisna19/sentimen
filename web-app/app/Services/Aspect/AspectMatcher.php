<?php

namespace App\Services\Aspect;

use Illuminate\Support\HtmlString;
use Illuminate\Support\Str;

/**
 * Pencocokan kata kunci aspek pada teks ulasan.
 *
 * Aturan: kata kunci dicocokkan dari awal kata, sehingga "dokter" juga mengenai "dokternya" dan
 * "antri" mengenai "antrian". Kata kunci sangat pendek (1-2 huruf, mis. "ac", "dr") harus sama persis
 * agar tidak mengenai kata lain. Kata kunci boleh lebih dari satu kata ("waktu tunggu").
 */
final class AspectMatcher
{
    /**
     * Ubah isian pengguna (satu per baris atau dipisah koma) menjadi daftar kata kunci bersih.
     *
     * @param  string|array<int, string>  $input
     * @return list<string>
     */
    public static function parseKeywords(string|array $input): array
    {
        $items = is_array($input) ? $input : preg_split('/[\r\n,;]+/', $input);

        return collect($items)
            ->map(fn ($k) => Str::of((string) $k)->lower()->replaceMatches('/[^\p{L}\p{N}\s]/u', '')->squish()->toString())
            ->filter(fn ($k) => mb_strlen($k) >= 2)
            ->unique()
            ->values()
            ->all();
    }

    /** @param  list<string>  $keywords */
    public static function regex(array $keywords): ?string
    {
        $parts = array_map(
            fn ($k) => '\b'.preg_quote($k, '~').(mb_strlen($k) <= 2 ? '\b' : '\w*'),
            array_filter($keywords),
        );

        return $parts ? '~(?:'.implode('|', $parts).')~iu' : null;
    }

    /** Tampilkan teks ulasan dengan kata kunci yang cocok diberi tanda (aman terhadap HTML). */
    public static function highlight(string $text, array $keywords): HtmlString
    {
        $escaped = e($text);
        $regex = self::regex($keywords);

        return new HtmlString($regex ? preg_replace($regex, '<mark class="kw-mark">$0</mark>', $escaped) : $escaped);
    }
}
