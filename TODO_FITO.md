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
- Build berhasil, tetapi login Google live, alur API end-to-end, dan staging belum diverifikasi. Jangan anggap build sebagai bukti integrasi API berhasil.

## Prioritas kerja Fito

### P0 — Smoke test hasil build

- [ ] Jalankan aplikasi hasil build dan cek `#home-greeting`, `#home-date`, seluruh selector sidebar di atas, serta mode demo.
- [ ] Pastikan sapaan dan tanggal sesuai mode, zona waktu, dan nama demo aktif.
- [ ] Pastikan token tidak tersimpan di `localStorage`; jangan menyalin atau membagikan nilai credential saat memeriksa storage.

### P1 — Intake sampai transaksi tersimpan

- [ ] Dengan input sintetis, uji intake → Kartu Konfirmasi Visual → koreksi → simpan.
- [ ] Mulai dari ledger kosong; setelah respons simpan sukses, pastikan ringkasan Beranda dan badge `#transaction-nav-count` berubah dari `0` menjadi `1`.
- [ ] Uji loading, error jaringan, validasi `422`, sesi `401`, consent `403 consent_required`, dan konflik `409`. Pastikan data baru hanya ditandai tersimpan setelah respons server sukses.

### P1 — Onboarding profil

- [ ] Uji agar `nama_usaha` dan `jenis_usaha` yang dikirim saat onboarding langsung masuk ke state memori dan tampil di sidebar, header, serta Pengaturan—tanpa edit manual.
- [ ] Ulangi setelah kontrak backend mengembalikan data profil saat login atau melalui endpoint profil; bedakan perilaku akun lama yang belum punya data usaha.

### P2 — Bersihkan elemen Pengaturan dan label non-API

- [ ] Audit sisa subteks, nilai contoh, indikator perubahan lokal, dan status integrasi yang belum benar-benar terhubung (misalnya Drive). Jangan menampilkan status seolah-olah sudah tersinkron.
- [ ] Pertahankan label tegas bahwa ekspor CSV/cetak masih sisi klien dan laporan yang belum berasal dari API adalah demo/pratinjau, bukan laporan resmi atau terverifikasi.

### P2 — Adapter untuk kontrak backend yang disepakati

- [ ] Sinkronkan adapter profil untuk `nama_usaha`/`jenis_usaha` pada respons login, endpoint baca profil (`GET /me` atau path final), dan endpoint simpan profil.
- [ ] Selaraskan bentuk respons draft dengan kontrak final; saat ini Frontend membaca `transaksi.ekstraksi`.
- [ ] Implementasikan pemetaan error `409`/`422` dan konflik `RESTRICT` BR-05 setelah status, kode error, dan payload detail disepakati. Jangan menampilkan exception database mentah.

## Kontrak dan ketergantungan Backend yang perlu dikunci

- Endpoint, metode, otorisasi, payload, dan bentuk respons untuk mengambil/menyimpan profil usaha (`nama_usaha`, `jenis_usaha`), termasuk penyertaan data profil pada login dan `GET /me`.
- Bentuk respons intake: implementasi sekarang mengembalikan `transaksi.ekstraksi`; jika kontrak baru memilih `draf_transaksi`, perubahan Backend dan adapter Frontend harus disepakati bersama.
- Envelope error Bahasa Indonesia yang konsisten, khususnya nama `code`, `message`, `errors`, dan `missing_fields`. Perilaku `409` untuk versi yang kedaluwarsa dan ID idempotensi dengan payload berbeda belum boleh diasumsikan tersedia.
- Endpoint dan respons penghapusan akun BR-05 belum tersedia. Migration [2027_01_02_063624_restrict_transaction_and_audit_foreign_keys.php](database/migrations/2027_01_02_063624_restrict_transaction_and_audit_foreign_keys.php) menetapkan lima FK terkait sebagai `RESTRICT`/`NO ACTION`; kolom FK dan PK terkait memakai `BIGINT UNSIGNED`. Service penghapusan akun perlu mengorkestrasi penghapusan anak secara eksplisit di dalam `DB::transaction()`.
- Sebelum implementasi BR-05, sepakati kode HTTP/error untuk penolakan yang dapat dipulihkan versus kegagalan FK yang tak terduga. Kegagalan DB internal tidak boleh ditampilkan sebagai detail SQL kepada pengguna.

## Batas commit

- Commit Frontend (`resources/js/app.js`, `resources/views/welcome.blade.php`) secara terpisah dari migration C-03.
- Pisahkan perubahan konfigurasi staging (CORS/trusted proxies) ke commit konfigurasi tersendiri.
- Jangan mencampur perubahan aplikasi, skema database, dan konfigurasi staging dalam satu commit; catat hasil uji pada commit/PR masing-masing.
