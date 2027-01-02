<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id_pesan
 * @property int $id_pengguna
 * @property string $id_klien
 * @property string|null $isi_teks_transkrip
 * @property string $tipe
 */
class Pesan extends Model
{
    protected $table = 'pesan';

    protected $primaryKey = 'id_pesan';

    protected $fillable = [
        'id_pengguna',
        'id_klien',
        'sumber',
        'tipe',
        'isi_teks_transkrip',
        'request_hash',
        'waktu',
    ];

    protected $hidden = [
        'request_hash',
    ];

    protected function casts(): array
    {
        return [
            'waktu' => 'datetime',
        ];
    }

    public function pengguna(): BelongsTo
    {
        return $this->belongsTo(Pengguna::class, 'id_pengguna', 'id_pengguna');
    }

    public function transaksi(): HasMany
    {
        return $this->hasMany(Transaksi::class, 'id_pesan', 'id_pesan');
    }
}
