<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class UpdateTransactionRequest extends FormRequest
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
            'tanggal' => ['sometimes', 'nullable', 'date'],
            'item' => ['sometimes', 'nullable', 'string', 'max:255'],
            'jumlah' => ['sometimes', 'nullable', 'numeric', 'gt:0'],
            'satuan' => ['sometimes', 'nullable', 'string', 'max:50'],
            'harga_total' => ['sometimes', 'nullable', 'integer', 'min:0'],
            'jenis' => ['sometimes', 'nullable', 'in:pemasukan,pengeluaran'],
            'klasifikasi' => ['sometimes', 'nullable', 'in:usaha,pribadi'],
            'versi' => ['sometimes', 'required', 'integer', 'min:1'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $editableFields = array_diff(array_keys($this->rules()), ['versi']);

            if (count(array_intersect($editableFields, array_keys($this->all()))) === 0) {
                $validator->errors()->add('transaksi', 'Kirim setidaknya satu field untuk diubah.');
            }
        });
    }
}
