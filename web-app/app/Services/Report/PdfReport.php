<?php

namespace App\Services\Report;

use Barryvdh\DomPDF\Facade\Pdf;
use Barryvdh\DomPDF\PDF as DomPdf;

/**
 * Membuat PDF laporan. dompdf tidak bisa menampilkan jumlah halaman total di footer
 * (counter(pages) bernilai 0), jadi dokumen dirender dua kali: pertama untuk menghitung
 * halaman, kedua dengan jumlah itu dimasukkan ke templat. Footer berukuran tetap sehingga
 * tata letak tidak berubah di antara dua render.
 */
class PdfReport
{
    /** @param  array<string, mixed>  $data  variabel untuk view reports.pdf */
    public function make(array $data): DomPdf
    {
        $first = Pdf::loadView('reports.pdf', $data + ['totalPages' => null])->setPaper('a4', 'portrait');
        $first->output();
        $total = $first->getDomPDF()->getCanvas()->get_page_count();

        return Pdf::loadView('reports.pdf', $data + ['totalPages' => $total])->setPaper('a4', 'portrait');
    }
}
