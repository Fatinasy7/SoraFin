<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Laporan;
use App\Models\Pengguna;
use App\Models\Persetujuan;
use App\Models\Pesan;
use App\Models\PreferensiKlasifikasi;
use App\Models\Sesi;
use App\Models\Transaksi;
use App\Models\Usaha;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AccountDeletionTest extends TestCase
{
    use RefreshDatabase;

    public function test_account_deletion_removes_related_records_in_restrict_safe_order(): void
    {
        $usaha = Usaha::query()->create([
            'nama_usaha' => 'Warung Hapus',
            'jenis_usaha' => 'Kuliner',
        ]);
        [$pemilik, $token] = $this->createPengguna($usaha, 'owner@example.test');
        [$anggota] = $this->createPengguna($usaha, 'member@example.test');

        $otherUsaha = Usaha::query()->create([
            'nama_usaha' => 'Warung Tetap',
            'jenis_usaha' => 'Ritel',
        ]);
        [$otherPengguna] = $this->createPengguna($otherUsaha, 'other@example.test');

        $pesan = $this->createPesan($pemilik, 'owner-client-1');
        $transaksi = $this->createTransaksi($usaha, $pemilik, $pesan);
        $auditLog = AuditLog::query()->create([
            'id_transaksi' => $transaksi->id_transaksi,
            'id_pengubah' => $anggota->id_pengguna,
            'nilai_lama' => null,
            'nilai_baru' => ['status' => 'Tersimpan'],
            'waktu' => now(),
        ]);
        $anggotaPesan = $this->createPesan($anggota, 'member-client-1');
        $this->createDependentRows($usaha);

        $this->withToken($token)->deleteJson('/api/v1/akun')->assertNoContent();

        $this->assertDatabaseMissing('audit_log', ['id_audit' => $auditLog->id_audit]);
        $this->assertDatabaseMissing('transaksi', ['id_transaksi' => $transaksi->id_transaksi]);
        $this->assertDatabaseMissing('pesan', ['id_pesan' => $pesan->id_pesan]);
        $this->assertDatabaseMissing('pesan', ['id_pesan' => $anggotaPesan->id_pesan]);
        $this->assertDatabaseMissing('persetujuan', ['id_pengguna' => $pemilik->id_pengguna]);
        $this->assertDatabaseMissing('persetujuan', ['id_pengguna' => $anggota->id_pengguna]);
        $this->assertDatabaseMissing('sesi', ['id_pengguna' => $pemilik->id_pengguna]);
        $this->assertDatabaseMissing('sesi', ['id_pengguna' => $anggota->id_pengguna]);
        $this->assertDatabaseMissing('preferensi_klasifikasi', ['id_usaha' => $usaha->id_usaha]);
        $this->assertDatabaseMissing('laporan', ['id_usaha' => $usaha->id_usaha]);
        $this->assertDatabaseMissing('pengguna', ['id_pengguna' => $pemilik->id_pengguna]);
        $this->assertDatabaseMissing('pengguna', ['id_pengguna' => $anggota->id_pengguna]);
        $this->assertDatabaseMissing('usaha', ['id_usaha' => $usaha->id_usaha]);
        $this->assertDatabaseHas('pengguna', ['id_pengguna' => $otherPengguna->id_pengguna]);
        $this->assertDatabaseHas('usaha', ['id_usaha' => $otherUsaha->id_usaha]);

        $this->withToken($token)->getJson('/api/v1/me')->assertUnauthorized();
    }

    public function test_account_deletion_returns_401_without_an_authenticated_session(): void
    {
        $this->deleteJson('/api/v1/akun')->assertUnauthorized();
    }

    /**
     * @return array{Pengguna, string}
     */
    private function createPengguna(Usaha $usaha, string $email): array
    {
        $pengguna = Pengguna::query()->create([
            'id_usaha' => $usaha->id_usaha,
            'email_terenkripsi' => $email,
            'email_hash' => hash('sha256', $email),
            'nama' => 'Pemilik Uji',
        ]);
        $token = bin2hex(random_bytes(32));

        Sesi::query()->create([
            'id_pengguna' => $pengguna->id_pengguna,
            'token_hash' => hash('sha256', $token),
            'dibuat_pada' => now()->subMinute(),
            'kedaluwarsa_pada' => now()->addDays(30),
        ]);
        Persetujuan::query()->create([
            'id_pengguna' => $pengguna->id_pengguna,
            'versi_pemberitahuan' => 'mvp-v1.0',
            'waktu_persetujuan' => now(),
            'status' => 'setuju',
        ]);

        return [$pengguna, $token];
    }

    private function createPesan(Pengguna $pengguna, string $clientId): Pesan
    {
        return Pesan::query()->create([
            'id_pengguna' => $pengguna->id_pengguna,
            'id_klien' => $clientId,
            'sumber' => 'web_teks',
            'tipe' => 'teks',
            'isi_teks_transkrip' => 'Catatan sintetis',
            'waktu' => now(),
        ]);
    }

    private function createTransaksi(Usaha $usaha, Pengguna $pengguna, Pesan $pesan): Transaksi
    {
        return Transaksi::query()->create([
            'id_usaha' => $usaha->id_usaha,
            'id_pesan' => $pesan->id_pesan,
            'id_pencatat' => $pengguna->id_pengguna,
            'tanggal' => '2027-01-02',
            'item' => 'Kopi',
            'jumlah' => 1,
            'satuan' => 'gelas',
            'harga_total' => 5000,
            'jenis' => 'pemasukan',
            'klasifikasi' => 'usaha',
            'status' => 'Tersimpan',
            'versi' => 1,
        ]);
    }

    private function createDependentRows(Usaha $usaha): void
    {
        PreferensiKlasifikasi::query()->create([
            'id_usaha' => $usaha->id_usaha,
            'kata_kunci_item' => 'kopi',
            'klasifikasi' => 'usaha',
            'jumlah_koreksi' => 1,
        ]);
        Laporan::query()->create([
            'id_usaha' => $usaha->id_usaha,
            'jenis' => 'laba-rugi',
            'periode' => '2027-01',
            'berkas' => 'synthetic-report.pdf',
            'waktu_dibuat' => now(),
        ]);
    }
}
