# Product Requirements — SoraFin (CatatSuara)

**Status:** Draft turunan dari Pitch Deck SoraFin – Nexus Lab dan SRS SoraFin v4.0 final

**Pemilik persetujuan:** Product/System Analyst bersama Backend dan Frontend

**Terakhir diselaraskan:** 2026-12-16

Dokumen ini menjelaskan **fitur yang harus disediakan produk dan kriteria penerimaannya**. Dokumen ini berbeda dari daftar pekerjaan: cara membangun fitur ada di backlog [Backend](./backend-guide/tasks.md) dan [Frontend](./frontend-guide/tasks.md).

Dokumen ini adalah ringkasan requirement bersama, bukan pengganti SRS lengkap. SRS_SORAFIN_v4_FINAL.docx (v4.0, 16 Desember 2026) ditetapkan final/approved. MVP_SoraFin.docx masih berstatus draft untuk sign-off; perbedaan status ini perlu dikonfirmasi lintas tim dan tidak mengubah ketetapan SRS secara diam-diam.

**Sumber requirement:** SRS_SORAFIN_v4_FINAL.docx, versi 4.0, 16 Desember 2026. Salinan SRS belum berada di repository; dokumen sumber eksternal tetap menjadi rujukan.

### Catatan keputusan BE-00 (16 Desember 2026)

Keputusan baseline yang ditetapkan pada SRS v4.0:

- Pertahankan Laravel 13, PHP 8.3+, Blade/Vite; tidak melakukan migrasi Vue pada tahap ini.
- Batas audio: 180 detik, 25.000.000 byte desimal, MIME `audio/webm`, `audio/mp4`, `audio/aac`, dan `audio/ogg`. Implementasi saat ini belum mendukung seluruh daftar MIME; verifikasi codec/browser dan sinkronisasi Frontend masih diperlukan.
- Google OAuth 2.0 / OpenID Connect adalah metode autentikasi utama MVP. OTP email opsional/menyusul setelah uji pertama MVP, bukan scope implementasi awal.
- Bearer session berlaku 30 hari sejak aktivitas terakhir (sliding expiration) atau sampai dicabut saat logout. Token mentah hanya dikembalikan sekali dan disimpan sebagai SHA-256 di backend.
- Consent eksplisit versi aktif `mvp-v1.0` wajib sebelum pemrosesan data; checkbox tidak tercentang secara default. Gunakan teks resmi SRS v4.0, bukan salinan teks yang dapat diubah klien.
- Default LLM Groq `llama-3.1-8b-instant` hanya sementara. Provider/model final belum disetujui.
- Transcript saat ini disimpan di database dan dikembalikan pada respons intake; masa retensi/penghapusan dan kebutuhan UI masih TBD.
- Error API didokumentasikan sesuai implementasi sekarang; standardisasi format ditunda ke BE-09.

Teks persetujuan resmi `mvp-v1.0`:

> Saya menyetujui pemrosesan data suara, teks, dan catatan transaksi saya oleh SoraFin untuk keperluan pencatatan keuangan dan penyusunan laporan sederhana. Saya memahami bahwa rekaman suara dan teks diproses melalui layanan kecerdasan buatan pihak ketiga (STT dan LLM) yang servernya dapat berada di luar negeri, berkas audio dihapus otomatis segera setelah diproses menjadi transkrip, serta saya berhak mengekspor data atau menghapus akun beserta seluruh datanya secara mandiri kapan saja sesuai ketentuan pelindungan data pribadi.

Draft kontrak endpoint dan perilaku yang terimplementasi ada di [API-CONTRACT.md](./backend-guide/API-CONTRACT.md). Kontrak dan ringkasan ini tetap perlu review lintas tim; sumber SRS sudah final, sedangkan MVP masih draft.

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

Input teks alternatif juga muncul pada SRS. Autentikasi Google OAuth/OIDC dan consent `mvp-v1.0` merupakan prasyarat rilis yang sudah ditetapkan pada SRS v4.0; implementasi backend tersedia, sementara integrasi UI dan uji end-to-end masih pending. Jangan menganggap fitur-fitur tersebut selesai hanya karena belum disebut di empat headline fitur pitch deck.

## 3. Kebutuhan fungsional

| ID | Fitur/requirement | Kriteria penerimaan | Prioritas/status | Implementasi |
|---|---|---|---|---|
| PR-F01 | Merekam dan mengirim voice note dari browser | Pengguna dapat memulai, menghentikan, membatalkan, melihat durasi, dan mengirim audio berdurasi maksimum **180 detik**, ukuran maksimum **25.000.000 byte desimal**, dengan MIME resmi MVP `audio/webm`, `audio/mp4`, `audio/aac`, atau `audio/ogg`. Izin mikrofon diminta setelah tindakan pengguna. Format/ukuran/durasi yang tidak didukung ditolak dengan pesan yang dapat ditindaklanjuti. | MVP, ketetapan SRS v4.0; dukungan aktual MIME/codec masih perlu diverifikasi terhadap daftar implementasi dan browser | BE-03, FE-03 |
| PR-F02 | Menerima input teks sebagai alternatif | Pengguna dapat mengetik deskripsi transaksi dan mengirimkannya ke proses ekstraksi tanpa mengunggah audio. | MVP menurut SRS v4.0; rincian UI mengikuti review lintas tim | BE-03, BE-04, FE-03 |
| PR-F03 | Mentranskripsikan dan mengekstrak transaksi | Input suara ditranskripsikan ke Bahasa Indonesia, lalu sistem menghasilkan draft terstruktur yang setidaknya dapat mewakili tanggal, item/deskripsi, jumlah, nominal, pemasukan/pengeluaran, serta klasifikasi usaha/pribadi. Field yang tidak dapat diketahui harus ditandai untuk koreksi, bukan ditebak. | MVP; pemilihan provider/model menunggu keputusan | BE-04, FE-04 |
| PR-F04 | Meninjau dan mengoreksi draft | Kartu konfirmasi menampilkan hasil ekstraksi. Pengguna dapat menyimpan setelah konfirmasi, mengoreksi angka/kategori, atau membatalkan. Pembatalan tidak membuat transaksi ledger. Target pitch deck: pengguna dapat mengoreksi angka/kategori dengan satu sentuhan; metode uji usability harus dicatat. | MVP | BE-05, FE-05 |
| PR-F05 | Mengklasifikasi transaksi usaha/pribadi | Sistem memberi klasifikasi awal yang bisa dikoreksi pengguna. Target pitch deck adalah akurasi awal **>85%** pada dataset uji berlabel yang disepakati. Koreksi pengguna tidak boleh ditimpa diam-diam. | MVP; target belum terbukti | BE-05, FE-05 |
| PR-F06 | Menyimpan dan menampilkan ledger/dashboard | Hanya transaksi yang dikonfirmasi masuk ke ledger. Pengguna dapat melihat transaksi miliknya dan ringkasan berdasarkan periode; data akun lain tidak dapat diakses. Definisi saldo, laba, periode, timezone, dan pembulatan ditetapkan pada aturan bisnis/API contract. | MVP; aturan hitung masih perlu disepakati | BE-05, BE-06, FE-06 |
| PR-F07 | Menghasilkan laporan | MVP menghasilkan laporan PDF laba-rugi dari transaksi terkonfirmasi. Pitch deck menyebut laporan laba-rugi, arus kas, dan rekap SAK EMKM siap KUR; isi final, format, serta batas klaim harus disetujui Product/ahli. Target pitch deck untuk unduhan PDF: **<30 detik** pada kondisi uji yang dicatat. | PDF laba-rugi MVP; detail arus kas/SAK EMKM perlu konfirmasi | BE-07, FE-07 |
| PR-F08 | Mengelola akun dan consent | Pengguna masuk dengan Google OAuth 2.0/OIDC sebagai metode utama MVP, dapat logout dari perangkat saat ini atau semua perangkat, dan sesi bearer berlaku 30 hari sejak aktivitas terakhir (sliding) atau sampai dicabut. Sebelum pemrosesan data, pengguna memberi consent eksplisit versi `mvp-v1.0` melalui checkbox yang tidak tercentang secara default. Data pengguna dibatasi pada pemiliknya. OTP email opsional/menyusul setelah uji pertama MVP. | Backend inti tersedia dan dites; integrasi UI Google, credential deployment, dan uji end-to-end masih pending | BE-02, BE-08, FE-02, FE-08 |
| PR-F09 | Menyediakan entitlement paket | Jika monetisasi diaktifkan, akses freemium, bundle laporan KUR, dan lisensi B2B mengikuti matriks fitur yang disetujui. Tidak boleh menyatakan pembayaran berhasil sebelum integrasi pembayaran benar-benar tersedia. | Sesudah/menjelang komersialisasi; detail belum final | BE-11, FE-11 |

## 4. Kebutuhan kualitas dan operasional

| ID | Requirement | Kriteria / cara verifikasi | Status |
|---|---|---|---|
| PR-NF01 | Mobile-first dan PWA | Alur inti dapat digunakan melalui browser ponsel. Manifest, installability, dan service worker diverifikasi pada matriks browser/perangkat yang disetujui. Baseline MVP saat ini tetap Laravel 13 + Blade/Vite tanpa migrasi Vue; kemampuan PWA dan matriks perangkat masih perlu diuji. | Target produk; migrasi Vue tidak termasuk baseline saat ini |
| PR-NF02 | Privasi dan keamanan | Audio, transcript, API key, credential OAuth, bearer token, hash token, dan data keuangan tidak ditulis ke log aplikasi; upload bersifat privat; endpoint memvalidasi input dan memeriksa kepemilikan akun. Token sesi mentah hanya dikembalikan sekali, sedangkan backend hanya menyimpan hash SHA-256. | Wajib menurut SRS dan kebijakan privasi; kontrol implementasi tetap perlu diverifikasi |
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

1. **Audio dan status dokumen:** SRS v4.0 final menetapkan 180 detik, 25.000.000 byte desimal, dan MIME `audio/webm`, `audio/mp4`, `audio/aac`, `audio/ogg`. Konfigurasi/validasi Backend saat ini menerima WebM/MP4 saja; lakukan penyelarasan dan tes codec/browser sebelum klaim dukungan penuh. MVP masih draft untuk sign-off, berbeda status dari SRS final.
2. **Stack:** Backend menetapkan Laravel 13 + Blade/Vite sebagai baseline MVP tanpa migrasi Vue saat ini. Pitch deck lama menargetkan Laravel 12 + Vue.js; catat keputusan ini pada SRS/arsitektur dan minta review Frontend/Product.
3. **Provider AI dan biaya:** konfigurasi STT saat ini memakai Groq dengan fallback OpenAI; keputusan provider/model, timeout/retry, lokasi pemrosesan, biaya, dan retensi masih memerlukan persetujuan. LLM Groq `llama-3.1-8b-instant` adalah default sementara, bukan pilihan final.
4. **Database dan keamanan:** pilih database, aturan kepemilikan data, backup, retensi, serta strategi enkripsi berdasarkan keputusan teknis/legal.
5. **Kontrak produk:** tetapkan schema ekstraksi, klasifikasi/kategori, perhitungan laporan, timezone, mata uang, format PDF, dan kode error.
6. **Akun dan privasi:** SRS menetapkan Google OAuth/OIDC sebagai login utama MVP, masa sesi 30 hari sliding, logout perangkat saat ini/semua perangkat, serta consent eksplisit `mvp-v1.0` sebelum pemrosesan. BE-02 backend telah diimplementasikan; integrasi Frontend dan konfigurasi Google per environment masih perlu dilakukan. OTP email opsional/menyusul setelah uji pertama; jangan memasukkannya ke BE-02 awal. Transcript saat ini disimpan dan dikembalikan pada respons intake, tetapi retensi/penghapusan tetap perlu keputusan.
7. **Monetisasi:** tentukan matriks gratis/berbayar, payment provider, invoice, refund, periode lisensi, dan apakah fitur ini masuk pilot.
8. **Pengukuran:** tetapkan dataset/metode akurasi >85%, definisi “one touch”, start/stop pengukuran PDF <30 detik, dan metrik pilot.

Keputusan tersisa yang perlu review lintas tim: status MVP draft vs SRS final, dukungan MIME/codec di seluruh browser target, serta kebijakan retensi transcript dan prosedur kepatuhan. Untuk keputusan tambahan yang belum tersedia, gunakan placeholder: **`[MENUNGGU FILE PENDUKUNG: nama/jenis spesifikasi atau keputusan]`**.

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
