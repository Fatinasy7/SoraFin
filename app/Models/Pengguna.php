<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id_pengguna
 * @property int $id_usaha
 * @property bool $status_aktif
 */
class Pengguna extends Model
{
    protected $table = 'pengguna';

    protected $primaryKey = 'id_pengguna';

    protected $fillable = [
        'id_usaha',
        'email_terenkripsi',
        'email_hash',
        'google_id',
        'nama',
        'peran',
        'status_aktif',
    ];

    protected $hidden = [
        'email_terenkripsi',
        'email_hash',
        'google_id',
    ];

    protected function casts(): array
    {
        return [
            'email_terenkripsi' => 'encrypted',
            'status_aktif' => 'boolean',
        ];
    }

    public function usaha(): BelongsTo
    {
        return $this->belongsTo(Usaha::class, 'id_usaha', 'id_usaha');
    }

    public function persetujuan(): HasMany
    {
        return $this->hasMany(Persetujuan::class, 'id_pengguna', 'id_pengguna');
    }

    public function sesi(): HasMany
    {
        return $this->hasMany(Sesi::class, 'id_pengguna', 'id_pengguna');
    }

    public function pesan(): HasMany
    {
        return $this->hasMany(Pesan::class, 'id_pengguna', 'id_pengguna');
    }

    public function transaksiDicatat(): HasMany
    {
        return $this->hasMany(Transaksi::class, 'id_pencatat', 'id_pengguna');
    }
}
