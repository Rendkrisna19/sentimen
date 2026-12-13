<?php

namespace App\Http\Requests\Reviews;

use Illuminate\Foundation\Http\FormRequest;

class ImportReviewsRequest extends FormRequest
{
    /** Error ditampung terpisah supaya modal import bisa terbuka lagi saat validasi gagal. */
    protected $errorBag = 'import';

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'file' => ['required', 'file', 'extensions:csv,txt,xlsx,xls', 'max:20480'],
            'collected_at' => ['required', 'date', 'before_or_equal:today'],
        ];
    }

    public function messages(): array
    {
        return [
            'file.required' => 'Pilih file yang akan diimpor.',
            'file.extensions' => 'Format file harus CSV atau Excel (.csv, .xlsx, .xls).',
            'file.max' => 'Ukuran file maksimal 20 MB.',
            'collected_at.required' => 'Tanggal pengambilan data wajib diisi.',
            'collected_at.before_or_equal' => 'Tanggal pengambilan data tidak boleh melebihi hari ini.',
        ];
    }
}
