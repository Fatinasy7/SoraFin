# Status Implementasi Backend CatatSuara

**Diperbarui:** 2 Januari 2027
**Cakupan:** kondisi repository saat ini dibandingkan dengan backlog pada [tasks.md](./tasks.md) dan requirement pada [PRODUCT-REQUIREMENTS.md](../PRODUCT-REQUIREMENTS.md).

## Ringkasan

Repository memiliki kerangka Laravel 13 dan halaman SoraFin. Backend MVP menyediakan skema inti, intake teks/audio, STT Groq dengan fallback OpenAI, ekstraksi transaksi melalui LLM, alur draft/konfirmasi, autentikasi dan consent BE-02, endpoint profil usaha `/api/v1/me`, orkestrasi hapus akun BR-05, serta endpoint ledger/ringkasan dashboard BE-06. Idempotensi `id_klien` membedakan retry identik dari payload konflik; validasi API dan konflik versi/intake memakai kode error stabil. Integrasi Frontend bertahap Tahap 1–5 telah diimplementasikan pada Blade/JavaScript, termasuk pemisahan eksplisit data server dan demo. Uji Google OIDC live, integrasi API end-to-end, dan staging masih tertunda. Laporan server BE-07 belum tersedia.

Frontend berada di [welcome.blade.php](../resources/views/welcome.blade.php) dan [app.js](../resources/js/app.js). Klien API memegang bearer token hanya di memori; alur login Google, consent `mvp-v1.0`, intake teks/audio, kartu konfirmasi, ledger, dan ringkasan BE-06 telah disambungkan di UI. Data contoh tetap berada pada array demo yang terpisah; Web Speech API browser mengisi input teks, sedangkan audio dikirim melalui upload. CSV dan cetak masih diproses di sisi klien, dan laporan yang terlihat hanyalah pratinjau statis yang bukan laporan server atau hasil verifikasi SAK EMKM/KUR. Implementasi UI belum membuktikan keberhasilan integrasi runtime atau staging.

## Yang sudah tersedia

| Area | Kondisi yang ditemukan |
|---|---|
| Baseline aplikasi | Laravel `^13.17`, PHP `^8.3`, Blade, Vite, dan Tailwind CSS tersedia. |
| Route | `routes/api.php` memuat autentikasi/consent BE-02, `GET/PATCH /api/v1/me`, `DELETE /api/v1/akun`, intake/konfirmasi BE-03–05, serta ledger dan ringkasan dashboard BE-06; route halaman demo tersedia terpisah. |
| Model dan skema dasar | Sembilan tabel/model domain tersedia: `usaha`, `pengguna`, `persetujuan`, `sesi`, `pesan`, `transaksi`, `audit_log`, `preferensi_klasifikasi`, dan `laporan`. Migration baru menambah `pesan.request_hash` nullable untuk membedakan payload retry; migration FK RESTRICT C-03 tidak diubah. Scaffold `User` Laravel tetap terpisah/tidak dipakai oleh domain SoraFin. |
| Frontend | Integrasi UI bertahap BE-02–06 tersedia di Blade/JavaScript; data ledger/ringkasan server terpisah dari demo. Login Google live dan uji API end-to-end belum dilakukan. CSV/cetak tetap sisi klien, laporan server BE-07 belum tersedia. |
| Pengujian | Suite mencakup halaman demo, intake/idempotensi, fallback STT, penghapusan audio, ekstraksi LLM, konfirmasi, BE-02, BE-06, profil usaha, dan hapus akun. Verifikasi terbaru suite terarah yang mencakup `BusinessProfileTest`, `AccountDeletionTest`, `AuthFlowTest`, `TransactionIntakeTest`, `TransactionConfirmationTest`, dan `TransactionExtractionTest`: 85 tes lulus, 495 assertion. BE-06 sebelumnya: `TransactionLedgerTest.php` 21 tes lulus, 107 assertion. |

Komponen Laravel bawaan tersebut dapat menjadi fondasi teknis, tetapi tidak berarti autentikasi produk, kepemilikan data, ataupun fitur pembukuan sudah selesai.

## Yang belum dikerjakan

| Backlog | Status audit | Catatan |
|---|---|---|
| BE-00 — Baseline dan keputusan lintas tim | **Sebagian** | SRS SoraFin v4.0 (16 Desember 2026) final menetapkan Laravel 13 + Blade/Vite, PWA, batas audio 180 detik/25.000.000 byte desimal dan MIME WebM/MP4/AAC/OGG, Google OAuth/OIDC, sesi sliding 30 hari, serta consent `mvp-v1.0`. MVP_SoraFin masih draft untuk sign-off. Implementasi audio hanya menerima WebM/MP4 dan butuh validasi codec/browser; konfigurasi contoh LLM memakai endpoint Groq dan model `openai/gpt-oss-20b`, tetapi provider/model final belum disetujui. |
| BE-01 — Kontrak API dan model data | **Sebagian** | Sembilan tabel/model inti, `pesan.request_hash`, dan kontrak JSON ekstraksi tersedia. Draft route, profil usaha, request/response, idempotensi, status, dan envelope validasi/konflik dicatat dalam [API-CONTRACT.md](./API-CONTRACT.md); signoff lintas tim dan keputusan TBD masih diperlukan. |
| BE-02 — Autentikasi, sesi, consent, dan profil usaha | **Backend tersedia; integrasi UI diimplementasikan; verifikasi live tertunda** | Credential ID token Google diverifikasi melalui JWKS, issuer, audience, dan claim wajib; akun baru membuat satu usaha/pemilik. Login dan `GET /api/v1/me` mengembalikan objek `profil` konsisten (`id_usaha`, `nama_usaha`, `jenis_usaha`). `PATCH /api/v1/me` hanya memperbarui usaha dari sesi aktif dan menolak ID usaha dari klien. Token acak dikembalikan pada login, hanya SHA-256 disimpan. Middleware menggeser expiry 30 hari pada aktivitas terautentikasi. Consent `mvp-v1.0` dapat dibaca/diterima/ditarik; input dan transaksi diblokir tanpa consent aktif. Logout satu/semua sesi tersedia. UI Google Identity Services, onboarding, dan consent sudah disambungkan; Google client ID live, credential exchange langsung, dan uji deploy masih pending. |
| BE-03 — Penerimaan teks/audio | **Sebagian; penerimaan dan validasi tersedia** | `POST /api/v1/input` menerima teks atau audio, membatasi ukuran dan MIME, serta memeriksa durasi dengan ffprobe. MIME yang diterima saat ini hanya `audio/webm` dan `audio/mp4`; pemeriksaan membaca MIME dan durasi, bukan codec aktual. Upload audio diproses sebagai file sementara dan dibersihkan, bukan disimpan sebagai audio persisten. Transcript tetap disimpan di `pesan`. |
| BE-04 — STT dan ekstraksi draft | **Sebagian; pipeline dasar tersedia** | Jalur intake saat ini juga memanggil STT Groq dengan fallback OpenAI, lalu `TransactionExtractor` untuk membuat draft. Karena orchestration-nya berada di controller intake yang sama, implementasi BE-03 dan BE-04 masih bertumpang-tindih; batas backlog tidak berarti layanan terpisah sudah ada. Keputusan provider/biaya dan pengujian akurasi produk masih perlu ditutup. |
| BE-05 — Konfirmasi dan ledger | **Sebagian** | Draft dapat diubah, disimpan, atau dibatalkan dengan audit log; koreksi klasifikasi memperbarui preferensi. Verifikasi terarah terbaru `TransactionConfirmationTest.php`: 42 tes lulus, 235 assertion, termasuk konflik versi optimistis. |
| BE-06 — API ledger/dashboard | **Backend dan integrasi UI diimplementasikan; E2E tertunda** | `GET /api/v1/transaksi` menyediakan filter tanggal/jenis/klasifikasi, pagination, dan urutan terbaru/terlama. `GET /api/v1/dashboard/ringkasan` mengagregasi transaksi tersimpan per klasifikasi dalam periode. Keduanya dibatasi ke usaha pengguna yang terautentikasi dan mensyaratkan sesi serta consent aktif. UI menampilkan ledger/ringkasan server terpisah dari array demo. Tes backend terarah lulus: 21 tes, 107 assertion; uji API end-to-end dari browser belum dilakukan. Kontrak masih perlu review/sign-off lintas tim. |
| BE-07 — Laporan | **Belum dimulai** | Tidak ada generator laporan server; fitur demo hanya ekspor CSV dan membuka dialog cetak browser. |
| BE-08 — Ekspor, penghapusan, privasi, retensi | **Sebagian** | `DELETE /api/v1/akun` menghapus permanen data usaha dan semua pengguna terkait dalam satu transaksi dengan urutan eksplisit yang mematuhi FK `RESTRICT`/`NO ACTION`; seluruh operasi gagal akan rollback. Ekspor data akun dan kebijakan retensi aplikasi belum diimplementasikan. |
| BE-09 — Error, keamanan, observabilitas | **Sebagian; logging LLM/STT diperkuat** | LLM memetakan HTTP `404`/`429`/timeout ke kode kategori log yang aman, sementara API tetap mengembalikan `503 extraction_unavailable`. STT mencatat provider/model/status/kategori dan fallback; log tidak menyertakan ID pengguna/klien, transcript, payload provider, atau credential. Error autentikasi/otorisasi tetap perlu standardisasi lintas endpoint. |
| BE-10 — Integrasi, performa, kesiapan pilot | **Belum diverifikasi** | Uji end-to-end/staging, termasuk integrasi Google live dan Frontend, masih perlu dilakukan. |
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

- Signoff kontrak API, versi, contoh integrasi, dan koordinasi perubahan dengan Frontend; envelope error telah distandardisasi untuk validasi dan konflik tertentu, sedangkan cakupan penuh tetap bagian BE-09.
- Database produksi, kepemilikan data, backup, retensi, dan kontrol enkripsi.
- Provider/model STT final dan LLM, lokasi pemrosesan, timeout/retry, biaya, serta penghapusan/retensi audio dan transcript. Pasangan LLM Groq/model pada konfigurasi contoh sudah diuji lokal, tetapi tetap sementara sampai disetujui.
- Aturan timezone, periode, mata uang, pembulatan, dan perhitungan laporan.
- Keputusan Product/ahli tentang format laporan dan klaim SAK EMKM/KUR.
- Keputusan apakah entitlement dan pembayaran termasuk scope.

Dokumen pendukung dan pemilik keputusan belum tersedia di repository. Jangan menganggap pilihan teknis atau target pitch deck sebagai keputusan final.

## Urutan tindak lanjut

1. Terapkan migration `pesan.request_hash` pada database environment yang disetujui sebelum deploy kode idempotensi baru; jangan memakai `migrate:fresh` pada database bersama.
2. Verifikasi integrasi Frontend Tahap 1–5 secara end-to-end dengan API, termasuk profil, loading/error, pembedaan data demo/server, dan hanya transaksi server tersimpan masuk ledger.
3. Konfigurasikan Google client ID pada environment deployment, lalu uji Google OIDC live, consent, expiry, logout, dan error secara end-to-end.
4. Review/sign off [API-CONTRACT.md](./API-CONTRACT.md) bersama Frontend dan Product; pertahankan catatan perbedaan status SRS final vs MVP draft serta batas MIME audio.
5. Lanjutkan BE-07 sampai BE-10 sesuai dependensi di [tasks.md](./tasks.md), dengan tes pada setiap perilaku yang dibangun.
6. Ukur target akurasi, durasi laporan, dan kesiapan pilot dengan dataset serta kondisi uji yang disetujui; jangan mengklaim target tercapai tanpa hasil ukur.

## BE-02 yang sudah diimplementasikan

### Perilaku backend

1. `POST /api/v1/auth/google` memverifikasi credential ID token Google di backend memakai JWKS/cache dan memeriksa issuer, audience, expiry, subject, email terverifikasi, serta `iat`. Pendaftaran baru mewajibkan consent aktif `mvp-v1.0` sebelum record usaha/pengguna dibuat, selain nama dan jenis usaha; peran dibuat `pemilik`.
2. Token sesi acak dikembalikan hanya pada respons login dan hanya hash SHA-256 disimpan dalam `sesi.token_hash`. Tidak ada log credential/token/hash.
3. Setiap request bearer yang sah memperbarui expiry ke 30 hari dari aktivitas terakhir. Sesi dicabut, belum aktif, expired, atau pengguna nonaktif ditolak.
4. Teks resmi tersedia tanpa login di `GET /api/v1/consent/text`. Consent `mvp-v1.0` tersedia melalui `GET/POST /api/v1/consent` dan `POST /api/v1/consent/withdraw`. Pendaftaran baru harus menyetujui consent sebelum record usaha/pengguna dibuat; endpoint intake/transaksi menolak pengguna tanpa consent aktif.
5. `POST /api/v1/auth/logout` mencabut sesi aktif dan `/auth/logout-all` mencabut semua sesi pengguna. OTP tidak dibuat.
6. Login dan `GET /api/v1/me` menyertakan profil usaha dengan bentuk seragam; `PATCH /api/v1/me` hanya memperbarui usaha dari sesi dan menolak `id_usaha` yang dikirim klien.

### File yang dibuat/diubah

- Route/controller/request/middleware/service berada pada `routes/api.php`, `AuthController`, `ConsentController`, `GoogleLoginRequest`, `StoreConsentRequest`, `AuthenticatePenggunaSession`, `RequireActiveConsent`, dan `app/Services/Auth/`.
- `config/sorafin_auth.php` serta `.env.example` menyediakan audience client ID, masa sesi, dan consent server-side.
- `firebase/php-jwt` digunakan untuk verifikasi signature/JWKS tanpa menurunkan Guzzle; dependency berada pada versi patched `^7.0`.
- Feature/unit tests mencakup credential valid/tidak valid, token hash-only, consent gate/withdraw, expiry sliding, logout, tanda tangan Google, dan audience.

### Dampak schema dan batas implementasi

Implementasi awal BE-02 tidak mengubah schema/model. Pekerjaan lanjutan menambahkan migration nullable `pesan.request_hash` untuk membedakan retry identik dari konflik payload; migration tersebut belum diterapkan ke database environment. User menyetujui credential exchange Google Identity Services, `firebase/php-jwt` dengan verifikasi JWKS, dan kebijakan penarikan consent yang memblokir pemrosesan berikutnya tetapi tetap mengizinkan consent/logout. Konfigurasi Google live dan integrasi Frontend tetap perlu diverifikasi.

## Verifikasi

- `routes/api.php` memuat endpoint autentikasi, consent, intake, konfirmasi, ledger, dan ringkasan dashboard.
- Verifikasi terarah terbaru: `php artisan test --compact --filter='(BusinessProfileTest|AccountDeletionTest|AuthFlowTest|TransactionIntakeTest|TransactionConfirmationTest|TransactionExtractionTest)'` — 85 tes lulus, 495 assertion. `TransactionConfirmationTest.php` — 42 tes lulus, 235 assertion.
- Full suite: 118/119 tes lulus, 642 assertion. Satu kegagalan yang tersisa adalah `ExampleTest::test_dashboard_renders_its_primary_navigation_and_sections`, yang mencari teks HTML dengan `&` mentah sementara Blade meng-escape menjadi `&amp;`; file UI/test itu tidak termasuk perubahan backend ini.
- Pint `vendor/bin/pint --dirty --format agent`, `php -l` pada 19 file PHP berubah/baru, dan `git diff --check` lulus. File baru juga diperiksa untuk trailing whitespace.
- Verifikasi BE-06 terarah pada 2 Januari 2027: `php artisan test --compact tests/Feature/TransactionLedgerTest.php` — 21 tes lulus, 107 assertion.
- Verifikasi Frontend Tahap 1–5: `npm run build` lulus; `git diff --check` bersih; pemeriksaan selector statis Blade/JavaScript tidak menemukan ID yang hilang atau duplikat. Uji Google OIDC live, panggilan API dari browser, dan staging belum dijalankan.
- `vendor/bin/pint --test` pada file PHP terkait: lulus.
- Verifikasi observabilitas LLM/STT dan rollback perubahan klasifikasi: `TransactionExtractionTest`, `SpeechToTextManagerTest`, `WhisperProviderTest`, dan `TransactionConfirmationTest` — 60 tes lulus, 322 assertion. Verifikasi ini memakai test suite lokal/fake HTTP, bukan provider atau database staging.
- `composer audit --locked`: tidak menemukan advisory setelah pembaruan terarah 41 package di `composer.lock`, tanpa install atau penghapusan package. Versi penting yang diperbarui mencakup Laravel 13.48.0, Symfony 7.4.27, Guzzle 8.8.0, CommonMark 2.10.13, Carbon 3.15.2, phpdotenv 5.8.1, `laravel/mcp` 1.4.0, dan Pint 1.33.0. `firebase/php-jwt` v7.0.0 tetap dipertahankan.
- `composer validate`: valid dengan peringatan. `composer validate --strict` keluar dengan status non-zero karena constraint persis `"firebase/php-jwt": "7.0"` tidak disarankan untuk package yang mengikuti semantic versioning; constraint tidak diubah.
- Migration `pesan.request_hash` dijalankan oleh feature tests pada SQLite in-memory; tidak ada `migrate`/`migrate:fresh` yang dijalankan terhadap database lokal, staging, atau shared.

Verifikasi staging yang masih perlu dilakukan sebelum pilot/rilis:

- Checklist eksekusi bersama BE/FE/QA, metadata pengujian, matriks browser/codec, dan log temuan: [STAGING-CHECKLIST-BE02.md](./STAGING-CHECKLIST-BE02.md).
- Smoke test idempotensi setelah migration `request_hash`, pemeriksaan jumlah baris/hash, dan cleanup data sintetis berurutan terhadap FK `RESTRICT`: [STAGING-IDEMPOTENCY-CLEANUP.md](./STAGING-IDEMPOTENCY-CLEANUP.md). Runbook belum dijalankan pada staging.
- Uji login Google OIDC live dengan `GOOGLE_CLIENT_ID` pada environment yang sesuai, termasuk consent dan alur sesi.
- Uji konfigurasi reverse proxy dan HTTPS dengan trusted headers hanya dari proxy tepercaya serta host/skema URL yang benar.
- Uji matriks browser dan codec audio. SRS mencantumkan WebM/MP4/AAC/OGG, sedangkan backend saat ini menerima MIME `audio/webm` dan `audio/mp4`; kesesuaian MIME, codec, dan dukungan browser masih perlu dipastikan.

Durasi hanya dapat diperiksa jika executable ffprobe tersedia pada server; validasi tidak memakai durasi yang dikirim klien. Batas ukuran memakai byte desimal `25_000_000`. Kode yang belum di-commit dan keberadaan tes tidak membuktikan kesiapan rilis. Hasil audit dan verifikasi perlu diperbarui ketika implementasi atau keputusan produk berubah.
