<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\UpdateBusinessProfileRequest;
use App\Models\Pengguna;
use App\Models\Usaha;
use App\Services\Auth\AuthenticatedProfilePayload;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CurrentUserController extends Controller
{
    public function show(Request $request, AuthenticatedProfilePayload $profilePayload): JsonResponse
    {
        return response()->json($profilePayload->toArray($this->authenticatedPengguna($request)));
    }

    public function update(
        UpdateBusinessProfileRequest $request,
        AuthenticatedProfilePayload $profilePayload,
    ): JsonResponse {
        $pengguna = $this->authenticatedPengguna($request);
        $profile = $request->safe()->only(['nama_usaha', 'jenis_usaha']);

        $usaha = DB::transaction(function () use ($pengguna, $profile): Usaha {
            $usaha = $pengguna->usaha()->lockForUpdate()->firstOrFail();
            $usaha->fill($profile);
            $usaha->save();

            return $usaha;
        });

        $pengguna->setRelation('usaha', $usaha);

        return response()->json($profilePayload->toArray($pengguna));
    }

    private function authenticatedPengguna(Request $request): Pengguna
    {
        $pengguna = $request->user();
        abort_unless($pengguna instanceof Pengguna && $pengguna->status_aktif, 401);

        return $pengguna;
    }
}
