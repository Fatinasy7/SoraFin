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
- Perubahan profil usaha saat sesi server aktif hanya memperbarui tampilan/state memori; belum tersimpan ke server. Login Google saat ini belum mengembalikan `nama_usaha` atau `jenis_usaha`.
- Audit P0 smoke test selesai pada 2 Januari 2027: token tidak ditemukan di storage browser, tanggal/sapaan memakai `Asia/Jakarta`, navigasi empat panel dan breakpoint diuji, serta ringkasan Transaksi tidak lagi memakai angka statis saat mode server. Login Google live dan data server end-to-end belum diuji.
- Audit label P2 selesai: klaim sinkronisasi/Drive dan angka penyimpanan contoh di Pengaturan sudah diubah agar jelas sebagai belum tersedia/demo; label `Auto-sync` laporan juga ditandai demo.
- Frontend menangani `409 id_klien_conflict` dari `POST /api/v1/input` dengan pesan server atau fallback yang jelas. Integrasi end-to-end menunggu backend merge karena controller lokal belum mengeluarkan kode tersebut.
- Build berhasil, tetapi login Google live, alur API end-to-end, dan staging belum diverifikasi. Jangan anggap build sebagai bukti integrasi API berhasil.

## Prioritas kerja Fito

### P0 — Smoke test hasil build

- [x] Jalankan aplikasi hasil build dan cek `#home-greeting`, `#home-date`, seluruh selector sidebar di atas, serta mode demo.
- [x] Pastikan sapaan dan tanggal sesuai mode, zona waktu, dan nama demo aktif.
- [x] Pastikan token tidak tersimpan di `localStorage`; jangan menyalin atau membagikan nilai credential saat memeriksa storage.

### P1 — Intake sampai transaksi tersimpan

- [ ] Dengan input sintetis, uji intake → Kartu Konfirmasi Visual → koreksi → simpan.
- [ ] Mulai dari ledger kosong; setelah respons simpan sukses, pastikan ringkasan Beranda dan badge `#transaction-nav-count` berubah dari `0` menjadi `1`.
- [ ] Uji loading, error jaringan, validasi `422`, sesi `401`, consent `403 consent_required`, dan konflik `409`. Pastikan data baru hanya ditandai tersimpan setelah respons server sukses.
- [x] Tampilkan pesan khusus untuk `409 id_klien_conflict`; gunakan pesan server bila tersedia dan fallback yang jelas.

### P1 — Onboarding profil

- [ ] Uji agar `nama_usaha` dan `jenis_usaha` yang dikirim saat onboarding langsung masuk ke state memori dan tampil di sidebar, header, serta Pengaturan—tanpa edit manual.
- [ ] Ulangi setelah kontrak backend mengembalikan data profil saat login atau melalui endpoint profil; bedakan perilaku akun lama yang belum punya data usaha.

### P2 — Bersihkan elemen Pengaturan dan label non-API

- [x] Audit sisa subteks, nilai contoh, indikator perubahan lokal, dan status integrasi yang belum benar-benar terhubung (misalnya Drive). Jangan menampilkan status seolah-olah sudah tersinkron.
- [x] Pertahankan label tegas bahwa ekspor CSV/cetak masih sisi klien dan laporan yang belum berasal dari API adalah demo/pratinjau, bukan laporan resmi atau terverifikasi.

### P2 — Adapter untuk kontrak backend yang disepakati

- [ ] Tahan perubahan adapter sampai Backend menyinkronkan `backend-guide/API-CONTRACT.md` dengan `routes/api.php` dan keputusan kontraknya eksplisit.
- [ ] Setelah sinkron, selaraskan adapter profil, bentuk respons draft, field versi/error konflik, serta hapus akun. Jangan menebak endpoint/payload atau menampilkan exception database mentah.

## Kontrak dan ketergantungan Backend yang perlu dikunci

- `backend-guide/API-CONTRACT.md` dan `routes/api.php` belum sinkron dengan ringkasan kontrak terbaru; jangan implementasikan perubahan API Frontend sebelum Backend memperbarui keduanya.
- Audit read-only branch lokal (2 Januari 2027): `POST /api/v1/auth/google` tersedia, tetapi respons sukses hanya memuat `pengguna.id_pengguna`, `pengguna.nama`, dan `pengguna.peran`—tanpa `id_usaha`, `nama_usaha`, atau `jenis_usaha`. `GET/PATCH /api/v1/me` belum ada di routes.
- `PATCH /api/v1/transaksi/{transaksi}` lokal tidak menerima field versi. Controller menaikkan dan mengembalikan `versi`, tetapi tidak membandingkan versi request dan tidak mengeluarkan `409 version_conflict`; konflik status mengembalikan `409` dengan `message` saja.
- `DELETE /api/v1/akun` belum ada di routes branch lokal; tetap blocked sampai PR Backend yang menambah endpoint itu di-merge.
- Backend telah mengonfirmasi `id_klien_conflict` untuk Frontend, tetapi controller intake lokal masih mengembalikan record lama dengan `200` untuk ID yang sudah dipakai. Uji integrasi kode konflik menunggu merge Backend.
- Endpoint, metode, otorisasi, payload, dan bentuk respons untuk mengambil/menyimpan profil usaha (`nama_usaha`, `jenis_usaha`), termasuk penyertaan data profil pada login dan `GET /me`.
- Bentuk respons intake: implementasi sekarang mengembalikan `transaksi.ekstraksi`; jika kontrak baru memilih `draf_transaksi`, perubahan Backend dan adapter Frontend harus disepakati bersama.
- Selaraskan envelope error Bahasa Indonesia, khususnya nama `code`, `message`, `errors`, dan `missing_fields`. `409 version_conflict` belum ada di controller lokal; Backend mengonfirmasi `id_klien_conflict` untuk Frontend, tetapi controller lokal belum mengeluarkan kode itu.
- Endpoint dan respons penghapusan akun BR-05 belum tersedia. Migration [2027_01_02_063624_restrict_transaction_and_audit_foreign_keys.php](database/migrations/2027_01_02_063624_restrict_transaction_and_audit_foreign_keys.php) menetapkan lima FK terkait sebagai `RESTRICT`/`NO ACTION`; kolom FK dan PK terkait memakai `BIGINT UNSIGNED`. Service penghapusan akun perlu mengorkestrasi penghapusan anak secara eksplisit di dalam `DB::transaction()`.
- Sebelum implementasi BR-05, sepakati kode HTTP/error untuk penolakan yang dapat dipulihkan versus kegagalan FK yang tak terduga. Kegagalan DB internal tidak boleh ditampilkan sebagai detail SQL kepada pengguna.

## Batas commit

- Commit Frontend (`resources/js/app.js`, `resources/views/welcome.blade.php`) secara terpisah dari migration C-03.
- Pisahkan perubahan konfigurasi staging (CORS/trusted proxies) ke commit konfigurasi tersendiri.
- Jangan mencampur perubahan aplikasi, skema database, dan konfigurasi staging dalam satu commit; catat hasil uji pada commit/PR masing-masing.
