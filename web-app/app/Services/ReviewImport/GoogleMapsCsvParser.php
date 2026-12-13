<?php

namespace App\Services\ReviewImport;

/**
 * Parser untuk file CSV hasil scraping ulasan Google Maps
 * (kolom: page, name, link, thumbnail, rating, date, snippet, images, local_guide).
 *
 * File hasil scraper tidak sepenuhnya valid sebagai CSV:
 *  - sebagian baris dibungkus tanda kutip sekali lagi (CSV di dalam CSV), dan
 *  - ulasan yang berisi baris baru terpecah menjadi beberapa baris fisik,
 *    masing-masing dengan kutip pembungkus yang tidak konsisten.
 * Karena itu baris dikelompokkan dulu per record (berdasarkan pola awal record),
 * dibersihkan, baru kemudian dibaca sebagai CSV standar.
 */
class GoogleMapsCsvParser
{
    /** Awal sebuah record: nomor halaman, nama, lalu link profil Google Maps. */
    private const RECORD_START = '~^"?\d+,.{0,200}?,https://www\.google\.com/maps/contrib/~u';

    public static function looksLikeScraperExport(string $header): bool
    {
        $header = strtolower(trim($header, "\xEF\xBB\xBF \t\r\n"));

        return str_contains($header, 'snippet') && str_contains($header, 'link');
    }

    /**
     * @return \Generator<int, array{name: string, url: ?string, avatar: ?string, rating: ?string, date_text: ?string, text: string, image_count: int, local_guide: bool}>
     */
    public function parse(string $path): \Generator
    {
        foreach ($this->groupRecords($path) as $lines) {
            $record = $this->parseRecord($lines);

            if ($record !== null) {
                yield $record;
            }
        }
    }

    /**
     * Kelompokkan baris fisik menjadi record.
     *
     * @return \Generator<int, list<string>>
     */
    private function groupRecords(string $path): \Generator
    {
        $handle = fopen($path, 'rb');
        fgets($handle); // lewati header

        $buffer = [];
        while (($line = fgets($handle)) !== false) {
            $line = rtrim($line, "\r\n");

            if (preg_match(self::RECORD_START, $line)) {
                if ($buffer) {
                    yield $buffer;
                }
                $buffer = [$line];
            } elseif ($buffer) {
                $buffer[] = $line;
            }
        }

        if ($buffer) {
            yield $buffer;
        }

        fclose($handle);
    }

    /**
     * @param  list<string>  $lines
     */
    private function parseRecord(array $lines): ?array
    {
        $wrapped = str_starts_with($lines[0], '"');

        if ($wrapped) {
            $lines = array_map($this->stripWrapperQuotes(...), $lines);
        }

        $raw = implode("\n", $lines);
        if ($wrapped) {
            $raw = str_replace('""', '"', $raw);
        }

        $fields = str_getcsv($raw, ',', '"', '');
        if (count($fields) < 8) {
            return null;
        }

        [$text, $images, $localGuide] = $this->splitTail($fields);

        return [
            'name' => trim($fields[1]),
            'url' => $fields[2] ?: null,
            'avatar' => $fields[3] ?: null,
            'rating' => $fields[4],
            'date_text' => trim($fields[5]) ?: null,
            'text' => $text,
            'image_count' => substr_count($images, 'http'),
            'local_guide' => strcasecmp(trim($localGuide), 'true') === 0,
        ];
    }

    /**
     * Buang satu kutip pembungkus di awal baris dan satu di akhir baris
     * (kutip di akhir hanya dibuang bila jumlahnya ganjil, sebab "" adalah kutip yang di-escape).
     */
    private function stripWrapperQuotes(string $line): string
    {
        if (str_starts_with($line, '"') && ! str_starts_with($line, '""')) {
            $line = substr($line, 1);
        }

        $trailing = strlen($line) - strlen(rtrim($line, '"'));
        if ($trailing % 2 === 1) {
            $line = substr($line, 0, -1);
        }

        return $line;
    }

    /**
     * Kolom snippet bisa saja terpecah oleh koma yang tidak dikutip, jadi
     * local_guide dan images dibaca dari belakang, sisanya adalah teks ulasan.
     *
     * @param  list<string>  $fields
     * @return array{0: string, 1: string, 2: string}
     */
    private function splitTail(array $fields): array
    {
        $last = count($fields) - 1;
        $localGuide = $fields[$last];

        $imagesStart = null;
        for ($i = $last - 1; $i >= 7; $i--) {
            if (str_starts_with(ltrim($fields[$i]), '[')) {
                $imagesStart = $i;
                break;
            }
        }
        $imagesStart ??= $last - 1;

        $text = trim(implode(',', array_slice($fields, 6, $imagesStart - 6)));
        $images = implode(',', array_slice($fields, $imagesStart, $last - $imagesStart));

        // Kutip penutup tanpa pasangan adalah sisa format scraper, bukan isi ulasan.
        if (str_ends_with($text, '"') && substr_count($text, '"') % 2 === 1) {
            $text = rtrim(substr($text, 0, -1));
        }

        return [$text, $images, $localGuide];
    }
}
