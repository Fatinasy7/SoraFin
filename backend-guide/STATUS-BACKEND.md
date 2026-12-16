# Status Implementasi Backend CatatSuara

**Tanggal audit:** 16 Desember 2026
**Cakupan:** kondisi repository saat ini dibandingkan dengan backlog pada [tasks.md](./tasks.md) dan requirement pada [PRODUCT-REQUIREMENTS.md](../PRODUCT-REQUIREMENTS.md).

## Ringkasan

Repository memiliki kerangka Laravel 13 dan halaman demo SoraFin. Backend MVP memiliki skema inti, intake teks/audio, STT Groq dengan fallback OpenAI, ekstraksi transaksi melalui LLM, serta alur draft dan konfirmasi. Autentikasi masih terbatas pada validasi bearer token sesi yang hash-nya tersimpan; penerbitan sesi, login, dan consent belum tersedia. API ledger/dashboard dan laporan server juga belum diintegrasikan.

Halaman demo sudah memiliki interaksi sisi browser. Data transaksi berasal dari array JavaScript dan hanya hidup selama sesi halaman; pengenalan suara menggunakan Web Speech API browser, ekspor CSV dan dialog cetak juga dibuat di sisi klien. Hal-hal ini bukan bukti bahwa data dikirim atau disimpan oleh backend.

## Yang sudah tersedia

| Area | Kondisi yang ditemukan |
|---|---|
| Baseline aplikasi | Laravel `^13.17`, PHP `^8.3`, Blade, Vite, dan Tailwind CSS tersedia. |
| Route | Route `GET /` dan empat route API untuk intake serta aksi draft transaksi tersedia. |
| Model dan skema dasar | Sembilan migration/model domain tersedia: `usaha`, `pengguna`, `persetujuan`, `sesi`, `pesan`, `transaksi`, `audit_log`, `preferensi_klasifikasi`, dan `laporan`. Scaffold `User` Laravel tetap terpisah/tidak dipakai oleh domain SoraFin. |
| Demo UI | Halaman menampilkan dashboard, transaksi, input teks/suara, dan laporan demo. JavaScript mengelola transaksi dalam memori browser; aksi simpan, hapus, profil, dan pengaturan menyatakan hasilnya hanya untuk sesi demo. |
| Pengujian | Suite mencakup halaman demo, intake, idempotensi, fallback STT, penghapusan audio, ekstraksi LLM, dan aksi konfirmasi. Verifikasi terbaru: 22 tes lulus, 115 assertion. |

Komponen Laravel bawaan tersebut dapat menjadi fondasi teknis, tetapi tidak berarti autentikasi produk, kepemilikan data, ataupun fitur pembukuan sudah selesai.

## Yang belum dikerjakan

| Backlog | Status audit | Catatan |
|---|---|---|
| BE-00 — Baseline dan keputusan lintas tim | **Sebagian** | Backend mengonfirmasi Laravel 13 + Blade/Vite, batas audio 180 detik/25.000.000 byte/MIME WebM atau MP4, autentikasi dan consent wajib sebelum rilis, serta LLM Groq sebagai default sementara. SRS final dan persetujuan Product/Frontend masih diperlukan. |
| BE-01 — Kontrak API dan model data | **Sebagian** | Sembilan tabel/model inti dan kontrak JSON ekstraksi awal tersedia. Draft route, request/response, idempotensi, status, dan error dicatat dalam [API-CONTRACT.md](./API-CONTRACT.md); signoff lintas tim dan keputusan TBD masih diperlukan. |
| BE-02 — Autentikasi, sesi, dan consent | **Sebagian** | Route API memeriksa bearer token terhadap hash sesi, masa berlaku, pencabutan, dan status pengguna. Login/penerbitan sesi serta alur consent belum tersedia. |
| BE-03 — Penerimaan teks/audio | **Sebagian** | Endpoint menerima teks/audio, membatasi byte dan MIME di server, dan memeriksa durasi menggunakan ffprobe. Jika ffprobe tidak tersedia, audio ditolak dengan error yang jelas. |
| BE-04 — STT dan ekstraksi draft | **Sebagian** | Intake audio memanggil Groq dengan fallback OpenAI dan menghapus file sementara. `TransactionExtractor` memanggil LLM, memakai `TransactionExtractionSchema`, preferensi klasifikasi, tanggal hari ini, dan penanda field kosong/ragu. Suite tes kini lulus; keputusan provider/biaya dan pengujian akurasi produk masih perlu ditutup. |
| BE-05 — Konfirmasi dan ledger | **Sebagian** | Draft dapat diubah, disimpan, atau dibatalkan dengan audit log; koreksi klasifikasi memperbarui preferensi. |
| BE-06 — API ledger/dashboard | **Belum dimulai** | Tidak ada endpoint atau agregasi dashboard berbasis data pengguna. |
| BE-07 — Laporan | **Belum dimulai** | Tidak ada generator laporan server; fitur demo hanya ekspor CSV dan membuka dialog cetak browser. |
| BE-08 — Ekspor, penghapusan, privasi, retensi | **Belum dimulai** | Tidak ditemukan implementasi pengelolaan data akun atau kebijakan retensi aplikasi. |
| BE-09 — Error, keamanan, observabilitas | **Belum dimulai** | Standar error dan observabilitas khusus API produk belum tersedia. |
| BE-10 — Integrasi, performa, kesiapan pilot | **Belum dimulai** | Belum dapat diverifikasi sebelum alur backend inti tersedia. |
| BE-11 — Entitlement/monetisasi | **Belum dimulai; bersyarat** | Menunggu keputusan apakah monetisasi masuk scope dan matriks paket disetujui. |

Status di atas adalah hasil inspeksi repository, bukan klaim bahwa pekerjaan di luar repository tidak pernah dilakukan.

## Keputusan yang menghambat implementasi fitur

Sebelum menetapkan kontrak atau schema yang bergantung padanya, perlu ada keputusan yang disetujui oleh pemilik terkait:

- SRS final dan scope MVP. Scope auth/consent dikonfirmasi wajib sebelum rilis, tetapi metode dan copy belum disetujui.
- Signoff kontrak API, versi, contoh integrasi, dan koordinasi perubahan dengan Frontend; standardisasi error dijadwalkan pada BE-09.
- Database, autentikasi, kepemilikan data, backup, retensi, dan kontrol enkripsi.
- Provider/model STT final dan LLM, lokasi pemrosesan, timeout/retry, biaya, serta penghapusan/retensi audio dan transcript. Default LLM Groq saat ini hanya sementara.
- SRS final perlu diselaraskan dengan batas audio Backend yang dikonfirmasi: 3 menit, 25.000.000 byte desimal, MIME `audio/webm`/`audio/mp4`; SRS lama menyebut 60 detik.
- Aturan timezone, periode, mata uang, pembulatan, dan perhitungan laporan.
- Keputusan Product/ahli tentang format laporan dan klaim SAK EMKM/KUR.
- Keputusan apakah entitlement dan pembayaran termasuk scope.

Dokumen pendukung dan pemilik keputusan belum tersedia di repository. Jangan menganggap pilihan teknis atau target pitch deck sebagai keputusan final.

## Urutan tindak lanjut

1. Tutup sisa BE-00 bersama Product dan Frontend: finalisasi SRS, provider, privasi, dan keputusan produk yang masih TBD.
2. Review/sign off draft [API-CONTRACT.md](./API-CONTRACT.md) bersama Frontend dan Product; catat perubahan kontrak sebelum BE-02.
3. Lengkapi BE-02: alur penerbitan/pencabutan sesi, login, dan consent sesuai keputusan produk.
4. Lanjutkan BE-06 sampai BE-10 sesuai dependensi di [tasks.md](./tasks.md), dengan tes pada setiap perilaku yang dibangun.
5. Ukur target akurasi, durasi laporan, dan kesiapan pilot dengan dataset serta kondisi uji yang disetujui; jangan mengklaim target tercapai tanpa hasil ukur.

## Verifikasi

- `php artisan route:list --except-vendor --no-ansi`: lima route aplikasi, termasuk empat route API.
- `php artisan test`: lulus, 22 tes dan 115 assertion.
- `php artisan migrate:status` belum dapat dijalankan pada database lokal karena file `database/database.sqlite` belum tersedia; migrasi tetap dijalankan oleh feature tests menggunakan SQLite in-memory.

Durasi hanya dapat diperiksa jika executable ffprobe tersedia pada server; validasi tidak memakai durasi yang dikirim klien. Batas ukuran memakai byte desimal `25_000_000`, dan MIME yang diterima adalah `audio/webm` serta `audio/mp4`. Kode yang belum di-commit dan keberadaan tes tidak membuktikan kesiapan rilis. Hasil audit dan verifikasi perlu diperbarui ketika implementasi atau keputusan produk berubah.
