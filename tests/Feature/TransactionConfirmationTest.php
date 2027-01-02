<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Pengguna;
use App\Models\Persetujuan;
use App\Models\Pesan;
use App\Models\PreferensiKlasifikasi;
use App\Models\Sesi;
use App\Models\Transaksi;
use App\Models\Usaha;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\DataProvider;
use RuntimeException;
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
            ->assertJsonPath('transaksi.klasifikasi', 'usaha')
            ->assertJsonPath('transaksi.versi', 2);

        $this->assertSame(1, AuditLog::query()->where('id_transaksi', $transaction->id_transaksi)->count());
        $this->assertDatabaseHas('preferensi_klasifikasi', [
            'id_usaha' => $pengguna->id_usaha,
            'kata_kunci_item' => 'kopi',
            'klasifikasi' => 'usaha',
            'jumlah_koreksi' => 1,
        ]);
        $this->assertSame($transaction->id_pesan, $transaction->fresh()->id_pesan);
        $this->assertModelExists(Pesan::query()->findOrFail($transaction->id_pesan));
        $updateAudit = AuditLog::query()
            ->where('id_transaksi', $transaction->id_transaksi)
            ->sole();
        $this->assertSame($pengguna->id_pengguna, $updateAudit->id_pengubah);
        $this->assertSame('usaha', $updateAudit->nilai_baru['klasifikasi']);

        $this->withToken($token)
            ->postJson('/api/v1/transaksi/'.$transaction->id_transaksi.'/simpan')
            ->assertOk()
            ->assertJsonPath('transaksi.status', 'Tersimpan');

        $this->assertSame(2, AuditLog::query()->where('id_transaksi', $transaction->id_transaksi)->count());
        $this->assertSame('Tersimpan', $transaction->fresh()->status);
        $this->assertSame(3, $transaction->fresh()->versi);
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

    public function test_patch_updates_only_submitted_field_and_increments_version_once(): void
    {
        [$pengguna, $token] = $this->createAuthenticatedPengguna();
        $transaction = $this->createDraft($pengguna);
        $transaction->fill([
            'tanggal' => '2026-12-15',
            'item' => 'Kopi',
            'jumlah' => 2,
            'satuan' => 'gelas',
            'harga_total' => 30000,
            'jenis' => 'pemasukan',
            'klasifikasi' => 'usaha',
        ]);
        $transaction->save();

        $this->withToken($token)
            ->patchJson('/api/v1/transaksi/'.$transaction->id_transaksi, [
                'item' => 'Teh',
            ])
            ->assertOk()
            ->assertJsonPath('transaksi.item', 'Teh')
            ->assertJsonPath('transaksi.versi', 2);

        $updated = $transaction->fresh();
        $this->assertSame('Teh', $updated->item);
        $this->assertSame('2026-12-15', $updated->tanggal?->toDateString());
        $this->assertSame('2.000', $updated->jumlah);
        $this->assertSame('gelas', $updated->satuan);
        $this->assertSame(30000, $updated->harga_total);
        $this->assertSame('pemasukan', $updated->jenis);
        $this->assertSame('usaha', $updated->klasifikasi);
        $this->assertSame(1, AuditLog::query()->where('id_transaksi', $transaction->id_transaksi)->count());
    }

    public function test_patch_returns_422_for_an_empty_payload_without_mutating_the_draft(): void
    {
        [$pengguna, $token] = $this->createAuthenticatedPengguna();
        $transaction = $this->createDraft($pengguna);

        $this->withToken($token)
            ->patchJson('/api/v1/transaksi/'.$transaction->id_transaksi, [])
            ->assertUnprocessable()
            ->assertInvalid([
                'transaksi' => 'Kirim setidaknya satu field untuk diubah.',
            ]);

        $this->assertSame('Menunggu Konfirmasi', $transaction->fresh()->status);
        $this->assertSame(1, $transaction->fresh()->versi);
        $this->assertSame(0, AuditLog::query()->where('id_transaksi', $transaction->id_transaksi)->count());
    }

    public function test_patch_returns_409_when_expected_version_is_stale(): void
    {
        [$pengguna, $token] = $this->createAuthenticatedPengguna();
        $transaction = $this->createDraft($pengguna);
        $transaction->item = 'Kopi';
        $transaction->save();

        $this->withToken($token)
            ->patchJson('/api/v1/transaksi/'.$transaction->id_transaksi, [
                'versi' => 2,
                'item' => 'Teh',
            ])
            ->assertConflict()
            ->assertJsonPath('code', 'version_conflict')
            ->assertJsonPath('details.versi_diminta', 2)
            ->assertJsonPath('details.versi_terkini', 1);

        $this->assertSame('Kopi', $transaction->fresh()->item);
        $this->assertSame(1, $transaction->fresh()->versi);
        $this->assertSame(0, AuditLog::query()->where('id_transaksi', $transaction->id_transaksi)->count());
    }

    public function test_patch_returns_standard_422_for_an_invalid_expected_version(): void
    {
        [$pengguna, $token] = $this->createAuthenticatedPengguna();
        $transaction = $this->createDraft($pengguna);

        $this->withToken($token)
            ->patchJson('/api/v1/transaksi/'.$transaction->id_transaksi, [
                'versi' => 0,
            ])
            ->assertUnprocessable()
            ->assertJsonPath('code', 'validation_failed')
            ->assertJsonValidationErrors('versi');
    }

    #[DataProvider('invalidCorrectionPayloads')]
    public function test_patch_returns_422_for_invalid_correction_values(
        string $field,
        mixed $value,
        string $message,
    ): void {
        [$pengguna, $token] = $this->createAuthenticatedPengguna();
        $transaction = $this->createDraft($pengguna);

        $this->withToken($token)
            ->patchJson('/api/v1/transaksi/'.$transaction->id_transaksi, [
                $field => $value,
            ])
            ->assertUnprocessable()
            ->assertInvalid([$field => $message]);

        $this->assertSame('Menunggu Konfirmasi', $transaction->fresh()->status);
        $this->assertSame(1, $transaction->fresh()->versi);
        $this->assertSame(0, AuditLog::query()->where('id_transaksi', $transaction->id_transaksi)->count());
    }

    public static function invalidCorrectionPayloads(): array
    {
        return [
            'invalid date' => ['tanggal', 'not-a-date', 'valid date'],
            'item exceeds maximum length' => ['item', str_repeat('a', 256), 'greater than 255 characters'],
            'quantity is not numeric' => ['jumlah', 'not-a-number', 'must be a number'],
            'quantity is not positive' => ['jumlah', 0, 'greater than 0'],
            'unit exceeds maximum length' => ['satuan', str_repeat('a', 51), 'greater than 50 characters'],
            'price is not an integer' => ['harga_total', '30000.5', 'must be an integer'],
            'price is negative' => ['harga_total', -1, 'at least 0'],
            'invalid transaction type' => ['jenis', 'transfer', 'selected jenis is invalid'],
            'invalid classification' => ['klasifikasi', 'personal', 'selected klasifikasi is invalid'],
        ];
    }

    public function test_patch_with_unchanged_values_does_not_increment_version_or_create_audit(): void
    {
        [$pengguna, $token] = $this->createAuthenticatedPengguna();
        $transaction = $this->createDraft($pengguna);
        $transaction->item = 'Kopi';
        $transaction->save();

        $this->withToken($token)
            ->patchJson('/api/v1/transaksi/'.$transaction->id_transaksi, [
                'item' => 'Kopi',
            ])
            ->assertOk()
            ->assertJsonPath('transaksi.versi', 1);

        $this->assertSame('Kopi', $transaction->fresh()->item);
        $this->assertSame(1, $transaction->fresh()->versi);
        $this->assertSame(0, AuditLog::query()->where('id_transaksi', $transaction->id_transaksi)->count());
    }

    public function test_incomplete_draft_cannot_be_saved_and_remains_unchanged(): void
    {
        [$pengguna, $token] = $this->createAuthenticatedPengguna();
        $transaction = $this->createDraft($pengguna);

        $this->withToken($token)
            ->postJson('/api/v1/transaksi/'.$transaction->id_transaksi.'/simpan')
            ->assertUnprocessable()
            ->assertJsonPath('missing_fields', [
                'tanggal',
                'item',
                'jumlah',
                'satuan',
                'harga_total',
                'jenis',
                'klasifikasi',
            ]);

        $this->assertSame('Menunggu Konfirmasi', $transaction->fresh()->status);
        $this->assertSame(1, $transaction->fresh()->versi);
        $this->assertSame(0, AuditLog::query()->where('id_transaksi', $transaction->id_transaksi)->count());
    }

    #[DataProvider('terminalActionCases')]
    public function test_terminal_transactions_reject_later_actions_with_409(
        string $status,
        string $method,
        string $suffix,
        array $payload,
    ): void {
        [$pengguna, $token] = $this->createAuthenticatedPengguna();
        $transaction = $this->createDraft($pengguna);

        if ($status === 'Tersimpan') {
            $transaction->fill([
                'tanggal' => '2026-12-15',
                'item' => 'Kopi',
                'jumlah' => 1,
                'satuan' => 'gelas',
                'harga_total' => 5000,
                'jenis' => 'pemasukan',
                'klasifikasi' => 'usaha',
            ]);
            $transaction->save();

            $this->withToken($token)
                ->postJson('/api/v1/transaksi/'.$transaction->id_transaksi.'/simpan')
                ->assertOk();
        } else {
            $this->withToken($token)
                ->postJson('/api/v1/transaksi/'.$transaction->id_transaksi.'/batal')
                ->assertOk();
        }

        $terminalItem = $transaction->fresh()->item;

        $this->performTransactionAction(
            $method,
            '/api/v1/transaksi/'.$transaction->id_transaksi.$suffix,
            $token,
            $payload,
        )->assertStatus(409);

        $this->assertSame($status, $transaction->fresh()->status);
        $this->assertSame(2, $transaction->fresh()->versi);
        $this->assertSame($terminalItem, $transaction->fresh()->item);
        $this->assertSame(1, AuditLog::query()->where('id_transaksi', $transaction->id_transaksi)->count());
    }

    public static function terminalActionCases(): array
    {
        $cases = [];

        foreach (['Tersimpan', 'Dibatalkan'] as $status) {
            foreach (self::confirmationActionCases() as $action => [$method, $suffix, $payload]) {
                $cases[strtolower($status).'-'.$action] = [$status, $method, $suffix, $payload];
            }
        }

        return $cases;
    }

    #[DataProvider('expiredActionCases')]
    public function test_expired_confirmation_returns_409_and_audits_the_expiry_transition(
        string $method,
        string $suffix,
        array $payload,
    ): void {
        $this->travelTo(now()->startOfDay()->addHours(12));
        [$pengguna, $token] = $this->createAuthenticatedPengguna();
        $transaction = $this->createDraft($pengguna);
        $transaction->kedaluwarsa_pada = now()->subSecond();
        $transaction->save();

        $this->performTransactionAction(
            $method,
            '/api/v1/transaksi/'.$transaction->id_transaksi.$suffix,
            $token,
            $payload,
        )->assertStatus(409)
            ->assertJsonPath('message', 'Masa konfirmasi transaksi telah berakhir.');

        $expired = $transaction->fresh();
        $this->assertSame('Kedaluwarsa', $expired->status);
        $this->assertSame(2, $expired->versi);
        $audit = AuditLog::query()->where('id_transaksi', $transaction->id_transaksi)->sole();
        $this->assertSame([
            'status' => 'Menunggu Konfirmasi',
            'versi' => 1,
        ], $audit->nilai_lama);
        $this->assertSame([
            'status' => 'Kedaluwarsa',
            'versi' => 2,
        ], $audit->nilai_baru);
    }

    public static function expiredActionCases(): array
    {
        return self::confirmationActionCases();
    }

    public function test_returns_404_when_another_user_cannot_modify_the_transaction(): void
    {
        [$owner] = $this->createAuthenticatedPengguna();
        $transaction = $this->createDraft($owner);
        [, $otherToken] = $this->createAuthenticatedPengguna('other@example.test');

        $this->withToken($otherToken)
            ->postJson('/api/v1/transaksi/'.$transaction->id_transaksi.'/batal')
            ->assertNotFound();

        $this->assertSame('Menunggu Konfirmasi', $transaction->fresh()->status);
    }

    #[DataProvider('ownershipActionCases')]
    public function test_returns_404_for_transactions_owned_by_another_user_or_business(
        string $method,
        string $suffix,
        array $payload,
        string $ownershipCase,
    ): void {
        [$owner, $ownerToken] = $this->createAuthenticatedPengguna();

        if ($ownershipCase === 'user') {
            $transaction = $this->createDraft($owner);
            [, $token] = $this->createAuthenticatedPengguna(
                'other@example.test',
                usaha: Usaha::query()->findOrFail($owner->id_usaha),
            );
        } else {
            $foreignBusiness = Usaha::query()->create([
                'nama_usaha' => 'Usaha Lain',
                'jenis_usaha' => 'Kuliner',
                'zona_waktu' => 'Asia/Jakarta',
            ]);
            $transaction = $this->createDraft($owner, $foreignBusiness->id_usaha);
            $token = $ownerToken;
        }

        $this->performTransactionAction(
            $method,
            '/api/v1/transaksi/'.$transaction->id_transaksi.$suffix,
            $token,
            $payload,
        )->assertNotFound();

        $this->assertSame('Menunggu Konfirmasi', $transaction->fresh()->status);
        $this->assertSame(1, $transaction->fresh()->versi);
        $this->assertSame(0, AuditLog::query()->where('id_transaksi', $transaction->id_transaksi)->count());
    }

    public static function ownershipActionCases(): array
    {
        $cases = [];

        foreach (['user', 'business'] as $ownershipCase) {
            foreach (self::confirmationActionCases() as $action => [$method, $suffix, $payload]) {
                $cases[$ownershipCase.'-'.$action] = [$method, $suffix, $payload, $ownershipCase];
            }
        }

        return $cases;
    }

    #[DataProvider('confirmationActionCases')]
    public function test_returns_401_without_a_session_for_each_confirmation_action(
        string $method,
        string $suffix,
        array $payload,
    ): void {
        [$pengguna] = $this->createAuthenticatedPengguna();
        $transaction = $this->createDraft($pengguna);

        $this->performTransactionAction(
            $method,
            '/api/v1/transaksi/'.$transaction->id_transaksi.$suffix,
            null,
            $payload,
        )->assertUnauthorized();

        $this->assertSame('Menunggu Konfirmasi', $transaction->fresh()->status);
        $this->assertSame(1, $transaction->fresh()->versi);
        $this->assertSame(0, AuditLog::query()->where('id_transaksi', $transaction->id_transaksi)->count());
    }

    #[DataProvider('confirmationActionCases')]
    public function test_returns_403_consent_required_for_each_action_without_active_consent(
        string $method,
        string $suffix,
        array $payload,
    ): void {
        [$pengguna, $token] = $this->createAuthenticatedPengguna(
            'no-consent@example.test',
            withConsent: false,
        );
        $transaction = $this->createDraft($pengguna);

        $this->performTransactionAction(
            $method,
            '/api/v1/transaksi/'.$transaction->id_transaksi.$suffix,
            $token,
            $payload,
        )->assertForbidden()
            ->assertJsonPath('code', 'consent_required');

        $this->assertSame('Menunggu Konfirmasi', $transaction->fresh()->status);
        $this->assertSame(1, $transaction->fresh()->versi);
        $this->assertSame(0, AuditLog::query()->where('id_transaksi', $transaction->id_transaksi)->count());
    }

    public function test_classification_corrections_update_normalized_preference_per_business(): void
    {
        [$pengguna, $token] = $this->createAuthenticatedPengguna();
        $firstTransaction = $this->createDraft($pengguna);
        $firstTransaction->item = '  Kopi  ';
        $firstTransaction->save();

        $this->withToken($token)
            ->patchJson('/api/v1/transaksi/'.$firstTransaction->id_transaksi, [
                'klasifikasi' => 'usaha',
            ])
            ->assertOk();

        $secondTransaction = $this->createDraft($pengguna);
        $secondTransaction->item = 'KOPI';
        $secondTransaction->save();

        $this->withToken($token)
            ->patchJson('/api/v1/transaksi/'.$secondTransaction->id_transaksi, [
                'klasifikasi' => 'pribadi',
            ])
            ->assertOk();

        [$otherPengguna, $otherToken] = $this->createAuthenticatedPengguna('preference-other@example.test');
        $otherTransaction = $this->createDraft($otherPengguna);
        $otherTransaction->item = 'Kopi';
        $otherTransaction->save();

        $this->withToken($otherToken)
            ->patchJson('/api/v1/transaksi/'.$otherTransaction->id_transaksi, [
                'klasifikasi' => 'usaha',
            ])
            ->assertOk();

        $this->assertDatabaseHas('preferensi_klasifikasi', [
            'id_usaha' => $pengguna->id_usaha,
            'kata_kunci_item' => 'kopi',
            'klasifikasi' => 'pribadi',
            'jumlah_koreksi' => 2,
        ]);
        $this->assertDatabaseHas('preferensi_klasifikasi', [
            'id_usaha' => $otherPengguna->id_usaha,
            'kata_kunci_item' => 'kopi',
            'klasifikasi' => 'usaha',
            'jumlah_koreksi' => 1,
        ]);
        $this->assertSame(
            2,
            PreferensiKlasifikasi::query()->where('kata_kunci_item', 'kopi')->count(),
        );
    }

    public function test_preference_write_failure_rolls_back_transaction_and_audit_changes(): void
    {
        [$pengguna, $token] = $this->createAuthenticatedPengguna();
        $transaction = $this->createDraft($pengguna);
        $transaction->item = 'Kopi';
        $transaction->save();

        Event::listen(
            'eloquent.creating: '.PreferensiKlasifikasi::class,
            static function (PreferensiKlasifikasi $preference): never {
                throw new RuntimeException('Simulated preference write failure.');
            },
        );

        $this->withToken($token)
            ->patchJson('/api/v1/transaksi/'.$transaction->id_transaksi, [
                'klasifikasi' => 'usaha',
            ])
            ->assertStatus(500);

        $unchanged = $transaction->fresh();
        $this->assertNull($unchanged->klasifikasi);
        $this->assertSame(1, $unchanged->versi);
        $this->assertSame(0, AuditLog::query()->where('id_transaksi', $transaction->id_transaksi)->count());
        $this->assertSame(0, PreferensiKlasifikasi::query()->count());
    }

    public function test_preference_update_failure_rolls_back_transaction_and_audit_changes(): void
    {
        [$pengguna, $token] = $this->createAuthenticatedPengguna();
        $transaction = $this->createDraft($pengguna);
        $transaction->item = 'Kopi';
        $transaction->klasifikasi = 'pribadi';
        $transaction->save();
        $preference = PreferensiKlasifikasi::query()->create([
            'id_usaha' => $pengguna->id_usaha,
            'kata_kunci_item' => 'kopi',
            'klasifikasi' => 'pribadi',
            'jumlah_koreksi' => 1,
        ]);

        Event::listen(
            'eloquent.updating: '.PreferensiKlasifikasi::class,
            static function (PreferensiKlasifikasi $preference): never {
                throw new RuntimeException('Simulated preference update failure.');
            },
        );

        $this->withToken($token)
            ->patchJson('/api/v1/transaksi/'.$transaction->id_transaksi, [
                'klasifikasi' => 'usaha',
            ])
            ->assertStatus(500);

        $unchanged = $transaction->fresh();
        $this->assertSame('pribadi', $unchanged->klasifikasi);
        $this->assertSame(1, $unchanged->versi);
        $this->assertSame(0, AuditLog::query()->where('id_transaksi', $transaction->id_transaksi)->count());
        $this->assertSame('pribadi', $preference->fresh()->klasifikasi);
        $this->assertSame(1, $preference->fresh()->jumlah_koreksi);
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
            ->assertJsonPath('transaksi.field_ragu', [])
            ->assertJsonPath('transaksi.versi', 2);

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

    public static function confirmationActionCases(): array
    {
        return [
            'patch' => ['PATCH', '', ['item' => 'Kopi']],
            'save' => ['POST', '/simpan', []],
            'cancel' => ['POST', '/batal', []],
        ];
    }

    private function performTransactionAction(
        string $method,
        string $uri,
        ?string $token,
        array $payload,
    ): TestResponse {
        if ($token !== null) {
            return $this->withToken($token)->json($method, $uri, $payload);
        }

        return $this->json($method, $uri, $payload);
    }

    /**
     * @return array{Pengguna, string}
     */
    private function createAuthenticatedPengguna(
        string $email = 'owner@example.test',
        bool $withConsent = true,
        ?Usaha $usaha = null,
    ): array {
        $usaha ??= Usaha::query()->create([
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
        if ($withConsent) {
            Persetujuan::query()->create([
                'id_pengguna' => $pengguna->id_pengguna,
                'versi_pemberitahuan' => 'mvp-v1.0',
                'waktu_persetujuan' => now(),
                'status' => 'setuju',
            ]);
        }
        $token = bin2hex(random_bytes(32));

        Sesi::query()->create([
            'id_pengguna' => $pengguna->id_pengguna,
            'token_hash' => hash('sha256', $token),
            'dibuat_pada' => now()->subMinute(),
            'kedaluwarsa_pada' => now()->addHour(),
        ]);

        return [$pengguna, $token];
    }

    private function createDraft(Pengguna $pengguna, ?int $idUsaha = null): Transaksi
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
            'id_usaha' => $idUsaha ?? $pengguna->id_usaha,
            'id_pesan' => $message->id_pesan,
            'id_pencatat' => $pengguna->id_pengguna,
            'status' => 'Menunggu Konfirmasi',
            'versi' => 1,
        ]);
    }
}
