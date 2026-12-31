<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\GoogleLoginRequest;
use App\Models\Pengguna;
use App\Models\Sesi;
use App\Models\Usaha;
use App\Services\Auth\AccountLinkConflict;
use App\Services\Auth\ConsentManager;
use App\Services\Auth\GoogleIdentity;
use App\Services\Auth\GoogleIdentityVerifierInterface;
use App\Services\Auth\GoogleVerificationUnavailable;
use App\Services\Auth\InvalidGoogleCredential;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class AuthController extends Controller
{
    public function google(
        GoogleLoginRequest $request,
        GoogleIdentityVerifierInterface $verifier,
        ConsentManager $consent,
    ): JsonResponse {
        try {
            $identity = $verifier->verify($request->validated('credential'));
        } catch (InvalidGoogleCredential) {
            return response()->json([
                'message' => 'Credential Google tidak valid.',
                'code' => 'invalid_google_credential',
            ], 401);
        } catch (GoogleVerificationUnavailable) {
            return response()->json([
                'message' => 'Verifikasi Google sedang tidak tersedia.',
                'code' => 'google_auth_unavailable',
            ], 503);
        }

        $consentAccepted = $request->boolean('consent_accepted');

        if ($consentAccepted && $request->validated('consent_version') !== $consent->version()) {
            return response()->json([
                'message' => 'Versi persetujuan telah berubah. Tinjau dan setujui versi terbaru.',
                'code' => 'consent_version_mismatch',
                'consent' => [
                    'version' => $consent->version(),
                    'text' => $consent->text(),
                ],
            ], 409);
        }

        try {
            $pengguna = $this->findOrCreatePengguna($identity, $request, $consent, $consentAccepted);
        } catch (QueryException $exception) {
            try {
                $pengguna = $this->findExistingPengguna($identity);
            } catch (AccountLinkConflict) {
                return $this->accountLinkConflictResponse();
            }

            if ($pengguna === null) {
                throw $exception;
            }
        } catch (AccountLinkConflict) {
            return $this->accountLinkConflictResponse();
        }

        if ($pengguna->google_id !== $identity->subject) {
            return $this->accountLinkConflictResponse();
        }

        if (! $pengguna->status_aktif) {
            return response()->json([
                'message' => 'Akun tidak aktif.',
                'code' => 'account_inactive',
            ], 403);
        }

        if ($consentAccepted && ! $consent->hasActiveConsent($pengguna)) {
            $consent->accept($pengguna);
        }

        $token = bin2hex(random_bytes(32));
        $expiresAt = now()->addDays((int) config('sorafin_auth.session_lifetime_days', 30));

        $session = Sesi::query()->create([
            'id_pengguna' => $pengguna->id_pengguna,
            'token_hash' => hash('sha256', $token),
            'dibuat_pada' => now(),
            'kedaluwarsa_pada' => $expiresAt,
        ]);

        return response()->json([
            'access_token' => $token,
            'token_type' => 'Bearer',
            'expires_at' => $session->kedaluwarsa_pada?->toIso8601String(),
            'pengguna' => [
                'id_pengguna' => $pengguna->id_pengguna,
                'nama' => $pengguna->nama,
                'peran' => $pengguna->peran,
            ],
            'consent' => [
                'version' => $consent->version(),
                'text' => $consent->text(),
                'accepted' => $consent->hasActiveConsent($pengguna),
            ],
        ]);
    }

    public function logout(Request $request): JsonResponse
    {
        $session = $request->attributes->get('pengguna_session');
        abort_unless($session instanceof Sesi, 401);

        $session->forceFill(['dicabut_pada' => now()])->saveQuietly();

        return response()->json(['message' => 'Sesi pada perangkat ini telah dicabut.']);
    }

    public function logoutAll(Request $request): JsonResponse
    {
        $pengguna = $request->user();
        abort_unless($pengguna instanceof Pengguna && $pengguna->status_aktif, 401);

        Sesi::query()
            ->where('id_pengguna', $pengguna->id_pengguna)
            ->whereNull('dicabut_pada')
            ->update([
                'dicabut_pada' => now(),
                'updated_at' => now(),
            ]);

        return response()->json(['message' => 'Semua sesi telah dicabut.']);
    }

    private function findOrCreatePengguna(
        GoogleIdentity $identity,
        GoogleLoginRequest $request,
        ConsentManager $consent,
        bool $consentAccepted,
    ): Pengguna {
        $pengguna = $this->findExistingPengguna($identity);

        if ($pengguna !== null) {
            if ($pengguna->google_id !== $identity->subject) {
                if ($pengguna->google_id !== null) {
                    throw new AccountLinkConflict;
                }

                $pengguna->google_id = $identity->subject;
                $pengguna->save();
            }

            return $pengguna;
        }

        if (! $consentAccepted) {
            throw ValidationException::withMessages([
                'consent_accepted' => 'Persetujuan aktif wajib diberikan sebelum membuat akun baru.',
            ]);
        }

        $namaUsaha = trim((string) $request->validated('nama_usaha'));
        $jenisUsaha = trim((string) $request->validated('jenis_usaha'));

        if ($namaUsaha === '' || $jenisUsaha === '') {
            throw ValidationException::withMessages([
                'nama_usaha' => 'Nama usaha dan jenis usaha wajib diisi saat membuat akun baru.',
            ]);
        }

        return DB::transaction(function () use ($identity, $namaUsaha, $jenisUsaha, $consent): Pengguna {
            $usaha = Usaha::query()->create([
                'nama_usaha' => $namaUsaha,
                'jenis_usaha' => $jenisUsaha,
            ]);

            $pengguna = Pengguna::query()->create([
                'id_usaha' => $usaha->id_usaha,
                'email_terenkripsi' => $identity->email,
                'email_hash' => hash('sha256', $identity->email),
                'google_id' => $identity->subject,
                'nama' => $identity->name !== '' ? $identity->name : explode('@', $identity->email, 2)[0],
                'peran' => 'pemilik',
                'status_aktif' => true,
            ]);

            $consent->accept($pengguna);

            return $pengguna;
        });
    }

    private function findExistingPengguna(GoogleIdentity $identity): ?Pengguna
    {
        $byGoogleId = Pengguna::query()
            ->where('google_id', $identity->subject)
            ->first();

        $byEmail = Pengguna::query()
            ->where('email_hash', hash('sha256', $identity->email))
            ->first();

        if (
            $byGoogleId !== null
            && $byEmail !== null
            && $byGoogleId->id_pengguna !== $byEmail->id_pengguna
        ) {
            throw new AccountLinkConflict;
        }

        return $byGoogleId ?? $byEmail;
    }

    private function accountLinkConflictResponse(): JsonResponse
    {
        return response()->json([
            'message' => 'Akun Google tidak dapat ditautkan ke akun ini.',
            'code' => 'account_link_conflict',
        ], 409);
    }
}
