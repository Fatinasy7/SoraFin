# Status Implementasi Backend CatatSuara

**Tanggal audit:** 13 Desember 2026
**Cakupan:** kondisi repository saat ini dibandingkan dengan backlog pada [tasks.md](./tasks.md) dan requirement pada [PRODUCT-REQUIREMENTS.md](../PRODUCT-REQUIREMENTS.md).

## Ringkasan

Repository sudah memiliki kerangka Laravel 13 dan halaman demo SoraFin, tetapi belum memiliki backend produk CatatSuara. Belum ada API produk, autentikasi/consent aplikasi, pemrosesan audio di server, ledger transaksi, atau laporan yang dibuat dari data tersimpan.

Halaman demo sudah memiliki interaksi sisi browser. Data transaksi berasal dari array JavaScript dan hanya hidup selama sesi halaman; pengenalan suara menggunakan Web Speech API browser, ekspor CSV dan dialog cetak juga dibuat di sisi klien. Hal-hal ini bukan bukti bahwa data dikirim atau disimpan oleh backend.

## Yang sudah tersedia

| Area | Kondisi yang ditemukan |
|---|---|
| Baseline aplikasi | Laravel `^13.17`, PHP `^8.3`, Blade, Vite, dan Tailwind CSS tersedia. |
| Route | Hanya route `GET /`, yang merender halaman `welcome`. Tidak ditemukan route API produk. |
| Model dan skema dasar | Model `User` Laravel serta migration untuk `users`, `password_reset_tokens`, `sessions`, `cache`, dan `jobs` tersedia. Belum ada model atau tabel transaksi, profil usaha, consent, maupun laporan. |
| Demo UI | Halaman menampilkan dashboard, transaksi, input teks/suara, dan laporan demo. JavaScript mengelola transaksi dalam memori browser; aksi simpan, hapus, profil, dan pengaturan menyatakan hasilnya hanya untuk sesi demo. |
| Pengujian | Ada satu feature test untuk konten halaman dan satu unit test contoh. Suite saat audit lulus: 2 tes, 8 assertion. |

Komponen Laravel bawaan tersebut dapat menjadi fondasi teknis, tetapi tidak berarti autentikasi produk, kepemilikan data, ataupun fitur pembukuan sudah selesai.

## Yang belum dikerjakan

| Backlog | Status audit | Catatan |
|---|---|---|
| BE-00 — Baseline dan keputusan lintas tim | **Sebagian** | Versi framework dan kondisi repository sudah dapat dikonfirmasi. Keputusan produk/arsitektur yang tercantum di bawah masih terbuka. |
| BE-01 — Kontrak API dan model data | **Belum dimulai** | Belum ada kontrak API atau schema data bisnis yang disetujui. |
| BE-02 — Autentikasi, sesi, dan consent | **Belum dimulai** | Infrastruktur Laravel dasar tersedia; route dan alur autentikasi/consent CatatSuara belum ada. |
| BE-03 — Penerimaan teks/audio | **Belum dimulai** | Tidak ada endpoint intake, validasi upload, atau penyimpanan audio privat. Pengenalan suara demo dilakukan browser, bukan backend. |
| BE-04 — STT dan ekstraksi draft | **Belum dimulai** | Tidak ditemukan integrasi provider STT/LLM atau validasi schema hasil ekstraksi. |
| BE-05 — Konfirmasi dan ledger | **Belum dimulai** | Tidak ada alur draft/konfirmasi dan penyimpanan transaksi bisnis di database. |
| BE-06 — API ledger/dashboard | **Belum dimulai** | Tidak ada endpoint atau agregasi dashboard berbasis data pengguna. |
| BE-07 — Laporan | **Belum dimulai** | Tidak ada generator laporan server; fitur demo hanya ekspor CSV dan membuka dialog cetak browser. |
| BE-08 — Ekspor, penghapusan, privasi, retensi | **Belum dimulai** | Tidak ditemukan implementasi pengelolaan data akun atau kebijakan retensi aplikasi. |
| BE-09 — Error, keamanan, observabilitas | **Belum dimulai** | Standar error dan observabilitas khusus API produk belum tersedia. |
| BE-10 — Integrasi, performa, kesiapan pilot | **Belum dimulai** | Belum dapat diverifikasi sebelum alur backend inti tersedia. |
| BE-11 — Entitlement/monetisasi | **Belum dimulai; bersyarat** | Menunggu keputusan apakah monetisasi masuk scope dan matriks paket disetujui. |

Status di atas adalah hasil inspeksi repository, bukan klaim bahwa pekerjaan di luar repository tidak pernah dilakukan.

## Keputusan yang menghambat implementasi fitur

Sebelum menetapkan kontrak atau schema yang bergantung padanya, perlu ada keputusan yang disetujui oleh pemilik terkait:

- SRS final dan scope MVP, termasuk apakah akun dan consent wajib untuk peluncuran.
- Kontrak API, versi, format error, serta koordinasi perubahan dengan Frontend.
- Database, autentikasi, kepemilikan data, backup, retensi, dan kontrol enkripsi.
- Provider/model STT dan LLM, lokasi pemrosesan, timeout/retry, biaya, serta penghapusan audio.
- Penyelarasan batas audio: pitch deck menyebut 3 menit, sementara SRS lama menyebut 60 detik.
- Aturan timezone, periode, mata uang, pembulatan, dan perhitungan laporan.
- Keputusan Product/ahli tentang format laporan dan klaim SAK EMKM/KUR.
- Keputusan apakah entitlement dan pembayaran termasuk scope.

Dokumen pendukung dan pemilik keputusan belum tersedia di repository. Jangan menganggap pilihan teknis atau target pitch deck sebagai keputusan final.

## Urutan tindak lanjut

1. Tutup BE-00 bersama Product dan Frontend: dapatkan SRS final serta keputusan baseline yang diperlukan.
2. Kerjakan BE-01 sebagai kontrak API dan model data yang disepakati bersama Frontend.
3. Lanjutkan BE-02 sampai BE-09 sesuai dependensi di [tasks.md](./tasks.md), dengan tes pada setiap perilaku yang dibangun.
4. Ukur target akurasi, durasi laporan, dan kesiapan pilot dengan dataset serta kondisi uji yang disetujui; jangan mengklaim target tercapai tanpa hasil ukur.

## Verifikasi saat audit

- `php artisan route:list --except-vendor --no-ansi`: satu route aplikasi, `GET /`.
- `php artisan test`: lulus, 2 tes dan 8 assertion.

Hasil ini hanya merekam kondisi saat audit dan perlu diperbarui ketika implementasi atau keputusan produk berubah.
