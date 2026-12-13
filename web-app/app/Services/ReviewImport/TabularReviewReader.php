<?php

namespace App\Services\ReviewImport;

use Maatwebsite\Excel\Concerns\ToArray;
use Maatwebsite\Excel\Facades\Excel;

/**
 * Membaca file CSV/Excel biasa (satu baris = satu ulasan) dengan header yang fleksibel.
 */
class TabularReviewReader
{
    /** Nama kolom yang dikenali untuk setiap field. */
    private const ALIASES = [
        'name' => ['name', 'nama', 'reviewer', 'reviewer_name', 'nama_pengulas', 'pengulas', 'user'],
        'url' => ['link', 'url', 'reviewer_url'],
        'avatar' => ['thumbnail', 'avatar', 'avatar_url', 'foto'],
        'rating' => ['rating', 'bintang', 'stars', 'score', 'nilai'],
        'date_text' => ['date', 'tanggal', 'review_date', 'waktu', 'time'],
        'text' => ['snippet', 'text', 'review', 'review_text', 'ulasan', 'teks', 'teks_ulasan', 'komentar', 'content'],
        'images' => ['images', 'gambar', 'foto_ulasan'],
        'local_guide' => ['local_guide', 'localguide', 'local guide'],
    ];

    /**
     * @return \Generator<int, array{name: string, url: ?string, avatar: ?string, rating: ?string, date_text: ?string, text: string, image_count: int, local_guide: bool}>
     */
    public function read(string $path, string $extension): \Generator
    {
        $rows = in_array($extension, ['xlsx', 'xls'], true)
            ? $this->readSpreadsheet($path)
            : $this->readCsv($path);

        $map = null;
        foreach ($rows as $row) {
            if ($map === null) {
                $map = $this->mapHeader($row);
                continue;
            }

            $get = fn (string $field) => isset($map[$field]) ? trim((string) ($row[$map[$field]] ?? '')) : '';

            yield [
                'name' => $get('name'),
                'url' => $get('url') ?: null,
                'avatar' => $get('avatar') ?: null,
                'rating' => $get('rating'),
                'date_text' => $get('date_text') ?: null,
                'text' => $get('text'),
                'image_count' => substr_count($get('images'), 'http'),
                'local_guide' => in_array(strtolower($get('local_guide')), ['true', '1', 'ya', 'yes'], true),
            ];
        }
    }

    /** Baris mentah (termasuk header) dari file CSV/Excel, untuk pemakai yang memetakan kolomnya sendiri. */
    public function rawRows(string $path, string $extension): \Generator
    {
        return in_array($extension, ['xlsx', 'xls'], true) ? $this->readSpreadsheet($path) : $this->readCsv($path);
    }

    /** Indeks kolom teks ulasan pada baris header, atau null bila tidak ada yang dikenali. */
    public function textColumn(array $header): ?int
    {
        $normalized = array_map(fn ($h) => str_replace([' ', '-'], '_', strtolower(trim((string) $h, "\xEF\xBB\xBF \t"))), $header);

        foreach (self::ALIASES['text'] as $alias) {
            $index = array_search(str_replace(' ', '_', $alias), $normalized, true);
            if ($index !== false) {
                return $index;
            }
        }

        return null;
    }

    /**
     * @param  array<int, mixed>  $header
     * @return array<string, int>
     */
    private function mapHeader(array $header): array
    {
        $normalized = array_map(
            fn ($h) => str_replace([' ', '-'], '_', strtolower(trim((string) $h, "\xEF\xBB\xBF \t"))),
            $header,
        );

        $map = [];
        foreach (self::ALIASES as $field => $aliases) {
            foreach ($aliases as $alias) {
                $index = array_search(str_replace(' ', '_', $alias), $normalized, true);
                if ($index !== false) {
                    $map[$field] = $index;
                    break;
                }
            }
        }

        if (! isset($map['text'])) {
            throw new \InvalidArgumentException('Kolom teks ulasan tidak ditemukan. Gunakan header seperti "ulasan", "text", atau "snippet".');
        }

        return $map;
    }

    private function readCsv(string $path): \Generator
    {
        $handle = fopen($path, 'rb');
        $first = fgets($handle);
        rewind($handle);

        // Deteksi pemisah: koma atau titik koma (Excel versi Indonesia menyimpan CSV dengan ";").
        $delimiter = substr_count((string) $first, ';') > substr_count((string) $first, ',') ? ';' : ',';

        while (($row = fgetcsv($handle, null, $delimiter, '"', '')) !== false) {
            if ($row !== [null]) {
                yield $row;
            }
        }

        fclose($handle);
    }

    private function readSpreadsheet(string $path): \Generator
    {
        $import = new class implements ToArray
        {
            public array $rows = [];

            public function array(array $array): void
            {
                $this->rows = $array;
            }
        };

        Excel::import($import, $path);

        yield from $import->rows;
    }
}
