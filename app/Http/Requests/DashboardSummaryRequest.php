<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class DashboardSummaryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'dari' => ['required', 'date_format:Y-m-d'],
            'sampai' => ['required', 'date_format:Y-m-d'],
            'jenis' => ['prohibited'],
            'klasifikasi' => ['prohibited'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            if ($validator->errors()->hasAny(['dari', 'sampai'])) {
                return;
            }

            $dari = $this->query('dari');
            $sampai = $this->query('sampai');

            if (is_string($dari) && is_string($sampai) && $dari > $sampai) {
                $validator->errors()->add('sampai', 'Tanggal sampai harus sama atau sesudah tanggal dari.');
            }
        });
    }
}
