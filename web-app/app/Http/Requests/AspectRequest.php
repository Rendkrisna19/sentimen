<?php

namespace App\Http\Requests;

use App\Services\Aspect\AspectMatcher;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AspectRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100', Rule::unique('aspects', 'name')->ignore($this->route('aspect'))],
            'keywords' => ['required', 'string', 'max:3000', function ($attribute, $value, $fail) {
                if (! AspectMatcher::parseKeywords($value)) {
                    $fail('Isi minimal satu kata kunci (minimal 2 huruf).');
                }
            }],
            'threshold' => ['required', 'integer', 'between:1,100'],
            'recommendation' => ['nullable', 'string', 'max:1000'],
            'is_active' => ['nullable', 'boolean'],
        ];
    }

    /** @return array{name: string, keywords: list<string>, threshold: int, recommendation: ?string, is_active: bool} */
    public function aspectData(): array
    {
        $data = $this->validated();

        return [
            'name' => $data['name'],
            'keywords' => AspectMatcher::parseKeywords($data['keywords']),
            'threshold' => (int) $data['threshold'],
            'recommendation' => $data['recommendation'] ?? null,
            'is_active' => (bool) ($data['is_active'] ?? false),
        ];
    }

    public function attributes(): array
    {
        return ['name' => 'nama aspek', 'keywords' => 'kata kunci', 'threshold' => 'batas persentase', 'recommendation' => 'saran perbaikan'];
    }

    public function messages(): array
    {
        return [
            'required' => ':Attribute wajib diisi.',
            'max' => ':Attribute terlalu panjang (maksimal :max karakter).',
            'unique' => 'Sudah ada aspek dengan nama tersebut.',
            'between' => ':Attribute harus antara :min sampai :max.',
            'integer' => ':Attribute harus berupa angka.',
        ];
    }
}
