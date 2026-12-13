<?php

namespace App\Services\Prediction;

use App\Services\ReviewImport\GoogleMapsCsvParser;
use App\Services\ReviewImport\TabularReviewReader;
use Illuminate\Support\Str;

/**
 * Membaca teks ulasan dari file unggahan untuk prediksi massal.
 *
 * Yang dikenali: CSV/Excel dengan kolom berjudul ulasan/text/snippet/review/dst., file satu kolom
 * tanpa judul (setiap baris adalah satu ulasan), dan CSV hasil scraper Google Maps.
 */
class PredictionFileReader
{
    public const MAX_ROWS = 5000;

    public function __construct(private TabularReviewReader $tabular, private GoogleMapsCsvParser $scraper) {}

    /**
     * @return list<string>
     *
     * @throws \InvalidArgumentException bila kolom teks tidak ditemukan, file kosong, atau terlalu besar
     */
    public function texts(string $path, string $extension): array
    {
        $texts = $this->isScraperExport($path, $extension)
            ? $this->fromScraper($path)
            : $this->fromTable($path, $extension);

        if (! $texts) {
            throw new \InvalidArgumentException('File tidak berisi ulasan yang dapat dibaca.');
        }
        if (count($texts) > self::MAX_ROWS) {
            throw new \InvalidArgumentException('Maksimal '.number_format(self::MAX_ROWS, 0, ',', '.').' ulasan per file (file ini berisi '.number_format(count($texts), 0, ',', '.').'). Pecah menjadi beberapa file.');
        }

        return $texts;
    }

    private function isScraperExport(string $path, string $extension): bool
    {
        if (! in_array($extension, ['csv', 'txt'], true)) {
            return false;
        }

        $handle = fopen($path, 'rb');
        $header = (string) fgets($handle);
        fclose($handle);

        return GoogleMapsCsvParser::looksLikeScraperExport($header);
    }

    /** @return list<string> */
    private function fromScraper(string $path): array
    {
        $texts = [];
        foreach ($this->scraper->parse($path) as $row) {
            $texts[] = $this->clean($row['text']);
        }

        return array_values(array_filter($texts));
    }

    /** @return list<string> */
    private function fromTable(string $path, string $extension): array
    {
        $texts = [];
        $column = null;
        $first = true;

        foreach ($this->tabular->rawRows($path, $extension) as $row) {
            if ($first) {
                $first = false;
                $column = $this->tabular->textColumn($row);

                if ($column === null) {
                    // Satu kolom tanpa judul: baris pertama juga adalah ulasan.
                    if (count(array_filter($row, fn ($c) => $c !== null && $c !== '')) !== 1 || count($row) > 1) {
                        throw new \InvalidArgumentException('Kolom teks ulasan tidak ditemukan. Beri judul kolom "ulasan" atau "text", atau gunakan file satu kolom tanpa judul.');
                    }
                    $column = 0;
                } else {
                    continue; // baris header
                }
            }

            $text = $this->clean((string) ($row[$column] ?? ''));
            if ($text !== '') {
                $texts[] = $text;
            }
        }

        return $texts;
    }

    private function clean(string $text): string
    {
        return Str::of($text)->replaceMatches('/[ \t]+/u', ' ')->trim()->limit(PredictionService::MAX_TEXT, '')->toString();
    }
}
