<?php

namespace App\Services\Transactions;

final class TransactionExtractionSchema
{
    /**
     * @return array<string, mixed>
     */
    public static function jsonSchema(): array
    {
        return [
            'type' => 'object',
            'additionalProperties' => false,
            'properties' => [
                'tanggal' => ['type' => ['string', 'null'], 'format' => 'date'],
                'item' => ['type' => ['string', 'null']],
                'jumlah' => ['type' => ['number', 'null'], 'exclusiveMinimum' => 0],
                'satuan' => ['type' => ['string', 'null']],
                'harga_total' => [
                    'type' => ['integer', 'null'],
                    'minimum' => 0,
                    'maximum' => 9223372036854775807,
                ],
                'jenis' => ['type' => ['string', 'null'], 'enum' => ['pemasukan', 'pengeluaran', null]],
                'klasifikasi' => ['type' => ['string', 'null'], 'enum' => ['usaha', 'pribadi', null]],
                'field_kosong' => [
                    'type' => 'array',
                    'items' => [
                        'type' => 'string',
                        'enum' => ['tanggal', 'item', 'jumlah', 'satuan', 'harga_total', 'jenis', 'klasifikasi'],
                    ],
                ],
                'field_ragu' => [
                    'type' => 'array',
                    'items' => [
                        'type' => 'string',
                        'enum' => ['tanggal', 'item', 'jumlah', 'satuan', 'harga_total', 'jenis', 'klasifikasi'],
                    ],
                ],
            ],
            'required' => [
                'tanggal',
                'item',
                'jumlah',
                'satuan',
                'harga_total',
                'jenis',
                'klasifikasi',
                'field_kosong',
                'field_ragu',
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function emptyDraft(): array
    {
        return [
            'tanggal' => null,
            'item' => null,
            'jumlah' => null,
            'satuan' => null,
            'harga_total' => null,
            'jenis' => null,
            'klasifikasi' => null,
            'field_kosong' => [
                'tanggal',
                'item',
                'jumlah',
                'satuan',
                'harga_total',
                'jenis',
                'klasifikasi',
            ],
            'field_ragu' => [],
        ];
    }

    /**
     * @param  array<string, mixed>  $values
     * @param  list<string>  $uncertainFields
     * @return array<string, mixed>
     */
    public static function draftFromValues(array $values, array $uncertainFields = []): array
    {
        $draft = self::emptyDraft();
        $fields = ['tanggal', 'item', 'jumlah', 'satuan', 'harga_total', 'jenis', 'klasifikasi'];

        foreach ($fields as $field) {
            $draft[$field] = $values[$field] ?? null;
        }

        $draft['field_kosong'] = array_values(array_filter(
            $fields,
            static fn (string $field): bool => $draft[$field] === null || $draft[$field] === '',
        ));
        $draft['field_ragu'] = array_values(array_intersect($fields, $uncertainFields));

        return $draft;
    }
}
