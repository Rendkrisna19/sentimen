<?php

namespace App\Exports\Support;

use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Conditional;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\PageSetup;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

/** Palet dan helper gaya untuk laporan Excel, agar semua sheet tampil seragam dan siap cetak. */
final class Xl
{
    public const BRAND = '1F4FD8';

    public const BRAND_DARK = '1A378C';

    public const NAVY = '162034';

    public const MUTED = '6B748A';

    public const LINE = 'E4E8F1';

    public const SOFT = 'F4F6FB';

    public const ZEBRA = 'F8FAFD';

    public const HIGHLIGHT = 'EEF3FF';

    public const POSITIVE = '22B07D';

    public const NEUTRAL = 'F4B740';

    public const NEGATIVE = 'F0592A';

    /** Pasangan [latar lembut, huruf tegas] untuk status/sentimen. */
    public const TONES = [
        'positive' => ['E3F6EE', '17895F'],
        'neutral' => ['FDF4E1', 'B9831A'],
        'negative' => ['FDEAE3', 'C9431A'],
        'muted' => ['EEF0F5', '6B748A'],
    ];

    public static function col(int $index): string
    {
        return Coordinate::stringFromColumnIndex($index);
    }

    public static function fill(string $rgb): array
    {
        return ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => $rgb]];
    }

    public static function border(string $rgb = self::LINE, string $style = Border::BORDER_THIN): array
    {
        return ['borderStyle' => $style, 'color' => ['rgb' => $rgb]];
    }

    public static function style(Worksheet $ws, string $range, array $style): void
    {
        $ws->getStyle($range)->applyFromArray($style);
    }

    /** Baris spanduk berwarna yang menyatu pada $from:$to. */
    public static function banner(Worksheet $ws, int $row, string $from, string $to, string $fill, string $fontColor, int $size, bool $bold, int $height): void
    {
        $ws->mergeCells("{$from}{$row}:{$to}{$row}");
        self::style($ws, "{$from}{$row}:{$to}{$row}", [
            'fill' => self::fill($fill),
            'font' => ['name' => 'Calibri', 'size' => $size, 'bold' => $bold, 'color' => ['rgb' => $fontColor]],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_LEFT, 'vertical' => Alignment::VERTICAL_CENTER, 'indent' => 1],
        ]);
        $ws->getRowDimension($row)->setRowHeight($height);
    }

    /** Judul kolom tabel. */
    public static function tableHeader(Worksheet $ws, string $range, int $height = 24): void
    {
        self::style($ws, $range, [
            'fill' => self::fill(self::BRAND_DARK),
            'font' => ['name' => 'Calibri', 'size' => 10, 'bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_LEFT, 'vertical' => Alignment::VERTICAL_CENTER, 'wrapText' => true, 'indent' => 1],
        ]);
        $ws->getRowDimension((int) preg_replace('/\D/', '', explode(':', $range)[0]))->setRowHeight($height);
    }

    /** Isi tabel: huruf, garis tipis antarbaris, dan baris belang. */
    public static function tableBody(Worksheet $ws, string $colFrom, string $colTo, int $firstRow, int $lastRow, bool $zebra = true): void
    {
        if ($lastRow < $firstRow) {
            return;
        }

        self::style($ws, "{$colFrom}{$firstRow}:{$colTo}{$lastRow}", [
            'font' => ['name' => 'Calibri', 'size' => 10, 'color' => ['rgb' => self::NAVY]],
            'alignment' => ['vertical' => Alignment::VERTICAL_TOP, 'indent' => 1],
            'borders' => ['bottom' => self::border(), 'left' => self::border(), 'right' => self::border()],
        ]);

        if (! $zebra) {
            return;
        }

        if ($lastRow - $firstRow > 60) {
            self::zebraRule($ws, "{$colFrom}{$firstRow}:{$colTo}{$lastRow}", $firstRow);

            return;
        }

        for ($row = $firstRow + 1; $row <= $lastRow; $row += 2) {
            self::style($ws, "{$colFrom}{$row}:{$colTo}{$row}", ['fill' => self::fill(self::ZEBRA)]);
        }
    }

    /**
     * Baris belang lewat satu aturan format bersyarat (cepat untuk ribuan baris dan tetap benar saat data difilter).
     * Jangan tumpang tindih dengan rentang lain yang memakai format bersyarat pada properti yang sama.
     */
    public static function zebraRule(Worksheet $ws, string $range, int $firstRow): void
    {
        $rule = new Conditional;
        $rule->setConditionType(Conditional::CONDITION_EXPRESSION)->addCondition('MOD(ROW()-'.$firstRow.',2)=1');
        $rule->getStyle()->getFill()->setFillType(Fill::FILL_SOLID)->getEndColor()->setRGB(self::ZEBRA);
        $ws->getStyle($range)->setConditionalStyles([$rule]);
    }

    /** Pengaturan cetak: A4, lebar muat satu halaman, judul kolom berulang, header dan footer bernomor halaman. */
    public static function print(Worksheet $ws, bool $landscape, ?int $repeatRow, string $label, bool $gridlines = false): void
    {
        $setup = $ws->getPageSetup();
        $setup->setOrientation($landscape ? PageSetup::ORIENTATION_LANDSCAPE : PageSetup::ORIENTATION_PORTRAIT)
            ->setPaperSize(PageSetup::PAPERSIZE_A4)
            ->setFitToWidth(1)->setFitToHeight(0)
            ->setFitToPage(true)
            ->setHorizontalCentered(true);

        $ws->getPageMargins()->setTop(0.75)->setBottom(0.75)->setLeft(0.45)->setRight(0.45)->setHeader(0.3)->setFooter(0.3);

        if ($repeatRow) {
            $setup->setRowsToRepeatAtTopByStartAndEnd($repeatRow, $repeatRow);
        }

        $label = str_replace('&', '&&', $label);
        $ws->getHeaderFooter()
            ->setOddHeader('&L&"Calibri,Bold"&10RSUD dr. Loekmono Hadi Kudus&R&"Calibri,Regular"&9'.$label)
            ->setOddFooter('&L&"Calibri,Regular"&8Dibuat oleh sistem SentiCare&R&"Calibri,Regular"&8Halaman &P dari &N');

        $ws->setShowGridlines($gridlines);
    }

    /** Taksir tinggi baris (poin) untuk teks yang dibungkus pada lebar $chars karakter. */
    public static function wrappedHeight(string $text, int $chars, float $line = 15.0, float $padding = 6.0): float
    {
        $lines = 0;
        foreach (explode("\n", $text) as $part) {
            $lines += max(1, (int) ceil(mb_strlen($part) / max(1, $chars)));
        }

        return $lines * $line + $padding;
    }
}
