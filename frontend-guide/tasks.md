# Panduan Frontend CatatSuara

Dokumen tunggal ini merangkum kondisi Frontend, urutan backlog, keputusan yang masih terbuka, dan cara mengerjakan perubahan. Kebutuhan produk dan kriteria penerimaan lengkap ada di [PRODUCT-REQUIREMENTS.md](../PRODUCT-REQUIREMENTS.md).

## Status proyek saat ini

- Baseline resmi: Laravel 13, PHP 8.3+, Blade, Vite, Tailwind CSS 4, Web/PWA mobile-first. Jangan downgrade Laravel atau migrasi ke Vue/React.
- `routes/web.php` hanya merender halaman `welcome`; `resources/views/welcome.blade.php` berisi prototipe beranda, transaksi, laporan, pengaturan, dan modal.
- Prototipe di `resources/js/app.js` memakai transaksi contoh dalam memori browser. Navigasi, filter demo, input/edit transaksi lokal, pengenalan ucapan browser, ekspor CSV contoh, dan cetak browser dapat berinteraksi, tetapi bukan alur produksi atau penyimpanan server.
- `routes/api.php` menyediakan endpoint intake dan konfirmasi, tetapi frontend yang diaudit belum memanggilnya. Belum ditemukan `MediaRecorder`, `id_klien`, manifest PWA, atau service worker.
- Beberapa label/konten layar masih mengklaim sinkronisasi atau menampilkan laporan SAK EMKM/KUR dan saldo kas. Perlakukan itu sebagai placeholder dan selaraskan dengan batas MVP sebelum rilis.
- [DOKUMENTASI-UI-UX.md](../DOKUMENTASI-UI-UX.md) adalah referensi layar/interaksi, tetapi contoh atau demo di dokumen bukan bukti bahwa UI telah terhubung ke API atau menyimpan data sungguhan.
- Status berikut adalah audit kode frontend, bukan bukti atribusi pekerjaan ke individu atau bukti uji lintas perangkat.

## Cara mulai mengerjakan

1. Baca [PRODUCT-REQUIREMENTS.md](../PRODUCT-REQUIREMENTS.md) dan pilih satu ID `FT-xx` di backlog berikut.
2. Pastikan dependensi task selesai dan desain/API yang dibutuhkan sudah disepakati. Jangan menebak endpoint, field, error, auth, atau state async.
3. Periksa file yang ada, `package.json`/lockfile, dan pola komponen sebelum coding. Ikuti stack resmi; jangan migrasi framework tanpa persetujuan eksplisit.
4. Implementasikan satu scope kecil; buat tes interaksi yang relevan dan uji tampilan responsive, keyboard, serta state loading/error/empty.
5. Tinjau diff, jalankan tes/build yang relevan, dan catat hasil nyata. Perbarui dokumentasi yang terdampak bersama perubahan.

## Backlog Frontend

Status di bawah mencatat apa yang ditemukan pada kode, bukan menyamakan prototipe dengan fitur produksi. Kriteria produk tetap mengikuti acuan resmi dan kontrak API yang disepakati.

| ID | Pekerjaan | Status kode saat audit | Prasyarat / hasil berikutnya |
|---|---|---|---|
| FT-01 | Baseline UI, stack, dan identitas merek | **Selesai** sebagai baseline Blade/Vite/Tailwind CSS 4. | Pertahankan stack resmi; jangan migrasi framework. |
| FT-02 | Shell aplikasi mobile-first | **Prototipe ada**: beberapa layar dan navigasi; CSS memiliki breakpoint responsive. Uji Chrome Android/Safari iOS belum terbukti. | Validasi layar, navigasi, dan viewport sasaran. |
| FT-03 | Onboarding, login, dan consent | **Belum ada sebagai alur produk**. Modal profil demo bukan autentikasi atau persetujuan pemrosesan data. | Selaraskan metode auth, sesi, teks/versi consent, dan API dengan Backend/Product. |
| FT-04 | Input teks dan perekaman suara | **Prototipe sebagian**: input lokal dan Web Speech Recognition browser. Belum ada rekaman/upload `MediaRecorder`, batas audio, atau `id_klien`. | Implementasikan input sesuai kontrak; minta izin setelah tindakan pengguna dan sediakan fallback teks. |
| FT-05 | Status pemrosesan dan transisi draft | **Belum ada** state dari server untuk Menunggu Konfirmasi, Tersimpan, Dibatalkan, atau Kedaluwarsa. | Tampilkan status server secara eksplisit; jangan tampilkan Tersimpan sebelum respons server. |
| FT-06 | Kartu konfirmasi dan koreksi | **Prototipe lokal ada**: modal dapat membuat/mengubah data demo. Belum terhubung ke endpoint update/simpan/batal. | Hubungkan draft, koreksi, simpan, dan batal; tangani retry/idempotensi. |
| FT-07 | Ledger dan dashboard | **Demo data statis**; tidak membaca transaksi akun dari API. | Hubungkan data server; hanya Tersimpan masuk ledger dan hanya klasifikasi usaha masuk laporan usaha. Filter/porsi usaha-pribadi lanjutan tetap Fase 2. |
| FT-08 | Laporan bulanan | **Demo cetak browser**; belum ada PDF server. Konten SAK EMKM/KUR dan saldo kas yang terlihat bukan cakupan MVP. | Buat laporan Arus Kas & Laba-Rugi bulanan sesuai definisi resmi dan disclaimer yang ditentukan. |
| FT-09 | Privasi, ekspor, hapus akun, bantuan | **Kontrol demo saja**: CSV dari array lokal dan hapus data contoh. Ekspor/hapus akun server belum ada. | Hubungkan ke endpoint yang disetujui dan tampilkan hasil aktual. |
| FT-10 | Aksesibilitas, Bahasa Indonesia, privasi klien | **Sebagian fondasi UI ada** (mis. fokus terlihat); audit dan hasil pengujian belum ada. | Uji keyboard, label, kontras, target sentuh, error, serta kebersihan data sensitif. |
| FT-11 | PWA dan uji perangkat | **Belum ada** manifest/service worker. Web Push bukan MVP. | Implementasikan installability PWA dan uji alur inti di perangkat sasaran; jangan menambah Web Push. |
| FT-12 | Paket/monetisasi dan fitur lanjutan | **Belum ada; bersyarat** pada keputusan produk dan API. | Jangan mulai sebelum diminta dan matriks paket disetujui. |

### Langkah kerja berikutnya

1. **Penyelarasan kontrak (prasyarat lintas tim):** cocokkan route intake/konfirmasi yang tersedia dengan skema request/response, autentikasi, consent, error/retry, dan status transaksi. Jangan menebak field atau menganggap route tersedia berarti kontrak sudah lengkap.
2. **Alur inti FT-04 → FT-05 → FT-06:** kirim input teks/audio dengan `id_klien` unik, tampilkan hasil sebagai draft beserta status, lalu izinkan koreksi/simpan/batal. Simpan hanya setelah konfirmasi server.
3. **FT-07 → FT-08:** setelah alur transaksi dan API siap, hubungkan ledger/dashboard lalu laporan bulanan berdasarkan transaksi yang memenuhi aturan MVP.
4. Lanjutkan FT-03/FT-09 untuk rilis bersama Backend, lalu FT-10/FT-11 untuk aksesibilitas, PWA, dan uji perangkat. FT-12 tetap ditunda sampai ada persetujuan.

## Acuan resmi dan detail integrasi yang perlu dikonfirmasi

- Stack dan kanal sudah ditetapkan pada acuan proyek: Laravel 13 + Blade/Vite/Tailwind CSS 4, Web/PWA mobile-first.
- Batas input resmi: audio maksimum 180 detik dan 25.000.000 byte; format `audio/webm` (Opus), `audio/mp4`, `audio/aac`, dan `audio/ogg`; setiap pengiriman membawa `id_klien` unik.
- Status transaksi resmi: Menunggu Konfirmasi, Tersimpan, Dibatalkan, dan Kedaluwarsa (24 jam). Hanya Tersimpan masuk ledger/laporan; hanya klasifikasi usaha masuk laporan usaha bulanan.
- Laporan MVP: Arus Kas & Laba-Rugi bulanan sederhana dengan Kas Masuk, Kas Keluar, Selisih Kas Bulan Ini, Laba Bersih Sederhana, dan disclaimer *"Disusun dari catatan pengguna, bukan laporan yang diaudit."* Jangan gunakan label "Saldo kas".
- Sebelum integrasi, tetap sepakati detail yang belum tercermin di kode: schema API dan kode error, mekanisme auth/sesi, teks/versi consent, validasi mime/codec upload, serta perilaku retry.
- Tentukan strategi PWA/cache/offline dan retensi data privat sebelum menyimpan data akun, transaksi, token, atau audio di perangkat.
- Monetisasi hanya dibahas jika scope berubah dan ada persetujuan eksplisit.

Tandai keputusan yang belum tersedia sebagai **`[MENUNGGU FILE PENDUKUNG: nama/jenis keputusan atau spesifikasi]`**. Jangan mengubah kontrak API, aturan bisnis, atau dependency berdasarkan asumsi.

## Batas scope MVP

Jangan membangun dulu sebelum diminta: rekap SAK EMKM/KUR, Web Push, filter lanjutan/porsi usaha vs pribadi di dashboard, WhatsApp, OCR nota, multi-pengguna/karyawan, dan bahasa daerah. Fitur-fitur tersebut berada di fase berikutnya atau ditunda.

Status kode dan hasil uji tidak membuktikan target produk. Catat browser/perangkat, kondisi uji, dan hasil sebelum menyatakan kriteria terukur terpenuhi.

## Aturan implementasi

- Terapkan batas audio resmi 180 detik/25.000.000 byte dan format yang ditentukan; minta izin mikrofon setelah tindakan pengguna. Tampilkan indikator perekaman, durasi, batal, dan kondisi gagal. Sediakan input teks/fallback.
- Buat `id_klien` unik untuk setiap pengiriman agar retry tidak membuat transaksi ganda.
- Tampilkan hasil STT/AI sebagai draft untuk ditinjau. Jangan menganggap transaksi tersimpan sebelum konfirmasi pengguna dan respons Backend.
- Hanya transaksi Tersimpan masuk ledger dan laporan; laporan usaha bulanan hanya menghitung transaksi berklasifikasi usaha.
- Jangan menampilkan data demo, sinkronisasi, status tersimpan, atau hasil laporan seolah-olah data produksi.
- Ikuti kontrak API yang disetujui. Jangan membuat data demo/mock tampak sebagai data produksi atau status pembayaran sukses palsu.
- Jangan menaruh token, transcript/audio nyata, nominal, atau data pribadi di console, URL, analytics, cache, storage lokal, fixture, screenshot, atau prompt AI.
- Jangan menyimpan data privat/offline kecuali strategi keamanan dan retensinya disetujui.
- Periksa label, fokus, navigasi keyboard, kontras, target sentuh, teks Bahasa Indonesia, viewport, serta loading/empty/error state.
- Gunakan contoh sintetis dan dependency yang telah disetujui. Dokumentasikan hanya keputusan dan perilaku yang benar-benar berlaku.

## Alur Git ringkas

- Periksa branch dan status repo; gunakan `develop` jika aktif/resmi, jika tidak gunakan `main`.
- Satu task per feature branch dengan format `fe/<type>/<slug>`, misalnya `fe/feat/voice-confirmation-card`.
- Gunakan Conventional Commits, misalnya `feat(voice): tampilkan status perekaman`.
- Sebelum PR, jalankan tes/build yang relevan dan jelaskan perubahan UX, langkah verifikasi, hasil, serta risiko. Minta review Backend untuk perubahan integrasi.
