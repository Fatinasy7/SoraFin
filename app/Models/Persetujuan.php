<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Persetujuan extends Model
{
    protected $table = 'persetujuan';

    protected $primaryKey = 'id_persetujuan';

    protected $fillable = [
        'id_pengguna',
        'versi_pemberitahuan',
        'waktu_persetujuan',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'waktu_persetujuan' => 'datetime',
        ];
    }

    public function pengguna(): BelongsTo
    {
        return $this->belongsTo(Pengguna::class, 'id_pengguna', 'id_pengguna');
    }
}
