<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Sesi extends Model
{
    protected $table = 'sesi';

    protected $primaryKey = 'id_sesi';

    protected $fillable = [
        'id_pengguna',
        'token_hash',
        'dibuat_pada',
        'kedaluwarsa_pada',
        'perangkat',
        'dicabut_pada',
    ];

    protected $hidden = [
        'token_hash',
    ];

    protected function casts(): array
    {
        return [
            'dibuat_pada' => 'datetime',
            'kedaluwarsa_pada' => 'datetime',
            'dicabut_pada' => 'datetime',
        ];
    }

    public function pengguna(): BelongsTo
    {
        return $this->belongsTo(Pengguna::class, 'id_pengguna', 'id_pengguna');
    }
}
