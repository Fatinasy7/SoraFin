<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\DashboardSummaryRequest;
use App\Http\Requests\FilterTransactionLedgerRequest;
use App\Models\Pengguna;
use App\Models\Transaksi;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class TransactionLedgerController extends Controller
{
    public function index(FilterTransactionLedgerRequest $request): JsonResponse
    {
        $pengguna = $this->currentPengguna($request);
        $filters = $request->validated();
        $query = $this->ledgerQuery($pengguna);

        if (isset($filters['dari'])) {
            $query->whereDate('tanggal', '>=', $filters['dari']);
        }

        if (isset($filters['sampai'])) {
            $query->whereDate('tanggal', '<=', $filters['sampai']);
        }

        if (isset($filters['jenis'])) {
            $query->where('jenis', $filters['jenis']);
        }

        if (isset($filters['klasifikasi'])) {
            $query->where('klasifikasi', $filters['klasifikasi']);
        }

        $sort = $filters['sort'] ?? 'terbaru';
        $direction = $sort === 'terbaru' ? 'desc' : 'asc';
        $query
            ->orderBy('tanggal', $direction)
            ->orderBy('id_transaksi', $direction);

        $perPage = $filters['per_page'] ?? 20;
        $page = $filters['page'] ?? 1;
        $transactions = $query->paginate(
            $perPage,
            [
                'id_transaksi',
                'tanggal',
                'item',
                'jumlah',
                'satuan',
                'harga_total',
                'jenis',
                'klasifikasi',
                'status',
                'versi',
            ],
            'page',
            $page,
        );

        return response()->json([
            'data' => $transactions->getCollection()
                ->map(fn (Transaksi $transaction): array => [
                    'id_transaksi' => $transaction->id_transaksi,
                    'tanggal' => $transaction->tanggal?->toDateString(),
                    'item' => $transaction->item,
                    'jumlah' => $transaction->jumlah,
                    'satuan' => $transaction->satuan,
                    'harga_total' => $transaction->harga_total,
                    'jenis' => $transaction->jenis,
                    'klasifikasi' => $transaction->klasifikasi,
                    'status' => $transaction->status,
                    'versi' => $transaction->versi,
                ])
                ->values(),
            'meta' => [
                'current_page' => $transactions->currentPage(),
                'per_page' => $transactions->perPage(),
                'last_page' => $transactions->lastPage(),
                'total' => $transactions->total(),
                'filters' => [
                    'dari' => $filters['dari'] ?? null,
                    'sampai' => $filters['sampai'] ?? null,
                    'jenis' => $filters['jenis'] ?? null,
                    'klasifikasi' => $filters['klasifikasi'] ?? null,
                ],
                'sort' => $sort,
            ],
        ]);
    }

    public function summary(DashboardSummaryRequest $request): JsonResponse
    {
        $pengguna = $this->currentPengguna($request);
        $period = $request->validated();

        $summary = [
            'usaha' => [
                'pemasukan' => 0,
                'pengeluaran' => 0,
                'selisih' => 0,
                'jumlah_transaksi' => 0,
            ],
            'pribadi' => [
                'pemasukan' => 0,
                'pengeluaran' => 0,
                'selisih' => 0,
                'jumlah_transaksi' => 0,
            ],
        ];

        $aggregates = $this->ledgerQuery($pengguna)
            ->whereDate('tanggal', '>=', $period['dari'])
            ->whereDate('tanggal', '<=', $period['sampai'])
            ->whereIn('klasifikasi', ['usaha', 'pribadi'])
            ->select('klasifikasi')
            ->selectRaw(
                'COALESCE(SUM(CASE WHEN jenis = ? THEN harga_total ELSE 0 END), 0) AS pemasukan',
                ['pemasukan'],
            )
            ->selectRaw(
                'COALESCE(SUM(CASE WHEN jenis = ? THEN harga_total ELSE 0 END), 0) AS pengeluaran',
                ['pengeluaran'],
            )
            ->selectRaw('COUNT(*) AS jumlah_transaksi')
            ->groupBy('klasifikasi')
            ->get();

        foreach ($aggregates as $aggregate) {
            $pemasukan = (int) $aggregate->pemasukan;
            $pengeluaran = (int) $aggregate->pengeluaran;

            $summary[$aggregate->klasifikasi] = [
                'pemasukan' => $pemasukan,
                'pengeluaran' => $pengeluaran,
                'selisih' => $pemasukan - $pengeluaran,
                'jumlah_transaksi' => (int) $aggregate->jumlah_transaksi,
            ];
        }

        return response()->json([
            'periode' => [
                'dari' => $period['dari'],
                'sampai' => $period['sampai'],
                'zona_waktu' => $pengguna->usaha()->value('zona_waktu'),
            ],
            'ringkasan' => $summary,
        ]);
    }

    private function currentPengguna(Request $request): Pengguna
    {
        $pengguna = $request->user();
        abort_unless($pengguna instanceof Pengguna && $pengguna->status_aktif, 401);

        return $pengguna;
    }

    private function ledgerQuery(Pengguna $pengguna): Builder
    {
        return Transaksi::query()
            ->where('id_usaha', $pengguna->id_usaha)
            ->where('status', 'Tersimpan');
    }
}
