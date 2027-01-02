<?php

return [
    'session_lifetime_days' => max(1, (int) env('SORAFIN_SESSION_LIFETIME_DAYS', 30)),

    'google' => [
        'client_id' => env('GOOGLE_CLIENT_ID'),
        'jwks_url' => 'https://www.googleapis.com/oauth2/v3/certs',
        'jwks_cache_seconds' => 3600,
        'timeout_seconds' => 5,
    ],

    'consent' => [
        'version' => 'mvp-v1.0',
        'text' => 'Saya menyetujui pemrosesan data suara, teks, dan catatan transaksi saya oleh SoraFin untuk keperluan pencatatan keuangan dan penyusunan laporan sederhana. Saya memahami bahwa rekaman suara dan teks diproses melalui layanan kecerdasan buatan pihak ketiga (STT dan LLM) yang servernya dapat berada di luar negeri, berkas audio dihapus otomatis segera setelah diproses menjadi transkrip, serta saya berhak mengekspor data atau menghapus akun beserta seluruh datanya secara mandiri kapan saja sesuai ketentuan pelindungan data pribadi.',
    ],
];
