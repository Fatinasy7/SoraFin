<?php

namespace App\Services\STT;

use Symfony\Component\Process\Exception\ProcessStartFailedException;
use Symfony\Component\Process\Exception\ProcessTimedOutException;
use Symfony\Component\Process\Process;

class AudioDurationInspector
{
    public function durationSeconds(string $path): ?float
    {
        $binary = (string) config('sorafin_stt.ffprobe_binary', 'ffprobe');
        $process = new Process([
            $binary,
            '-v',
            'error',
            '-show_entries',
            'format=duration',
            '-of',
            'default=noprint_wrappers=1:nokey=1',
            $path,
        ]);
        $process->setTimeout(10);

        try {
            $process->run();
        } catch (ProcessStartFailedException|ProcessTimedOutException) {
            return null;
        }

        if (! $process->isSuccessful()) {
            return null;
        }

        $duration = trim($process->getOutput());

        if ($duration === '' || ! is_numeric($duration)) {
            return null;
        }

        $seconds = (float) $duration;

        return is_finite($seconds) && $seconds >= 0 ? $seconds : null;
    }
}
