# Handoff Frontend SoraFin — Fito

**PIC:** Fitozulhian Jabatami
**NPM:** 20241320074
**Acuan kerja:** [Frontend tasks](frontend-guide/tasks.md)

## Status frontend saat ini

Implementasi utama berada di [resources/js/app.js](resources/js/app.js) dan [resources/views/welcome.blade.php](resources/views/welcome.blade.php). Selector aktif yang terkait profil, sumber data, tanggal, dan sapaan:

`#sidebar-business-initials`, `#sidebar-business-name`, `#sidebar-session-status`, `#transaction-nav-count`, `#sidebar-sync-title`, `#sidebar-sync-detail`, `#sidebar-mode-label`, `#header-date`, `#home-greeting`, `#home-date`.

- Sapaan Beranda memakai nama usaha aktif: fallback **“Usaha Anda”** di mode server dan **“Warung Contoh”** di mode demo. Tanggal header dan tanggal kecil di atas sapaan memakai format `id-ID`, zona waktu `Asia/Jakarta`.
- Nama usaha sidebar dapat membungkus beberapa baris melalui utility pada Blade; CSS tidak diubah. Subteks profil statis lama tentang jenis usaha/lokasi sudah dihapus dan informasi jenis usaha hanya ditampilkan jika tersedia.
- Bearer token disimpan hanya di memori halaman, bukan `localStorage`.
- Integrasi profil server terpasang: login membaca `profil`, sesi aktif menyegarkan data lewat `GET /api/v1/me`, dan Pengaturan mengirim hanya `nama_usaha` serta `jenis_usaha` yang sudah di-trim ke `PATCH /api/v1/me`. Tampilan berubah hanya setelah respons sukses; validasi dan uji live masih perlu dilakukan.
- Audit P0 smoke test selesai pada 2 Januari 2027: token tidak ditemukan di storage browser, tanggal/sapaan memakai `Asia/Jakarta`, navigasi empat panel dan breakpoint diuji, serta ringkasan Transaksi tidak lagi memakai angka statis saat mode server. Login Google live dan data server end-to-end belum diuji.
- Audit label P2 selesai: klaim sinkronisasi/Drive dan angka penyimpanan contoh di Pengaturan sudah diubah agar jelas sebagai belum tersedia/demo; label `Auto-sync` laporan juga ditandai demo.
- Frontend menangani `409 id_klien_conflict` dengan pesan server atau fallback. Integrasi versi transaksi dan penghapusan akun server juga sudah terpasang; seluruh alur tersebut tetap menunggu uji live.
- Build berhasil, tetapi login Google live, profil, konflik versi/reload draft, penghapusan akun, alur API end-to-end, dan staging belum diverifikasi. Jangan anggap build sebagai bukti integrasi API berhasil.

## Prioritas kerja Fito

### P0 — Smoke test hasil build

- [x] Jalankan aplikasi hasil build dan cek `#home-greeting`, `#home-date`, seluruh selector sidebar di atas, serta mode demo.
- [x] Pastikan sapaan dan tanggal sesuai mode, zona waktu, dan nama demo aktif.
- [x] Pastikan token tidak tersimpan di `localStorage`; jangan menyalin atau membagikan nilai credential saat memeriksa storage.

### P1 — Intake sampai transaksi tersimpan

- [ ] Dengan input sintetis, uji intake → Kartu Konfirmasi Visual → koreksi → simpan.
- [ ] Mulai dari ledger kosong; setelah respons simpan sukses, pastikan ringkasan Beranda dan badge `#transaction-nav-count` berubah dari `0` menjadi `1`.
- [x] Simpan `versi` draft, kirim pada koreksi, perbarui dari respons server, dan sediakan pemuatan ulang draft terbaru saat menerima `409 version_conflict`.
- [ ] Uji loading, error jaringan, validasi `422`, sesi `401`, consent `403 consent_required`, `409 id_klien_conflict`, dan `409 version_conflict` beserta alur reload. Pastikan data baru hanya ditandai tersimpan setelah respons server sukses.
- [x] Tampilkan pesan khusus untuk `409 id_klien_conflict`; gunakan pesan server bila tersedia dan fallback yang jelas.

### P1 — Onboarding profil

- [x] Baca `profil` dari respons login dan segarkan lewat `GET /api/v1/me`; simpan perubahan Pengaturan via `PATCH /api/v1/me` dengan hanya dua field profil yang di-trim.
- [ ] Uji login Google live, refresh profil, penyimpanan sukses, validasi `422`, sesi `401`, dan error jaringan. Pastikan sidebar, header, dan Pengaturan hanya berubah setelah respons sukses.

### P1 — Penghapusan akun server

- [x] Tampilkan konfirmasi hanya pada sesi server aktif, kirim `DELETE /api/v1/akun`, dan tangani `204 No Content` tanpa parsing JSON.
- [ ] Uji respons `204`, `401`, dan kegagalan jaringan live; pastikan token, profil, draft, dan data server dibersihkan setelah sukses.

### P2 — Bersihkan elemen Pengaturan dan label non-API

- [x] Audit sisa subteks, nilai contoh, indikator perubahan lokal, dan status integrasi yang belum benar-benar terhubung (misalnya Drive). Jangan menampilkan status seolah-olah sudah tersinkron.
- [x] Pertahankan label tegas bahwa ekspor CSV/cetak masih sisi klien dan laporan yang belum berasal dari API adalah demo/pratinjau, bukan laporan resmi atau terverifikasi.

### Integrasi kontrak backend

- [x] Selaraskan adapter profil, field versi/error konflik, replay draft terbaru, dan penghapusan akun dengan routes/controller yang sudah tersedia.
- [ ] Verifikasi integrasi end-to-end memakai akun dan data sintetis setelah environment Google/API siap; jangan anggap implementasi kode atau build sebagai bukti uji live.

## Kontrak dan ketergantungan Backend yang perlu dikunci

- Routes/controller Backend untuk profil, konflik versi, idempotensi intake, dan hapus akun sudah tersedia di branch ini; adapter Frontend telah diselaraskan dengan implementasinya.
- `backend-guide/API-CONTRACT.md` masih berstatus Draft. Minta sign-off lintas tim dan uji live; jangan menyamakan kode yang sudah merged dengan kontrak yang telah disetujui atau integrasi yang sudah tervalidasi.
- Login dan `GET /api/v1/me` mengembalikan `pengguna` serta `profil` (`id_usaha`, `nama_usaha`, `jenis_usaha`). `PATCH /api/v1/me` menerima `nama_usaha` dan `jenis_usaha`; `id_usaha` dilarang.
- `PATCH /api/v1/transaksi/{transaksi}` menerima `versi`; konflik mengembalikan `409 version_conflict` beserta versi yang diminta dan versi terbaru. Reload draft menggunakan replay idempotent `POST /api/v1/input` dengan ID dan payload operasi yang sama.
- `POST /api/v1/input` mengembalikan `409 id_klien_conflict` untuk ID yang dipakai dengan payload berbeda; uji live diperlukan untuk memastikan UX dan tidak menandai draft sebagai sukses.
- `DELETE /api/v1/akun` mengembalikan `204 No Content`; uji live perlu mencakup sesi berakhir dan jaringan putus tanpa mengklaim hasil hapus yang belum dikonfirmasi.
- Intake saat ini mengembalikan `transaksi.ekstraksi`, dan adapter Frontend membacanya untuk mengisi draft.
- Selaraskan envelope error Bahasa Indonesia (`code`, `message`, `errors`, `missing_fields`) dalam uji live; parser Frontend sekarang mempertahankan pesan server, validation errors, dan detail konflik.
- Penghapusan BR-05 kini tersedia melalui `DELETE /api/v1/akun` dengan respons `204 No Content`; verifikasi perilaku transaksional dan penanganan kegagalan pada environment uji sebelum rilis.

## Batas commit

- Commit Frontend (`resources/js/app.js`, `resources/views/welcome.blade.php`) secara terpisah dari migration C-03.
- Pisahkan perubahan konfigurasi staging (CORS/trusted proxies) ke commit konfigurasi tersendiri.
- Jangan mencampur perubahan aplikasi, skema database, dan konfigurasi staging dalam satu commit; catat hasil uji pada commit/PR masing-masing.
