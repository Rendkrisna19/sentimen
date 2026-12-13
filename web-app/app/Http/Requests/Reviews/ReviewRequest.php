<?php

namespace App\Http\Requests\Reviews;

use App\Models\Review;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class ReviewRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'reviewer_name' => ['required', 'string', 'max:255'],
            'rating' => ['required', 'integer', 'between:1,5'],
            'review_text' => ['required', 'string', 'min:3', 'max:5000'],
            'review_date' => ['nullable', 'date', 'before_or_equal:today'],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator) {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                $hash = Review::hashFor($this->input('reviewer_name'), $this->input('review_text'));
                $duplicate = Review::where('content_hash', $hash)
                    ->when($this->route('review'), fn ($q, Review $review) => $q->whereKeyNot($review->id))
                    ->exists();

                if ($duplicate) {
                    $validator->errors()->add('review_text', 'Ulasan yang sama dari pengulas ini sudah ada (data duplikat).');
                }
            },
        ];
    }

    public function attributes(): array
    {
        return [
            'reviewer_name' => 'nama pengulas',
            'rating' => 'rating',
            'review_text' => 'teks ulasan',
            'review_date' => 'tanggal ulasan',
        ];
    }

    public function messages(): array
    {
        return [
            'required' => ':Attribute wajib diisi.',
            'max' => ':Attribute maksimal :max karakter.',
            'min' => ':Attribute minimal :min karakter.',
            'between' => ':Attribute harus antara :min sampai :max.',
            'integer' => ':Attribute harus berupa angka.',
            'date' => ':Attribute bukan tanggal yang valid.',
            'before_or_equal' => ':Attribute tidak boleh melebihi hari ini.',
        ];
    }
}
