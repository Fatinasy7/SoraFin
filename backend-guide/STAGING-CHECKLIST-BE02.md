# Checklist Uji Staging BE-02 dan Integrasi

Checklist ini digunakan bersama oleh Backend, Frontend, dan QA untuk memverifikasi integrasi Google OIDC, consent, sesi, proxy/HTTPS, serta penerimaan audio sebelum pilot. Gunakan akun dan berkas sintetis khusus staging.

Untuk verifikasi retry `POST /api/v1/input`, `pesan.request_hash`, dan cleanup data sintetis dengan FK `RESTRICT`, ikuti [runbook idempotensi dan cleanup staging](./STAGING-IDEMPOTENCY-CLEANUP.md).

> **Privasi:** Jangan mencantumkan token, nilai hash sesi, API key, credential Google, transkrip, audio, atau data pribadi nyata di dokumen, log temuan, tangkapan layar, terminal bersama, atau tiket.

## Metadata Pengujian

| Metadata | Isian |
|---|---|
| Tanggal | [Isi tanggal pengujian] |
| Environment / URL staging | [Isi nama environment dan URL non-sensitif] |
| Commit / Build | [Isi ID commit atau build] |
| Penguji Backend (BE) | [Nama/inisial] |
| Penguji Frontend (FE) | [Nama/inisial] |
| Penguji QA | [Nama/inisial] |
| Status ringkas | Belum dimulai / Berjalan / Lulus / Gagal |
| Persetujuan hasil staging | [Belum disetujui / Disetujui / Perlu tindak lanjut] |

## 1. Konfigurasi dan Uji Google OIDC

- [ ] Atur `GOOGLE_CLIENT_ID` pada environment backend staging; jangan commit `.env`, client secret, atau nilai credential ke repository.
- [ ] Pastikan origin Frontend staging terdaftar pada konfigurasi Google OAuth yang digunakan.
- [ ] Frontend menggunakan Google Identity Services dan mengirim credential melalui HTTPS ke `POST /api/v1/auth/google`.
- [ ] Uji credential yang valid dan pastikan backend memeriksa signature, issuer, audience, expiry, serta claim wajib.
- [ ] Uji credential invalid, expired, dan credential dari audience lain; pastikan autentikasi ditolak sesuai kontrak.
- [ ] Pastikan credential Google dan token sesi tidak dicatat pada log aplikasi, proxy, APM, atau pelaporan error.

## 2. Skenario Akun, Consent, dan Sesi

### Akun baru

- [ ] Kirim pendaftaran dengan `consent_accepted: true`, `consent_version: "mvp-v1.0"`, nama usaha, dan jenis usaha yang valid.
- [ ] Pastikan record pengguna/usaha hanya dibuat setelah consent valid dan akun mendapat peran MVP `pemilik`.
- [ ] Ulangi request yang sama dan pastikan tidak ada record akun/usaha ganda.
- [ ] Uji consent tidak diterima, versi consent tidak aktif, serta nama/jenis usaha tidak lengkap atau tidak valid; pastikan request ditolak dan record baru tidak tercipta.

### Akun lama tanpa consent aktif

- [ ] Login dengan akun staging yang tidak memiliki consent aktif.
- [ ] Coba intake dan transaksi; backend harus menolak pemrosesan sesuai kontrak, misalnya dengan `consent_required`.
- [ ] Frontend mengarahkan pengguna ke alur consent tanpa memproses atau mengirim ulang data secara otomatis.
- [ ] Ambil teks resmi dari `GET /api/v1/consent/text`, terima versi aktif `mvp-v1.0`, lalu ulangi intake dan pastikan dapat dilanjutkan.

### Bearer token dan masa sesi

- [ ] Pastikan token sesi hanya dikembalikan pada respons login.
- [ ] Pastikan `sesi.token_hash` menyimpan SHA-256 token, bukan token mentah. Lakukan pembandingan hanya secara aman; jangan menampilkan token atau nilai hash pada layar bersama, log, atau bukti uji.
- [ ] Pastikan request memakai `Authorization: Bearer …` melalui HTTPS dan token tidak dikirim ke origin selain API SoraFin.
- [ ] Verifikasi sliding expiry 30 hari dengan akun uji dan cara terkendali. Aktivitas terautentikasi memperpanjang masa berlaku; sesi expired tidak boleh dianggap aktif kembali tanpa autentikasi baru.
- [ ] Uji `POST /api/v1/auth/logout`; token sesi yang dicabut harus ditolak setelah logout.
- [ ] Uji logout semua perangkat dengan lebih dari satu sesi uji; semua sesi terkait harus dicabut.
- [ ] Uji penarikan consent: intake/transaksi berikutnya diblokir, sedangkan akses consent dan logout tetap tersedia.

## 3. Proxy, HTTPS, dan Batas Request

- [ ] Sertifikat HTTPS valid dan URL API staging menggunakan host yang benar.
- [ ] Konfigurasi trusted reverse proxy hanya mempercayai proxy yang dikelola.
- [ ] Uji anti-spoof untuk `X-Forwarded-Host`, `X-Forwarded-Proto`, `X-Forwarded-Prefix`, dan forwarded IP dari klien yang tidak tepercaya; pastikan host, skema, URL, dan kontrol keamanan tidak dapat diubah.
- [ ] CORS hanya mengizinkan origin Frontend yang disetujui dan mendukung header `Authorization`.
- [ ] Batas proxy/web server cukup untuk berkas audio 25.000.000 byte desimal beserta overhead multipart; aplikasi tetap menolak berkas audio yang melebihi 25.000.000 byte.
- [ ] Timeout proxy dan aplikasi memadai untuk upload/pemrosesan tanpa mencatat body request atau header autentikasi.
- [ ] FFprobe tersedia pada staging. Jika tidak tersedia, audio harus ditolak dengan error yang jelas, bukan diproses dengan durasi yang tidak tervalidasi.

## 4. Matriks Browser, Codec, dan Privasi Audio

Catat MIME dan codec aktual dari berkas hasil rekaman; jangan menyimpulkan format hanya dari ekstensi. Jika suatu kombinasi tidak didukung produk, catat sebagai tidak didukung dan jangan memperluas allowlist tanpa keputusan.

| Platform / browser | Container dan codec yang diuji | MIME aktual | Perangkat/build browser | Hasil | Catatan non-sensitif |
|---|---|---|---|---|---|
| Android Chrome / Edge | WebM Opus | [Catat MIME] | [Catat perangkat/build] | Belum diuji | |
| iOS Safari | MP4/AAC | [Catat MIME] | [Catat perangkat/build] | Belum diuji | |
| Desktop browser yang didukung | WebM Opus atau MP4/AAC sesuai hasil rekaman | [Catat MIME] | [Catat browser/build] | Belum diuji | |

### Batas durasi dan ukuran

| Kasus | Data sintetis yang diuji | Hasil yang diharapkan | Hasil aktual |
|---|---:|---|---|
| Durasi di bawah batas | 179 detik | Diterima jika format valid | Belum diuji |
| Durasi tepat batas | 180 detik | Diterima jika format valid | Belum diuji |
| Durasi melebihi batas | 181 detik | Ditolak | Belum diuji |
| Ukuran di bawah batas | 24.999.999 byte | Diterima jika format valid | Belum diuji |
| Ukuran tepat batas | 25.000.000 byte | Diterima jika format valid | Belum diuji |
| Ukuran melebihi batas | 25.000.001 byte | Ditolak | Belum diuji |

### Berkas, cleanup, dan log

- [ ] Uji berkas kosong, rusak, codec tidak cocok, MIME tidak didukung, dan audio yang tidak dapat diperiksa durasinya.
- [ ] Pastikan file audio sementara dihapus setelah pemrosesan berhasil.
- [ ] Pastikan file audio sementara juga dihapus setelah kegagalan validasi, FFprobe, STT, atau ekstraksi.
- [ ] Gunakan penanda sintetis yang tidak berisi data pribadi; periksa log aplikasi, proxy, APM, dan pelaporan error setelah pengujian.
- [ ] Pastikan tidak ada isi audio, transkrip, API key, credential Google, atau token pada log maupun bukti uji. Jangan menyimpan body request/response atau header autentikasi.

## 5. Serah-Terima Frontend dan Uji Bersama

- [ ] Alur login: Google Identity Services mengirim credential ke `POST /api/v1/auth/google`; Frontend tidak mencatat credential.
- [ ] Alur consent: teks dibaca dari `GET /api/v1/consent/text`; akun tanpa consent aktif tidak boleh melanjutkan intake/transaksi sebelum consent diterima.
- [ ] Token bearer saat ini diterima dari respons login dan disimpan hanya di memori, bukan `localStorage`. Cookie `HttpOnly` belum menjadi kontrak implementasi saat ini.
- [ ] Request terautentikasi memakai `Authorization: Bearer …` melalui HTTPS; token dibersihkan dari memori setelah logout.
- [ ] Uji logout perangkat ini melalui `POST /api/v1/auth/logout` dan logout semua perangkat melalui endpoint yang dikontrak backend.
- [ ] Uji input teks melalui `POST /api/v1/input` dengan `id_klien` unik per operasi. Gunakan kembali ID yang sama saat retry dan pastikan draft server yang ditampilkan tidak terduplikasi.
- [ ] Sepakati bersama tim respons sukses/error, status consent, tindakan retry, browser/perangkat yang didukung, dan pencatatan hasil.
- [ ] Setelah staging, cabut sesi uji dan hapus akun serta data sintetis sesuai prosedur tim.

## 6. Log Temuan dan Persetujuan Hasil

Isi catatan singkat saja. Jangan masukkan token, nilai hash, credential, API key, transkrip, audio, atau data pribadi nyata.

| No | Bagian Checklist | Perangkat/Browser | Hasil Lulus/Gagal | Catatan Singkat | Tindak Lanjut |
|---:|---|---|---|---|---|
| 1 | [Isi bagian] | [Isi perangkat/browser] | [Belum diuji / Lulus / Gagal] | [Tanpa data sensitif] | [Pemilik dan tenggat] |
| 2 | [Isi bagian] | [Isi perangkat/browser] | [Belum diuji / Lulus / Gagal] | [Tanpa data sensitif] | [Pemilik dan tenggat] |
| 3 | [Isi bagian] | [Isi perangkat/browser] | [Belum diuji / Lulus / Gagal] | [Tanpa data sensitif] | [Pemilik dan tenggat] |

### Persetujuan

| Peran | Nama/inisial | Keputusan | Tanggal |
|---|---|---|---|
| Backend | [Isi] | [Setuju / Perlu tindak lanjut] | [Isi] |
| Frontend | [Isi] | [Setuju / Perlu tindak lanjut] | [Isi] |
| QA / pemilik staging | [Isi] | [Setuju / Perlu tindak lanjut] | [Isi] |
