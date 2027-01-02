<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreConsentRequest;
use App\Models\Pengguna;
use App\Services\Auth\ConsentManager;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class ConsentController extends Controller
{
    public function text(ConsentManager $consent): JsonResponse
    {
        return response()->json([
            'version' => $consent->version(),
            'text' => $consent->text(),
        ]);
    }

    public function show(Request $request, ConsentManager $consent): JsonResponse
    {
        $pengguna = $this->currentPengguna($request);

        return response()->json($this->consentResponse($consent, $pengguna));
    }

    public function store(StoreConsentRequest $request, ConsentManager $consent): JsonResponse
    {
        $pengguna = $this->currentPengguna($request);

        if ($request->validated('version') !== $consent->version()) {
            return response()->json([
                'message' => 'Versi persetujuan telah berubah. Tinjau dan setujui versi terbaru.',
                'code' => 'consent_version_mismatch',
                'consent' => [
                    'version' => $consent->version(),
                    'text' => $consent->text(),
                ],
            ], 409);
        }

        $consent->accept($pengguna);

        return response()->json($this->consentResponse($consent, $pengguna));
    }

    public function withdraw(Request $request, ConsentManager $consent): JsonResponse
    {
        $pengguna = $this->currentPengguna($request);
        $consent->withdraw($pengguna);

        return response()->json($this->consentResponse($consent, $pengguna));
    }

    private function currentPengguna(Request $request): Pengguna
    {
        $pengguna = $request->user();
        abort_unless($pengguna instanceof Pengguna && $pengguna->status_aktif, 401);

        return $pengguna;
    }

    /**
     * @return array{version: string, text: string, accepted: bool}
     */
    private function consentResponse(ConsentManager $consent, Pengguna $pengguna): array
    {
        return [
            'version' => $consent->version(),
            'text' => $consent->text(),
            'accepted' => $consent->hasActiveConsent($pengguna),
        ];
    }
}
