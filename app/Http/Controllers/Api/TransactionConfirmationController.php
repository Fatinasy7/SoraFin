<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\UpdateTransactionRequest;
use App\Models\AuditLog;
use App\Models\Pengguna;
use App\Models\PreferensiKlasifikasi;
use App\Models\Transaksi;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class TransactionConfirmationController extends Controller
{
    public function update(UpdateTransactionRequest $request, Transaksi $transaksi): JsonResponse
    {
        $pengguna = $this->currentPengguna($request);
        $changes = $request->validated();
        $expectedVersion = $changes['versi'] ?? null;
        unset($changes['versi']);

        return DB::transaction(function () use ($transaksi, $pengguna, $changes, $expectedVersion): JsonResponse {
            $transaction = Transaksi::query()->lockForUpdate()->findOrFail($transaksi->getKey());

            if ($error = $this->checkEditable($transaction, $pengguna)) {
                return $error;
            }

            if ($expectedVersion !== null && $transaction->versi !== $expectedVersion) {
                return response()->json([
                    'code' => 'version_conflict',
                    'message' => 'Draft telah berubah. Muat ulang data sebelum mengirim koreksi.',
                    'details' => [
                        'versi_diminta' => $expectedVersion,
                        'versi_terkini' => $transaction->versi,
                    ],
                ], 409);
            }

            $oldValues = [];

            foreach (array_keys($changes) as $field) {
                if (\is_string($field)) {
                    $oldValues[$field] = $transaction->getAttribute($field);
                }
            }

            $transaction->fill($changes);
            $dirtyFields = [];

            foreach (array_keys($transaction->getDirty()) as $field) {
                if (\is_string($field)) {
                    $dirtyFields[] = $field;
                }
            }

            $oldUncertainFields = $transaction->field_ragu ?? [];
            $newUncertainFields = array_values(array_diff(
                $oldUncertainFields,
                array_keys($changes),
            ));
            $uncertaintyChanged = $newUncertainFields !== $oldUncertainFields;

            if ($dirtyFields === [] && ! $uncertaintyChanged) {
                return $this->transactionResponse($transaction);
            }

            $oldValues = array_intersect_key($oldValues, array_flip($dirtyFields));
            $oldValues['versi'] = $transaction->versi;
            if ($uncertaintyChanged) {
                $oldValues['field_ragu'] = $oldUncertainFields;
                $transaction->field_ragu = $newUncertainFields;
            }

            $transaction->versi++;
            $transaction->save();

            $newValues = [];

            foreach ($dirtyFields as $field) {
                $newValues[$field] = $transaction->getAttribute($field);
            }

            $newValues['versi'] = $transaction->versi;
            if ($uncertaintyChanged) {
                $newValues['field_ragu'] = $transaction->field_ragu;
            }

            $this->audit($transaction, $pengguna, $oldValues, $newValues);
            $this->recordClassificationCorrection($transaction, $dirtyFields, $changes);

            return $this->transactionResponse($transaction);
        });
    }

    public function save(Request $request, Transaksi $transaksi): JsonResponse
    {
        $pengguna = $this->currentPengguna($request);

        return DB::transaction(function () use ($transaksi, $pengguna): JsonResponse {
            $transaction = Transaksi::query()->lockForUpdate()->findOrFail($transaksi->getKey());

            if ($error = $this->checkEditable($transaction, $pengguna)) {
                return $error;
            }

            $required = ['tanggal', 'item', 'jumlah', 'satuan', 'harga_total', 'jenis', 'klasifikasi'];
            $missing = array_values(array_filter(
                $required,
                fn (string $field): bool => $transaction->getAttribute($field) === null
                    || $transaction->getAttribute($field) === '',
            ));

            if ($missing !== []) {
                return response()->json([
                    'code' => 'validation_failed',
                    'message' => 'Lengkapi semua field transaksi sebelum menyimpan.',
                    'errors' => array_fill_keys($missing, ['Field wajib dilengkapi.']),
                    'missing_fields' => $missing,
                ], 422);
            }

            $oldValues = ['status' => $transaction->status, 'versi' => $transaction->versi];
            $transaction->status = 'Tersimpan';
            $transaction->versi++;
            $transaction->save();
            $this->audit($transaction, $pengguna, $oldValues, [
                'status' => $transaction->status,
                'versi' => $transaction->versi,
            ]);

            return $this->transactionResponse($transaction);
        });
    }

    public function cancel(Request $request, Transaksi $transaksi): JsonResponse
    {
        $pengguna = $this->currentPengguna($request);

        return DB::transaction(function () use ($transaksi, $pengguna): JsonResponse {
            $transaction = Transaksi::query()->lockForUpdate()->findOrFail($transaksi->getKey());

            if ($error = $this->checkEditable($transaction, $pengguna)) {
                return $error;
            }

            $oldValues = ['status' => $transaction->status, 'versi' => $transaction->versi];
            $transaction->status = 'Dibatalkan';
            $transaction->versi++;
            $transaction->save();
            $this->audit($transaction, $pengguna, $oldValues, [
                'status' => $transaction->status,
                'versi' => $transaction->versi,
            ]);

            return $this->transactionResponse($transaction);
        });
    }

    private function currentPengguna(Request $request): Pengguna
    {
        $pengguna = $request->user();
        abort_unless($pengguna instanceof Pengguna && $pengguna->status_aktif, 401);

        return $pengguna;
    }

    private function checkEditable(Transaksi $transaction, Pengguna $pengguna): ?JsonResponse
    {
        abort_unless(
            (int) $transaction->id_pencatat === (int) $pengguna->id_pengguna
                && (int) $transaction->id_usaha === (int) $pengguna->id_usaha,
            404,
        );

        if ($transaction->status !== 'Menunggu Konfirmasi') {
            return response()->json([
                'code' => 'transaction_state_conflict',
                'message' => 'Transaksi tidak lagi menunggu konfirmasi.',
            ], 409);
        }

        if ($transaction->kedaluwarsa_pada !== null && $transaction->kedaluwarsa_pada->isPast()) {
            $oldValues = ['status' => $transaction->status, 'versi' => $transaction->versi];
            $transaction->status = 'Kedaluwarsa';
            $transaction->versi++;
            $transaction->save();
            $this->audit($transaction, $pengguna, $oldValues, [
                'status' => $transaction->status,
                'versi' => $transaction->versi,
            ]);

            return response()->json([
                'code' => 'draft_expired',
                'message' => 'Masa konfirmasi transaksi telah berakhir.',
            ], 409);
        }

        return null;
    }

    /**
     * @param  array<string, mixed>  $oldValues
     * @param  array<string, mixed>  $newValues
     */
    private function audit(Transaksi $transaction, Pengguna $pengguna, array $oldValues, array $newValues): void
    {
        AuditLog::query()->create([
            'id_transaksi' => $transaction->id_transaksi,
            'id_pengubah' => $pengguna->id_pengguna,
            'nilai_lama' => $oldValues,
            'nilai_baru' => $newValues,
            'waktu' => now(),
        ]);
    }

    /**
     * @param  list<string>  $dirtyFields
     * @param  array<string, mixed>  $changes
     */
    private function recordClassificationCorrection(Transaksi $transaction, array $dirtyFields, array $changes): void
    {
        if (
            ! \in_array('klasifikasi', $dirtyFields, true)
            || ! \is_string($transaction->item)
            || trim($transaction->item) === ''
            || ! \is_string($changes['klasifikasi'] ?? null)
        ) {
            return;
        }

        $keyword = mb_strtolower(trim($transaction->item));
        $preference = PreferensiKlasifikasi::query()
            ->where('id_usaha', $transaction->id_usaha)
            ->where('kata_kunci_item', $keyword)
            ->lockForUpdate()
            ->first();

        if ($preference === null) {
            PreferensiKlasifikasi::query()->create([
                'id_usaha' => $transaction->id_usaha,
                'kata_kunci_item' => $keyword,
                'klasifikasi' => $changes['klasifikasi'],
                'jumlah_koreksi' => 1,
            ]);

            return;
        }

        $preference->klasifikasi = $changes['klasifikasi'];
        $preference->jumlah_koreksi++;
        $preference->save();
    }

    private function transactionResponse(Transaksi $transaction): JsonResponse
    {
        return response()->json([
            'transaksi' => [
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
                'field_ragu' => $transaction->field_ragu ?? [],
            ],
        ]);
    }
}
