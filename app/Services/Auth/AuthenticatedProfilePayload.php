<?php

namespace App\Services\Auth;

use App\Models\Pengguna;
use LogicException;

class AuthenticatedProfilePayload
{
    /**
     * @return array{
     *     pengguna: array{id_pengguna: int, nama: string, peran: string},
     *     profil: array{id_usaha: int, nama_usaha: string, jenis_usaha: string}
     * }
     */
    public function toArray(Pengguna $pengguna): array
    {
        $usaha = $pengguna->usaha;

        if ($usaha === null) {
            throw new LogicException('Profil usaha untuk pengguna aktif tidak ditemukan.');
        }

        return [
            'pengguna' => [
                'id_pengguna' => (int) $pengguna->id_pengguna,
                'nama' => $pengguna->nama,
                'peran' => $pengguna->peran,
            ],
            'profil' => [
                'id_usaha' => (int) $usaha->id_usaha,
                'nama_usaha' => $usaha->nama_usaha,
                'jenis_usaha' => $usaha->jenis_usaha,
            ],
        ];
    }
}
