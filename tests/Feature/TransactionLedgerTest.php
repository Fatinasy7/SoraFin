<?php

namespace Tests\Feature;

use App\Models\Pengguna;
use App\Models\Persetujuan;
use App\Models\Pesan;
use App\Models\Sesi;
use App\Models\Transaksi;
use App\Models\Usaha;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class TransactionLedgerTest extends TestCase
{
    use RefreshDatabase;

    #[DataProvider('endpointPaths')]
    public function test_returns_401_without_a_session(string $path): void
    {
        $this->getJson($path)->assertUnauthorized();
    }

    #[DataProvider('endpointPaths')]
    public function test_returns_403_without_active_consent(string $path): void
    {
        [, $token] = $this->createAuthenticatedPengguna(withConsent: false);

        $this->withToken($token)
            ->getJson($path)
            ->assertForbidden()
            ->assertJsonPath('code', 'consent_required');
    }

    public static function endpointPaths(): array
    {
        return [
            'ledger' => ['/api/v1/transaksi'],
            'dashboard summary' => ['/api/v1/dashboard/ringkasan?dari=2026-12-01&sampai=2026-12-31'],
        ];
    }

    public function test_ledger_returns_only_saved_transactions_scoped_to_the_session_business(): void
    {
        [$pengguna, $token] = $this->createAuthenticatedPengguna();
        $savedTransaction = $this->createTransaction($pengguna);
        $this->createTransaction($pengguna, ['status' => 'Menunggu Konfirmasi']);
        $this->createTransaction($pengguna, ['status' => 'Dibatalkan']);
        $this->createTransaction($pengguna, ['status' => 'Kedaluwarsa']);

        [$otherPengguna] = $this->createAuthenticatedPengguna('other@example.test');
        $otherTransaction = $this->createTransaction($otherPengguna);

        $this->withToken($token)
            ->getJson('/api/v1/transaksi?id_usaha='.$otherPengguna->id_usaha)
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id_transaksi', $savedTransaction->id_transaksi)
            ->assertJsonPath('data.0.status', 'Tersimpan')
            ->assertJsonMissing(['id_transaksi' => $otherTransaction->id_transaksi])
            ->assertJsonPath('meta.total', 1);
    }

    public function test_ledger_applies_inclusive_period_kind_and_classification_filters(): void
    {
        [$pengguna, $token] = $this->createAuthenticatedPengguna();
        $firstBoundaryTransaction = $this->createTransaction($pengguna, [
            'tanggal' => '2026-12-01',
            'jenis' => 'pemasukan',
            'klasifikasi' => 'usaha',
        ]);
        $lastBoundaryTransaction = $this->createTransaction($pengguna, [
            'tanggal' => '2026-12-31',
            'jenis' => 'pemasukan',
            'klasifikasi' => 'usaha',
        ]);
        $this->createTransaction($pengguna, [
            'tanggal' => '2026-12-15',
            'jenis' => 'pengeluaran',
            'klasifikasi' => 'usaha',
        ]);
        $this->createTransaction($pengguna, [
            'tanggal' => '2026-12-15',
            'jenis' => 'pemasukan',
            'klasifikasi' => 'pribadi',
        ]);
        $this->createTransaction($pengguna, [
            'tanggal' => '2026-11-30',
            'jenis' => 'pemasukan',
            'klasifikasi' => 'usaha',
        ]);
        $futureTransaction = $this->createTransaction($pengguna, [
            'tanggal' => '2027-01-01',
            'jenis' => 'pemasukan',
            'klasifikasi' => 'usaha',
        ]);

        $this->withToken($token)
            ->getJson('/api/v1/transaksi?'.http_build_query([
                'dari' => '2026-12-01',
                'sampai' => '2026-12-31',
                'jenis' => 'pemasukan',
                'klasifikasi' => 'usaha',
            ]))
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.id_transaksi', $lastBoundaryTransaction->id_transaksi)
            ->assertJsonPath('data.1.id_transaksi', $firstBoundaryTransaction->id_transaksi)
            ->assertJsonPath('meta.filters.dari', '2026-12-01')
            ->assertJsonPath('meta.filters.sampai', '2026-12-31')
            ->assertJsonPath('meta.filters.jenis', 'pemasukan')
            ->assertJsonPath('meta.filters.klasifikasi', 'usaha')
            ->assertJsonPath('meta.current_page', 1)
            ->assertJsonPath('meta.per_page', 20)
            ->assertJsonPath('meta.sort', 'terbaru');

        $this->withToken($token)
            ->getJson('/api/v1/transaksi?dari=2026-12-31')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.id_transaksi', $futureTransaction->id_transaksi);

        $this->withToken($token)
            ->getJson('/api/v1/transaksi?sampai=2026-12-01')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.id_transaksi', $firstBoundaryTransaction->id_transaksi);
    }

    #[DataProvider('invalidLedgerQueries')]
    public function test_ledger_returns_422_for_invalid_query_parameters(
        array $query,
        string $field,
        string $message,
    ): void {
        [, $token] = $this->createAuthenticatedPengguna();

        $this->withToken($token)
            ->getJson('/api/v1/transaksi?'.http_build_query($query))
            ->assertUnprocessable()
            ->assertInvalid([$field => $message]);
    }

    public static function invalidLedgerQueries(): array
    {
        return [
            'invalid date format' => [['dari' => '2026-02-30'], 'dari', 'must match the format'],
            'reversed period' => [
                ['dari' => '2026-12-31', 'sampai' => '2026-12-01'],
                'sampai',
                'Tanggal sampai harus sama atau sesudah tanggal dari.',
            ],
            'invalid kind' => [['jenis' => 'transfer'], 'jenis', 'selected jenis is invalid'],
            'invalid classification' => [['klasifikasi' => 'personal'], 'klasifikasi', 'selected klasifikasi is invalid'],
            'page below minimum' => [['page' => 0], 'page', 'at least 1'],
            'page size above maximum' => [['per_page' => 101], 'per_page', 'between 1 and 100'],
            'invalid sort' => [['sort' => 'random'], 'sort', 'selected sort is invalid'],
        ];
    }

    public function test_empty_ledger_and_dashboard_period_return_empty_data_and_zero_totals(): void
    {
        [, $token] = $this->createAuthenticatedPengguna();

        $this->withToken($token)
            ->getJson('/api/v1/transaksi')
            ->assertOk()
            ->assertJsonCount(0, 'data')
            ->assertJsonPath('meta.total', 0);

        $this->withToken($token)
            ->getJson('/api/v1/dashboard/ringkasan?dari=2026-12-01&sampai=2026-12-31')
            ->assertOk()
            ->assertJsonPath('ringkasan.usaha.pemasukan', 0)
            ->assertJsonPath('ringkasan.usaha.pengeluaran', 0)
            ->assertJsonPath('ringkasan.usaha.selisih', 0)
            ->assertJsonPath('ringkasan.usaha.jumlah_transaksi', 0)
            ->assertJsonPath('ringkasan.pribadi.pemasukan', 0)
            ->assertJsonPath('ringkasan.pribadi.pengeluaran', 0)
            ->assertJsonPath('ringkasan.pribadi.selisih', 0)
            ->assertJsonPath('ringkasan.pribadi.jumlah_transaksi', 0);
    }

    public function test_ledger_paginates_with_stable_latest_and_oldest_sorting(): void
    {
        [$pengguna, $token] = $this->createAuthenticatedPengguna();
        $oldest = $this->createTransaction($pengguna, ['tanggal' => '2026-12-15']);
        $middle = $this->createTransaction($pengguna, ['tanggal' => '2026-12-15']);
        $latest = $this->createTransaction($pengguna, ['tanggal' => '2026-12-15']);

        $this->withToken($token)
            ->getJson('/api/v1/transaksi?per_page=2')
            ->assertOk()
            ->assertJsonPath('data.0.id_transaksi', $latest->id_transaksi)
            ->assertJsonPath('data.1.id_transaksi', $middle->id_transaksi)
            ->assertJsonPath('meta.current_page', 1)
            ->assertJsonPath('meta.per_page', 2)
            ->assertJsonPath('meta.last_page', 2)
            ->assertJsonPath('meta.total', 3)
            ->assertJsonPath('meta.sort', 'terbaru');

        $this->withToken($token)
            ->getJson('/api/v1/transaksi?per_page=2&page=2')
            ->assertOk()
            ->assertJsonPath('data.0.id_transaksi', $oldest->id_transaksi)
            ->assertJsonCount(1, 'data');

        $this->withToken($token)
            ->getJson('/api/v1/transaksi?per_page=2&sort=terlama')
            ->assertOk()
            ->assertJsonPath('data.0.id_transaksi', $oldest->id_transaksi)
            ->assertJsonPath('data.1.id_transaksi', $middle->id_transaksi)
            ->assertJsonPath('meta.sort', 'terlama');

        $this->withToken($token)
            ->getJson('/api/v1/transaksi?per_page=100')
            ->assertOk()
            ->assertJsonPath('meta.per_page', 100);
    }

    public function test_dashboard_aggregates_saved_transactions_by_business_and_personal_classification(): void
    {
        [$pengguna, $token] = $this->createAuthenticatedPengguna();
        $this->createTransaction($pengguna, [
            'tanggal' => '2026-12-01',
            'jenis' => 'pemasukan',
            'klasifikasi' => 'usaha',
            'harga_total' => 2000,
        ]);
        $this->createTransaction($pengguna, [
            'tanggal' => '2026-12-10',
            'jenis' => 'pemasukan',
            'klasifikasi' => 'usaha',
            'harga_total' => 10000,
        ]);
        $this->createTransaction($pengguna, [
            'tanggal' => '2026-12-11',
            'jenis' => 'pengeluaran',
            'klasifikasi' => 'usaha',
            'harga_total' => 4000,
        ]);
        $this->createTransaction($pengguna, [
            'tanggal' => '2026-12-12',
            'jenis' => 'pemasukan',
            'klasifikasi' => 'pribadi',
            'harga_total' => 3000,
        ]);
        $this->createTransaction($pengguna, [
            'tanggal' => '2026-12-13',
            'jenis' => 'pengeluaran',
            'klasifikasi' => 'pribadi',
            'harga_total' => 1000,
        ]);
        $this->createTransaction($pengguna, [
            'tanggal' => '2026-12-31',
            'jenis' => 'pengeluaran',
            'klasifikasi' => 'usaha',
            'harga_total' => 500,
        ]);
        $this->createTransaction($pengguna, [
            'tanggal' => '2027-01-01',
            'jenis' => 'pemasukan',
            'klasifikasi' => 'usaha',
            'harga_total' => 99999,
        ]);
        $this->createTransaction($pengguna, [
            'tanggal' => '2026-12-14',
            'status' => 'Menunggu Konfirmasi',
            'jenis' => 'pemasukan',
            'klasifikasi' => 'usaha',
            'harga_total' => 700,
        ]);
        [$otherPengguna] = $this->createAuthenticatedPengguna('other@example.test');
        $this->createTransaction($otherPengguna, [
            'tanggal' => '2026-12-15',
            'jenis' => 'pemasukan',
            'klasifikasi' => 'usaha',
            'harga_total' => 80000,
        ]);

        $this->withToken($token)
            ->getJson('/api/v1/dashboard/ringkasan?dari=2026-12-01&sampai=2026-12-31')
            ->assertOk()
            ->assertJsonPath('periode.dari', '2026-12-01')
            ->assertJsonPath('periode.sampai', '2026-12-31')
            ->assertJsonPath('periode.zona_waktu', 'Asia/Jakarta')
            ->assertJsonPath('ringkasan.usaha.pemasukan', 12000)
            ->assertJsonPath('ringkasan.usaha.pengeluaran', 4500)
            ->assertJsonPath('ringkasan.usaha.selisih', 7500)
            ->assertJsonPath('ringkasan.usaha.jumlah_transaksi', 4)
            ->assertJsonPath('ringkasan.pribadi.pemasukan', 3000)
            ->assertJsonPath('ringkasan.pribadi.pengeluaran', 1000)
            ->assertJsonPath('ringkasan.pribadi.selisih', 2000)
            ->assertJsonPath('ringkasan.pribadi.jumlah_transaksi', 2);
    }

    #[DataProvider('invalidDashboardQueries')]
    public function test_dashboard_returns_422_for_missing_invalid_or_unsupported_filters(
        array $query,
        array $errors,
    ): void {
        [, $token] = $this->createAuthenticatedPengguna();

        $this->withToken($token)
            ->getJson('/api/v1/dashboard/ringkasan?'.http_build_query($query))
            ->assertUnprocessable()
            ->assertInvalid($errors);
    }

    public static function invalidDashboardQueries(): array
    {
        return [
            'period is required' => [[], ['dari' => 'required', 'sampai' => 'required']],
            'invalid date format' => [
                ['dari' => '2026-02-30', 'sampai' => '2026-02-28'],
                ['dari' => 'must match the format'],
            ],
            'reversed period' => [
                ['dari' => '2026-12-31', 'sampai' => '2026-12-01'],
                ['sampai' => 'Tanggal sampai harus sama atau sesudah tanggal dari.'],
            ],
            'kind filter is not supported' => [
                ['dari' => '2026-12-01', 'sampai' => '2026-12-31', 'jenis' => 'pemasukan'],
                ['jenis' => 'prohibited'],
            ],
            'classification filter is not supported' => [
                ['dari' => '2026-12-01', 'sampai' => '2026-12-31', 'klasifikasi' => 'usaha'],
                ['klasifikasi' => 'prohibited'],
            ],
        ];
    }

    /**
     * @return array{Pengguna, string}
     */
    private function createAuthenticatedPengguna(
        string $email = 'owner@example.test',
        bool $withConsent = true,
    ): array {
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

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function createTransaction(Pengguna $pengguna, array $attributes = []): Transaksi
    {
        $message = Pesan::query()->create([
            'id_pengguna' => $pengguna->id_pengguna,
            'id_klien' => 'ledger-'.bin2hex(random_bytes(4)),
            'sumber' => 'web_teks',
            'tipe' => 'teks',
            'isi_teks_transkrip' => 'Transaksi sintetis',
            'waktu' => now(),
        ]);

        return Transaksi::query()->create(array_replace([
            'id_usaha' => $pengguna->id_usaha,
            'id_pesan' => $message->id_pesan,
            'id_pencatat' => $pengguna->id_pengguna,
            'tanggal' => '2026-12-15',
            'item' => 'Kopi',
            'jumlah' => 1,
            'satuan' => 'gelas',
            'harga_total' => 5000,
            'jenis' => 'pemasukan',
            'klasifikasi' => 'usaha',
            'status' => 'Tersimpan',
            'versi' => 1,
        ], $attributes));
    }
}
