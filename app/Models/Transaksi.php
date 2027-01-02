<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id_transaksi
 * @property int $id_usaha
 * @property int $id_pesan
 * @property int $id_pencatat
 * @property Carbon|null $tanggal
 * @property string|null $item
 * @property string|null $jumlah
 * @property string|null $satuan
 * @property int|null $harga_total
 * @property string|null $jenis
 * @property string|null $klasifikasi
 * @property string $status
 * @property int $versi
 * @property array<int, string>|null $field_ragu
 * @property Carbon|null $kedaluwarsa_pada
 */
class Transaksi extends Model
{
    protected $table = 'transaksi';

    protected $primaryKey = 'id_transaksi';

    protected $fillable = [
        'id_usaha',
        'id_pesan',
        'id_pencatat',
        'tanggal',
        'item',
        'jumlah',
        'satuan',
        'harga_total',
        'jenis',
        'klasifikasi',
        'status',
        'versi',
        'field_ragu',
        'kedaluwarsa_pada',
    ];

    protected function casts(): array
    {
        return [
            'tanggal' => 'date',
            'jumlah' => 'decimal:3',
            'harga_total' => 'integer',
            'versi' => 'integer',
            'field_ragu' => 'array',
            'kedaluwarsa_pada' => 'datetime',
        ];
    }

    public function usaha(): BelongsTo
    {
        return $this->belongsTo(Usaha::class, 'id_usaha', 'id_usaha');
    }

    public function pesan(): BelongsTo
    {
        return $this->belongsTo(Pesan::class, 'id_pesan', 'id_pesan');
    }

    public function pencatat(): BelongsTo
    {
        return $this->belongsTo(Pengguna::class, 'id_pencatat', 'id_pengguna');
    }

    public function auditLog(): HasMany
    {
        return $this->hasMany(AuditLog::class, 'id_transaksi', 'id_transaksi');
    }
}
