<?php

namespace App\Services\Auth;

use App\Models\Pengguna;
use App\Models\Persetujuan;

final class ConsentManager
{
    public function current(Pengguna $pengguna): ?Persetujuan
    {
        return Persetujuan::query()
            ->where('id_pengguna', $pengguna->id_pengguna)
            ->where('versi_pemberitahuan', $this->version())
            ->orderByDesc('waktu_persetujuan')
            ->orderByDesc('id_persetujuan')
            ->first();
    }

    public function hasActiveConsent(Pengguna $pengguna): bool
    {
        return $this->current($pengguna)?->status === 'setuju';
    }

    public function accept(Pengguna $pengguna): Persetujuan
    {
        $current = $this->current($pengguna);

        if ($current?->status === 'setuju') {
            return $current;
        }

        return Persetujuan::query()->create([
            'id_pengguna' => $pengguna->id_pengguna,
            'versi_pemberitahuan' => $this->version(),
            'waktu_persetujuan' => now(),
            'status' => 'setuju',
        ]);
    }

    public function withdraw(Pengguna $pengguna): ?Persetujuan
    {
        if (! $this->hasActiveConsent($pengguna)) {
            return $this->current($pengguna);
        }

        return Persetujuan::query()->create([
            'id_pengguna' => $pengguna->id_pengguna,
            'versi_pemberitahuan' => $this->version(),
            'waktu_persetujuan' => now(),
            'status' => 'ditarik',
        ]);
    }

    public function version(): string
    {
        return (string) config('sorafin_auth.consent.version', 'mvp-v1.0');
    }

    public function text(): string
    {
        return (string) config('sorafin_auth.consent.text');
    }
}
