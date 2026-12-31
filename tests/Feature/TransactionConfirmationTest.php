<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Pengguna;
use App\Models\Persetujuan;
use App\Models\Pesan;
use App\Models\Sesi;
use App\Models\Transaksi;
use App\Models\Usaha;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TransactionConfirmationTest extends TestCase
{
    use RefreshDatabase;

    public function test_update_records_audit_and_classification_preference_then_save_confirms_transaction(): void
    {
        [$pengguna, $token] = $this->createAuthenticatedPengguna();
        $transaction = $this->createDraft($pengguna);

        $this->withToken($token)
            ->patchJson('/api/v1/transaksi/'.$transaction->id_transaksi, [
                'tanggal' => '2026-12-15',
                'item' => 'Kopi',
                'jumlah' => 2,
                'satuan' => 'gelas',
                'harga_total' => 30000,
                'jenis' => 'pemasukan',
                'klasifikasi' => 'usaha',
            ])
            ->assertOk()
            ->assertJsonPath('transaksi.klasifikasi', 'usaha');

        $this->assertSame(1, AuditLog::query()->where('id_transaksi', $transaction->id_transaksi)->count());
        $this->assertDatabaseHas('preferensi_klasifikasi', [
            'id_usaha' => $pengguna->id_usaha,
            'kata_kunci_item' => 'kopi',
            'klasifikasi' => 'usaha',
            'jumlah_koreksi' => 1,
        ]);

        $this->withToken($token)
            ->postJson('/api/v1/transaksi/'.$transaction->id_transaksi.'/simpan')
            ->assertOk()
            ->assertJsonPath('transaksi.status', 'Tersimpan');

        $this->assertSame(2, AuditLog::query()->where('id_transaksi', $transaction->id_transaksi)->count());
    }

    public function test_cancelled_transaction_is_never_saved_to_ledger(): void
    {
        [$pengguna, $token] = $this->createAuthenticatedPengguna();
        $transaction = $this->createDraft($pengguna);

        $this->withToken($token)
            ->postJson('/api/v1/transaksi/'.$transaction->id_transaksi.'/batal')
            ->assertOk()
            ->assertJsonPath('transaksi.status', 'Dibatalkan');

        $this->withToken($token)
            ->postJson('/api/v1/transaksi/'.$transaction->id_transaksi.'/simpan')
            ->assertStatus(409);

        $this->assertSame('Dibatalkan', $transaction->fresh()->status);
        $this->assertSame(1, AuditLog::query()->where('id_transaksi', $transaction->id_transaksi)->count());
    }

    public function test_user_cannot_modify_another_users_transaction(): void
    {
        [$owner] = $this->createAuthenticatedPengguna();
        $transaction = $this->createDraft($owner);
        [, $otherToken] = $this->createAuthenticatedPengguna('other@example.test');

        $this->withToken($otherToken)
            ->postJson('/api/v1/transaksi/'.$transaction->id_transaksi.'/batal')
            ->assertNotFound();

        $this->assertSame('Menunggu Konfirmasi', $transaction->fresh()->status);
    }

    public function test_editing_a_flagged_field_clears_its_uncertainty_marker_and_audits_it(): void
    {
        [$pengguna, $token] = $this->createAuthenticatedPengguna();
        $transaction = $this->createDraft($pengguna);
        $transaction->field_ragu = ['harga_total'];
        $transaction->save();

        $this->withToken($token)
            ->patchJson('/api/v1/transaksi/'.$transaction->id_transaksi, [
                'harga_total' => 5000,
            ])
            ->assertOk()
            ->assertJsonPath('transaksi.field_ragu', []);

        $this->assertSame([], $transaction->fresh()->field_ragu);
        $audit = AuditLog::query()->where('id_transaksi', $transaction->id_transaksi)->sole();
        $this->assertSame([
            'harga_total' => null,
            'versi' => 1,
            'field_ragu' => ['harga_total'],
        ], $audit->nilai_lama);
        $this->assertSame([
            'harga_total' => 5000,
            'versi' => 2,
            'field_ragu' => [],
        ], $audit->nilai_baru);
    }

    /**
     * @return array{Pengguna, string}
     */
    private function createAuthenticatedPengguna(string $email = 'owner@example.test'): array
    {
        $usaha = Usaha::query()->create([
            'nama_usaha' => 'Warung Uji '.$email,
            'jenis_usaha' => 'Kuliner',
            'zona_waktu' => 'Asia/Jakarta',
        ]);
        $pengguna = Pengguna::query()->create([
            'id_usaha' => $usaha->id_usaha,
            'email_terenkripsi' => 'encrypted-'.$email,
            'email_hash' => hash('sha256', $email),
            'nama' => 'Pemilik Uji',
        ]);
        Persetujuan::query()->create([
            'id_pengguna' => $pengguna->id_pengguna,
            'versi_pemberitahuan' => 'mvp-v1.0',
            'waktu_persetujuan' => now(),
            'status' => 'setuju',
        ]);
        $token = bin2hex(random_bytes(32));

        Sesi::query()->create([
            'id_pengguna' => $pengguna->id_pengguna,
            'token_hash' => hash('sha256', $token),
            'dibuat_pada' => now()->subMinute(),
            'kedaluwarsa_pada' => now()->addHour(),
        ]);

        return [$pengguna, $token];
    }

    private function createDraft(Pengguna $pengguna): Transaksi
    {
        $message = Pesan::query()->create([
            'id_pengguna' => $pengguna->id_pengguna,
            'id_klien' => 'draft-'.bin2hex(random_bytes(4)),
            'sumber' => 'web_teks',
            'tipe' => 'teks',
            'isi_teks_transkrip' => 'Transaksi sintetis',
            'waktu' => now(),
        ]);

        return Transaksi::query()->create([
            'id_usaha' => $pengguna->id_usaha,
            'id_pesan' => $message->id_pesan,
            'id_pencatat' => $pengguna->id_pengguna,
            'status' => 'Menunggu Konfirmasi',
            'versi' => 1,
        ]);
    }
}
