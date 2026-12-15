<?php

namespace App\Exports\Support;

use PhpOffice\PhpSpreadsheet\Cell\Cell;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Cell\DefaultValueBinder;
use PhpOffice\PhpSpreadsheet\Cell\IValueBinder;

/**
 * Pengikat nilai sel yang aman: teks yang diawali "=" disimpan sebagai teks, bukan rumus.
 * Bawaan PhpSpreadsheet menganggapnya rumus, sehingga teks ulasan seperti =HYPERLINK(...) akan
 * dijalankan Excel saat laporan dibuka (injeksi formula). Angka dan tanggal tetap diproses normal.
 */
class SafeValueBinder extends DefaultValueBinder implements IValueBinder
{
    public function bindValue(Cell $cell, mixed $value): bool
    {
        if (is_string($value) && $value !== '' && $value[0] === '=') {
            $cell->setValueExplicit($value, DataType::TYPE_STRING);

            return true;
        }

        return parent::bindValue($cell, $value);
    }
}
