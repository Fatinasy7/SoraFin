# Status Implementasi Backend CatatSuara

**Tanggal audit:** 16 Desember 2026
**Cakupan:** kondisi repository saat ini dibandingkan dengan backlog pada [tasks.md](./tasks.md) dan requirement pada [PRODUCT-REQUIREMENTS.md](../PRODUCT-REQUIREMENTS.md).

## Ringkasan

Repository memiliki kerangka Laravel 13 dan halaman demo SoraFin. Backend MVP memiliki skema inti, intake teks/audio, STT Groq dengan fallback OpenAI, ekstraksi transaksi melalui LLM, serta alur draft dan konfirmasi. BE-02 backend kini menyediakan verifikasi Google OIDC, penerbitan bearer dengan hash sesi, sliding expiry 30 hari, consent `mvp-v1.0`, gerbang pemrosesan, dan logout perangkat saat ini/semua perangkat. Integrasi Frontend dan verifikasi Google live belum dilakukan. API ledger/dashboard dan laporan server juga belum diintegrasikan.

Halaman demo sudah memiliki interaksi sisi browser. Data transaksi berasal dari array JavaScript dan hanya hidup selama sesi halaman; pengenalan suara menggunakan Web Speech API browser, ekspor CSV dan dialog cetak juga dibuat di sisi klien. Hal-hal ini bukan bukti bahwa data dikirim atau disimpan oleh backend.

## Yang sudah tersedia

| Area | Kondisi yang ditemukan |
|---|---|
| Baseline aplikasi | Laravel `^13.17`, PHP `^8.3`, Blade, Vite, dan Tailwind CSS tersedia. |
| Route | Route `GET /`, tujuh route BE-02, dan empat route intake/konfirmasi tersedia. |
| Model dan skema dasar | Sembilan migration/model domain tersedia: `usaha`, `pengguna`, `persetujuan`, `sesi`, `pesan`, `transaksi`, `audit_log`, `preferensi_klasifikasi`, dan `laporan`. Scaffold `User` Laravel tetap terpisah/tidak dipakai oleh domain SoraFin. |
| Demo UI | Halaman menampilkan dashboard, transaksi, input teks/suara, dan laporan demo. JavaScript mengelola transaksi dalam memori browser; aksi simpan, hapus, profil, dan pengaturan menyatakan hasilnya hanya untuk sesi demo. |
| Pengujian | Suite mencakup halaman demo, intake, idempotensi, fallback STT, penghapusan audio, ekstraksi LLM, aksi konfirmasi, dan alur BE-02. Verifikasi terarah BE-05 terbaru: `TransactionConfirmationTest.php` 40 tes lulus, 224 assertion; angka full-suite sebelumnya 34/186 belum diverifikasi ulang setelah perubahan BE-05. |

Komponen Laravel bawaan tersebut dapat menjadi fondasi teknis, tetapi tidak berarti autentikasi produk, kepemilikan data, ataupun fitur pembukuan sudah selesai.

## Yang belum dikerjakan

| Backlog | Status audit | Catatan |
|---|---|---|
| BE-00 — Baseline dan keputusan lintas tim | **Sebagian** | SRS SoraFin v4.0 (16 Desember 2026) final menetapkan Laravel 13 + Blade/Vite, PWA, batas audio 180 detik/25.000.000 byte desimal dan MIME WebM/MP4/AAC/OGG, Google OAuth/OIDC, sesi sliding 30 hari, serta consent `mvp-v1.0`. MVP_SoraFin masih draft untuk sign-off. Implementasi audio hanya menerima WebM/MP4 dan butuh validasi codec/browser; LLM Groq masih default sementara. |
| BE-01 — Kontrak API dan model data | **Sebagian** | Sembilan tabel/model inti dan kontrak JSON ekstraksi awal tersedia. Draft route, request/response, idempotensi, status, dan error dicatat dalam [API-CONTRACT.md](./API-CONTRACT.md); signoff lintas tim dan keputusan TBD masih diperlukan. |
| BE-02 — Autentikasi, sesi, dan consent | **Backend inti selesai; integrasi belum** | Credential ID token Google diverifikasi melalui JWKS, issuer, audience, dan claim wajib; akun baru membuat satu usaha/pemilik. Token acak dikembalikan pada login, hanya SHA-256 disimpan. Middleware menggeser expiry 30 hari pada aktivitas terautentikasi. Consent `mvp-v1.0` dapat dibaca/diterima/ditarik; input dan transaksi diblokir tanpa consent aktif. Logout satu/semua sesi tersedia. OTP email opsional/menyusul. Google client ID live, UI/credential exchange Frontend, dan uji deploy masih pending. |
| BE-03 — Penerimaan teks/audio | **Sebagian; penerimaan dan validasi tersedia** | `POST /api/v1/input` menerima teks atau audio, membatasi ukuran dan MIME, serta memeriksa durasi dengan ffprobe. MIME yang diterima saat ini hanya `audio/webm` dan `audio/mp4`; pemeriksaan membaca MIME dan durasi, bukan codec aktual. Upload audio diproses sebagai file sementara dan dibersihkan, bukan disimpan sebagai audio persisten. Transcript tetap disimpan di `pesan`. |
| BE-04 — STT dan ekstraksi draft | **Sebagian; pipeline dasar tersedia** | Jalur intake saat ini juga memanggil STT Groq dengan fallback OpenAI, lalu `TransactionExtractor` untuk membuat draft. Karena orchestration-nya berada di controller intake yang sama, implementasi BE-03 dan BE-04 masih bertumpang-tindih; batas backlog tidak berarti layanan terpisah sudah ada. Keputusan provider/biaya dan pengujian akurasi produk masih perlu ditutup. |
| BE-05 — Konfirmasi dan ledger | **Sebagian** | Draft dapat diubah, disimpan, atau dibatalkan dengan audit log; koreksi klasifikasi memperbarui preferensi. Verifikasi terarah `TransactionConfirmationTest.php`: 40 tes lulus, 224 assertion. |
| BE-06 — API ledger/dashboard | **Kontrak draft; implementasi belum dimulai** | Draf endpoint ledger dan ringkasan dashboard dicatat pada [API-CONTRACT.md](./API-CONTRACT.md); route dan agregasi berbasis data pengguna belum dibuat. |
| BE-07 — Laporan | **Belum dimulai** | Tidak ada generator laporan server; fitur demo hanya ekspor CSV dan membuka dialog cetak browser. |
| BE-08 — Ekspor, penghapusan, privasi, retensi | **Belum dimulai** | Tidak ditemukan implementasi pengelolaan data akun atau kebijakan retensi aplikasi. |
| BE-09 — Error, keamanan, observabilitas | **Belum dimulai** | Standar error dan observabilitas khusus API produk belum tersedia. |
| BE-10 — Integrasi, performa, kesiapan pilot | **Belum dimulai** | Belum dapat diverifikasi sebelum alur backend inti tersedia. |
| BE-11 — Entitlement/monetisasi | **Belum dimulai; bersyarat** | Menunggu keputusan apakah monetisasi masuk scope dan matriks paket disetujui. |

Status di atas adalah hasil inspeksi repository, bukan klaim bahwa pekerjaan di luar repository tidak pernah dilakukan.

## Keputusan yang menghambat implementasi fitur

Keputusan berikut telah ditetapkan pada SRS v4.0 final dan BE-02 backend sudah menerapkannya:

- Google OAuth 2.0 / OpenID Connect sebagai login utama MVP; OTP email opsional/menyusul setelah uji pertama. BE-02 backend tersedia, tetapi belum diuji dengan credential Google produksi.
- Sesi bearer 30 hari sejak aktivitas terakhir (sliding), atau sampai dicabut manual saat logout; telah diimplementasikan dan dites.
- Consent eksplisit versi aktif `mvp-v1.0` wajib sebelum pemrosesan data; gate/accept/withdraw tersedia dan teks resmi dicatat di [PRODUCT-REQUIREMENTS.md](../PRODUCT-REQUIREMENTS.md).
- Audio maksimal 180 detik dan 25.000.000 byte desimal; daftar MIME resmi SRS `audio/webm`, `audio/mp4`, `audio/aac`, `audio/ogg`.

Perbedaan/kehati-hatian yang tetap terbuka:

- SRS v4.0 berstatus final/approved, sedangkan MVP_SoraFin masih draft untuk sign-off. Product/Frontend perlu memastikan tidak ada perubahan scope setelah sign-off MVP.
- Implementasi audio saat ini hanya menerima `audio/webm` dan `audio/mp4`, belum seluruh daftar MIME SRS; dukungan MIME bukan bukti codec kompatibel lintas browser.
- Validasi intake saat ini tidak memeriksa codec Opus/AAC secara terpisah. Dukungan MIME/codec harus dikonfirmasi sebelum menyatakan kombinasi browser tertentu didukung.
- OTP tidak termasuk implementasi awal BE-02. Pengaktifan OTP perlu keputusan dan pekerjaan terpisah setelah uji MVP pertama.
- Alur saat ini memakai file upload sementara dan membersihkannya; tidak ada penyimpanan audio persisten atau private-disk terkelola yang ditemukan. Privasi direktori sementara bergantung pada konfigurasi runtime/deployment dan belum dibuktikan oleh kontrak API. Transcript intake tetap disimpan dan dikembalikan pada respons, sehingga kebijakan retensi transcript merupakan keputusan terpisah.

Keputusan lain yang masih perlu persetujuan pemilik terkait:

- Signoff kontrak API, versi, contoh integrasi, dan koordinasi perubahan dengan Frontend; standardisasi error dijadwalkan pada BE-09.
- Database produksi, kepemilikan data, backup, retensi, dan kontrol enkripsi.
- Provider/model STT final dan LLM, lokasi pemrosesan, timeout/retry, biaya, serta penghapusan/retensi audio dan transcript. Default LLM Groq saat ini hanya sementara.
- Aturan timezone, periode, mata uang, pembulatan, dan perhitungan laporan.
- Keputusan Product/ahli tentang format laporan dan klaim SAK EMKM/KUR.
- Keputusan apakah entitlement dan pembayaran termasuk scope.

Dokumen pendukung dan pemilik keputusan belum tersedia di repository. Jangan menganggap pilihan teknis atau target pitch deck sebagai keputusan final.

## Urutan tindak lanjut

1. Integrasikan Google Identity Services pada Frontend menggunakan credential exchange `POST /api/v1/auth/google`, lengkapi input nama/jenis usaha untuk akun baru, dan simpan bearer token dengan aman di sisi klien.
2. Set `GOOGLE_CLIENT_ID` di environment deployment, lalu uji login Google live, consent, expiry, logout, dan error secara end-to-end.
3. Review/sign off [API-CONTRACT.md](./API-CONTRACT.md) bersama Frontend dan Product; pertahankan catatan perbedaan status SRS final vs MVP draft serta daftar MIME.
4. Lanjutkan BE-06 sampai BE-10 sesuai dependensi di [tasks.md](./tasks.md), dengan tes pada setiap perilaku yang dibangun.
5. Ukur target akurasi, durasi laporan, dan kesiapan pilot dengan dataset serta kondisi uji yang disetujui; jangan mengklaim target tercapai tanpa hasil ukur.

## BE-02 yang sudah diimplementasikan

### Perilaku backend

1. `POST /api/v1/auth/google` memverifikasi credential ID token Google di backend memakai JWKS/cache dan memeriksa issuer, audience, expiry, subject, email terverifikasi, serta `iat`. Pendaftaran baru mewajibkan consent aktif `mvp-v1.0` sebelum record usaha/pengguna dibuat, selain nama dan jenis usaha; peran dibuat `pemilik`.
2. Token sesi acak dikembalikan hanya pada respons login dan hanya hash SHA-256 disimpan dalam `sesi.token_hash`. Tidak ada log credential/token/hash.
3. Setiap request bearer yang sah memperbarui expiry ke 30 hari dari aktivitas terakhir. Sesi dicabut, belum aktif, expired, atau pengguna nonaktif ditolak.
4. Teks resmi tersedia tanpa login di `GET /api/v1/consent/text`. Consent `mvp-v1.0` tersedia melalui `GET/POST /api/v1/consent` dan `POST /api/v1/consent/withdraw`. Pendaftaran baru harus menyetujui consent sebelum record usaha/pengguna dibuat; endpoint intake/transaksi menolak pengguna tanpa consent aktif.
5. `POST /api/v1/auth/logout` mencabut sesi aktif dan `/auth/logout-all` mencabut semua sesi pengguna. OTP tidak dibuat.

### File yang dibuat/diubah

- Route/controller/request/middleware/service berada pada `routes/api.php`, `AuthController`, `ConsentController`, `GoogleLoginRequest`, `StoreConsentRequest`, `AuthenticatePenggunaSession`, `RequireActiveConsent`, dan `app/Services/Auth/`.
- `config/sorafin_auth.php` serta `.env.example` menyediakan audience client ID, masa sesi, dan consent server-side.
- `firebase/php-jwt` digunakan untuk verifikasi signature/JWKS tanpa menurunkan Guzzle; dependency berada pada versi patched `^7.0`.
- Feature/unit tests mencakup credential valid/tidak valid, token hash-only, consent gate/withdraw, expiry sliding, logout, tanda tangan Google, dan audience.

### Dampak schema dan batas implementasi

Schema/model yang sudah ada mendukung alur ini; tidak ada migration/model yang diubah. User menyetujui credential exchange Google Identity Services, `firebase/php-jwt` dengan verifikasi JWKS, dan kebijakan penarikan consent yang memblokir pemrosesan berikutnya tetapi tetap mengizinkan consent/logout. Implementasi backend selesai; konfigurasi Google live dan integrasi Frontend tetap perlu diverifikasi.

## Verifikasi

- `php artisan route:list --except-vendor --no-ansi`: 12 route aplikasi, termasuk route autentikasi, consent, dan transaksi.
- Verifikasi BE-05 terarah setelah perubahan test: `TransactionConfirmationTest.php` — 40 tes lulus, 224 assertion; Pint dan `git diff --check` lulus. Full suite belum dijalankan ulang; hasil full-suite yang sebelumnya tercatat adalah 34 tes dan 186 assertion.
- `vendor/bin/pint --test` pada file PHP terkait: lulus.
- `composer audit --locked`: tidak menemukan advisory setelah pembaruan terarah 41 package di `composer.lock`, tanpa install atau penghapusan package. Versi penting yang diperbarui mencakup Laravel 13.48.0, Symfony 7.4.27, Guzzle 8.8.0, CommonMark 2.10.13, Carbon 3.15.2, phpdotenv 5.8.1, `laravel/mcp` 1.4.0, dan Pint 1.33.0. `firebase/php-jwt` v7.0.0 tetap dipertahankan.
- `composer validate`: valid dengan peringatan. `composer validate --strict` keluar dengan status non-zero karena constraint persis `"firebase/php-jwt": "7.0"` tidak disarankan untuk package yang mengikuti semantic versioning; constraint tidak diubah.
- `php artisan migrate:status` belum dapat dijalankan pada database lokal karena file `database/database.sqlite` belum tersedia; migrasi tetap dijalankan oleh feature tests menggunakan SQLite in-memory.

Verifikasi staging yang masih perlu dilakukan sebelum pilot/rilis:

- Checklist eksekusi bersama BE/FE/QA, metadata pengujian, matriks browser/codec, dan log temuan: [STAGING-CHECKLIST-BE02.md](./STAGING-CHECKLIST-BE02.md).
- Uji login Google OIDC live dengan `GOOGLE_CLIENT_ID` pada environment yang sesuai, termasuk consent dan alur sesi.
- Uji konfigurasi reverse proxy dan HTTPS dengan trusted headers hanya dari proxy tepercaya serta host/skema URL yang benar.
- Uji matriks browser dan codec audio. SRS mencantumkan WebM/MP4/AAC/OGG, sedangkan backend saat ini menerima MIME `audio/webm` dan `audio/mp4`; kesesuaian MIME, codec, dan dukungan browser masih perlu dipastikan.

Durasi hanya dapat diperiksa jika executable ffprobe tersedia pada server; validasi tidak memakai durasi yang dikirim klien. Batas ukuran memakai byte desimal `25_000_000`. Kode yang belum di-commit dan keberadaan tes tidak membuktikan kesiapan rilis. Hasil audit dan verifikasi perlu diperbarui ketika implementasi atau keputusan produk berubah.
