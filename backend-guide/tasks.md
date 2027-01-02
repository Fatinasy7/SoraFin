# Panduan Backend CatatSuara

Dokumen ini adalah panduan kerja tunggal Backend: ringkasan kondisi proyek, urutan backlog, keputusan yang masih terbuka, dan cara mengerjakan perubahan. Ini bukan spesifikasi produk lengkap; kebutuhan dan kriteria penerimaan bersama tetap ada di [PRODUCT-REQUIREMENTS.md](../PRODUCT-REQUIREMENTS.md).

## Status proyek saat ini

- Repo menggunakan Laravel 13 dengan PHP `^8.3`, Blade, dan Vite. BE-02 backend, route intake, skema inti, dan pipeline dasar STT/LLM sudah ditemukan; integrasi Frontend dan verifikasi staging/live tetap perlu dikonfirmasi.
- Status implementasi dan batas verifikasi terkini dirangkum di [STATUS-BACKEND.md](./STATUS-BACKEND.md). Route intake saat ini menjalankan validasi, STT, ekstraksi, dan pembuatan draft dalam satu jalur; jangan menyamakan batas backlog BE-03/BE-04 dengan pemisahan service.
- Pitch deck menargetkan Laravel 12 dan PWA Vue.js, tetapi repo aktual Laravel 13 dan Blade. Jangan downgrade framework atau migrasi frontend tanpa keputusan arsitektur yang disetujui.
- Sumber ini adalah panduan/backlog, bukan bukti bahwa fitur atau target produk telah selesai.

## Cara mulai mengerjakan

1. Baca requirement dan kriteria penerimaan di [PRODUCT-REQUIREMENTS.md](../PRODUCT-REQUIREMENTS.md), lalu pilih satu ID `BE-xx` di tabel backlog.
2. Pastikan dependensi task selesai dan keputusan yang dibutuhkan sudah disetujui. Jika belum, kerjakan klarifikasi/kontrak lebih dulu; jangan menebak API, schema, auth, provider, atau aturan bisnis.
3. Periksa pola yang sudah ada dan versi PHP/Laravel/paket di repo sebelum mengubah kode. Batasi perubahan pada scope task.
4. Buat tes untuk perilaku yang berubah, jalankan tes terarah dan pemeriksaan yang relevan, lalu laporkan hasil nyata.
5. Perbarui requirement/kontrak/dokumentasi yang terdampak bersama perubahan. Jangan memasukkan secret, data pelanggan, audio, transcript nyata, atau dump produksi ke prompt, kode, tes, log, atau commit.

## Backlog Backend

Urutan berikut menggambarkan cakupan pekerjaan; status aktual tiap task harus dikonfirmasi sebelum mulai. Lihat PRODUCT REQUIREMENTS untuk detail perilaku dan kriteria penerimaan.

| ID | Pekerjaan | Prasyarat utama |
|---|---|---|
| BE-00 | Konfirmasi baseline teknis dan keputusan lintas tim | Tidak ada; koordinasikan dengan Product dan Frontend |
| BE-01 | Tetapkan kontrak API dan model data | BE-00, FE-00 |
| BE-02 | Bangun autentikasi, sesi, dan consent | BE-00–01, FE-02 |
| BE-03 | Terima/validasi input teks/audio dan lifecycle upload sementara | BE-01–02, FE-03 |
| BE-04 | Integrasikan STT dan ekstraksi menjadi draft tervalidasi | BE-00–01, BE-03, FE-04 |
| BE-05 | Buat alur koreksi, konfirmasi, klasifikasi, dan penyimpanan ledger | BE-01–04, FE-05 |
| BE-06 | Sediakan API ledger, ringkasan, dan dashboard | BE-01–02, BE-05, FE-06 |
| BE-07 | Hasilkan laporan/ekspor dari transaksi terkonfirmasi | BE-01, BE-05–06, FE-07 |
| BE-08 | Terapkan ekspor data, penghapusan, privasi, dan retensi | BE-00, BE-02–03, BE-05, FE-08 |
| BE-09 | Standarkan error, keamanan, dan observabilitas | BE-01–08, FE-09 |
| BE-10 | Verifikasi integrasi, performa, dan kesiapan rilis/pilot | BE-02–09, FE-10 |
| BE-11 | Tetapkan entitlement dan kesiapan monetisasi bila disetujui | BE-00–01, BE-06–07, FE-11 |

Fitur yang ditunda dari MVP menurut pitch deck: OCR nota, akun karyawan/multi-user, STT dialek daerah, dan WhatsApp sebagai kanal input utama.

### Batas BE-03 dan BE-04

BE-03 mencakup validasi input teks/audio, batas ukuran/durasi, MIME yang diterima, dan lifecycle file upload sementara. BE-04 mencakup transkripsi, ekstraksi LLM, dan pembuatan draft. Implementasi saat ini masih mengorkestrasi kedua cakupan itu melalui jalur intake yang sama.

Implementasi hanya menerima MIME `audio/webm` dan `audio/mp4`; pemeriksaan durasi dengan ffprobe tidak memvalidasi codec aktual. Audio asli diproses sebagai file sementara lalu dibersihkan, bukan disimpan persisten. Alur ini tidak menggunakan private disk terkelola; perlindungan direktori sementara bergantung pada konfigurasi runtime/deployment. Transcript tetap disimpan di `pesan`. Jangan menganggap `audio/aac`, `audio/ogg`, validasi Opus/AAC, atau penyimpanan audio privat persisten sudah tersedia tanpa perubahan yang disetujui dan diverifikasi.

## Keputusan yang harus dikonfirmasi

Sebelum kontrak atau implementasi bergantung padanya, pastikan keputusan berikut tercatat dan disetujui:

- SRS final, pemilik keputusan, dan scope rilis yang disepakati.
- API style/versioning, request/response/error, serta pemilik perubahan kontrak.
- Metode autentikasi dan consent; database, kepemilikan data, backup, dan enkripsi.
- Provider/model STT dan LLM, lokasi pemrosesan, timeout/retry, biaya, serta retensi/penghapusan audio.
- Batas audio: pitch deck menargetkan 3 menit, sedangkan SRS lama menyebut 60 detik. Selaraskan SRS dan API spec sebelum menjadikannya batas kontrak.
- Aturan timezone, periode laporan, mata uang, pembulatan, dan definisi perhitungan.
- Kebijakan entitlement, pembayaran, harga, refund, dan fitur paket. Harga/unit economics di pitch deck hanya simulasi.
- Rencana operasional pilot dan pemilik dukungannya.

Jika keputusan belum tersedia, tandai sebagai **`[MENUNGGU FILE PENDUKUNG: nama/jenis keputusan atau spesifikasi]`**. Jangan menyajikan asumsi sebagai keputusan.

## Target produk yang belum terbukti

- Audio hingga 3 menit.
- Akurasi klasifikasi usaha/pribadi `>85%` pada dataset dan metode ukur yang disetujui.
- PDF siap diunduh dalam `<30 detik` pada kondisi uji yang dicatat.
- Pilot 20–30 UMKM selama 4 minggu.

Semua angka di atas adalah target, bukan hasil yang sudah dicapai. Catat metode dan bukti pengukuran sebelum mengklaim keberhasilan.

## Aturan implementasi dan dokumentasi

- Validasi input di server; batasi semua data pada pemilik akun. Upload audio saat ini bersifat sementara dan dibersihkan setelah pemrosesan; verifikasi perlindungan direktori runtime dan putuskan penyimpanan/retensi persisten secara terpisah.
- Perlakukan output STT/LLM sebagai input tidak tepercaya. Draft ambigu harus ditinjau pengguna; transaksi hanya masuk ledger setelah konfirmasi.
- Cegah duplikasi saat retry dan jangan mencatat secret, audio, transcript sensitif, atau data keuangan yang tidak dibutuhkan ke log.
- Perubahan API, schema, auth, atau aturan bisnis harus ditinjau pihak Backend–Frontend dan Product yang berwenang.
- Dokumentasikan hanya fakta yang telah dipastikan; gunakan contoh sintetis. Perbarui kontrak API, skema data, konfigurasi contoh, atau panduan operasional bila perubahan memang berdampak padanya.

## Alur Git ringkas

- Periksa branch dan status repo; ikuti branch dasar yang ditetapkan tim (`develop` jika aktif, jika tidak `main`).
- Kerjakan satu task per feature branch, misalnya `be/feat/voice-intake` atau `be/fix/ledger-ownership`.
- Gunakan commit Conventional Commits, misalnya `feat(api): tambahkan validasi draft transaksi`.
- Sebelum PR, jalankan tes yang relevan; jelaskan perubahan, hasil tes, risiko, dan perubahan kontrak. Minta review lintas tim untuk perubahan yang memengaruhi integrasi.
