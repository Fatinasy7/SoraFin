<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id_usaha
 * @property string $kata_kunci_item
 * @property string $klasifikasi
 * @property int $jumlah_koreksi
 */
class PreferensiKlasifikasi extends Model
{
    protected $table = 'preferensi_klasifikasi';

    protected $primaryKey = 'id_preferensi';

    protected $fillable = [
        'id_usaha',
        'kata_kunci_item',
        'klasifikasi',
        'jumlah_koreksi',
    ];

    protected function casts(): array
    {
        return [
            'jumlah_koreksi' => 'integer',
        ];
    }

    public function usaha(): BelongsTo
    {
        return $this->belongsTo(Usaha::class, 'id_usaha', 'id_usaha');
    }
}
