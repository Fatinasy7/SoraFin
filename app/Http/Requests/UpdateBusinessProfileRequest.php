<?php

namespace App\Http\Requests;

use App\Models\Pengguna;
use Illuminate\Foundation\Http\FormRequest;

class UpdateBusinessProfileRequest extends FormRequest
{
    public function authorize(): bool
    {
        $pengguna = $this->user();

        return $pengguna instanceof Pengguna && $pengguna->status_aktif;
    }

    protected function prepareForValidation(): void
    {
        $normalized = [];

        foreach (['nama_usaha', 'jenis_usaha'] as $field) {
            $value = $this->input($field);

            if (\is_string($value)) {
                $normalized[$field] = trim($value);
            }
        }

        $this->merge($normalized);
    }

    public function rules(): array
    {
        return [
            'nama_usaha' => ['required', 'string', 'max:255'],
            'jenis_usaha' => ['required', 'string', 'max:255'],
            'id_usaha' => ['prohibited'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'nama_usaha.required' => 'Nama usaha wajib diisi.',
            'nama_usaha.string' => 'Nama usaha harus berupa teks.',
            'nama_usaha.max' => 'Nama usaha maksimal :max karakter.',
            'jenis_usaha.required' => 'Jenis usaha wajib diisi.',
            'jenis_usaha.string' => 'Jenis usaha harus berupa teks.',
            'jenis_usaha.max' => 'Jenis usaha maksimal :max karakter.',
            'id_usaha.prohibited' => 'ID usaha ditentukan dari sesi pengguna.',
        ];
    }
}
