# SoraFin

SoraFin adalah proyek Laravel 13 untuk MVP CatatSuara. Repository berisi UI Blade/JavaScript dengan integrasi bertahap API autentikasi/consent, intake teks/audio, konfirmasi, ledger, dan ringkasan dashboard; data demo tetap terpisah dari data server. Implementasi Frontend Tahap 1–5 tersedia, tetapi login Google live, uji API end-to-end/staging, laporan server, ekspor/penghapusan akun, dan retensi data masih perlu diselesaikan. CSV dan cetak masih diproses di sisi klien, bukan laporan server; lihat [status backend](backend-guide/STATUS-BACKEND.md) dan [panduan Frontend](frontend-guide/tasks.md).

## Panduan

- [Menjalankan proyek secara lokal dengan Laragon](PANDUAN-LARAGON.md)
- [Penggunaan aplikasi dan informasi akun](PANDUAN-PENGGUNAAN.md)

## Requirement dan panduan tim

- [Product requirements SoraFin/CatatSuara](PRODUCT-REQUIREMENTS.md)
- [Panduan kerja Backend](backend-guide/tasks.md)
- [ToDo Backend Fatin](backend-guide/TO-DO-FATIN.md)
- [Panduan kerja Frontend](frontend-guide/tasks.md)

## Teknologi

- PHP 8.3 atau lebih baru
- Laravel 13
- MySQL/MariaDB (untuk konfigurasi Laragon di panduan instalasi)
- Node.js dan npm untuk membangun aset frontend
