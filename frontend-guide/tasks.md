# Panduan Frontend CatatSuara

Dokumen tunggal ini merangkum kondisi Frontend, urutan backlog, keputusan yang masih terbuka, dan cara mengerjakan perubahan. Kebutuhan produk dan kriteria penerimaan lengkap ada di [PRODUCT-REQUIREMENTS.md](../PRODUCT-REQUIREMENTS.md).

## Status proyek saat ini

- Repo menggunakan Laravel 13, Blade, Vite, dan Tailwind CSS 4. [welcome.blade.php](../resources/views/welcome.blade.php) dan [app.js](../resources/js/app.js) mengandung demo UI serta integrasi Frontend bertahap untuk autentikasi/consent, intake/konfirmasi, ledger, dan ringkasan BE-06.
- Integrasi Frontend Tahap 1–5 telah diimplementasikan: klien API dengan bearer token hanya di memori, penanganan `401`/`consent_required`, `id_klien` dan retry; Google Identity Services, onboarding akun baru, serta consent `mvp-v1.0`; intake teks/audio dan kartu koreksi draft; ledger dan ringkasan server dengan pemisahan eksplisit dari data demo; serta penegasan bahwa CSV/cetak masih sisi klien dan laporan adalah pratinjau demo.
- Integrasi kontrak terbaru juga sudah dipasang: profil dari login/`GET /me`, penyimpanan `PATCH /me`, optimistic locking `versi` dengan penanganan/reload `version_conflict`, dan hapus akun `DELETE /akun` dengan respons `204`. Uji Google/API live dan skenario error masih tertunda.
- Array transaksi demo tetap tersimpan hanya dalam memori halaman dan tidak dicampur dengan hasil API. Pengenalan suara Web Speech browser mengisi input teks; unggahan audio dikirim terpisah sebagai berkas audio. Hanya respons API konfirmasi yang menandai transaksi sebagai tersimpan di server.
- Build frontend berhasil (`npm run build`) dan `git diff --check` bersih. Smoke test lokal P0 telah memeriksa token browser, tanggal/sapaan Jakarta, navigasi empat panel, breakpoint, serta pemisahan ringkasan demo/server. Label sinkronisasi/Drive Pengaturan dan `Auto-sync` laporan telah dibersihkan. Login Google live, data server end-to-end, dan staging masih tertunda; hasil build bukan bukti integrasi API atau kesiapan rilis.
- Vue dan PWA belum diimplementasikan. Jangan menambah framework atau melakukan migrasi dari Blade tanpa keputusan arsitektur yang disetujui.
- [DOKUMENTASI-UI-UX.md](../DOKUMENTASI-UI-UX.md) adalah referensi layar/interaksi, tetapi contoh atau demo di dokumen bukan bukti bahwa UI telah terhubung ke API atau menyimpan data sungguhan.
- Panduan ini tidak membuktikan fitur atau target produk telah selesai.

### Cakupan integrasi Frontend Tahap 1–5

1. **Fondasi API:** request terpusat memakai bearer token dalam memori, pembersihan sesi pada `401`, arahan consent pada `consent_required`, dan ID unik untuk operasi intake dengan retry terbatas memakai payload/ID yang sama.
2. **Login dan consent:** credential Google Identity Services dikirim ke API; akun baru mengisi nama dan jenis usaha. Versi/teks consent dimuat dari API, checkbox tidak dicentang otomatis, dan akun lama tanpa consent aktif dapat menyetujuinya setelah login.
3. **Intake dan konfirmasi:** teks serta upload WebM/MP4 memakai endpoint intake. Draft ditinjau dan dikoreksi melalui Kartu Konfirmasi Visual; `jumlah` dan `satuan` merupakan field terpisah. Simpan/batal memanggil endpoint konfirmasi.
4. **Ledger dan dashboard:** endpoint BE-06 menyediakan ledger terfilter dengan pagination dan urutan, serta ringkasan periode terpisah untuk usaha/pribadi. Array demo tidak digabung dengan data server.
5. **Laporan dan ekspor:** CSV demo dibuat di browser; cetak memakai dialog cetak browser. Laporan yang terlihat masih angka contoh statis, bukan laporan server atau laporan SAK EMKM/KUR yang terverifikasi.

Status di atas menandai implementasi UI, bukan verifikasi runtime terhadap API. Google client ID/environment, login live, alur API end-to-end (termasuk sesi/consent/intake/konfirmasi/ledger), dan staging perlu diuji sebelum integrasi dinyatakan terverifikasi.

## Frontend Handoff (Fito)

- **PIC:** Fitozulhian Jabatami (NPM 20241320074). Daftar kerja terurut, selector aktif, status implementasi, dan acceptance checks ada di [TODO_FITO.md](../TODO_FITO.md).
- Tahap 1–5 telah diimplementasikan pada `resources/js/app.js` dan `resources/views/welcome.blade.php`; smoke test browser dan integrasi live masih perlu dilakukan.
- Routes/controller Backend untuk integrasi ini sudah tersedia di branch. `backend-guide/API-CONTRACT.md` masih berstatus Draft; minta sign-off lintas tim dan uji live sebelum menyatakan kontrak atau integrasi tervalidasi. Jangan ubah file Backend dari pekerjaan Frontend.
- Pisahkan commit Frontend dari migration C-03 dan konfigurasi staging supaya review serta rollback tetap terarah. Adapter profil, bentuk draft/error, konflik versi/idempotensi, dan penghapusan BR-05 sudah mengikuti kode Backend; uji live dan sign-off dokumen kontrak masih tertunda.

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
| FT-03 | Onboarding, login, dan consent | **Integrasi UI/API tersedia; uji live tertunda**. Profil login dibaca dari `profil`; profil juga dimuat lewat `GET /me` dan disimpan via `PATCH /me`. | Uji Google live, profil akun lama/baru, consent, validasi `422`, sesi `401`, dan jaringan. |
| FT-04 | Input teks dan perekaman suara | **Intake teks/audio file dan `id_klien` terintegrasi**; Web Speech Recognition browser hanya mengisi teks. Perekaman `MediaRecorder` langsung dan uji batas audio perangkat belum selesai. | Uji upload audio sintetis, validasi batas format/ukuran/durasi, retry ID sama, dan fallback teks. |
| FT-05 | Status pemrosesan dan transisi draft | **Status draft/ledger server terintegrasi sebagian**: draft menampilkan status dan ledger hanya berisi Tersimpan. Transisi Dibatalkan/Kedaluwarsa belum seluruhnya tervalidasi di UI. | Uji state/status server dan penanganan konflik; jangan tampilkan Tersimpan sebelum respons server. |
| FT-06 | Kartu konfirmasi dan koreksi | **Integrasi server tersedia; uji live tertunda**. Koreksi mengirim `versi`, menangani `409 version_conflict`, dan menyediakan reload draft via replay intake idempotent. | Uji intake → koreksi → reload setelah konflik → simpan/batal dengan input sintetis. |
| FT-07 | Ledger dan dashboard | **Integrasi server tersedia; verifikasi live tertunda**. Ledger dan dashboard memiliki state terpisah dari demo; ringkasan Transaksi memakai ringkasan server atau placeholder, bukan angka statis demo. | Uji endpoint end-to-end setelah kontrak dan routes Backend sinkron. Hanya Tersimpan masuk ledger dan hanya klasifikasi usaha masuk laporan usaha. Filter/porsi usaha-pribadi lanjutan tetap Fase 2. |
| FT-08 | Laporan bulanan | **Demo cetak browser**; belum ada PDF server. Konten SAK EMKM/KUR dan saldo kas yang terlihat bukan cakupan MVP. | Buat laporan Arus Kas & Laba-Rugi bulanan sesuai definisi resmi dan disclaimer yang ditentukan. |
| FT-09 | Privasi, ekspor, hapus akun, bantuan | **Penghapusan akun server terhubung; uji live tertunda**. CSV dan hapus transaksi demo tetap sisi klien. | Uji konfirmasi `DELETE /akun`, `204`, `401`, dan kegagalan jaringan; jangan menyatakan hapus berhasil tanpa respons sukses. |
| FT-10 | Aksesibilitas, Bahasa Indonesia, privasi klien | **Sebagian fondasi UI ada** (mis. fokus terlihat); audit dan hasil pengujian belum ada. | Uji keyboard, label, kontras, target sentuh, error, serta kebersihan data sensitif. |
| FT-11 | PWA dan uji perangkat | **Belum ada** manifest/service worker. Web Push bukan MVP. | Implementasikan installability PWA dan uji alur inti di perangkat sasaran; jangan menambah Web Push. |
| FT-12 | Paket/monetisasi dan fitur lanjutan | **Belum ada; bersyarat** pada keputusan produk dan API. | Jangan mulai sebelum diminta dan matriks paket disetujui. |

### Langkah kerja berikutnya

1. **Sign-off dan validasi kontrak:** routes/controller sudah ter-merge, tetapi `backend-guide/API-CONTRACT.md` masih Draft. Pastikan sign-off lintas tim sebelum menandai integrasi tervalidasi.
2. **Uji alur inti FT-04 → FT-05 → FT-06:** kirim input teks/audio dengan `id_klien` unik, uji `id_klien_conflict`, koreksi dengan `versi`, reload setelah `version_conflict`, lalu simpan/batal. Simpan hanya setelah konfirmasi server.
3. **FT-07 → FT-08:** setelah alur transaksi dan API siap, hubungkan ledger/dashboard lalu laporan bulanan berdasarkan transaksi yang memenuhi aturan MVP.
4. Lanjutkan FT-03/FT-09 untuk rilis bersama Backend, lalu FT-10/FT-11 untuk aksesibilitas, PWA, dan uji perangkat. FT-12 tetap ditunda sampai ada persetujuan.

## Acuan resmi dan detail integrasi yang perlu dikonfirmasi

- Stack dan kanal sudah ditetapkan pada acuan proyek: Laravel 13 + Blade/Vite/Tailwind CSS 4, Web/PWA mobile-first.
- Batas input resmi: audio maksimum 180 detik dan 25.000.000 byte; format `audio/webm` (Opus), `audio/mp4`, `audio/aac`, dan `audio/ogg`; setiap pengiriman membawa `id_klien` unik.
- Status transaksi resmi: Menunggu Konfirmasi, Tersimpan, Dibatalkan, dan Kedaluwarsa (24 jam). Hanya Tersimpan masuk ledger/laporan; hanya klasifikasi usaha masuk laporan usaha bulanan.
- Laporan MVP: Arus Kas & Laba-Rugi bulanan sederhana dengan Kas Masuk, Kas Keluar, Selisih Kas Bulan Ini, Laba Bersih Sederhana, dan disclaimer *"Disusun dari catatan pengguna, bukan laporan yang diaudit."* Jangan gunakan label "Saldo kas".
- Sebelum menyatakan integrasi tervalidasi, cocokkan schema API/error, mekanisme auth/sesi, teks/versi consent, validasi mime/codec upload, dan perilaku retry dengan sign-off lintas tim serta hasil uji live.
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
