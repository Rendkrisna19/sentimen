<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class BulkPredictionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return ['file' => ['required', 'file', 'extensions:csv,txt,xlsx,xls', 'max:5120']];
    }

    public function messages(): array
    {
        return [
            'file.required' => 'Pilih file yang akan diprediksi.',
            'file.extensions' => 'Format file harus CSV atau Excel (.csv, .xlsx, .xls).',
            'file.max' => 'Ukuran file maksimal 5 MB.',
        ];
    }
}
