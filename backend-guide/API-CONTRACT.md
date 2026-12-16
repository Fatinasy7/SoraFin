# Kontrak API Backend SoraFin

**Status:** Draft untuk review Backend, Product/System Analyst, dan Frontend  
**Diselaraskan:** 16 Desember 2026  
**Rujukan:** [Product Requirements](../PRODUCT-REQUIREMENTS.md), [backlog Backend](./tasks.md)

Dokumen ini mencatat perilaku API yang ada dan keputusan BE-00 yang dikonfirmasi Backend. Draft ini belum menggantikan SRS final atau persetujuan lintas tim. Perilaku implementasi dan keputusan produk yang masih terbuka dibedakan di bawah; jangan menganggap konfigurasi provider sebagai persetujuan produk.

## 1. Baseline BE-00

| Area | Keputusan saat ini | Status |
|---|---|---|
| Framework | Laravel 13, PHP `^8.3`, Blade/Vite. Tidak migrasi ke Vue untuk MVP saat ini. | Dikonfirmasi Backend; review lintas tim tetap diperlukan |
| Kanal | Web-first, mobile-first; PWA melalui browser. | Sesuai Product Requirements; detail instalasi/offline masih terbuka |
| Audio | Maksimal 180 detik dan `25_000_000` byte desimal; MIME `audio/webm` dan `audio/mp4`. | Dikonfirmasi Backend; SRS lama yang menyebut 60 detik perlu diselaraskan |
| STT | Konfigurasi saat ini memakai Groq `whisper-large-v3-turbo`, fallback OpenAI. | Implementasi tersedia; provider, wilayah pemrosesan, biaya, timeout, dan retensi perlu persetujuan Product |
| LLM | Default konfigurasi Groq `llama-3.1-8b-instant`. | Sementara; pilihan final belum disetujui |
| Akun dan consent | Login dan consent wajib tersedia sebelum rilis. | Scope dikonfirmasi; metode login, umur sesi, teks/versi consent, dan pencabutan belum diputuskan |
| Transcript | Saat ini disimpan pada tabel `pesan` dan dikembalikan pada respons intake; tidak boleh masuk log aplikasi. | Perilaku saat ini dicatat; retensi, penghapusan, dan kebutuhan UI masih TBD |
| Error API | Bentuk error saat ini didokumentasikan apa adanya. Standardisasi envelope ditunda ke BE-09. | Belum seragam |

Database produksi, backup/enkripsi, retensi data, aturan zona waktu/laporan, dan keputusan final SRS tetap memerlukan persetujuan pemilik terkait.

## 2. Aturan umum API

- Base path versi pertama: `/api/v1`.
- Request dan response berupa JSON kecuali intake audio, yang memakai `multipart/form-data`.
- Semua route produk yang tersedia saat ini memakai middleware sesi bearer. Klien mengirim `Authorization: Bearer <session-token>`. Token sesi tidak dikirim balik oleh route ini.
- Middleware mencari hash SHA-256 token sesi dan menolak sesi tidak ditemukan, dicabut, belum aktif, kedaluwarsa, atau pengguna nonaktif dengan HTTP `401`.
- Endpoint login/penerbitan/pencabutan sesi dan endpoint consent belum tersedia; akan ditentukan pada BE-02 setelah metode dan kebijakannya disetujui.
- Jangan menulis audio, transcript, API key, bearer token, atau hash token ke log aplikasi.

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
| MIME | `audio/webm` atau `audio/mp4` |
| Pemeriksa durasi tidak tersedia | Request ditolak dengan HTTP `422` |

Nilai batas di atas merupakan keputusan Backend untuk kontrak MVP pada 16 Desember 2026. Perubahan terhadap SRS lama dan pengujian dukungan codec/perangkat tetap perlu dicatat oleh Product/Frontend.

#### Idempotensi

`id_klien` unik per pengguna (`UNIQUE (id_pengguna, id_klien)`). Retry dengan ID yang sama mengembalikan pesan/draft yang pertama dengan HTTP `200`; audio tidak diproses ulang dan draft baru tidak dibuat. Klien harus menggunakan ID yang sama hanya untuk retry operasi logis yang sama. Saat ini payload berbeda dengan ID yang sama juga mendapatkan record pertama; kebijakan respons eksplisit untuk konflik payload belum ditetapkan.

#### Respons berhasil

- `201 Created`: pesan dan draft baru dibuat.
- `200 OK`: ID klien sudah pernah diproses; record lama dikembalikan.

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
| `422` | Validasi gagal, termasuk format/ukuran/durasi audio | Response validasi Laravel dengan `message` dan `errors` |
| `503` | STT gagal | `{"message":"...","code":"stt_unavailable"}` |
| `503` | Ekstraksi LLM gagal | `{"message":"...","code":"extraction_unavailable"}` |

Provider error tidak menyertakan payload provider, transcript, atau secret dalam respons. Standardisasi format error lintas endpoint ditunda ke BE-09.

## 4. Koreksi dan konfirmasi transaksi

Semua endpoint di bawah memakai bearer session.

### `PATCH /api/v1/transaksi/{id_transaksi}`

Memperbarui satu atau lebih field draft. Field yang dapat dikirim: `tanggal`, `item`, `jumlah`, `satuan`, `harga_total`, `jenis`, dan `klasifikasi`. Nilai dapat `null` untuk menandai draft belum lengkap. Nilai enum:

- `jenis`: `pemasukan` atau `pengeluaran`
- `klasifikasi`: `usaha` atau `pribadi`

`jumlah` harus numerik dan lebih dari nol; `harga_total` harus integer rupiah dan minimal nol. Setidaknya satu field harus dikirim. Transaksi hanya dapat diubah pemiliknya saat berstatus `Menunggu Konfirmasi`. Perubahan menaikkan `versi`, ditulis ke audit log, dan koreksi klasifikasi memperbarui preferensi klasifikasi.

Respons `200 OK` berisi objek `transaksi` dengan field transaksi, `status`, `versi`, dan `field_ragu`. Mengubah field yang ditandai ragu akan menghapus penanda ragu untuk field itu.

### `POST /api/v1/transaksi/{id_transaksi}/simpan`

Menyimpan transaksi setelah seluruh field berikut tidak kosong: `tanggal`, `item`, `jumlah`, `satuan`, `harga_total`, `jenis`, dan `klasifikasi`. Perubahan status: `Menunggu Konfirmasi` → `Tersimpan`; versi bertambah dan audit log dibuat.

- `200 OK`: transaksi berhasil disimpan.
- `409 Conflict`: transaksi tidak lagi menunggu konfirmasi atau masa konfirmasi yang tercatat telah berakhir.
- `422 Unprocessable Entity`: field wajib masih kosong; respons menyertakan `missing_fields`.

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

Draft boleh memiliki field kosong/ragu. Hanya konfirmasi `simpan` yang mengubah status menjadi `Tersimpan`. Aturan laporan hanya untuk transaksi terkonfirmasi berklasifikasi `usaha` sebagaimana Product Requirements; endpoint ledger/laporan belum tersedia.

## 6. Keputusan dan pekerjaan yang masih terbuka

1. Product/System Analyst menyelaraskan SRS final dengan batas audio 180 detik, byte desimal, dan MIME yang dikonfirmasi Backend.
2. Frontend dan Product menyetujui apakah UI membutuhkan transcript dan `ekstraksi_schema` utuh dalam respons. Tentukan retensi, ekspor, dan penghapusan transcript sebelum kebijakan privasi final.
3. Tetapkan model login, penerbitan/pencabutan sesi, masa berlaku, serta versi dan teks consent sebelum BE-02. Scope wajib sebelum rilis telah dikonfirmasi.
4. Putuskan provider/model LLM final; konfigurasi Groq saat ini sementara. Finalisasi provider STT, biaya, lokasi pemrosesan, dan retry juga memerlukan persetujuan.
5. Tetapkan kebijakan bila ID idempotensi yang sama dipakai untuk payload berbeda.
6. Putuskan format tanggal request kanonis; implementasi koreksi saat ini memakai validasi Laravel `date`, sementara respons memakai `YYYY-MM-DD`.
7. Tentukan representasi JSON kanonis untuk `jumlah`; respons intake dan respons transaksi saat ini berbeda.
8. Tentukan umur draft; jangan menganggap 24 jam sudah diterapkan.
9. Standardisasi envelope error di BE-09, termasuk `code` stabil untuk validasi, otorisasi, konflik, dan error internal.
10. Sepakati engine database produksi, backup/enkripsi, aturan timezone/periode/pembulatan laporan, serta skema penghapusan akun.

## 7. Pemetaan ke implementasi

Kontrak ini mencerminkan route dan kode yang tersedia, bukan pernyataan bahwa API telah disetujui lintas tim:

- [routes/api.php](../routes/api.php)
- [StoreIntakeRequest.php](../app/Http/Requests/StoreIntakeRequest.php)
- [UpdateTransactionRequest.php](../app/Http/Requests/UpdateTransactionRequest.php)
- [TransactionIntakeController.php](../app/Http/Controllers/Api/TransactionIntakeController.php)
- [TransactionConfirmationController.php](../app/Http/Controllers/Api/TransactionConfirmationController.php)
- [TransactionExtractionSchema.php](../app/Services/Transactions/TransactionExtractionSchema.php)
- [AuthenticatePenggunaSession.php](../app/Http/Middleware/AuthenticatePenggunaSession.php)

Perubahan implementasi untuk mengubah perilaku dalam kontrak harus ditinjau terpisah; migration, model, route/controller/request, dan service STT/LLM tidak diubah oleh dokumen ini.
