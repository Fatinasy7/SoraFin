# Runbook smoke test idempotensi dan cleanup

Runbook ini memverifikasi `POST /api/v1/input` setelah migration `2027_01_02_071302_add_request_hash_to_pesan_table.php` diterapkan pada **staging yang disetujui**. Gunakan akun staging khusus yang sudah login dan menyetujui consent aktif. Jangan jalankan migration, `migrate:fresh`, atau cleanup pada staging/shared tanpa jendela dan persetujuan operasional.

> Gunakan hanya teks sintetis. Jangan mencetak atau menyimpan bearer token, credential, transcript, body respons, API key, atau hash `request_hash`. Script hanya menampilkan status HTTP dan ID klien sintetis.

## 1. Smoke test PowerShell

Jalankan di PowerShell 5.1+ dari terminal pribadi. Isi URL staging ketika diminta; token dibaca tersembunyi. Endpoint harus HTTPS.

```powershell
$baseUrl = (Read-Host 'URL dasar API staging').TrimEnd('/')
$uri = [Uri]::new($baseUrl)
if ($uri.Scheme -ne 'https') {
    throw 'Smoke test staging wajib memakai HTTPS.'
}

$secureToken = Read-Host 'Bearer token akun uji staging' -AsSecureString
$tokenPointer = [IntPtr]::Zero
$client = $null
$token = $null
$testId = 'smoke-staging-' + [Guid]::NewGuid().ToString('N')

try {
    $tokenPointer = [Runtime.InteropServices.Marshal]::SecureStringToBSTR($secureToken)
    $token = [Runtime.InteropServices.Marshal]::PtrToStringBSTR($tokenPointer)
    $client = [System.Net.Http.HttpClient]::new()
    $client.DefaultRequestHeaders.Authorization =
        [System.Net.Http.Headers.AuthenticationHeaderValue]::new('Bearer', $token)
    $client.DefaultRequestHeaders.Accept.Add(
        [System.Net.Http.Headers.MediaTypeWithQualityHeaderValue]::new('application/json')
    )
    $endpoint = "$baseUrl/api/v1/input"
    $sendIntake = {
        param([string] $text)

        $json = @{
            id_klien = $testId
            text = $text
        } | ConvertTo-Json -Compress
        $content = [System.Net.Http.StringContent]::new(
            $json,
            [System.Text.Encoding]::UTF8,
            'application/json'
        )

        try {
            $client.PostAsync($endpoint, $content).GetAwaiter().GetResult()
        } finally {
            $content.Dispose()
        }
    }.GetNewClosure()

    Write-Output "ID klien sintetis untuk verifikasi/cleanup SQL: $testId"

    try {
        $first = & $sendIntake 'Catatan sintetis: pemasukan Rp1.000 dari item uji staging.'
        $firstStatus = [int] $first.StatusCode
        $first.Dispose()
    } catch {
        throw 'Request pertama gagal; gunakan observabilitas staging yang disetujui tanpa menampilkan body request/response.'
    }

    if ($firstStatus -ne 201) {
        throw "Expected HTTP 201 untuk request pertama; menerima HTTP $firstStatus."
    }
    Write-Output 'PASS: request pertama membuat draft (201).'

    try {
        $retry = & $sendIntake 'Catatan sintetis: pemasukan Rp1.000 dari item uji staging.'
        $retryStatus = [int] $retry.StatusCode
        $retry.Dispose()
    } catch {
        throw 'Retry identik gagal; jangan menampilkan body request/response.'
    }

    if ($retryStatus -ne 200) {
        throw "Expected HTTP 200 untuk retry identik; menerima HTTP $retryStatus."
    }
    Write-Output 'PASS: retry identik memakai kembali draft (200).'

    try {
        $conflict = & $sendIntake 'Catatan sintetis berbeda: pemasukan Rp2.000 dari item uji staging.'
        $conflictStatus = [int] $conflict.StatusCode
        $conflict.Dispose()
    } catch {
        throw 'Request konflik gagal; jangan menampilkan body request/response.'
    }

    if ($conflictStatus -ne 409) {
        throw "Expected HTTP 409 untuk payload berbeda dengan ID sama; menerima HTTP $conflictStatus."
    }
    Write-Output 'PASS: payload berbeda dengan ID sama ditolak (409).'
} finally {
    if ($null -ne $client) {
        $client.Dispose()
    }
    if ($tokenPointer -ne [IntPtr]::Zero) {
        [Runtime.InteropServices.Marshal]::ZeroFreeBSTR($tokenPointer)
    }
    $token = $null
    if ($null -ne $secureToken) {
        $secureToken.Dispose()
    }
}
```

Jangan lanjutkan bila status tidak sesuai. Setelah sukses, gunakan ID yang dicetak untuk pemeriksaan berikut. Pastikan operator masih terhubung ke **database staging yang benar**; jangan mencetak kredensial koneksi.

## 2. Pemeriksaan `pesan.request_hash`

Ganti placeholder dengan `id_pengguna` akun uji staging dan ID sintetis yang dicetak. Jalankan satu ID per pemeriksaan. Query tidak menampilkan nilai hash:

```sql
SELECT
    COUNT(*) AS jumlah_pesan,
    COALESCE(SUM(request_hash IS NULL), 0) AS hash_kosong
FROM pesan
WHERE id_pengguna = <ID_PENGGUNA_UJI_STAGING>
  AND id_klien = '<ID_KLIEN_SINTETIS>';
```

Hasil yang diharapkan: `jumlah_pesan = 1`, `hash_kosong = 0`. Jika tidak, hentikan cleanup dan investigasi terlebih dahulu. Ulangi untuk setiap ID uji lain; jangan memakai `id_klien` tanpa pasangan `id_pengguna`.

## 3. Preview dan cleanup staging

Isi hanya pasangan ID milik akun staging khusus serta daftar ID uji yang baru dibuat/disetujui. Daftar di bawah tidak memasukkan ID lokal `smoke-local-*`. Jangan memakai wildcard atau menghapus akun/pengguna. Jalankan seluruh blok pada satu koneksi MySQL agar transaksi tetap terbuka.

```sql
SET @id_pengguna_uji = <ID_PENGGUNA_UJI_STAGING>;
SET @id_klien_uji_1 = '<ID_KLIEN_SINTETIS>';
-- Tambahkan variabel dan kondisi eksplisit untuk ID staging lain yang telah disetujui.

START TRANSACTION;

-- Preview baris sumber; request_hash/transkrip tidak dipilih.
SELECT
    id_pesan,
    id_pengguna,
    id_klien,
    (request_hash IS NOT NULL) AS memiliki_request_hash
FROM pesan
WHERE id_pengguna = @id_pengguna_uji
  AND id_klien IN (@id_klien_uji_1)
FOR UPDATE;

-- Preview transaksi dan jumlah audit yang terkait sebelum penghapusan.
SELECT t.id_transaksi, t.id_pesan
FROM transaksi AS t
JOIN pesan AS p ON p.id_pesan = t.id_pesan
WHERE p.id_pengguna = @id_pengguna_uji
  AND p.id_klien IN (@id_klien_uji_1)
FOR UPDATE;

SELECT COUNT(*) AS jumlah_audit_terkait
FROM audit_log AS a
JOIN transaksi AS t ON t.id_transaksi = a.id_transaksi
JOIN pesan AS p ON p.id_pesan = t.id_pesan
WHERE p.id_pengguna = @id_pengguna_uji
  AND p.id_klien IN (@id_klien_uji_1);

-- Lanjutkan hanya setelah operator memastikan preview berisi data uji yang tepat.
DELETE a
FROM audit_log AS a
JOIN transaksi AS t ON t.id_transaksi = a.id_transaksi
JOIN pesan AS p ON p.id_pesan = t.id_pesan
WHERE p.id_pengguna = @id_pengguna_uji
  AND p.id_klien IN (@id_klien_uji_1);

DELETE t
FROM transaksi AS t
JOIN pesan AS p ON p.id_pesan = t.id_pesan
WHERE p.id_pengguna = @id_pengguna_uji
  AND p.id_klien IN (@id_klien_uji_1);

DELETE FROM pesan
WHERE id_pengguna = @id_pengguna_uji
  AND id_klien IN (@id_klien_uji_1);

-- Verifikasi sebelum keputusan akhir.
SELECT COUNT(*) AS pesan_tersisa
FROM pesan
WHERE id_pengguna = @id_pengguna_uji
  AND id_klien IN (@id_klien_uji_1);

-- Operator memilih tepat satu:
-- COMMIT;   -- hanya jika target dan hasil verifikasi tepat
-- ROLLBACK; -- jika ada perbedaan atau ketidakpastian
```

Foreign-key checks harus tetap aktif. Urutan penghapusan mengikuti FK `RESTRICT`: audit log transaksi, transaksi, lalu pesan. Jangan hapus `pengguna`/`usaha` melalui prosedur ini. Jangan commit jika preview menampilkan ID lain atau jumlah sumber berbeda dari ekspektasi.

## 4. Pembersihan data sintetis lokal

`smoke-local-005` dan `smoke-local-006` adalah ID lokal, bukan ID staging. Bersihkan hanya setelah memastikan koneksi menuju database disposable/local dan mengisi `@id_pengguna_uji` milik data lokal tersebut. Gunakan urutan preview, lalu hapus `audit_log` → `transaksi` → `pesan` seperti di atas dengan kondisi:

```sql
SET @id_pengguna_uji = <ID_PENGGUNA_UJI_LOKAL>;

START TRANSACTION;

SELECT id_pesan, id_pengguna, id_klien, (request_hash IS NOT NULL) AS memiliki_request_hash
FROM pesan
WHERE id_pengguna = @id_pengguna_uji
  AND id_klien IN ('smoke-local-005', 'smoke-local-006')
FOR UPDATE;

SELECT t.id_transaksi, t.id_pesan
FROM transaksi AS t
JOIN pesan AS p ON p.id_pesan = t.id_pesan
WHERE p.id_pengguna = @id_pengguna_uji
  AND p.id_klien IN ('smoke-local-005', 'smoke-local-006')
FOR UPDATE;

SELECT COUNT(*) AS jumlah_audit_terkait
FROM audit_log AS a
JOIN transaksi AS t ON t.id_transaksi = a.id_transaksi
JOIN pesan AS p ON p.id_pesan = t.id_pesan
WHERE p.id_pengguna = @id_pengguna_uji
  AND p.id_klien IN ('smoke-local-005', 'smoke-local-006');

DELETE a
FROM audit_log AS a
JOIN transaksi AS t ON t.id_transaksi = a.id_transaksi
JOIN pesan AS p ON p.id_pesan = t.id_pesan
WHERE p.id_pengguna = @id_pengguna_uji
  AND p.id_klien IN ('smoke-local-005', 'smoke-local-006');

DELETE t
FROM transaksi AS t
JOIN pesan AS p ON p.id_pesan = t.id_pesan
WHERE p.id_pengguna = @id_pengguna_uji
  AND p.id_klien IN ('smoke-local-005', 'smoke-local-006');

DELETE FROM pesan
WHERE id_pengguna = @id_pengguna_uji
  AND id_klien IN ('smoke-local-005', 'smoke-local-006');

SELECT COUNT(*) AS pesan_tersisa
FROM pesan
WHERE id_pengguna = @id_pengguna_uji
  AND id_klien IN ('smoke-local-005', 'smoke-local-006');

-- Operator memilih tepat satu:
-- COMMIT;   -- hanya jika target dan hasil verifikasi tepat
-- ROLLBACK; -- jika ada perbedaan atau ketidakpastian
```

Jangan jalankan contoh ID lokal pada staging/shared. Simpan hanya ringkasan status dan jumlah baris uji yang dibersihkan; jangan simpan transcript, request/response, token, ataupun hash.
