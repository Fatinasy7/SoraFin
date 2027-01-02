<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\Laporan;
use App\Models\Pengguna;
use App\Models\Persetujuan;
use App\Models\Pesan;
use App\Models\PreferensiKlasifikasi;
use App\Models\Sesi;
use App\Models\Transaksi;
use App\Models\Usaha;
use Illuminate\Support\Facades\DB;

class AccountDeletionService
{
    public function delete(Pengguna $pengguna): void
    {
        $businessId = (int) $pengguna->id_usaha;

        DB::transaction(function () use ($businessId, $pengguna): void {
            Usaha::query()
                ->whereKey($businessId)
                ->lockForUpdate()
                ->firstOrFail();

            $userIds = Pengguna::query()
                ->where('id_usaha', $businessId)
                ->orderBy('id_pengguna')
                ->lockForUpdate()
                ->pluck('id_pengguna');

            abort_unless($userIds->contains($pengguna->id_pengguna), 404);

            $messageIds = Pesan::query()
                ->whereIn('id_pengguna', $userIds)
                ->orderBy('id_pesan')
                ->lockForUpdate()
                ->pluck('id_pesan');

            $transactionIds = Transaksi::query()
                ->where('id_usaha', $businessId)
                ->orWhereIn('id_pencatat', $userIds)
                ->orWhereIn('id_pesan', $messageIds)
                ->orderBy('id_transaksi')
                ->lockForUpdate()
                ->pluck('id_transaksi');

            AuditLog::query()
                ->whereIn('id_transaksi', $transactionIds)
                ->orWhereIn('id_pengubah', $userIds)
                ->delete();

            Transaksi::query()->whereIn('id_transaksi', $transactionIds)->delete();
            Pesan::query()->whereIn('id_pesan', $messageIds)->delete();
            Persetujuan::query()->whereIn('id_pengguna', $userIds)->delete();
            Sesi::query()->whereIn('id_pengguna', $userIds)->delete();
            PreferensiKlasifikasi::query()->where('id_usaha', $businessId)->delete();
            Laporan::query()->where('id_usaha', $businessId)->delete();
            Pengguna::query()->whereIn('id_pengguna', $userIds)->delete();
            Usaha::query()->whereKey($businessId)->delete();
        }, attempts: 3);
    }
}
