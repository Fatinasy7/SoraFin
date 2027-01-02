<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Usaha extends Model
{
    protected $table = 'usaha';

    protected $primaryKey = 'id_usaha';

    protected $fillable = [
        'nama_usaha',
        'jenis_usaha',
        'zona_waktu',
    ];

    public function pengguna(): HasMany
    {
        return $this->hasMany(Pengguna::class, 'id_usaha', 'id_usaha');
    }

    public function transaksi(): HasMany
    {
        return $this->hasMany(Transaksi::class, 'id_usaha', 'id_usaha');
    }

    public function preferensiKlasifikasi(): HasMany
    {
        return $this->hasMany(PreferensiKlasifikasi::class, 'id_usaha', 'id_usaha');
    }

    public function laporan(): HasMany
    {
        return $this->hasMany(Laporan::class, 'id_usaha', 'id_usaha');
    }
}
