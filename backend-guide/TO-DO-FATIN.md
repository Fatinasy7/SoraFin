# ToDo Backend Fatin — SoraFin

Dokumen ini merangkum kondisi backend yang terlihat di repository, bantuan/pekerjaan yang sudah tercermin di kode, dan urutan kerja yang disarankan untuk Fatin. Ini bukan bukti bahwa fitur siap rilis. Status terperinci dan batas verifikasi ada di [STATUS-BACKEND.md](./STATUS-BACKEND.md); backlog bersama ada di [tasks.md](./tasks.md).

## Rekomendasi ToDo berikutnya

### 1. Tutup baseline produk dan kontrak API — BE-00/BE-01

Lanjutkan dengan menyepakati SRS final, scope MVP, request/response/error API, dan aturan ekstraksi bersama Product/System Analyst serta Frontend. Cocokkan kontrak dengan route yang ada (`POST /api/v1/input`, `PATCH /api/v1/transaksi/{transaksi}`, serta aksi `simpan` dan `batal`). Catat keputusan yang disetujui; jangan memperlakukan konfigurasi saat ini sebagai persetujuan produk. Hasil verifikasi test terakhir yang tercatat ada di [STATUS-BACKEND.md](./STATUS-BACKEND.md); jumlah itu bukan hasil run pada pembaruan dokumen ini.

**Selesai bila:** dokumen SRS/API memiliki versi, pemilik, keputusan yang relevan, dan contoh respons yang disepakati Frontend.

### 2. Lengkapi autentikasi dan consent — BE-02

Backend BE-02 kini menyediakan verifikasi Google OIDC, bearer session, consent `mvp-v1.0`, logout perangkat saat ini/semua perangkat, dan gerbang consent. Pekerjaan tersisa adalah integrasi Frontend serta verifikasi Google dan konfigurasi pada environment yang disetujui; jangan menyebut alur backend belum tersedia.

**Selesai bila:** integrasi yang disepakati telah diuji end-to-end dan tidak menampilkan credential/token/hash pada log atau bukti uji.

### 3. Tegaskan batas dan verifikasi intake — BE-03/BE-04

BE-03 mencakup penerimaan/validasi input dan lifecycle upload sementara; BE-04 mencakup STT, ekstraksi LLM, dan draft. Jalur intake saat ini menjalankan keduanya bersama. Implementasi hanya menerima MIME `audio/webm` dan `audio/mp4`; codec aktual tidak diperiksa terpisah. Audio asli diproses sementara dan dibersihkan, sementara transcript disimpan di `pesan`. Sepakati perbedaan ini dengan Product/Frontend dan tambahkan tes batas sebelum mengklaim dukungan MIME/codec yang lebih luas.

**Selesai bila:** test endpoint membuktikan batas teks, byte, durasi, MIME, auth/consent, idempotensi, dan cleanup; hasil serta perbedaan kontrak dicatat tanpa mengklaim timeout subprocess nyata teruji bila hanya memakai mock.

### 4. Lanjutkan API ledger, laporan, dan privasi — BE-06 sampai BE-10

Setelah kontrak dan intake terverifikasi, lanjutkan endpoint ledger/dashboard, laporan server dari transaksi yang sudah dikonfirmasi, ekspor/penghapusan data, standar error/observabilitas, dan uji kesiapan pilot. Laporan hanya boleh menghitung transaksi yang memenuhi aturan produk; klaim akurasi, performa, atau kesiapan pilot harus memiliki metode dan hasil ukur.

## Pekerjaan yang sudah tercermin di workspace

Berikut adalah implementasi yang ditemukan saat repository diperiksa. Pencatatan ini menyatakan kondisi file saat ini, bukan klaim bahwa perubahan sudah di-commit, di-deploy, atau disetujui lintas tim.

- **Skema domain:** sembilan migration/model untuk usaha, pengguna, persetujuan, sesi, pesan, transaksi, audit log, preferensi klasifikasi, dan laporan. Ada migration tambahan untuk `field_ragu`. Tabel `pesan` memiliki unique index gabungan `(id_pengguna, id_klien)`.
- **Intake dan draft:** FormRequest memvalidasi tepat satu input teks/audio, teks hingga 10.000 karakter, ukuran audio maksimal `25_000_000` byte, MIME `audio/webm`/`audio/mp4`, dan durasi maksimal 180 detik melalui ffprobe. Codec aktual tidak diperiksa terpisah. Audio asli diproses sebagai file sementara lalu dibersihkan; transcript disimpan di `pesan`. Route intake menangani retry ID klien dan saat ini juga menjalankan STT/ekstraksi sampai draft, sehingga BE-03/BE-04 masih bertumpang-tindih dalam implementasi.
- **STT:** provider Groq (`whisper-large-v3-turbo`) dan OpenAI fallback terhubung ke intake; file audio sementara dibersihkan. Batas dan provider dikonfigurasi di `config/sorafin_stt.php`.
- **Ekstraksi transaksi:** `TransactionExtractor` memanggil LLM dengan JSON Schema dari `TransactionExtractionSchema`, memakai preferensi klasifikasi usaha, tanggal hari ini sebagai default, serta penanda `field_kosong`/`field_ragu`. Prompt mencakup slang nominal seperti goceng, ceban, rb, dan k.
- **Konfirmasi:** pengguna dapat mengubah, menyimpan, atau membatalkan draft. Penyimpanan menolak field wajib yang belum lengkap; aksi dicatat pada audit log dan koreksi klasifikasi memperbarui preferensi.
- **Pengamanan yang sudah tampak:** tes ekstraksi memeriksa error aman tanpa transcript/credential; konfigurasi API key berada di backend. Ini belum menggantikan tinjauan keamanan dan keputusan retensi data.

File implementasi terkait: [TransactionIntakeController.php](../app/Http/Controllers/Api/TransactionIntakeController.php), [TransactionConfirmationController.php](../app/Http/Controllers/Api/TransactionConfirmationController.php), [TransactionExtractor.php](../app/Services/Transactions/TransactionExtractor.php), [TransactionExtractionSchema.php](../app/Services/Transactions/TransactionExtractionSchema.php), dan [TransactionIntakeTest.php](../tests/Feature/TransactionIntakeTest.php).

## Batasan dan catatan verifikasi

- Catatan jumlah dan hasil suite terakhir perlu dibaca dari [STATUS-BACKEND.md](./STATUS-BACKEND.md); hasil tersebut bukan verifikasi staging.
- BE-02 backend telah tersedia; integrasi Frontend dan verifikasi live/staging tetap pending.
- Snapshot lokal sebelumnya menyatakan migrasi dijalankan, tetapi audit repository saat ini belum dapat mengonfirmasi status database lokal karena `database/database.sqlite` tidak tersedia. Feature tests memakai SQLite in-memory; ulangi verifikasi migrasi pada database dev yang disepakati.
- Kode intake menyimpan transcript di tabel `pesan`; kebijakan akses, retensi, ekspor, dan penghapusan transcript perlu diputuskan. Tidak ada penyimpanan audio persisten pada alur intake yang ditemukan. Jangan samakan “tidak dicatat ke log” dengan “tidak disimpan”.
- Dashboard/ledger API, laporan PDF server, ekspor/penghapusan akun, dan kesiapan pilot belum ditemukan sebagai implementasi backend.
- Tinjau diff dan jalankan tes relevan sebelum membuat commit atau menganggap pekerjaan selesai.

## Riwayat bantuan yang dapat dicatat

Dalam percakapan sebelumnya, ruang lingkup bantuan yang diminta mencakup skema inti, intake teks/audio, STT dengan fallback, draft/konfirmasi transaksi, dan ekstraksi LLM yang terhubung ke schema JSON. Komponen-komponen tersebut sekarang ditemukan di repository melalui file-file di atas. Verifikasi terbaru menunjukkan seluruh 22 tes lulus; sebagian keputusan produk dan pekerjaan backend lanjutan masih belum disetujui atau diimplementasikan.
