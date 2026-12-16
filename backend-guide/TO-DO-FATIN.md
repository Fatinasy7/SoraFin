# ToDo Backend Fatin — SoraFin

Dokumen ini merangkum kondisi backend yang terlihat di repository, bantuan/pekerjaan yang sudah tercermin di kode, dan urutan kerja yang disarankan untuk Fatin. Ini bukan bukti bahwa fitur siap rilis. Status terperinci dan batas verifikasi ada di [STATUS-BACKEND.md](./STATUS-BACKEND.md); backlog bersama ada di [tasks.md](./tasks.md).

## Rekomendasi ToDo berikutnya

### 1. Tutup baseline produk dan kontrak API — BE-00/BE-01

Suite tes kini lulus: **22 tes, 115 assertion**. Lanjutkan dengan menyepakati SRS final, scope MVP, request/response/error API, autentikasi, consent, dan aturan ekstraksi bersama Product/System Analyst serta Frontend. Cocokkan kontrak dengan route yang ada (`POST /api/v1/input`, `PATCH /api/v1/transaksi/{transaksi}`, serta aksi `simpan` dan `batal`). Catat keputusan yang disetujui; jangan memperlakukan konfigurasi saat ini sebagai persetujuan produk.

**Selesai bila:** dokumen SRS/API memiliki versi, pemilik, keputusan yang relevan, dan contoh respons yang disepakati Frontend.

### 2. Lengkapi autentikasi dan consent — BE-02

Middleware saat ini memvalidasi bearer token terhadap hash sesi, masa berlaku/pencabutan, dan status pengguna. Repository belum menyediakan alur login/penerbitan sesi maupun consent. Rancang dan implementasikan hanya setelah metode login, siklus hidup sesi, teks/versi consent, dan pencatatan persetujuan disetujui.

**Selesai bila:** tes membuktikan login/session lifecycle, akses hanya untuk pengguna yang berhak, consent sesuai keputusan, serta token/hash tidak pernah dikirim ke log atau respons yang tidak semestinya.

### 3. Lanjutkan API ledger, laporan, dan privasi — BE-06 sampai BE-10

Setelah kontrak dan auth selesai, lanjutkan endpoint ledger/dashboard, laporan server dari transaksi yang sudah dikonfirmasi, ekspor/penghapusan data, standar error/observabilitas, dan uji kesiapan pilot. Laporan hanya boleh menghitung transaksi yang memenuhi aturan produk; klaim akurasi, performa, atau kesiapan pilot harus memiliki metode dan hasil ukur.

## Pekerjaan yang sudah tercermin di workspace

Berikut adalah implementasi yang ditemukan saat repository diperiksa. Pencatatan ini menyatakan kondisi file saat ini, bukan klaim bahwa perubahan sudah di-commit, di-deploy, atau disetujui lintas tim.

- **Skema domain:** sembilan migration/model untuk usaha, pengguna, persetujuan, sesi, pesan, transaksi, audit log, preferensi klasifikasi, dan laporan. Ada migration tambahan untuk `field_ragu`. Tabel `pesan` memiliki unique index gabungan `(id_pengguna, id_klien)`.
- **Intake dan draft:** FormRequest memvalidasi tepat satu input teks/audio, ukuran audio maksimal `25_000_000` byte, MIME `audio/webm`/`audio/mp4`, dan durasi maksimal 180 detik melalui ffprobe. Route intake menyimpan draft dan menangani retry ID klien.
- **STT:** provider Groq (`whisper-large-v3-turbo`) dan OpenAI fallback terhubung ke intake; file audio sementara dibersihkan. Batas dan provider dikonfigurasi di `config/sorafin_stt.php`.
- **Ekstraksi transaksi:** `TransactionExtractor` memanggil LLM dengan JSON Schema dari `TransactionExtractionSchema`, memakai preferensi klasifikasi usaha, tanggal hari ini sebagai default, serta penanda `field_kosong`/`field_ragu`. Prompt mencakup slang nominal seperti goceng, ceban, rb, dan k.
- **Konfirmasi:** pengguna dapat mengubah, menyimpan, atau membatalkan draft. Penyimpanan menolak field wajib yang belum lengkap; aksi dicatat pada audit log dan koreksi klasifikasi memperbarui preferensi.
- **Pengamanan yang sudah tampak:** tes ekstraksi memeriksa error aman tanpa transcript/credential; konfigurasi API key berada di backend. Ini belum menggantikan tinjauan keamanan dan keputusan retensi data.

File implementasi terkait: [TransactionIntakeController.php](../app/Http/Controllers/Api/TransactionIntakeController.php), [TransactionConfirmationController.php](../app/Http/Controllers/Api/TransactionConfirmationController.php), [TransactionExtractor.php](../app/Services/Transactions/TransactionExtractor.php), [TransactionExtractionSchema.php](../app/Services/Transactions/TransactionExtractionSchema.php), dan [TransactionIntakeTest.php](../tests/Feature/TransactionIntakeTest.php).

## Batasan dan catatan verifikasi

- Suite terakhir lulus **22 tes dengan 115 assertion**; jalankan kembali tes terkait setelah perubahan backend berikutnya.
- Route yang ada memvalidasi token sesi, tetapi autentikasi pengguna end-to-end belum tersedia.
- Snapshot lokal sebelumnya menyatakan migrasi dijalankan, tetapi audit repository saat ini belum dapat mengonfirmasi status database lokal karena `database/database.sqlite` tidak tersedia. Feature tests memakai SQLite in-memory; ulangi verifikasi migrasi pada database dev yang disepakati.
- Kode intake menyimpan transcript di tabel `pesan`; kebijakan akses, retensi, ekspor, dan penghapusan transcript perlu diputuskan. Jangan samakan “tidak dicatat ke log” dengan “tidak disimpan”.
- Dashboard/ledger API, laporan PDF server, ekspor/penghapusan akun, dan kesiapan pilot belum ditemukan sebagai implementasi backend.
- Ada perubahan backend yang belum di-commit di worktree. Tinjau diff dan jalankan tes sebelum membuat commit atau menganggap pekerjaan selesai.

## Riwayat bantuan yang dapat dicatat

Dalam percakapan sebelumnya, ruang lingkup bantuan yang diminta mencakup skema inti, intake teks/audio, STT dengan fallback, draft/konfirmasi transaksi, dan ekstraksi LLM yang terhubung ke schema JSON. Komponen-komponen tersebut sekarang ditemukan di repository melalui file-file di atas. Verifikasi terbaru menunjukkan seluruh 22 tes lulus; sebagian keputusan produk dan pekerjaan backend lanjutan masih belum disetujui atau diimplementasikan.
