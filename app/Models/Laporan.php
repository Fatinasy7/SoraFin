<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Laporan extends Model
{
    protected $table = 'laporan';

    protected $primaryKey = 'id_laporan';

    protected $fillable = [
        'id_usaha',
        'jenis',
        'periode',
        'berkas',
        'waktu_dibuat',
    ];

    protected function casts(): array
    {
        return [
            'waktu_dibuat' => 'datetime',
        ];
    }

    public function usaha(): BelongsTo
    {
        return $this->belongsTo(Usaha::class, 'id_usaha', 'id_usaha');
    }
}
