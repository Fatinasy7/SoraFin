<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreIntakeRequest;
use App\Models\Pengguna;
use App\Models\Pesan;
use App\Models\Transaksi;
use App\Services\STT\SpeechToTextManager;
use App\Services\STT\SttProviderException;
use App\Services\Transactions\TransactionExtractionException;
use App\Services\Transactions\TransactionExtractionSchema;
use App\Services\Transactions\TransactionExtractor;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class TransactionIntakeController extends Controller
{
    public function __invoke(
        StoreIntakeRequest $request,
        SpeechToTextManager $stt,
        TransactionExtractor $extractor,
    ): JsonResponse {
        $pengguna = $request->user();

        abort_unless($pengguna instanceof Pengguna && $pengguna->status_aktif, 401);

        $audio = $request->file('audio');
        $audioPath = $audio?->getRealPath();

        try {
            $requestHash = $this->requestHash($request, $audioPath);

            if ($requestHash === null) {
                return response()->json([
                    'code' => 'validation_failed',
                    'message' => 'Berkas audio tidak dapat diproses.',
                    'errors' => [
                        'audio' => ['Berkas audio tidak dapat diproses.'],
                    ],
                ], 422);
            }

            $existing = Pesan::query()
                ->with('transaksi')
                ->where('id_pengguna', $pengguna->id_pengguna)
                ->where('id_klien', $request->validated('id_klien'))
                ->first();

            if ($existing !== null) {
                return $this->replayResponse($existing, $requestHash);
            }

            if ($audio !== null) {
                $mimeType = $audio->getMimeType();

                if (! \is_string($audioPath) || ! \is_string($mimeType)) {
                    return response()->json([
                        'code' => 'validation_failed',
                        'message' => 'Berkas audio tidak dapat diproses.',
                        'errors' => [
                            'audio' => ['Berkas audio tidak dapat diproses.'],
                        ],
                    ], 422);
                }

                $transcript = $stt->transcribeAndCleanup(
                    $audioPath,
                    $mimeType,
                    (int) $pengguna->id_pengguna,
                    $request->validated('id_klien'),
                )->transcript;
                $source = 'web_suara';
                $type = 'audio';
            } else {
                $transcript = trim((string) $request->validated('text'));
                $source = 'web_teks';
                $type = 'teks';
            }

            $timezone = $pengguna->usaha()->value('zona_waktu');
            $extraction = $extractor->extract(
                $transcript,
                (int) $pengguna->id_usaha,
                \is_string($timezone) ? $timezone : 'Asia/Jakarta',
            );

            try {
                $message = DB::transaction(function () use ($pengguna, $request, $requestHash, $source, $type, $transcript, $extraction): Pesan {
                    $message = Pesan::query()->create([
                        'id_pengguna' => $pengguna->id_pengguna,
                        'id_klien' => $request->validated('id_klien'),
                        'request_hash' => $requestHash,
                        'sumber' => $source,
                        'tipe' => $type,
                        'isi_teks_transkrip' => $transcript,
                        'waktu' => now(),
                    ]);

                    Transaksi::query()->create([
                        'id_usaha' => $pengguna->id_usaha,
                        'id_pesan' => $message->id_pesan,
                        'id_pencatat' => $pengguna->id_pengguna,
                        'tanggal' => $extraction['tanggal'],
                        'item' => $extraction['item'],
                        'jumlah' => $extraction['jumlah'],
                        'satuan' => $extraction['satuan'],
                        'harga_total' => $extraction['harga_total'],
                        'jenis' => $extraction['jenis'],
                        'klasifikasi' => $extraction['klasifikasi'],
                        'status' => 'Menunggu Konfirmasi',
                        'versi' => 1,
                        'field_ragu' => $extraction['field_ragu'],
                    ]);

                    return $message->load('transaksi');
                });
            } catch (QueryException $exception) {
                $message = Pesan::query()
                    ->with('transaksi')
                    ->where('id_pengguna', $pengguna->id_pengguna)
                    ->where('id_klien', $request->validated('id_klien'))
                    ->first();

                if ($message === null) {
                    throw $exception;
                }

                return $this->replayResponse($message, $requestHash);
            }

            return $this->messageResponse($message, 201);
        } catch (SttProviderException) {
            return response()->json([
                'message' => 'Layanan transkripsi sedang tidak tersedia. Coba lagi nanti.',
                'code' => 'stt_unavailable',
            ], 503);
        } catch (TransactionExtractionException) {
            return response()->json([
                'message' => 'Layanan ekstraksi transaksi sedang tidak tersedia. Coba lagi nanti.',
                'code' => 'extraction_unavailable',
            ], 503);
        } finally {
            if (\is_string($audioPath) && \is_file($audioPath) && ! \unlink($audioPath)) {
                throw new RuntimeException('Gagal menghapus berkas audio sementara.');
            }
        }
    }

    private function messageResponse(Pesan $message, int $status): JsonResponse
    {
        $transaction = $message->transaksi->first();
        $extraction = TransactionExtractionSchema::draftFromValues(
            [
                'tanggal' => $transaction?->tanggal?->toDateString(),
                'item' => $transaction?->item,
                'jumlah' => $transaction?->jumlah === null ? null : (float) $transaction->jumlah,
                'satuan' => $transaction?->satuan,
                'harga_total' => $transaction?->harga_total,
                'jenis' => $transaction?->jenis,
                'klasifikasi' => $transaction?->klasifikasi,
            ],
            $transaction?->field_ragu ?? [],
        );

        return response()->json([
            'pesan' => [
                'id_pesan' => $message->id_pesan,
                'id_klien' => $message->id_klien,
                'transkrip' => $message->isi_teks_transkrip,
            ],
            'transaksi' => $transaction === null ? null : [
                'id_transaksi' => $transaction->id_transaksi,
                'status' => $transaction->status,
                'versi' => $transaction->versi,
                'ekstraksi' => $extraction,
            ],
            'ekstraksi_schema' => TransactionExtractionSchema::jsonSchema(),
            'transkripsi_dilakukan' => $message->tipe === 'audio',
        ], $status);
    }

    private function replayResponse(Pesan $message, string $requestHash): JsonResponse
    {
        $storedHash = $message->request_hash;

        if ($storedHash === null && $message->tipe === 'teks' && \is_string($message->isi_teks_transkrip)) {
            $storedHash = hash('sha256', "text\0".trim($message->isi_teks_transkrip));
        }

        if ($storedHash !== null && ! hash_equals($storedHash, $requestHash)) {
            return response()->json([
                'code' => 'id_klien_conflict',
                'message' => 'ID klien ini sudah digunakan untuk payload yang berbeda.',
            ], 409);
        }

        return $this->messageResponse($message, 200);
    }

    private function requestHash(StoreIntakeRequest $request, ?string $audioPath): ?string
    {
        $audio = $request->file('audio');

        if ($audio !== null) {
            if (! \is_string($audioPath)) {
                return null;
            }

            $audioHash = hash_file('sha256', $audioPath);

            return \is_string($audioHash) ? hash('sha256', "audio\0".$audioHash) : null;
        }

        return hash('sha256', "text\0".trim((string) $request->validated('text')));
    }
}
