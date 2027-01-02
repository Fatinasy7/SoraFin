# Panduan Frontend CatatSuara

Dokumen tunggal ini merangkum kondisi Frontend, urutan backlog, keputusan yang masih terbuka, dan cara mengerjakan perubahan. Kebutuhan produk dan kriteria penerimaan lengkap ada di [PRODUCT-REQUIREMENTS.md](../PRODUCT-REQUIREMENTS.md).

## Status proyek saat ini

- Repo menggunakan Laravel 13, Blade, Vite, dan Tailwind CSS 4. [welcome.blade.php](../resources/views/welcome.blade.php) dan [app.js](../resources/js/app.js) mengandung demo UI serta integrasi Frontend bertahap untuk autentikasi/consent, intake/konfirmasi, ledger, dan ringkasan BE-06.
- Integrasi Frontend Tahap 1–5 telah diimplementasikan: klien API dengan bearer token hanya di memori, penanganan `401`/`consent_required`, `id_klien` dan retry; Google Identity Services, onboarding akun baru, serta consent `mvp-v1.0`; intake teks/audio dan kartu koreksi draft; ledger dan ringkasan server dengan pemisahan eksplisit dari data demo; serta penegasan bahwa CSV/cetak masih sisi klien dan laporan adalah pratinjau demo.
- Array transaksi demo tetap tersimpan hanya dalam memori halaman dan tidak dicampur dengan hasil API. Pengenalan suara Web Speech browser mengisi input teks; unggahan audio dikirim terpisah sebagai berkas audio. Hanya respons API konfirmasi yang menandai transaksi sebagai tersimpan di server.
- Build frontend berhasil (`npm run build`) dan `git diff --check` bersih. Pemeriksaan selector Blade/JavaScript juga tidak menemukan ID statis yang hilang atau duplikat. Uji Google OIDC live, integrasi API end-to-end, dan staging masih tertunda; hasil build bukan bukti koneksi API atau kesiapan rilis.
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
- Ketergantungan Backend berikutnya: endpoint ambil/simpan profil usaha (`nama_usaha`, `jenis_usaha`), profil pada respons login dan endpoint `GET /me`, serta orkestrasi penghapusan akun BR-05 di atas [migration FK RESTRICT](../database/migrations/2027_01_02_063624_restrict_transaction_and_audit_foreign_keys.php). Migration mempertahankan FK `BIGINT UNSIGNED` dengan aksi hapus `RESTRICT`/`NO ACTION`.
- Pisahkan commit Frontend dari migration C-03 dan konfigurasi staging supaya review serta rollback tetap terarah. Kontrak profil, bentuk draft/error, konflik versi/idempotensi, dan penghapusan BR-05 harus dikonfirmasi sebelum adapter Frontend dianggap final.

## Cara mulai mengerjakan

1. Baca [PRODUCT-REQUIREMENTS.md](../PRODUCT-REQUIREMENTS.md) dan pilih satu ID `FE-xx` di backlog berikut.
2. Pastikan dependensi task selesai dan desain/API yang dibutuhkan sudah disepakati. Jangan menebak endpoint, field, error, auth, atau state async.
3. Periksa file yang ada, `package.json`/lockfile, dan pola komponen sebelum coding. Ikuti stack aktual kecuali keputusan migrasi sudah disetujui.
4. Implementasikan satu scope kecil; buat tes interaksi yang relevan dan uji tampilan responsive, keyboard, serta state loading/error/empty.
5. Tinjau diff, jalankan tes/build yang relevan, dan catat hasil nyata. Perbarui dokumentasi yang terdampak bersama perubahan.

## Backlog Frontend

Ringkasan ini memudahkan memilih pekerjaan; detail acceptance criteria tetap merujuk ke PRODUCT REQUIREMENTS dan keputusan desain/API yang disetujui. Status task harus dikonfirmasi sebelum mulai.

| ID | Pekerjaan | Prasyarat utama |
|---|---|---|
| FE-00 | Sepakati baseline UI, desain, API, perangkat sasaran, dan keputusan framework | Tidak ada; koordinasikan dengan BE-00/BE-01 |
| FE-01 | Bangun shell aplikasi mobile-first dan navigasi | FE-00 |
| FE-02 | Buat onboarding, login/logout, dan consent bila masuk scope | FE-00, BE-01–02 |
| FE-03 | Buat input teks dan perekaman suara browser | FE-00–01, BE-01, BE-03 |
| FE-04 | Tampilkan status pemrosesan sampai draft transaksi siap | FE-03, BE-01, BE-03–04 |
| FE-05 | Buat kartu koreksi dan konfirmasi transaksi | FE-04, BE-01, BE-04–05 |
| FE-06 | Hubungkan daftar transaksi, ledger, dan dashboard | FE-01, FE-05, BE-01–02, BE-05–06 |
| FE-07 | Buat tampilan dan unduhan laporan | FE-06, BE-06–07 |
| FE-08 | Buat pengaturan consent, ekspor, dan hapus data bila masuk scope | FE-02, BE-02, BE-08 |
| FE-09 | Lengkapi loading/error, aksesibilitas, dan fallback | FE-02–08, BE-09 |
| FE-10 | Uji alur end-to-end, PWA, perangkat, dan kesiapan pilot | FE-01–09, BE-02–09 |
| FE-11 | Tampilkan entitlement/paket bila monetisasi disetujui | FE-00, FE-06–07, BE-11 |

Target MVP pitch deck: input suara/STT, kartu konfirmasi, klasifikasi usaha/pribadi, dashboard dan PDF laba-rugi. OCR nota, akun karyawan/multi-user, STT dialek daerah, dan WhatsApp sebagai kanal input utama ditunda.

## Keputusan yang perlu dikonfirmasi

- Keputusan framework: tetap Blade/Vite atau migrasi/coexistence dengan Vue.js; persetujuan harus mencakup integrasi dengan Laravel.
- Desain/Figma final, design tokens, halaman dan state yang disetujui.
- API contract dan contoh status sukses/error/loading, auth, upload, serta perilaku retry.
- Browser/perangkat yang didukung, format/codec audio, dan fallback ketika mikrofon tidak didukung/diizinkan.
- SRS lama menyebut durasi 60 detik, sementara pitch deck menargetkan 3 menit. Selaraskan SRS dan kontrak sebelum menerapkan batas sebagai ketentuan final.
- Strategi PWA/offline/cache untuk memastikan data akun, transaksi, token, dan audio privat tidak tersimpan tanpa persetujuan keamanan.
- Copy consent, matriks paket, harga, dan pembayaran bila monetisasi masuk scope.

Tandai keputusan yang belum tersedia sebagai **`[MENUNGGU FILE PENDUKUNG: nama/jenis keputusan atau spesifikasi]`**. Jangan mengubah kontrak API, aturan bisnis, atau dependency berdasarkan asumsi.

## Target produk yang belum terbukti

- Perekaman audio hingga 3 menit.
- Koreksi angka/kategori dengan satu sentuhan sesuai definisi dan metode uji usability.
- Akurasi klasifikasi `>85%` pada dataset uji yang disepakati.
- PDF siap diunduh dalam `<30 detik` pada kondisi uji yang dicatat.
- Pilot 20–30 UMKM selama 4 minggu.

Itu semua target, bukan hasil yang sudah dicapai. Catat browser/perangkat, kondisi uji, dan hasil sebelum menyatakan target terpenuhi. Jangan menjanjikan waktu pemrosesan STT yang belum ditetapkan.

## Aturan implementasi

- Minta izin mikrofon setelah tindakan pengguna; tampilkan indikator perekaman, durasi, batal, dan kondisi gagal. Sediakan input teks/fallback.
- Tampilkan hasil STT/AI sebagai draft untuk ditinjau. Jangan menganggap transaksi tersimpan sebelum konfirmasi dari pengguna dan respons Backend.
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
