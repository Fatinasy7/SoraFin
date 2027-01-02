<?php

return [
    'default_provider' => env('SORAFIN_STT_PROVIDER', 'groq'),
    'fallback_enabled' => env('SORAFIN_STT_FALLBACK', true),
    'language' => env('SORAFIN_STT_LANGUAGE', 'id'),
    'ffprobe_binary' => env('FFPROBE_BINARY', 'ffprobe'),
    'max_duration_seconds' => 180,
    'max_size_bytes' => 25_000_000,
    'allowed_mime_types' => [
        'audio/webm',
        'audio/mp4',
    ],

    'groq' => [
        'base_url' => env('GROQ_STT_BASE_URL', 'https://api.groq.com/openai/v1'),
        'api_key' => env('GROQ_API_KEY'),
        'model' => env('GROQ_STT_MODEL', 'whisper-large-v3-turbo'),
        'timeout_seconds' => (int) env('GROQ_STT_TIMEOUT', 25),
    ],

    'openai' => [
        'base_url' => env('OPENAI_STT_BASE_URL', 'https://api.openai.com/v1'),
        'api_key' => env('OPENAI_API_KEY'),
        'model' => env('OPENAI_STT_MODEL', 'gpt-4o-mini-transcribe'),
        'timeout_seconds' => (int) env('OPENAI_STT_TIMEOUT', 30),
    ],
];
