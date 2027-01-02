<?php

namespace App\Http\Requests;

use App\Services\STT\AudioDurationInspector;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\Validator;

class StoreIntakeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'id_klien' => ['required', 'string', 'max:100'],
            'audio' => ['nullable', 'file'],
            'text' => ['nullable', 'string', 'max:10000'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $audio = $this->file('audio');
            $text = $this->input('text');
            $hasAudio = $audio instanceof UploadedFile;
            $hasText = \is_string($text) && trim($text) !== '';

            if ($hasAudio === $hasText) {
                $validator->errors()->add('input', 'Kirim tepat satu input: audio atau teks.');
            }

            if (! $hasAudio || $validator->errors()->has('audio')) {
                return;
            }

            $size = $audio->getSize();
            $maxSize = (int) config('sorafin_stt.max_size_bytes', 25_000_000);

            if ($size === false || $size > $maxSize) {
                $validator->errors()->add('audio', "Ukuran audio maksimal {$maxSize} byte.");

                return;
            }

            $mimeType = $audio->getMimeType();
            $allowedMimeTypes = (array) config('sorafin_stt.allowed_mime_types', []);

            if (! \is_string($mimeType) || ! \in_array($mimeType, $allowedMimeTypes, true)) {
                $validator->errors()->add('audio', 'Format audio harus WebM Opus atau MP4/AAC.');

                return;
            }

            $path = $audio->getRealPath();
            $duration = \is_string($path) ? app(AudioDurationInspector::class)->durationSeconds($path) : null;

            if ($duration === null) {
                $validator->errors()->add('audio', 'Pemeriksaan durasi audio tidak tersedia; coba lagi setelah layanan validasi aktif.');

                return;
            }

            $maxDuration = (int) config('sorafin_stt.max_duration_seconds', 180);

            if ($duration > $maxDuration) {
                $validator->errors()->add('audio', "Durasi audio maksimal {$maxDuration} detik.");
            }
        });
    }
}
