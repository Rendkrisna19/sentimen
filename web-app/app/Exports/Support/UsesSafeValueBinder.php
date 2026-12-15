<?php

namespace App\Exports\Support;

use PhpOffice\PhpSpreadsheet\Cell\Cell;

/** Dipakai kelas sheet yang mengimplementasikan WithCustomValueBinder. */
trait UsesSafeValueBinder
{
    public function bindValue(Cell $cell, mixed $value): bool
    {
        return (new SafeValueBinder)->bindValue($cell, $value);
    }
}
