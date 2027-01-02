# Kontrak API Backend SoraFin

**Status:** Draft untuk review Backend, Product/System Analyst, dan Frontend  
**Diselaraskan:** 2 Januari 2027
**Rujukan:** [Product Requirements](../PRODUCT-REQUIREMENTS.md), [backlog Backend](./tasks.md)

Dokumen ini mencatat perilaku API yang ada dan keputusan BE-00 yang ditetapkan pada SRS SoraFin v4.0 final (16 Desember 2026). Kontrak tetap draft sampai disetujui lintas tim. MVP_SoraFin masih berstatus draft untuk sign-off, sehingga perbedaan status dokumen dan rincian yang belum selaras tetap dicatat di bawah. Perilaku implementasi yang belum tersedia tidak dianggap selesai hanya karena sudah ditetapkan dalam SRS.

## 1. Baseline BE-00

| Area | Keputusan saat ini | Status |
|---|---|---|
| Framework | Laravel 13, PHP `^8.3`, Blade/Vite. Tidak migrasi ke Vue untuk MVP saat ini. | Dikonfirmasi Backend; review lintas tim tetap diperlukan |
| Kanal | Web-first, mobile-first; PWA melalui browser. | Sesuai Product Requirements; detail instalasi/offline masih terbuka |
| Audio | Maksimal 180 detik dan `25_000_000` byte desimal; MIME resmi MVP `audio/webm`, `audio/mp4`, `audio/aac`, dan `audio/ogg`. | Ditetapkan SRS v4.0; implementasi Backend saat ini hanya menerima WebM/MP4. Dukungan MIME/codec perangkat perlu diselaraskan dan diuji dengan Frontend |
| STT | Konfigurasi saat ini memakai Groq `whisper-large-v3-turbo`, fallback OpenAI. | Implementasi tersedia; provider, wilayah pemrosesan, biaya, timeout, dan retensi perlu persetujuan Product |
| LLM | Default konfigurasi Groq-compatible memakai `openai/gpt-oss-20b`; pasangan endpoint/model juga dicontohkan di `.env.example`. | Diuji lokal; ketersediaan model dan pilihan final tetap perlu persetujuan |
| Akun dan consent | Google OAuth 2.0 / OpenID Connect adalah metode login utama MVP; OTP email adalah opsional/menyusul. Consent eksplisit aktif `mvp-v1.0` wajib sebelum pemrosesan data. | SRS v4.0; endpoint BE-02 kini tersedia, perlu uji integrasi Google dan Frontend |
| Sesi | Bearer token berlaku 30 hari sejak aktivitas terakhir (sliding expiration) atau sampai dicabut saat logout. | Middleware memperpanjang expiry 30 hari pada permintaan terautentikasi; endpoint logout perangkat saat ini/semua tersedia |
| Transcript | Saat ini disimpan pada tabel `pesan` dan dikembalikan pada respons intake; tidak boleh masuk log aplikasi. | Perilaku saat ini dicatat; retensi, penghapusan, dan kebutuhan UI masih TBD |
| Error API | Validasi API menggunakan envelope `validation_failed`; konflik kontrak yang sudah diterapkan memiliki `code` stabil. | Sebagian distandardisasi; cakupan error/observabilitas BE-09 masih perlu review |

Database produksi, backup/enkripsi, retensi data, aturan zona waktu/laporan, dan keputusan final SRS tetap memerlukan persetujuan pemilik terkait.

## 2. Aturan umum API

- Base path versi pertama: `/api/v1`.
- Request dan response berupa JSON kecuali intake audio, yang memakai `multipart/form-data`.
- Semua route produk selain `POST /api/v1/auth/google` dan `GET /api/v1/consent/text` memerlukan middleware sesi bearer. Klien mengirim `Authorization: Bearer <session-token>`.
- Middleware mencari SHA-256 token pada `sesi.token_hash`, menolak sesi tidak ditemukan, dicabut, belum aktif, kedaluwarsa, atau pengguna nonaktif dengan HTTP `401`, lalu menggeser expiry menjadi 30 hari dari aktivitas saat ini. Token mentah tidak disimpan atau dicatat.
- Consent aktif `mvp-v1.0` harus sudah diberikan sebelum endpoint yang memproses data suara, teks, atau transaksi dapat digunakan. Teks dan versi ditetapkan server-side; checkbox UI tidak boleh tercentang secara default. Endpoint consent dan logout tetap dapat digunakan tanpa consent aktif.
- Google login menerima credential ID token Google Identity Services dan memverifikasi tanda tangan/JWKS serta issuer, audience, dan claim wajib di backend. Credential OAuth tidak disimpan atau dicatat. Untuk akun baru, `nama_usaha`, `jenis_usaha`, dan consent versi aktif harus diberikan sebelum record akun/usaha dibuat; identitas/nama pemilik berasal dari credential Google terverifikasi.
- Token bearer acak hanya dikembalikan satu kali pada respons login; basis data hanya menyimpan hash SHA-256. Logout mencabut sesi perangkat saat ini atau semua sesi pengguna.
- OTP email tetap opsional/menyusul setelah uji pertama MVP dan tidak tersedia pada endpoint saat ini.
- Jangan menulis audio, transcript, API key, bearer token, atau hash token ke log aplikasi.

### Envelope error

Validasi request pada route `api/*` mengembalikan HTTP `422` dengan bentuk:

```json
{
  "code": "validation_failed",
  "message": "Data yang dikirim tidak valid.",
  "errors": {
    "nama_usaha": ["Nama usaha wajib diisi."]
  }
}
```

Konflik domain yang sudah distandardisasi mengembalikan HTTP `409` dengan `code` dan `message`; `details` disertakan bila perlu. Kode yang tersedia mencakup `consent_version_mismatch`, `id_klien_conflict`, `version_conflict`, `transaction_state_conflict`, dan `draft_expired`. Error autentikasi/otorisasi dan kegagalan layanan eksternal belum seluruhnya memakai satu envelope; standardisasi dan observabilitas penuh masih perlu review BE-09.

Contoh payload konflik versi:

```json
{
  "code": "version_conflict",
  "message": "Draft telah berubah. Muat ulang data sebelum mengirim koreksi.",
  "details": {
    "versi_diminta": 2,
    "versi_terkini": 3
  }
}
```

### Endpoint autentikasi dan consent

#### `POST /api/v1/auth/google`

Endpoint publik dengan rate limit. Request JSON:

```json
{
  "credential": "[Google ID token]",
  "nama_usaha": "Warung Uji",
  "jenis_usaha": "Kuliner",
  "consent_accepted": true,
  "consent_version": "mvp-v1.0"
}
```

Untuk akun baru, `nama_usaha`, `jenis_usaha`, `consent_accepted: true`, dan versi consent aktif wajib diberikan; record akun/usaha tidak dibuat sebelum persetujuan tersebut tervalidasi. Jika versinya sudah berubah, server mengembalikan `409 consent_version_mismatch`. Pengguna lama dapat masuk tanpa consent baru, lalu melihat atau memberi persetujuan melalui endpoint consent. Respons berhasil mengembalikan `access_token` sekali, `token_type`, expiry, objek `pengguna`, objek `profil` dengan `id_usaha`, `nama_usaha`, dan `jenis_usaha`, serta status/teks consent aktif. Objek profil memakai struktur yang sama dengan `GET /api/v1/me`. Jangan simpan token mentah di klien persisten atau log; perlakukan seperti bearer credential.

| HTTP | Kondisi |
|---|---|
| `401` | Credential Google tidak valid |
| `403` | Akun tidak aktif |
| `409` | Email/Google ID bertentangan dengan tautan akun yang sudah ada |
| `409` | Versi consent yang dikirim tidak sama dengan versi aktif |
| `422` | Payload tidak valid, consent akun baru belum diberikan, atau data usaha belum lengkap |
| `503` | Verifikasi Google/JWKS tidak tersedia atau client ID belum dikonfigurasi |

#### Profil usaha aktif

Endpoint berikut hanya memerlukan sesi bearer yang valid; pengguna aktif dan usaha selalu diambil dari sesi, bukan dari ID yang dikirim klien.

- `GET /api/v1/me`: membaca objek `pengguna` dan `profil` aktif. Struktur `profil` sama dengan respons login.
- `PATCH /api/v1/me`: memperbarui `nama_usaha` dan `jenis_usaha`. Kedua field wajib berupa string non-kosong setelah trim, maksimal 255 karakter. `id_usaha` dilarang pada payload; usaha sasaran tidak dapat dipilih klien.
- Kedua endpoint tidak memerlukan consent aktif. Tanpa sesi atau jika pengguna nonaktif, request ditolak `401`; payload update tidak valid mengembalikan envelope `422 validation_failed`.

Contoh response `GET /api/v1/me` dan `PATCH /api/v1/me`:

```json
{
  "pengguna": {
    "id_pengguna": 123,
    "nama": "Pemilik Uji",
    "peran": "pemilik"
  },
  "profil": {
    "id_usaha": 456,
    "nama_usaha": "Warung Uji",
    "jenis_usaha": "Kuliner"
  }
}
```

Contoh request `PATCH /api/v1/me`:

```json
{
  "nama_usaha": "Warung Baru",
  "jenis_usaha": "Kuliner"
}
```

#### Consent

- `GET /api/v1/consent/text`: endpoint publik untuk memperoleh versi dan teks resmi sebelum login/pendaftaran.
- `GET /api/v1/consent`: mengembalikan versi, teks resmi server-side, dan apakah consent aktif.
- `POST /api/v1/consent`: menerima `{"accepted": true, "version": "mvp-v1.0"}` dan mencatat versi aktif beserta waktu; versi usang ditolak HTTP `409 consent_version_mismatch`.
- `POST /api/v1/consent/withdraw`: mencatat penarikan consent. Permintaan berikutnya ke endpoint transaksi/intake ditolak dengan HTTP `403`, `code: "consent_required"`; endpoint consent/logout tetap tersedia.

Ketiga route memerlukan sesi bearer, tetapi tidak memerlukan consent aktif. Pengguna yang belum menyetujui melihat teks resmi melalui `GET /api/v1/consent` atau respons `403`.

#### Logout dan sesi

- `POST /api/v1/auth/logout`: mencabut sesi dari bearer token yang sedang digunakan.
- `POST /api/v1/auth/logout-all`: mencabut semua sesi aktif milik pengguna.
- Keduanya memerlukan sesi bearer dan mengembalikan `200 OK`. Request terautentikasi yang sukses memperbarui `kedaluwarsa_pada` ke 30 hari sejak aktivitas terakhir; token yang dicabut/expired ditolak HTTP `401`.

#### Penghapusan akun (BR-05)

`DELETE /api/v1/akun` memerlukan sesi bearer, tetapi tidak memerlukan consent aktif. Sesuai BR-05, endpoint menghapus permanen seluruh data usaha dan seluruh pengguna terkait dalam satu transaksi database; keberhasilan mengembalikan `204 No Content`. Implementasi menghapus dalam urutan: audit log, transaksi, pesan, consent/sesi/preferensi klasifikasi/laporan, pengguna, lalu usaha. Urutan eksplisit ini mematuhi FK `RESTRICT`/`NO ACTION` dan tidak mengandalkan cascade DB. Jika operasi gagal, transaksi database di-rollback agar tidak meninggalkan penghapusan parsial. Seluruh data pengguna/usaha terkait, termasuk histori transaksi dan audit, ikut dihapus sesuai BR-05.

## 3. Intake teks atau audio

### `POST /api/v1/input`

Menerima tepat satu input teks atau audio, melakukan transkripsi bila perlu, membuat draft transaksi, dan mengembalikan hasil untuk ditinjau pengguna.

#### Request

`id_klien` wajib berupa string dengan panjang maksimum 100 karakter.

Untuk input teks, kirim JSON:

```json
{
  "id_klien": "client-generated-id",
  "text": "Penjualan kopi satu gelas goceng"
}
```

`text` wajib berupa string non-kosong dengan panjang maksimum 10.000 karakter.

Untuk input audio, kirim `multipart/form-data` berisi `id_klien` dan `audio`. Jangan kirim `text` bersama `audio`.

| Batas | Nilai yang diterapkan |
|---|---|
| Durasi | Maksimum 180 detik; server mengukur menggunakan `ffprobe`, bukan nilai dari klien |
| Ukuran | Maksimum 25.000.000 byte desimal |
| MIME resmi SRS v4.0 | `audio/webm`, `audio/mp4`, `audio/aac`, atau `audio/ogg` |
| MIME yang diterima implementasi saat ini | `audio/webm` atau `audio/mp4`; validasi belum memeriksa codec aktual |
| Pemeriksa durasi tidak tersedia | Request ditolak dengan HTTP `422` |

Nilai resmi SRS v4.0 adalah 180 detik, 25.000.000 byte desimal, dan empat MIME di atas. Implementasi saat ini hanya mengizinkan `audio/webm` dan `audio/mp4`; `audio/aac` dan `audio/ogg` belum didukung. Validasi memeriksa MIME yang terdeteksi dan durasi dari `ffprobe`, tetapi tidak memverifikasi codec Opus/AAC secara terpisah. Jangan menyatakan dukungan codec/browser sebelum ada keputusan, validasi yang sesuai, dan uji bersama Frontend. MVP_SoraFin masih draft untuk sign-off sehingga status lintas dokumen tetap perlu dikonfirmasi.

Audio dikirim melalui multipart sebagai upload sementara untuk diproses; implementasi saat ini tidak menyimpan audio asli secara persisten dan membersihkan file sementara pada jalur pemrosesan. Transcript hasil input tetap disimpan di tabel `pesan` dan dikembalikan pada respons. Tidak ada private disk terkelola dalam alur ini; perlindungan direktori sementara bergantung pada konfigurasi runtime/deployment dan perlu diverifikasi di sana.

Secara pembagian backlog, BE-03 mencakup penerimaan dan validasi input. Endpoint/controller yang sama saat ini juga menjalankan STT, ekstraksi LLM, dan pembuatan draft (pekerjaan BE-04); batas tersebut adalah batas cakupan backlog, bukan pemisahan service yang sudah diterapkan.

#### Idempotensi

`id_klien` unik per pengguna (`UNIQUE (id_pengguna, id_klien)`). Server menyimpan hash SHA-256 dari input teks yang dinormalisasi atau isi berkas audio; teks/audio mentah tidak ditambahkan ke log. Retry dengan ID dan payload yang sama mengembalikan pesan/draft pertama dengan HTTP `200`; audio/STT/LLM tidak diproses ulang dan draft baru tidak dibuat. Penggunaan ID yang sama untuk payload berbeda mengembalikan HTTP `409` dengan `code: "id_klien_conflict"`. Klien harus menggunakan ID yang sama hanya untuk retry operasi logis yang sama. Record teks legacy tanpa hash dibandingkan dari transcript tersimpan; payload audio legacy tanpa hash tidak dapat dibandingkan secara retrospektif dan diperlakukan sebagai replay kompatibel.

#### Respons berhasil

- `201 Created`: pesan dan draft baru dibuat.
- `200 OK`: ID klien dan payload yang sama pernah diproses; record lama dikembalikan.
- `409 Conflict`: ID klien sudah digunakan untuk payload berbeda (`id_klien_conflict`).

Struktur respons saat ini (atribut `ekstraksi_schema` dijelaskan sesudah contoh):

```json
{
  "pesan": {
    "id_pesan": 123,
    "id_klien": "client-generated-id",
    "transkrip": "[transkrip sintetis]"
  },
  "transaksi": {
    "id_transaksi": 456,
    "status": "Menunggu Konfirmasi",
    "versi": 1,
    "ekstraksi": {
      "tanggal": "2026-12-16",
      "item": "Kopi",
      "jumlah": 1,
      "satuan": "gelas",
      "harga_total": 5000,
      "jenis": "pemasukan",
      "klasifikasi": "usaha",
      "field_kosong": [],
      "field_ragu": []
    }
  },
  "transkripsi_dilakukan": false
}
```

Respons nyata juga menyertakan `ekstraksi_schema` sebagai objek JSON Schema. `transkrip` dan `ekstraksi_schema` memang dikirim oleh implementasi saat ini. Kebutuhan Frontend terhadap transcript dan pengiriman seluruh schema perlu ditinjau; retensi transcript belum diputuskan.

#### Bentuk error saat ini

| HTTP | Kondisi | Bentuk yang dikembalikan |
|---|---|---|
| `401` | Sesi tidak valid | `{"message":"Unauthenticated."}` |
| `422` | Validasi gagal, termasuk format/ukuran/durasi audio | Envelope `code: "validation_failed"`, `message`, dan `errors` |
| `503` | STT gagal | `{"message":"...","code":"stt_unavailable"}` |
| `503` | Ekstraksi LLM gagal | `{"message":"...","code":"extraction_unavailable"}` |

Untuk observabilitas internal, kegagalan LLM memetakan HTTP `404` ke `model_not_found`, `429` ke `rate_limited`, timeout ke `timeout`, dan status lain ke `provider_error`; endpoint tetap mengembalikan envelope generik `503 extraction_unavailable`. STT mencatat konteks provider/model/status dan mencoba fallback hanya untuk kegagalan retryable. Log tidak menyimpan payload/body provider, transcript, bearer token, credential, ataupun API key. Standardisasi penuh error lintas endpoint tetap perlu review BE-09.

## 4. Koreksi dan konfirmasi transaksi

Semua endpoint di bawah memakai bearer session.

### `PATCH /api/v1/transaksi/{id_transaksi}`

Memperbarui satu atau lebih field draft. Field yang dapat dikirim: `tanggal`, `item`, `jumlah`, `satuan`, `harga_total`, `jenis`, dan `klasifikasi`. Nilai dapat `null` untuk menandai draft belum lengkap. `versi` opsional dapat dikirim sebagai versi yang dibaca klien; jika tidak sama dengan versi terbaru setelah row dikunci, server mengembalikan `409` (`version_conflict`) tanpa mengubah draft. Nilai enum:

- `jenis`: `pemasukan` atau `pengeluaran`
- `klasifikasi`: `usaha` atau `pribadi`

`jumlah` harus numerik dan lebih dari nol; `harga_total` harus integer rupiah dan minimal nol. Setidaknya satu field harus dikirim. Transaksi hanya dapat diubah pemiliknya saat berstatus `Menunggu Konfirmasi`. Perubahan menaikkan `versi`, ditulis ke audit log, dan koreksi klasifikasi memperbarui preferensi klasifikasi.

Respons `200 OK` berisi objek `transaksi` dengan field transaksi, `status`, `versi`, dan `field_ragu`. Mengubah field yang ditandai ragu akan menghapus penanda ragu untuk field itu. Konflik versi mengembalikan `details.versi_diminta` dan `details.versi_terkini`.

### `POST /api/v1/transaksi/{id_transaksi}/simpan`

Menyimpan transaksi setelah seluruh field berikut tidak kosong: `tanggal`, `item`, `jumlah`, `satuan`, `harga_total`, `jenis`, dan `klasifikasi`. Perubahan status: `Menunggu Konfirmasi` → `Tersimpan`; versi bertambah dan audit log dibuat.

- `200 OK`: transaksi berhasil disimpan.
- `409 Conflict`: kode `transaction_state_conflict` bila transaksi tidak lagi menunggu konfirmasi, atau `draft_expired` bila masa konfirmasi yang tercatat telah berakhir.
- `422 Unprocessable Entity`: envelope `validation_failed`; field wajib yang masih kosong disertakan dalam `errors` dan `missing_fields`.

### `POST /api/v1/transaksi/{id_transaksi}/batal`

Perubahan status: `Menunggu Konfirmasi` → `Dibatalkan`; versi bertambah dan audit log dibuat. Respons `200 OK` berisi transaksi terbaru.

### Status dan kedaluwarsa

Status yang didukung skema adalah `Menunggu Konfirmasi`, `Tersimpan`, `Dibatalkan`, dan `Kedaluwarsa`. Transaksi di luar kepemilikan pengguna menghasilkan `404`; perubahan pada status selain `Menunggu Konfirmasi` menghasilkan `409`.

Kolom `kedaluwarsa_pada` tersedia, tetapi intake saat ini tidak mengisinya. Karena itu kontrak belum menetapkan umur draft 24 jam sebagai perilaku yang berjalan; aturan umur draft memerlukan keputusan dan implementasi terpisah.

## 5. Kontrak data transaksi

| Field | Bentuk | Aturan |
|---|---|---|
| `tanggal` | date atau `null` pada draft | Diserialisasi sebagai `YYYY-MM-DD`; ekstraksi memakai timezone usaha, fallback `Asia/Jakarta`, dan tanggal hari ini bila tanggal tidak disebut |
| `item` | string atau `null` | Deskripsi/item transaksi |
| `jumlah` | number/string desimal atau `null` saat ini | Lebih dari nol; penyimpanan database memiliki presisi 3 angka desimal. Respons intake menormalisasi ke number, sementara respons koreksi/konfirmasi dapat menserialisasi cast Eloquent sebagai string desimal; representasi JSON kanonis perlu disepakati BE-01 |
| `satuan` | string atau `null` | Satuan kuantitas |
| `harga_total` | integer rupiah atau `null` | Rupiah bulat, tidak negatif |
| `jenis` | enum atau `null` | `pemasukan` / `pengeluaran` |
| `klasifikasi` | enum atau `null` | `usaha` / `pribadi` |
| `field_kosong` | array nama field | Nilai yang belum tersedia |
| `field_ragu` | array nama field | Nilai yang perlu ditinjau pengguna |

Draft boleh memiliki field kosong/ragu. Hanya konfirmasi `simpan` yang mengubah status menjadi `Tersimpan`. BE-06 kini menyediakan endpoint ledger dan ringkasan dashboard untuk transaksi terkonfirmasi; generator laporan server BE-07 belum tersedia. Aturan laporan tetap hanya untuk transaksi terkonfirmasi berklasifikasi `usaha` sebagaimana Product Requirements.

## 6. Keputusan dan pekerjaan yang masih terbuka

1. Konfirmasi lintas tim bahwa MVP draft tetap memakai batas audio SRS v4.0 (180 detik, 25.000.000 byte desimal, empat MIME), lalu uji dukungan MIME/codec pada browser target dan selaraskan validasi Backend.
2. Frontend dan Product menyetujui apakah UI membutuhkan transcript dan `ekstraksi_schema` utuh dalam respons. Tentukan retensi, ekspor, dan penghapusan transcript sebelum kebijakan privasi final.
3. Uji integrasi BE-02 bersama Frontend dengan Google client ID khusus environment, termasuk alur Google Identity Services, consent `mvp-v1.0`, sesi sliding 30 hari, dan logout. OTP email tetap opsional/menyusul.
4. Putuskan provider/model LLM final; pasangan Groq/model pada konfigurasi contoh sudah diuji lokal tetapi masih sementara. Finalisasi provider STT, biaya, lokasi pemrosesan, dan retry juga memerlukan persetujuan.
5. Putuskan format tanggal request kanonis; implementasi koreksi saat ini memakai validasi Laravel `date`, sementara respons memakai `YYYY-MM-DD`.
6. Tentukan representasi JSON kanonis untuk `jumlah`; respons intake dan respons transaksi saat ini berbeda.
7. Tentukan umur draft; jangan menganggap 24 jam sudah diterapkan.
8. Lengkapi standardisasi error/observabilitas BE-09 untuk error autentikasi, otorisasi, dan layanan eksternal.
9. Sepakati engine database produksi, backup/enkripsi, serta aturan timezone/periode/pembulatan laporan.

Untuk validasi staging pascamigrasi dan pembersihan data sintetis, gunakan [runbook idempotensi dan cleanup staging](./STAGING-IDEMPOTENCY-CLEANUP.md); runbook tersebut tidak menjalankan migration atau cleanup secara otomatis.

## 7. Pemetaan ke implementasi BE-02 dan profil

Implementasi backend BE-02 dan profil pengguna saat ini tersedia melalui:

- [AuthController.php](../app/Http/Controllers/Api/AuthController.php), [GoogleLoginRequest.php](../app/Http/Requests/GoogleLoginRequest.php), dan [GoogleIdTokenVerifier.php](../app/Services/Auth/GoogleIdTokenVerifier.php)
- [ConsentController.php](../app/Http/Controllers/Api/ConsentController.php), [ConsentManager.php](../app/Services/Auth/ConsentManager.php), dan [RequireActiveConsent.php](../app/Http/Middleware/RequireActiveConsent.php)
- [AuthenticatePenggunaSession.php](../app/Http/Middleware/AuthenticatePenggunaSession.php) serta route BE-02 pada [routes/api.php](../routes/api.php)
- [CurrentUserController.php](../app/Http/Controllers/Api/CurrentUserController.php), [UpdateBusinessProfileRequest.php](../app/Http/Requests/UpdateBusinessProfileRequest.php), dan [AuthenticatedProfilePayload.php](../app/Services/Auth/AuthenticatedProfilePayload.php)

Endpoint profil membaca dan memperbarui usaha dari sesi pengguna, bukan ID yang dipilih klien. Login dan `GET /api/v1/me` menyertakan profil dengan struktur konsisten. Google client ID perlu dikonfigurasi pada environment deployment (`GOOGLE_CLIENT_ID`); live sign-in dan credential exchange frontend belum diverifikasi. OTP tidak termasuk implementasi awal.

## 8. Pemetaan ke implementasi

Kontrak ini mencerminkan route dan kode yang tersedia, bukan pernyataan bahwa API telah disetujui lintas tim:

- [routes/api.php](../routes/api.php)
- [StoreIntakeRequest.php](../app/Http/Requests/StoreIntakeRequest.php)
- [UpdateTransactionRequest.php](../app/Http/Requests/UpdateTransactionRequest.php)
- [TransactionIntakeController.php](../app/Http/Controllers/Api/TransactionIntakeController.php)
- [TransactionConfirmationController.php](../app/Http/Controllers/Api/TransactionConfirmationController.php)
- [TransactionExtractionSchema.php](../app/Services/Transactions/TransactionExtractionSchema.php)
- [AuthenticatePenggunaSession.php](../app/Http/Middleware/AuthenticatePenggunaSession.php)
- [AccountDeletionService.php](../app/Services/AccountDeletionService.php) untuk orkestrasi hapus akun BR-05 di atas FK `RESTRICT`/`NO ACTION`
- Migration idempotensi [2027_01_02_071302_add_request_hash_to_pesan_table.php](../database/migrations/2027_01_02_071302_add_request_hash_to_pesan_table.php)

Draft intake tetap memakai nama `transaksi.ekstraksi` (bukan `draf_transaksi`); `POST /api/v1/input` tidak mengubah envelope yang sedang dipakai Frontend.

## 9. Ledger dan ringkasan dashboard (BE-06)

Endpoint BE-06 telah diimplementasikan dan diuji. Kontrak di bawah tetap draft untuk review Backend, Product, dan Frontend.

### Aturan umum BE-06

- Kedua endpoint memakai middleware `pengguna.session` dan `pengguna.consent`; consent aktif `mvp-v1.0` wajib.
- Isolasi usaha diambil dari pengguna terautentikasi (`pengguna.id_usaha`); klien tidak dapat memilih usaha lewat parameter request.
- Ledger dan agregasi hanya memakai transaksi berstatus `Tersimpan`; draft, `Dibatalkan`, dan `Kedaluwarsa` tidak dihitung.
- Filter tanggal bersifat inklusif pada kolom tanggal kalender transaksi bertipe `date`; ringkasan mengembalikan timezone usaha sebagai metadata.
- `harga_total`, pemasukan, pengeluaran, dan selisih dinyatakan sebagai integer rupiah.
- Error mengikuti bentuk API yang saat ini berlaku: `401` untuk sesi tidak sah, `403` dengan `code: "consent_required"` untuk consent tidak aktif, dan response validasi Laravel `422` untuk query tidak valid.

### `GET /api/v1/transaksi`

Mengembalikan daftar ledger terkonfirmasi milik usaha dari sesi aktif, memakai query tenant-scoped dan mengurutkan hasil secara deterministik.

Query parameter:

| Parameter | Aturan |
|---|---|
| `dari` | Opsional, tanggal `YYYY-MM-DD`; batas awal inklusif |
| `sampai` | Opsional, tanggal `YYYY-MM-DD`; batas akhir inklusif |
| `jenis` | Opsional: `pemasukan` atau `pengeluaran` |
| `klasifikasi` | Opsional: `usaha` atau `pribadi` |
| `page` | Integer minimal 1; default `1` |
| `per_page` | Integer 1–100; default `20` |
| `sort` | `terbaru` atau `terlama`; default `terbaru` |

`dari` dan `sampai` dapat dipakai sendiri-sendiri. Jika keduanya dikirim, `dari` tidak boleh melewati `sampai`. Pengurutan `terbaru` menggunakan `tanggal DESC, id_transaksi DESC`; `terlama` menggunakan kedua field secara ascending agar hasil deterministik.

Respons `200 OK` berisi `data` dan `meta` pagination/filter. Metadata mencakup halaman aktif, ukuran halaman, jumlah halaman, total, filter tanggal/jenis/klasifikasi yang diterapkan, dan urutan. Setiap item hanya mengekspos field ledger yang diperlukan: `id_transaksi`, `tanggal`, `item`, `jumlah`, `satuan`, `harga_total`, `jenis`, `klasifikasi`, `status`, dan `versi`. Field internal seperti `id_pesan`, `id_pencatat`, dan log audit tidak dikembalikan.

Contoh respons:

```json
{
  "data": [
    {
      "id_transaksi": 456,
      "tanggal": "2026-12-16",
      "item": "Kopi",
      "jumlah": 1,
      "satuan": "gelas",
      "harga_total": 5000,
      "jenis": "pemasukan",
      "klasifikasi": "usaha",
      "status": "Tersimpan",
      "versi": 3
    }
  ],
  "meta": {
    "current_page": 1,
    "per_page": 20,
    "last_page": 1,
    "total": 1,
    "filters": {
      "dari": null,
      "sampai": null,
      "jenis": null,
      "klasifikasi": null
    },
    "sort": "terbaru"
  }
}
```

### `GET /api/v1/dashboard/ringkasan`

Mengembalikan agregasi pemasukan, pengeluaran, selisih, dan jumlah transaksi untuk transaksi `Tersimpan` dalam periode yang diminta. `dari` dan `sampai` wajib, berupa tanggal `YYYY-MM-DD` inklusif; `dari` harus tidak melewati `sampai`. Ringkasan dipisahkan per `klasifikasi` (`usaha` dan `pribadi`), bukan difilter ke satu klasifikasi.

Respons `200 OK` mengembalikan periode efektif dan timezone usaha serta nilai nol jika periode tidak memiliki transaksi:

```json
{
  "periode": {
    "dari": "2026-12-01",
    "sampai": "2026-12-31",
    "zona_waktu": "Asia/Jakarta"
  },
  "ringkasan": {
    "usaha": {
      "pemasukan": 5000,
      "pengeluaran": 0,
      "selisih": 5000,
      "jumlah_transaksi": 1
    },
    "pribadi": {
      "pemasukan": 0,
      "pengeluaran": 0,
      "selisih": 0,
      "jumlah_transaksi": 0
    }
  }
}
```

Untuk setiap klasifikasi, `pemasukan` adalah jumlah `harga_total` berjenis `pemasukan`, `pengeluaran` adalah jumlah `harga_total` berjenis `pengeluaran`, dan `selisih` adalah pemasukan dikurangi pengeluaran. Draft dan status non-ledger tidak dihitung.

Aturan laporan BE-07 yang hanya memakai klasifikasi `usaha` pada bagian kontrak data transaksi tetap berlaku untuk laporan; ringkasan dashboard memisahkan nilai usaha dan pribadi. Perubahan terhadap batas tersebut memerlukan persetujuan Product.

### Verifikasi BE-06

`php artisan test --compact tests/Feature/TransactionLedgerTest.php` lulus pada 2 Januari 2027: 21 tes, 107 assertion. Ini verifikasi terarah, bukan hasil full suite atau uji integrasi staging.

Status BE-06 tidak menandakan seluruh kesiapan produk selesai: laporan server (BE-07), ekspor data dan retensi (sisa BE-08), standardisasi error/observabilitas penuh (BE-09), serta uji E2E/staging (BE-10) masih tertunda. Orkestrasi penghapusan akun BR-05 tersedia, tetapi perlu uji integrasi di database target sebelum deploy. Google OIDC belum diverifikasi live. Intake audio saat ini hanya menerima MIME WebM/MP4; AAC/OGG serta validasi codec dan matriks browser belum tersedia.

## 10. Catatan integrasi singkat untuk Fitozulhian Jabatami

Catatan ini merangkum urutan endpoint yang dapat dipakai Frontend untuk integrasi; kontrak API tetap memerlukan review lintas tim.

1. **Login dan consent:** ambil teks/versi melalui `GET /api/v1/consent/text`, lalu kirim credential hasil Google Identity Services ke `POST /api/v1/auth/google`. Pendaftaran baru juga mengirim `nama_usaha`, `jenis_usaha`, `consent_accepted: true`, dan `consent_version: "mvp-v1.0"`. Respons login memberikan sesi untuk request berikutnya. Pengguna yang belum memiliki consent aktif dapat memakai `GET /api/v1/consent` dan memberi persetujuan melalui `POST /api/v1/consent` dengan `accepted` dan `version`; penarikan melalui `POST /api/v1/consent/withdraw`. Google OIDC live belum diverifikasi.
2. **Intake:** kirim `POST /api/v1/input` dengan `id_klien` unik untuk operasi logis tersebut dan tepat satu input teks atau audio. Respons berisi draft yang harus ditinjau sebelum disimpan.
3. **Konfirmasi:** koreksi draft melalui `PATCH /api/v1/transaksi/{id_transaksi}`, simpan melalui `POST /api/v1/transaksi/{id_transaksi}/simpan`, atau batalkan melalui `POST /api/v1/transaksi/{id_transaksi}/batal`.
4. **Ledger dan dashboard:** `GET /api/v1/transaksi` menyediakan filter tanggal/jenis/klasifikasi, pagination, dan urutan; `GET /api/v1/dashboard/ringkasan` memerlukan periode `dari` dan `sampai`. Keduanya hanya mengembalikan/menghitung transaksi tersimpan milik usaha dari sesi pengguna.

Semua endpoint terautentikasi memakai sesi bearer pada header Authorization. Perlakukan sesi dan data Google sebagai rahasia: jangan menaruh nilainya di dokumentasi, log, URL, atau penyimpanan klien yang tidak disetujui. Catatan ini tidak menyertakan nilai credential, token, hash, maupun konfigurasi environment.
