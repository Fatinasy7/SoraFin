<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

final class GoogleLoginRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'credential' => ['required', 'string', 'max:8192'],
            'nama_usaha' => ['nullable', 'string', 'max:255'],
            'jenis_usaha' => ['nullable', 'string', 'max:255'],
            'consent_accepted' => ['sometimes', 'boolean'],
            'consent_version' => ['required_if:consent_accepted,true', 'string', 'max:32'],
        ];
    }
}
