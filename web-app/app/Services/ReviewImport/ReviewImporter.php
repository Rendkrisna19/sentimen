<?php

namespace App\Services\ReviewImport;

use App\Models\Review;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Memasukkan ulasan dari file CSV/Excel ke tabel reviews.
 *
 * - Format hasil scraper Google Maps dikenali otomatis, format lain dibaca sebagai tabel biasa.
 * - Duplikat (nama + teks yang sama) dilewati, baik di dalam file maupun terhadap data yang sudah ada.
 * - Data dimasukkan per batch dengan satu query INSERT per batch supaya cepat.
 */
class ReviewImporter
{
    private const BATCH_SIZE = 500;

    public function __construct(
        private GoogleMapsCsvParser $scraperParser,
        private TabularReviewReader $tabularReader,
    ) {}

    public function import(string $path, string $extension, CarbonImmutable $collectedAt): ImportResult
    {
        $started = microtime(true);
        $dates = new RelativeDateParser($collectedAt);

        $read = $inserted = $duplicates = $invalid = 0;
        $seen = [];
        $batch = [];

        $flush = function () use (&$batch, &$inserted, &$duplicates) {
            if (! $batch) {
                return;
            }

            $existing = Review::whereIn('content_hash', array_keys($batch))->pluck('content_hash')->flip();
            $fresh = array_values(array_diff_key($batch, $existing->all()));

            $count = $fresh ? DB::table('reviews')->insertOrIgnore($fresh) : 0;
            $inserted += $count;
            $duplicates += count($batch) - $count;
            $batch = [];
        };

        DB::transaction(function () use ($path, $extension, $dates, &$read, &$invalid, &$duplicates, &$seen, &$batch, $flush) {
            $now = now();

            foreach ($this->rows($path, $extension) as $row) {
                $read++;

                $text = Str::of($row['text'])->replaceMatches('/[ \t]+/u', ' ')->trim()->toString();
                $rating = (int) round((float) str_replace(',', '.', (string) $row['rating']));

                if ($text === '' || $rating < 1 || $rating > 5) {
                    $invalid++;
                    continue;
                }

                $name = Str::limit($row['name'] !== '' ? $row['name'] : 'Anonim', 250, '');
                $hash = Review::hashFor($name, $text);

                if (isset($seen[$hash])) {
                    $duplicates++;
                    continue;
                }
                $seen[$hash] = true;

                $date = $dates->parse($row['date_text']);

                $batch[$hash] = [
                    'reviewer_name' => $name,
                    'reviewer_url' => Str::limit((string) $row['url'], 500, '') ?: null,
                    'avatar_url' => Str::limit((string) $row['avatar'], 500, '') ?: null,
                    'rating' => $rating,
                    'review_text' => $text,
                    'review_date' => $date['date']?->toDateString(),
                    'date_text' => Str::limit((string) $row['date_text'], 50, '') ?: null,
                    'is_edited' => $date['edited'],
                    'is_local_guide' => $row['local_guide'],
                    'image_count' => min($row['image_count'], 65535),
                    'source' => 'import',
                    'content_hash' => $hash,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];

                if (count($batch) >= self::BATCH_SIZE) {
                    $flush();
                }
            }

            $flush();
        });

        return new ImportResult($read, $inserted, $duplicates, $invalid, round(microtime(true) - $started, 2));
    }

    private function rows(string $path, string $extension): \Generator
    {
        if ($extension === 'csv' || $extension === 'txt') {
            $handle = fopen($path, 'rb');
            $header = (string) fgets($handle);
            fclose($handle);

            if (GoogleMapsCsvParser::looksLikeScraperExport($header)) {
                return $this->scraperParser->parse($path);
            }
        }

        return $this->tabularReader->read($path, $extension);
    }
}
