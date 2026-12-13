<?php

namespace App\Http\Requests;

use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class UserRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $creating = $this->route('user') === null;

        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users', 'email')->ignore($this->route('user'))],
            'role' => ['required', Rule::in([RoleSeeder::ADMIN, RoleSeeder::MANAGEMENT])],
            // Saat mengubah akun, password boleh dikosongkan (tidak diganti).
            'password' => [$creating ? 'required' : 'nullable', 'confirmed', Password::min(8)->letters()->numbers()],
        ];
    }

    public function attributes(): array
    {
        return ['name' => 'nama', 'email' => 'email', 'role' => 'role', 'password' => 'password'];
    }

    public function messages(): array
    {
        return [
            'required' => ':Attribute wajib diisi.',
            'email' => 'Format email tidak valid.',
            'unique' => 'Email ini sudah dipakai pengguna lain.',
            'max' => ':Attribute terlalu panjang (maksimal :max karakter).',
            'in' => 'Role tidak valid.',
            'confirmed' => 'Konfirmasi password tidak sama.',
            'password.min' => 'Password minimal :min karakter.',
            'password.letters' => 'Password harus memuat huruf.',
            'password.numbers' => 'Password harus memuat angka.',
        ];
    }
}
