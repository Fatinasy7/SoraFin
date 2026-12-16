# Product Requirements — SoraFin (CatatSuara)

**Status:** Draft turunan dari Pitch Deck SoraFin – Nexus Lab dan SRS CatatSuara  
**Pemilik persetujuan:** Product/System Analyst bersama Backend dan Frontend  
**Terakhir diselaraskan:** 2026-12-16

Dokumen ini menjelaskan **fitur yang harus disediakan produk dan kriteria penerimaannya**. Dokumen ini berbeda dari daftar pekerjaan: cara membangun fitur ada di backlog [Backend](./backend-guide/tasks.md) dan [Frontend](./frontend-guide/tasks.md).

Dokumen ini adalah ringkasan requirement bersama, bukan pengganti SRS lengkap. SRS terlampir belum tersimpan di repository ini. Setelah versi SRS disetujui tersedia di repo, catat versinya di bawah dan selaraskan requirement yang bertentangan.

> **[MENUNGGU FILE PENDUKUNG: SRS CatatSuara versi final yang disetujui]**  
> - Lokasi dokumen di repository: `[isi]`  
> - Versi/tanggal persetujuan: `[isi]`  
> - Pemilik dokumen: `[isi]`

### Catatan keputusan BE-00 (16 Desember 2026)

Keputusan berikut dikonfirmasi Backend untuk baseline MVP, tetapi masih perlu dicocokkan dengan SRS final dan review Product/Frontend:

- Pertahankan Laravel 13, PHP 8.3+, Blade/Vite; tidak melakukan migrasi Vue pada tahap ini.
- Batas audio kontrak backend: 180 detik, 25.000.000 byte desimal, MIME `audio/webm` atau `audio/mp4`. SRS lama yang menyebut 60 detik perlu diselaraskan.
- Autentikasi dan consent wajib tersedia sebelum rilis; metode login, masa sesi, dan teks/versi consent belum diputuskan.
- Default LLM Groq `llama-3.1-8b-instant` hanya sementara. Provider/model final belum disetujui.
- Transcript saat ini disimpan di database dan dikembalikan pada respons intake; masa retensi/penghapusan dan kebutuhan UI masih TBD.
- Error API didokumentasikan sesuai implementasi sekarang; standardisasi format ditunda ke BE-09.

Draft kontrak endpoint dan perilaku yang terimplementasi ada di [API-CONTRACT.md](./backend-guide/API-CONTRACT.md). Dokumen ini tetap berstatus draft sampai SRS final dan persetujuan lintas tim tersedia.

## 1. Ringkasan produk

SoraFin/CatatSuara adalah aplikasi pembukuan **web-first, mobile-first** untuk UMKM. Pengguna merekam suara atau memasukkan teks transaksi, meninjau hasil ekstraksi dalam kartu konfirmasi, lalu menyimpan transaksi ke ledger. Data ledger digunakan untuk menampilkan ringkasan usaha dan membuat laporan.

### Pengguna dan konteks

- **Pengguna sasaran:** pemilik usaha mikro, misalnya pedagang pasar, warung, penjual online, dan jasa rumahan.
- **Kanal MVP:** PWA yang diakses lewat URL browser; WhatsApp bukan kanal input utama.
- **Pilot yang direncanakan:** 20–30 UMKM selama empat minggu. Validasi 25 responden sebelumnya adalah validasi minat/prototipe, bukan hasil retensi pilot.
- **Tim pada pitch deck:** Fatin Asyifa Nurrizky JenPutri — CEO/Backend; Fitozulhian Jabatami — CTO/Frontend; Caryksha Aulia Putri — CPO/System Analyst/QA. Penugasan aktual tetap dikonfirmasi oleh tim.

## 2. Scope MVP

Pitch deck menetapkan empat kelompok fitur inti:

1. Rekaman suara dan Speech-to-Text (STT).
2. Kartu konfirmasi visual untuk memeriksa/mengoreksi hasil.
3. Klasifikasi transaksi usaha vs pribadi.
4. Dashboard dan laporan PDF laba-rugi.

Input teks alternatif juga muncul pada SRS. Autentikasi dan consent dikonfirmasi sebagai prasyarat sebelum rilis; detail implementasi dan kebijakannya tetap harus disepakati. Jangan menganggap fitur-fitur tersebut selesai hanya karena belum disebut di empat headline fitur pitch deck.

## 3. Kebutuhan fungsional

| ID | Fitur/requirement | Kriteria penerimaan | Prioritas/status | Implementasi |
|---|---|---|---|---|
| PR-F01 | Merekam dan mengirim voice note dari browser | Pengguna dapat memulai, menghentikan, membatalkan, melihat durasi, dan mengirim audio berdurasi maksimum **3 menit**, ukuran maksimum **25.000.000 byte desimal**, dengan MIME `audio/webm` atau `audio/mp4`. Izin mikrofon diminta setelah tindakan pengguna. Format/ukuran/durasi yang tidak didukung ditolak dengan pesan yang dapat ditindaklanjuti. | MVP; batas audio dikonfirmasi Backend 2026-12-16, menunggu penyelarasan SRS | BE-03, FE-03 |
| PR-F02 | Menerima input teks sebagai alternatif | Pengguna dapat mengetik deskripsi transaksi dan mengirimkannya ke proses ekstraksi tanpa mengunggah audio. | MVP menurut kebutuhan SRS; konfirmasi final scope diperlukan | BE-03, BE-04, FE-03 |
| PR-F03 | Mentranskripsikan dan mengekstrak transaksi | Input suara ditranskripsikan ke Bahasa Indonesia, lalu sistem menghasilkan draft terstruktur yang setidaknya dapat mewakili tanggal, item/deskripsi, jumlah, nominal, pemasukan/pengeluaran, serta klasifikasi usaha/pribadi. Field yang tidak dapat diketahui harus ditandai untuk koreksi, bukan ditebak. | MVP; pemilihan provider/model menunggu keputusan | BE-04, FE-04 |
| PR-F04 | Meninjau dan mengoreksi draft | Kartu konfirmasi menampilkan hasil ekstraksi. Pengguna dapat menyimpan setelah konfirmasi, mengoreksi angka/kategori, atau membatalkan. Pembatalan tidak membuat transaksi ledger. Target pitch deck: pengguna dapat mengoreksi angka/kategori dengan satu sentuhan; metode uji usability harus dicatat. | MVP | BE-05, FE-05 |
| PR-F05 | Mengklasifikasi transaksi usaha/pribadi | Sistem memberi klasifikasi awal yang bisa dikoreksi pengguna. Target pitch deck adalah akurasi awal **>85%** pada dataset uji berlabel yang disepakati. Koreksi pengguna tidak boleh ditimpa diam-diam. | MVP; target belum terbukti | BE-05, FE-05 |
| PR-F06 | Menyimpan dan menampilkan ledger/dashboard | Hanya transaksi yang dikonfirmasi masuk ke ledger. Pengguna dapat melihat transaksi miliknya dan ringkasan berdasarkan periode; data akun lain tidak dapat diakses. Definisi saldo, laba, periode, timezone, dan pembulatan ditetapkan pada aturan bisnis/API contract. | MVP; aturan hitung masih perlu disepakati | BE-05, BE-06, FE-06 |
| PR-F07 | Menghasilkan laporan | MVP menghasilkan laporan PDF laba-rugi dari transaksi terkonfirmasi. Pitch deck menyebut laporan laba-rugi, arus kas, dan rekap SAK EMKM siap KUR; isi final, format, serta batas klaim harus disetujui Product/ahli. Target pitch deck untuk unduhan PDF: **<30 detik** pada kondisi uji yang dicatat. | PDF laba-rugi MVP; detail arus kas/SAK EMKM perlu konfirmasi | BE-07, FE-07 |
| PR-F08 | Mengelola akun dan consent | Sebelum rilis, pengguna dapat masuk/keluar sesuai metode yang disetujui, menyetujui pemrosesan data secara eksplisit, dan hanya mengakses data miliknya. Metode login, masa sesi, teks/versi consent, serta retensi ditetapkan sebelum implementasi. | Wajib sebelum rilis; keputusan scope dikonfirmasi Backend 2026-12-16, detail produk masih menunggu persetujuan | BE-02, BE-08, FE-02, FE-08 |
| PR-F09 | Menyediakan entitlement paket | Jika monetisasi diaktifkan, akses freemium, bundle laporan KUR, dan lisensi B2B mengikuti matriks fitur yang disetujui. Tidak boleh menyatakan pembayaran berhasil sebelum integrasi pembayaran benar-benar tersedia. | Sesudah/menjelang komersialisasi; detail belum final | BE-11, FE-11 |

## 4. Kebutuhan kualitas dan operasional

| ID | Requirement | Kriteria / cara verifikasi | Status |
|---|---|---|---|
| PR-NF01 | Mobile-first dan PWA | Alur inti dapat digunakan melalui browser ponsel. Manifest, installability, dan service worker diverifikasi pada matriks browser/perangkat yang disetujui. Baseline MVP saat ini tetap Laravel 13 + Blade/Vite tanpa migrasi Vue; kemampuan PWA dan matriks perangkat masih perlu diuji. | Target produk; migrasi Vue tidak termasuk baseline saat ini |
| PR-NF02 | Privasi dan keamanan | Audio, transcript, token, dan data keuangan tidak ditulis ke log secara tidak perlu; upload bersifat privat; endpoint memvalidasi input dan memeriksa kepemilikan akun. Rahasia disimpan dalam konfigurasi rahasia, bukan source/prompt. | Wajib untuk implementasi; detail kontrol perlu ADR |
| PR-NF03 | Akurasi dan transparansi AI | Output STT/LLM divalidasi terhadap schema. Hasil yang ambigu tetap ditampilkan sebagai draft dan membutuhkan koreksi/konfirmasi pengguna. Ukur akurasi klasifikasi terhadap dataset uji yang terdokumentasi. | Wajib; target klasifikasi >85% dari deck |
| PR-NF04 | Kinerja laporan | Ukur durasi dari permintaan laporan sampai file siap diunduh pada data dan lingkungan uji yang dicatat. Target deck <30 detik. | Target; hasil belum tersedia |
| PR-NF05 | Ketahanan terhadap retry/error | Kegagalan provider, jaringan, atau pengiriman ulang tidak boleh menghasilkan transaksi ganda. Pesan error aman dan memberi tindakan berikutnya kepada pengguna. | Wajib untuk alur MVP; detail status/idempotensi di API contract |
| PR-NF06 | Kesiapan pilot | Uji alur end-to-end dengan cohort 20–30 UMKM selama empat minggu. Catat keberhasilan alur, error, usability, konversi, dan biaya akuisisi bila instrumentasi/consent disetujui. Jangan klaim retensi tanpa pengukuran longitudinal. | Roadmap pitch deck; rencana operasional perlu pemilik |

## 5. Batas scope dan asumsi

### Ditunda/tidak termasuk MVP menurut pitch deck

- OCR foto nota.
- Multi-user/karyawan.
- Speech-to-text dialek daerah.
- WhatsApp sebagai kanal input utama.

SRS juga menyebut beberapa kebutuhan fase lanjutan seperti Web Push dan integrasi WhatsApp opsional. Prioritas akhirnya perlu diselaraskan dengan roadmap terbaru sebelum tugas fase lanjutan dibuat.

### Asumsi bisnis yang bukan spesifikasi teknis aktif

Pitch deck menyebut harga simulasi: Rp20.000/bulan untuk analisis mendalam dan ekspor Excel tanpa watermark, Rp15.000 per bundle laporan enam bulan, dan Rp500.000/tahun per kelompok B2B. Biaya API serta proyeksi pendapatan/EBITDA juga berupa simulasi. Jangan membangun harga aktif, pembayaran, atau hak paket hanya dari angka tersebut.

## 6. Keputusan yang harus ditutup sebelum kontrak final

1. **Durasi audio:** Backend mengonfirmasi maksimum 3 menit, 25.000.000 byte desimal, MIME `audio/webm`/`audio/mp4` pada 2026-12-16. SRS lama yang menyebut 60 detik perlu diselaraskan dan disahkan pemilik dokumen.
2. **Stack:** Backend menetapkan Laravel 13 + Blade/Vite sebagai baseline MVP tanpa migrasi Vue saat ini. Pitch deck lama menargetkan Laravel 12 + Vue.js; catat keputusan ini pada SRS/arsitektur dan minta review Frontend/Product.
3. **Provider AI dan biaya:** konfigurasi STT saat ini memakai Groq dengan fallback OpenAI; keputusan provider/model, timeout/retry, lokasi pemrosesan, biaya, dan retensi masih memerlukan persetujuan. LLM Groq `llama-3.1-8b-instant` adalah default sementara, bukan pilihan final.
4. **Database dan keamanan:** pilih database, aturan kepemilikan data, backup, retensi, serta strategi enkripsi berdasarkan keputusan teknis/legal.
5. **Kontrak produk:** tetapkan schema ekstraksi, klasifikasi/kategori, perhitungan laporan, timezone, mata uang, format PDF, dan kode error.
6. **Akun dan privasi:** autentikasi dan consent wajib sebelum rilis; tetapkan metode login, siklus hidup sesi, ekspor/hapus akun, teks consent, serta kebijakan retensi yang telah ditinjau pihak berwenang. Transcript saat ini disimpan dan dikembalikan pada respons intake, tetapi retensi/penghapusan belum diputuskan.
7. **Monetisasi:** tentukan matriks gratis/berbayar, payment provider, invoice, refund, periode lisensi, dan apakah fitur ini masuk pilot.
8. **Pengukuran:** tetapkan dataset/metode akurasi >85%, definisi “one touch”, start/stop pengukuran PDF <30 detik, dan metrik pilot.

Untuk setiap keputusan yang belum tersedia, gunakan placeholder:  
**`[MENUNGGU FILE PENDUKUNG: nama/jenis spesifikasi atau keputusan]`**

## 7. Pemetaan requirement ke task

| Requirement | Backend task | Frontend task |
|---|---|---|
| PR-F01 | BE-03 | FE-03 |
| PR-F02 | BE-03, BE-04 | FE-03 |
| PR-F03 | BE-04 | FE-04 |
| PR-F04 | BE-05 | FE-05 |
| PR-F05 | BE-05 | FE-05 |
| PR-F06 | BE-05, BE-06 | FE-06 |
| PR-F07 | BE-07 | FE-07 |
| PR-F08 | BE-02, BE-08 | FE-02, FE-08 |
| PR-F09 | BE-11 | FE-11 |
| PR-NF01 | BE-00 bila terkait arsitektur/integrasi | FE-00, FE-01, FE-10 |
| PR-NF02–NF05 | BE-02–BE-10 sesuai area | FE-02–FE-10 sesuai area |
| PR-NF06 | BE-10 | FE-10 |

Perubahan requirement harus direview bersama Product/System Analyst dan kedua tim sebelum kontrak API atau schema database berubah. Ringkasan API yang ada dan keputusan yang belum selesai dicatat di [kontrak API Backend](./backend-guide/API-CONTRACT.md).
