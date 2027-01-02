<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class FilterTransactionLedgerRequest extends FormRequest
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
            'dari' => ['sometimes', 'date_format:Y-m-d'],
            'sampai' => ['sometimes', 'date_format:Y-m-d'],
            'jenis' => ['sometimes', Rule::in(['pemasukan', 'pengeluaran'])],
            'klasifikasi' => ['sometimes', Rule::in(['usaha', 'pribadi'])],
            'page' => ['sometimes', 'integer', 'min:1'],
            'per_page' => ['sometimes', 'integer', 'between:1,100'],
            'sort' => ['sometimes', Rule::in(['terbaru', 'terlama'])],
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
