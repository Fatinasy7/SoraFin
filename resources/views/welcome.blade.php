<<<<<<< HEAD
<!DOCTYPE html>
=======
<!doctype html>
>>>>>>> e40ede6a87b50cf735b161360bd2b90b5662439b
<html lang="id">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
<<<<<<< HEAD
        <meta name="theme-color" content="#f6f8ff">
        <title>CatatSuara — Pembukuan semudah mengobrol</title>
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body>
        <main class="app-frame">
            <section class="onboarding-screen" id="onboarding">
                <div class="install-banner">
                    <span class="install-icon" aria-hidden="true">▣</span>
                    <span><strong>Pasang di Layar Utama</strong><small>Cepat dan hemat memori tanpa Play Store</small></span>
                    <button class="button button-small button-primary" type="button" data-toast="CatatSuara siap dipasang dari menu browser Anda.">Pasang ↓</button>
                </div>

                <div class="onboarding-content">
                    <div class="hero-copy">
                        <div class="brand-mark brand-mark-large">CS</div>
                        <p class="eyebrow">Catat keuangan usaha semudah ngomong</p>
                        <h1>Catat Kas Usaha<br><span>Cukup Bicara</span></h1>
                        <p class="muted">Solusi pembukuan pintar pedagang Indonesia. Bicara dalam bahasa sehari-hari, AI langsung mencatat untung dan rugi secara otomatis.</p>
                    </div>

                    <section class="onboarding-section">
                        <h2>1. Akses Cepat <span class="muted">(Tanpa Password)</span></h2>
                        <div class="stack">
                            <button class="button button-outline auth-button" type="button" data-toast="Login Google akan tersedia setelah autentikasi dihubungkan."><span class="google-g">G</span>Masuk dengan Akun Google</button>
                            <button class="button button-soft auth-button" type="button" data-toast="Login WhatsApp / SMS akan tersedia setelah autentikasi dihubungkan."><span class="icon">▱</span>Masuk via Kode WhatsApp / SMS</button>
                        </div>
                        <div class="divider"><span>atau lengkapi profil usaha</span></div>
                    </section>

                    <section class="onboarding-section">
                        <h2>2. Profil Usaha Anda</h2>
                        <label class="field-label" for="business-name">Nama Usaha / Warung <span class="required">*</span></label>
                        <input class="input" id="business-name" value="Warung Sembako Berkah" autocomplete="organization">
                        <p class="helper">Nama ini akan tercetak otomatis pada ringkasan laporan kas Anda.</p>
                        <p class="field-label">Jenis Usaha <span class="required">*</span></p>
                        <div class="business-types" role="group" aria-label="Pilih jenis usaha">
                            <button class="choice is-selected" type="button">▤ <span>Toko Kelontong</span></button>
                            <button class="choice" type="button">♜ <span>Kuliner &amp; Warung</span></button>
                            <button class="choice" type="button">▣ <span>Jasa &amp; Laundry</span></button>
                            <button class="choice" type="button">♧ <span>Fashion &amp; Kriya</span></button>
                            <button class="choice choice-wide" type="button">♧ <span>Pertanian / Peternakan</span></button>
                        </div>
                    </section>

                    <section class="privacy-card">
                        <h2><span class="icon">♢</span> Transparansi Data &amp; UU PDP</h2>
                        <p>Sesuai ketentuan <strong>UU Perlindungan Data Pribadi No. 27/2022</strong>, rekaman suara dan catatan keuangan Anda:</p>
                        <ul class="check-list">
                            <li>Diproses khusus untuk mengekstrak nominal pembukuan kas.</li>
                            <li><strong>Tidak pernah dijual</strong> atau dibagikan ke pihak pinjaman online ilegal.</li>
                            <li>Terenkripsi aman di server bersertifikat standar perbankan.</li>
                        </ul>
                        <label class="consent-row"><input id="privacy-consent" type="checkbox" checked><span>Saya mengizinkan CatatSuara memproses suara &amp; catatan kas saya sesuai Ketentuan Privasi di atas.</span></label>
                    </section>
                </div>

                <div class="onboarding-footer">
                    <button class="button button-primary button-large" id="start-app" type="button"><span>→</span> Mulai Catat Kas Saya</button>
                    <small>Gratis untuk seluruh pelaku UMKM • Versi PWA 1.0.4</small>
                </div>
            </section>

            <section class="main-app" id="main-app" hidden>
                <header class="app-header">
                    <div class="brand-lockup">
                        <div class="brand-mark" id="header-mark">WS</div>
                        <div><h1 id="header-title">Warung Bu Sri</h1><p><span class="status-dot"></span><span id="header-subtitle">Sinkronisasi Cloud Aktif</span></p></div>
                    </div>
                    <div class="header-actions">
                        <span class="sync-pill"><span aria-hidden="true">☁</span> Online</span>
                        <button class="icon-button" type="button" aria-label="Notifikasi" data-toast="Belum ada notifikasi baru.">♧</button>
                    </div>
                </header>

                <div class="screen-content">
                    <section class="app-screen" data-screen="home">
                        <div class="summary-grid">
                            <article class="summary-card">
                                <div class="summary-label">Kas Masuk Hari Ini <span class="summary-icon positive">↓</span></div>
                                <small class="currency-label">IDR</small><strong class="summary-amount">Rp 450.000</strong>
                                <small>◉ 7 transaksi tercatat</small>
                            </article>
                            <article class="summary-card">
                                <div class="summary-label">Kas Keluar <span class="summary-icon negative">↑</span></div>
                                <small class="currency-label red-text">IDR</small><strong class="summary-amount red-text">Rp 125.000</strong>
                                <small>▤ 2 pembelian bahan</small>
                            </article>
                        </div>

                        <section class="voice-panel">
                            <span class="ai-badge">✣ AI Suara Kasir Aktif</span>
                            <h2>Tekan &amp; Ucapkan Transaksi</h2>
                            <p class="example-quote"><i>Contoh:</i> “Beli telur 3 kilo 85 ribu rupiah untuk warung”</p>
                        </section>

                        <div class="recorder">
                            <div class="waveform" aria-hidden="true"><i></i><i></i><i></i><i></i><i></i><i></i><i></i><i></i><i></i><i></i><i></i></div>
                            <span class="record-time"><span class="record-dot"></span>00:18 / 00:60 Detik</span>
                            <button class="microphone-button" id="open-ai" type="button" aria-label="Buka contoh konfirmasi suara"><span>♩</span><small>BICARA</small></button>
                            <div class="recorder-actions">
                                <button class="button button-outline button-compact" type="button" data-toast="Rekaman dijeda.">Ⅱ Jeda</button>
                                <button class="button button-outline button-compact danger-outline" type="button" data-toast="Rekaman dibatalkan.">× Batalkan</button>
                            </div>
                        </div>

                        <div class="section-row"><span>Rekomendasi Cepat Ucap:</span><button class="text-button" type="button" data-fill="Beli bensin 20 ribu pribadi">♧ Ketuk contoh</button></div>
                        <div class="suggestions">
                            <button class="suggestion" type="button" data-fill="Beli bensin 20 ribu pribadi"><span class="dot dot-amber"></span>“Beli bensin 20rb pribadi”</button>
                            <button class="suggestion" type="button" data-fill="Jual beras 5kg 75rb usaha"><span class="dot"></span>“Jual beras 5kg 75rb usaha”</button>
                        </div>

                        <form class="manual-entry" id="manual-entry">
                            <label for="manual-text">▦ &nbsp;Atau ketik transaksi secara manual</label>
                            <div class="manual-row"><input class="input" id="manual-text" placeholder="Atau ketik transaksi di sini..."><button class="button button-primary" type="submit">Kirim ▹</button></div>
                        </form>

                        <div class="section-row history-heading"><strong>Terakhir Dicatat Suara</strong><button class="text-button" type="button" data-nav="transactions">Lihat Semua</button></div>
                        <article class="recent-card">
                            <span class="category-icon category-shop">▤</span>
                            <div class="recent-copy"><strong>Penjualan Minyak Goreng 2L</strong><small>10:42 WIB <span class="tag tag-blue">Usaha</span></small></div>
                            <div class="recent-value"><strong class="positive-text">+Rp 34.000</strong><small>Kas Tunai</small></div>
                        </article>
                    </section>

                    <section class="app-screen" data-screen="transactions" hidden>
                        <section class="profit-card">
                            <div class="section-row"><strong>▣ Bulan Berjalan (Oktober 2024)</strong><span class="tag tag-green">Aktif</span></div>
                            <div class="profit-inner"><small>Estimasi Laba Bersih Bulan Ini</small><strong>Rp 4.850.000 <span>↗ +12%</span></strong><p>+Rp 520.000 dibanding performa bulan sebelumnya</p></div>
                            <div class="audit-heading"><strong>▣ Audit Dompet Kas (Pemisahan Pengeluaran)</strong><small>Rasio Sehat</small></div>
                            <div class="audit-bar"><span></span><i></i></div>
                            <div class="wallet-legend"><span><i class="dot"></i><strong>Usaha: 72%</strong><small>(Rp 3.820.000)</small></span><span><i class="dot dot-amber"></i><strong>Pribadi: 28%</strong><small>(Rp 1.485.000)</small></span></div>
                            <p class="helper">*Pemisahan otomatis mencegah kas toko terpakai keperluan dapur/pribadi.</p>
                        </section>

                        <section class="filter-panel">
                            <div class="section-row"><h2>Filter Riwayat Transaksi</h2><button class="text-button" id="reset-filters" type="button">☷ Reset</button></div>
                            <div class="filter-row"><span>Waktu:</span><button class="filter-chip" type="button">Hari ini</button><button class="filter-chip" type="button">Minggu ini</button><button class="filter-chip is-active" type="button">Bulan ini</button></div>
                            <div class="filter-row"><span>Dompet:</span><button class="filter-chip is-active" data-filter="all" type="button">Semua</button><button class="filter-chip" data-filter="usaha" type="button"><i class="dot"></i> Usaha</button><button class="filter-chip" data-filter="pribadi" type="button"><i class="dot dot-amber"></i> Pribadi</button></div>
                        </section>

                        <div class="section-row group-heading"><h2>Catatan Hari Ini <span class="count-pill">2 entri</span></h2><small>Total: <strong class="positive-text">+Rp 140.000</strong></small></div>
                        <div class="transaction-list" id="transaction-list">
                            <article class="transaction-card" data-wallet="usaha" data-search="penjualan paket sembako">
                                <span class="category-icon category-green">♧</span><div class="transaction-main"><strong>Penjualan Paket Sembako</strong><span class="tag tag-green">◉ Tervalidasi</span><div class="transaction-meta"><span class="tag tag-blue">• Kas Usaha</span><small>🎙 Suara AI<br>09:15 WIB</small></div></div><strong class="transaction-amount positive-text">+Rp 320.000</strong><button class="more-button" type="button" aria-label="Opsi transaksi" data-toast="Transaksi tervalidasi.">⋮</button>
                                <div class="transaction-footer"><small>◴ Terakhir diubah 2 jam lalu</small><button type="button" data-toast="Edit nominal tersedia pada transaksi baru.">✎ Edit Nominal</button><button class="delete-entry" type="button">▤ Hapus</button></div>
                            </article>
                            <article class="transaction-card" data-wallet="usaha" data-search="belanja minyak goreng jerigen">
                                <span class="category-icon category-red">▣</span><div class="transaction-main"><strong>Belanja Minyak Goreng 2 Jerigen</strong><div class="transaction-meta"><span class="tag tag-blue">• Kas Usaha</span><small>▤ Teks 08:30 WIB</small></div></div><strong class="transaction-amount negative-text">−Rp 180.000</strong><button class="more-button" type="button" aria-label="Opsi transaksi" data-toast="Belanja operasional toko.">⋮</button>
                                <div class="transaction-footer"><small>◴ Terakhir diubah 2 jam lalu</small><button type="button" data-toast="Edit nominal tersedia pada transaksi baru.">✎ Edit Nominal</button><button class="delete-entry" type="button">▤ Hapus</button></div>
                            </article>
                            <div class="section-row group-heading yesterday-heading"><h2>Kemarin <span class="count-pill">1 entri</span></h2><small>Total: <strong class="negative-text">−Rp 150.000</strong></small></div>
                            <article class="transaction-card" data-wallet="pribadi" data-search="bayar listrik rumah">
                                <span class="category-icon category-amber">ϟ</span><div class="transaction-main"><strong>Bayar Listrik Rumah</strong><span class="tag tag-amber">Dompet Pribadi</span><div class="transaction-meta"><span class="tag tag-blue">• Kas Pribadi</span><small>🎙 Suara AI<br>Kemarin</small></div></div><strong class="transaction-amount negative-text">−Rp 150.000</strong><button class="more-button" type="button" aria-label="Opsi transaksi" data-toast="Pengeluaran dompet pribadi.">⋮</button>
                                <div class="transaction-footer"><small>◴ Terakhir diubah Kemarin, 19:40 WIB</small><button type="button" data-toast="Edit nominal tersedia pada transaksi baru.">✎ Edit Nominal</button><button class="delete-entry" type="button">▤ Hapus</button></div>
                            </article>
                        </div>
                        <aside class="tip-card"><span class="icon">♧</span><span>Tip UMKM: Ucapkan <strong>"Catat beras 5 karung kas usaha"</strong> untuk pencatatan otomatis tanpa repot mengetik.</span></aside>
                    </section>

                    <section class="app-screen" data-screen="reports" hidden>
                        <section class="report-intro">
                            <span class="eyebrow">✿ &nbsp;STANDAR PERBANKAN NASIONAL</span>
                            <h2>Laporan Keuangan Sederhana<br><span>(Standar SAK EMKM &amp; Bank KUR)</span></h2>
                            <p>Diformat otomatis sesuai kriteria verifikator BRI, Mandiri, BNI, dan BSI tanpa istilah akuntansi yang rumit.</p>
                        </section>
                        <section class="report-period card">
                            <div class="section-row"><strong>PERIODE PEMBUKUAN</strong><button class="filter-chip" type="button" data-toast="Periode Oktober 2024 dipilih.">Ubah⌄</button></div>
                            <p class="period-title">▣ Bulan Oktober 2024</p>
                            <div class="eligibility-card">
                                <div class="section-row"><span class="eyebrow">● &nbsp;SKOR KELAYAKAN KUR</span><strong class="score">94<small>/100</small></strong></div>
                                <h3>Tinggi / Siap Ajukan <span>✓</span></h3>
                                <p>Arus kas toko stabil, margin laba 29.5%, memenuhi syarat plafon s.d Rp 50.000.000</p>
                                <div class="eligibility-footer"><span>♙ Peluang ACC Bank:</span><strong>Sangat Baik</strong><button class="text-button" type="button" data-toast="Analisis lengkap siap setelah data usaha terhubung.">Lihat Rincian Analisa</button></div>
                            </div>
                        </section>
                        <div class="section-row report-title"><h2>Ringkasan Laba-Rugi Toko</h2><span class="tag tag-blue">SAK EMKM</span></div>
                        <div class="metric-list">
                            <article class="metric-card"><span class="metric-icon">▦</span><div><strong>Total Penjualan / Uang Masuk Toko</strong><small>128 transaksi tercatat via suara</small></div><div class="metric-value positive-text">Rp 18.450.000<small>+14.2% vs Sep</small></div></article>
                            <article class="metric-card"><span class="metric-icon lavender">🛒</span><div><strong>Total Biaya Belanja Dagangan</strong><small>Kulakan sembako &amp; grosir harian</small></div><div class="metric-value">Rp 11.200.000<small>60.7% omzet</small></div></article>
                            <article class="metric-card"><span class="metric-icon lavender">▤</span><div><strong>Biaya Operasional</strong><small>Listrik, plastik, sewa tempat, bensin</small></div><div class="metric-value">Rp 1.800.000<small>Terkontrol aman</small></div></article>
                        </div>
                        <section class="net-profit">
                            <div class="section-row"><strong>✚ &nbsp;KEUNTUNGAN BERSIH USAHA<br>(LABA BERSIH)</strong><span class="tag tag-mint">MARJIN 29.5%</span></div>
                            <strong class="net-amount">Rp 5.450.000</strong>
                            <p>Uang murni hasil usaha yang siap dipakai mencicil angsuran KUR (Rekomendasi cicilan maks: Rp 1.800.000/bln).</p>
                            <small>Rasio Kapasitas Bayar (DSCR): 3.02x (Sangat Layak)　ⓘ</small>
                        </section>
                        <section class="balance-card card">
                            <div class="section-row"><h2>♙ Data Tambahan Neraca Bank</h2><span class="tag tag-blue">Auto-Sync</span></div>
                            <p>Wajib untuk lembar lampiran pengajuan KUR SAK EMKM.</p>
                            <label class="field-label" for="cash-balance">Saldo Kas &amp; Rekening Toko Saat Ini</label><div class="input-with-icon"><span>Rp</span><input id="cash-balance" value="3.850.000"><span>▣</span></div>
                            <small class="helper">Uang tunai di laci kasir + mutasi rekening BRI Simpedes</small>
                            <div class="balance-grid"><label>Utang Supplier Dagang<div class="mini-input">Rp &nbsp;1.500.000</div><small class="red-text">Jatuh tempo 7 hari</small></label><label>Piutang Pelanggan (Bon)<div class="mini-input">Rp &nbsp;400.000</div><small class="helper">3 langganan tetap</small></label></div>
                            <label class="field-label" for="asset-value">Estimasi Nilai Aset Usaha &amp; Inventaris</label><div class="input-with-icon"><span>Rp</span><input id="asset-value" value="24.500.000"><span>▧</span></div>
                            <small class="helper">Etalase kaca, 2 freezer es, motor operasional toko</small>
                        </section>
                        <aside class="bank-note"><span class="seal">SAK<br>EMKM</span><span><strong>Format Resmi Lampiran Bank <small>KUR 2024</small></strong><br>Dokumen dilengkapi barcode verifikasi digital, tanda tangan pemilik toko, dan rekapitulasi 31 hari operasional.</span></aside>
                        <button class="button button-primary button-large full-width" id="download-report" type="button">▣ &nbsp;Unduh PDF Laporan Siap KUR (SAK EMKM)</button>
                        <button class="button button-outline button-large full-width share-button" type="button" data-toast="Rekap siap dibagikan setelah sinkronisasi akun.">▥ &nbsp;Bagikan Rekap Kas ke Akuntan / WhatsApp Pendamping UMKM</button>
                        <p class="report-disclaimer">Divalidasi langsung oleh Sistem Keuangan Mikro Kementerian Koperasi &amp; UMKM</p>
                    </section>

                    <section class="app-screen" data-screen="settings" hidden>
                        <section class="profile-card card">
                            <div class="profile-top"><span class="profile-avatar">▤</span><div><span class="tag tag-green">ID: UMKM-JBR-849</span><h2>Warung Bu Sri</h2><p>Sembako &amp; Kuliner Harian · Pasar Kranggan</p></div><button class="icon-button" aria-label="Edit profil" type="button" data-toast="Edit profil usaha tersedia setelah akun tersambung.">☷</button></div>
                            <div class="storage-grid"><div><small>Penyimpanan Lokal　▣</small><strong>142 Data</strong><span>Tersedia tanpa internet</span></div><div><small>Google Drive Cloud　↻</small><strong>Aktif Terhubung</strong><span>Baru saja (18:42 WIB)</span></div></div>
                        </section>
                        <section class="settings-card card">
                            <h2><span class="icon">♧</span> Pengingat Rekap Ramah</h2><p>Notifikasi ringan agar pencatatan kas harian tidak terlewat</p>
                            <div class="setting-option"><div><strong>Pengingat Tutup Toko Harian</strong><small>Pengingat suara ramah untuk merekap sisa uang kasir sebelum tidur.</small></div><span class="tag tag-blue">20:00 WIB</span><label class="switch"><input type="checkbox" checked aria-label="Aktifkan pengingat tutup toko"><span></span></label></div>
                            <div class="setting-option"><div><strong>Ringkasan Laba Mingguan</strong><small>Dikirim tiap Ahad pagi: perbandingan omzet bersih &amp; pengeluaran modal.</small></div><span class="tag tag-mint">WhatsApp / PWA</span><label class="switch"><input type="checkbox" checked aria-label="Aktifkan ringkasan laba mingguan"><span></span></label></div>
                        </section>
                        <section class="settings-card card data-card">
                            <h2><span class="icon">▱</span> Manajemen &amp; Cadangan Data</h2><p>Kelola berkas pembukuan kas warung Anda</p>
                            <button class="export-option" id="export-data" type="button"><span class="export-icon">↓</span><span><strong>Ekspor Seluruh Data Kas Mandiri</strong><small>Format .CSV / Excel siap cetak untuk laporan pajak &amp; bank</small></span><span>›</span></button>
                            <div class="danger-zone"><strong>△ &nbsp;Hapus Akun &amp; Seluruh Data Suara</strong><p>Menghapus 142 entri kasir lokal dan riwayat transkripsi AI secara permanen dari server.</p><button class="button button-danger" id="delete-account" type="button">▣ &nbsp;Hapus Akun &amp; Seluruh Data Suara Mandiri</button></div>
                        </section>
                        <p class="app-version"><strong>CatatSuara PWA v1.4.0 (Offline-Ready PWA)</strong><br>Dirancang ramah pedagang Indonesia · Terdaftar PSE Kominfo</p>
                    </section>
                </div>

                <button class="floating-add" id="floating-add" type="button" aria-label="Tambah transaksi" data-nav="home">+</button>
                <nav class="bottom-nav" aria-label="Navigasi utama">
                    <button class="nav-item is-active" data-nav="home" type="button"><span>♩</span>Beranda</button>
                    <button class="nav-item" data-nav="transactions" type="button"><span>▤</span>Transaksi</button>
                    <button class="nav-item" data-nav="reports" type="button"><span>▣</span>Laporan KUR</button>
                    <button class="nav-item" data-nav="settings" type="button"><span>⚙</span>Pengaturan</button>
                </nav>
            </section>

            <div class="modal-backdrop" id="ai-modal" hidden>
                <section class="ai-sheet" role="dialog" aria-modal="true" aria-labelledby="modal-heading">
                    <div class="sheet-handle"></div>
                    <div class="modal-top"><span class="ai-badge">✣ AI Selesai Mengekstrak – Akurasi 98%</span><button class="icon-button" id="close-modal" type="button" aria-label="Tutup">×</button></div>
                    <div class="transcript"><span class="wave-symbol">♬</span><div><small>SUARA ASLI TERDETEKSI</small><p id="transcript-text">“Tadi barusan beli terigu Cakra 2 sak seratus lima puluh ribu buat stok warung”</p></div></div>
                    <div class="transaction-date"><span>◷ &nbsp;Waktu Transaksi</span><strong>Hari ini, 24 Okt 2024 – 10:45 WIB</strong></div>
                    <div class="amount-heading"><label for="transaction-amount">NOMINAL TOTAL (RUPIAH)</label><div><button class="type-toggle is-expense" id="type-expense" type="button">Pengeluaran</button><button class="type-toggle" id="type-income" type="button">Pemasukan</button></div></div>
                    <label class="amount-input"><span>Rp</span><input id="transaction-amount" type="number" value="150000" min="0" inputmode="numeric"><span>✎</span></label>
                    <div class="form-grid"><label>NAMA ITEM / AKTIVITAS<input class="input" id="transaction-name" value="Terigu Cakra Kembar (2 Sak)"></label><label>KUANTITAS<input class="input" id="transaction-quantity" value="2 Sak"></label></div>
                    <div class="segmentation-heading"><strong>SEGMENTASI BUKU KAS</strong><button class="text-button" type="button">ϟ Rekomendasi AI</button></div>
                    <div class="wallet-switch"><button class="wallet-choice is-selected" type="button" data-wallet-choice="usaha">▦ Kas Usaha　✓</button><button class="wallet-choice" type="button" data-wallet-choice="pribadi">♟ Kas Pribadi</button></div>
                    <div class="expense-category"><strong>Kategori Biaya:</strong><span class="tag tag-lavender">Stok / Kulakan Bahan</span><button class="text-button" type="button" data-toast="Kategori dapat disesuaikan setelah transaksi tersimpan.">Ubah</button></div>
                    <div class="modal-actions"><button class="button button-primary button-large" id="save-transaction" type="button">✓ Simpan ke Buku Kas</button><button class="button button-outline button-large" id="manual-correction" type="button">≡ ✎ Koreksi Manual Lengkap</button><button class="text-button cancel-record" id="cancel-modal" type="button">◴ Batal / Rekam Ulang</button></div>
                </section>
            </div>
            <div class="toast" id="toast" role="status" aria-live="polite"></div>
        </main>
=======
        <meta name="theme-color" content="#f5f8fc">
        <meta name="description" content="SoraFin membantu UMKM mencatat transaksi dan memantau keuangan usaha.">
        <link rel="icon" type="image/png" href="{{ asset('images/sorafin-logo.png') }}">
        <title>SoraFin — Pembukuan Usaha</title>
        <script id="google-identity-services" src="https://accounts.google.com/gsi/client" async defer></script>
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="min-h-screen bg-canvas text-ink antialiased">
        <div class="app-shell">
            <aside class="sidebar">
                <a class="brand" href="#" aria-label="SoraFin, Beranda" data-nav="home">
                    <img class="brand-logo" src="{{ asset('images/sorafin-logo.png') }}" alt="">
                    <span><strong>SoraFin</strong><small>Pembukuan jadi mudah</small></span>
                </a>

                <div class="shop-switcher">
                    <span class="shop-avatar" id="sidebar-business-initials">US</span>
                    <span class="shop-copy"><strong id="sidebar-business-name" class="break-words whitespace-normal!" title="Usaha Contoh">Usaha Contoh</strong><small id="sidebar-session-status">Mode Demo</small></span>
                    <span class="online-dot" aria-label="Online"></span>
                </div>

                <nav class="side-nav" aria-label="Navigasi utama">
                    <p class="nav-caption">MENU</p>
                    <button class="nav-link is-active" data-nav="home">
                        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="m3 10 9-7 9 7v10a1 1 0 0 1-1 1h-6v-7h-4v7H4a1 1 0 0 1-1-1z"/></svg>
                        Beranda
                    </button>
                    <button class="nav-link" data-nav="transactions">
                        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 4h14v16H5zM8 8h8M8 12h8M8 16h5"/></svg>
                        Transaksi <span class="nav-count" id="transaction-nav-count">0</span>
                    </button>
                    <button class="nav-link" data-nav="reports">
                        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 20V4h16v16zM8 16v-4m4 4V8m4 8v-6"/></svg>
                        Laporan KUR
                    </button>
                    <button class="nav-link" data-nav="settings">
                        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 8a4 4 0 1 0 0 8 4 4 0 0 0 0-8Zm0-5v2m0 14v2m9-9h-2M5 12H3m15.36-6.36-1.42 1.42M7.06 16.94l-1.42 1.42m12.72 0-1.42-1.42M7.06 7.06 5.64 5.64"/></svg>
                        Pengaturan
                    </button>
                    <button class="nav-link onboarding-link" data-open-onboarding>
                        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 20V9l8-6 8 6v11h-5v-6H9v6zM9 10h6"/></svg>
                        Profil usaha
                    </button>
                </nav>

                <div class="sidebar-bottom">
                    <div class="sync-card">
                        <span class="sync-icon">✓</span>
                        <span><strong id="sidebar-sync-title">Data demo</strong><small id="sidebar-sync-detail">Contoh transaksi hanya di browser</small></span>
                    </div>
                    <p class="sidebar-footnote" id="sidebar-mode-label">SoraFin · Mode Demo</p>
                </div>
            </aside>

            <div class="workspace">
                <header class="topbar">
                    <div class="mobile-brand">
                        <img class="brand-logo" src="{{ asset('images/sorafin-logo.png') }}" alt="">
                        <strong>SoraFin</strong>
                    </div>
                    <div class="breadcrumb"><span>Usaha</span><span class="crumb-divider">/</span><strong id="page-title">Beranda</strong></div>
                    <div class="topbar-actions">
                        <span class="date-label" id="header-date">—</span>
                        <button class="icon-button notification-button" aria-label="Notifikasi" data-toast="Belum ada notifikasi baru.">
                            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M18 9a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9m-8 12h4"/></svg>
                            <i></i>
                        </button>
                        <button class="profile-button" id="auth-button" type="button"><span>G</span><span>Masuk dengan Google</span><b>⌄</b></button>
                    </div>
                </header>

                <main class="main-content">
                    <div class="mb-6 rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-950" id="demo-mode-notice" role="status">
                        <strong>Mode demo.</strong> Data yang ditampilkan berasal dari contoh atau memori halaman ini; belum tersimpan di server.
                    </div>
                    <div class="mb-6 rounded-xl border border-emerald-200 bg-emerald-50 p-4 text-sm text-emerald-950" id="server-mode-notice" role="status" hidden>
                        <strong>Mode server aktif untuk ledger dan ringkasan.</strong> Laporan, ekspor, dan cetak yang belum terhubung tetap demo/sisi klien.
                    </div>
                    <div class="mb-4 rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-950" id="api-notice" role="status" aria-live="polite" hidden></div>
                    <section class="view-panel is-visible" id="view-home" data-view="home">
                        <div class="page-heading">
                            <div><p class="eyebrow" id="home-date">—</p><h1 id="home-greeting">Haloo, Warung Contoh !! <span>☀️</span></h1><p class="heading-copy">Yuk, catat transaksi hari ini. Pembukuan rapi, usaha makin maju.</p></div>
                            <button class="button button-primary heading-cta" data-open-transaction>
                                <span class="button-plus">+</span> Catat transaksi
                            </button>
                        </div>

                        <section class="server-home-dashboard" id="server-home-dashboard" hidden>
                            <section class="card mb-6 p-5">
                                <div class="section-title-row">
                                    <div><span class="eyebrow">DATA TERSIMPAN DI SERVER</span><h2>Ringkasan periode</h2></div>
                                </div>
                                <form class="filter-toolbar" id="summary-period-form">
                                    <label class="form-label">Dari<input id="summary-from" name="dari" type="date" required></label>
                                    <label class="form-label">Sampai<input id="summary-to" name="sampai" type="date" required></label>
                                    <button class="button button-primary" type="submit">Terapkan periode</button>
                                </form>
                                <p class="mt-3 text-sm text-slate-600" id="summary-status" role="status" aria-live="polite">Pilih periode untuk memuat ringkasan.</p>
                            </section>
                            <section class="mb-6">
                                <div class="section-title-row"><div><span class="eyebrow">KLASIFIKASI USAHA</span><h2>Transaksi usaha</h2></div></div>
                                <div class="summary-grid">
                                    <article class="card summary-card"><div class="summary-label"><span class="summary-icon income-icon">↓</span><span>Pemasukan</span></div><strong class="summary-amount" id="summary-business-income">—</strong><small id="summary-business-count">Menunggu data server</small></article>
                                    <article class="card summary-card"><div class="summary-label"><span class="summary-icon expense-icon">↑</span><span>Pengeluaran</span></div><strong class="summary-amount expense-text" id="summary-business-expense">—</strong><small>Transaksi tersimpan dalam periode</small></article>
                                    <article class="card summary-card profit-card"><div class="summary-label"><span class="summary-icon profit-icon">↗</span><span>Selisih</span></div><strong class="summary-amount" id="summary-business-net">—</strong><small>Usaha · sesuai ringkasan API</small></article>
                                </div>
                            </section>
                            <section class="mb-6">
                                <div class="section-title-row"><div><span class="eyebrow">KLASIFIKASI PRIBADI</span><h2>Transaksi pribadi</h2></div></div>
                                <div class="summary-grid">
                                    <article class="card summary-card"><div class="summary-label"><span class="summary-icon income-icon">↓</span><span>Pemasukan</span></div><strong class="summary-amount" id="summary-personal-income">—</strong><small id="summary-personal-count">Menunggu data server</small></article>
                                    <article class="card summary-card"><div class="summary-label"><span class="summary-icon expense-icon">↑</span><span>Pengeluaran</span></div><strong class="summary-amount expense-text" id="summary-personal-expense">—</strong><small>Transaksi tersimpan dalam periode</small></article>
                                    <article class="card summary-card profit-card"><div class="summary-label"><span class="summary-icon profit-icon">↗</span><span>Selisih</span></div><strong class="summary-amount" id="summary-personal-net">—</strong><small>Pribadi · sesuai ringkasan API</small></article>
                                </div>
                            </section>
                            <section class="card recent-card">
                                <div class="section-title-row"><div><span class="eyebrow">LEDGER SERVER</span><h2>Transaksi tersimpan terbaru</h2></div><button class="text-button" data-nav="transactions">Buka ledger →</button></div>
                                <p class="mb-3 text-sm text-slate-600" id="server-recent-status" role="status" aria-live="polite"></p>
                                <div class="table-wrap">
                                    <table id="server-recent-table"><thead><tr><th>Transaksi</th><th>Tanggal</th><th>Jenis</th><th>Klasifikasi</th><th class="align-right">Nominal</th></tr></thead><tbody id="server-recent-transactions"></tbody></table>
                                    <div class="empty-state" id="empty-server-recent" hidden><strong>Tidak ada transaksi tersimpan sesuai filter ledger.</strong></div>
                                </div>
                            </section>
                        </section>

                        <div id="demo-home-dashboard">
                        <div class="summary-grid">
                            <article class="card summary-card">
                                <div class="summary-label"><span class="summary-icon income-icon">↓</span><span>Uang masuk hari ini</span><span class="trend-pill">↑ 12%</span></div>
                                <strong class="summary-amount">Rp 450.000</strong>
                                <small>7 transaksi tercatat</small>
                            </article>
                            <article class="card summary-card">
                                <div class="summary-label"><span class="summary-icon expense-icon">↑</span><span>Uang keluar hari ini</span><span class="trend-pill trend-muted">Hari ini</span></div>
                                <strong class="summary-amount expense-text">Rp 125.000</strong>
                                <small>2 pembelian bahan</small>
                            </article>
                            <article class="card summary-card profit-card">
                                <div class="summary-label"><span class="summary-icon profit-icon">↗</span><span>Estimasi laba bulan ini</span><span class="trend-pill">+14,2%</span></div>
                                <strong class="summary-amount">Rp 4.850.000</strong>
                                <small>Dibanding bulan sebelumnya</small>
                            </article>
                        </div>

                        <div class="home-grid">
                            <section class="card voice-card">
                                <div class="section-title-row">
                                    <div><span class="eyebrow">CATAT TANPA REPOT</span><h2>Suara kasir AI</h2></div>
                                    <span class="status-pill"><i></i> Siap digunakan</span>
                                </div>
                                <div class="voice-prompt">
                                    <span class="sparkle">✦</span>
                                    <div><strong>Catat teks atau unggah suara</strong><p>Hasil hanya menjadi transaksi server setelah ditinjau dan disimpan.</p></div>
                                </div>
                                <div class="voice-controls">
                                    <button class="mic-button" id="voice-button" aria-label="Mulai rekam transaksi">
                                        <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="9" y="2" width="6" height="13" rx="3"/><path d="M5 10v2a7 7 0 0 0 14 0v-2m-7 9v3m-4 0h8"/></svg>
                                    </button>
                                    <span><strong id="voice-state">Isi teks dengan suara browser</strong><small id="voice-hint">Hasil ucapan masuk sebagai teks; belum terkirim</small></span>
                                </div>
                                <div class="suggestion-row"><span>Contoh teks:</span><button type="button" data-voice-example="Beli bensin 20 ribu pribadi">“Beli bensin 20rb pribadi”</button><button type="button" data-voice-example="Jual beras 5 kg 75 ribu usaha">“Jual beras 5kg 75rb usaha”</button></div>
                                <form class="quick-entry" id="quick-entry-form">
                                    <label for="quick-entry">Atau ketik transaksi secara manual</label>
                                    <div><input id="quick-entry" name="description" placeholder="Contoh: Penjualan hari ini..." required><button class="button button-primary" type="submit">Kirim <span>→</span></button></div>
                                </form>
                                <form class="quick-entry" id="audio-intake-form">
                                    <label for="audio-intake-file">Atau unggah rekaman suara (WebM/MP4, maksimal 25 MB)</label>
                                    <div><input id="audio-intake-file" name="audio" type="file" accept="audio/webm,audio/mp4,.webm,.mp4" required><button class="button button-outline" type="submit">Proses suara</button></div>
                                </form>
                                <div class="mt-4 rounded-lg border border-slate-200 bg-slate-50 p-3 text-sm" id="intake-status" role="status" aria-live="polite" hidden></div>
                                <button class="text-button mt-2" id="retry-intake" type="button" hidden>Ulangi pengiriman yang sama</button>
                            </section>

                            <section class="card cash-card">
                                <div class="section-title-row"><div><span class="eyebrow">RINGKASAN USAHA</span><h2>Arus kas</h2></div><button class="text-button" data-nav="reports">Lihat laporan →</button></div>
                                <div class="chart-summary"><div><span class="legend-dot green-dot"></span><span>Pemasukan</span><strong>Rp 18,45 jt</strong></div><div><span class="legend-dot amber-dot"></span><span>Pengeluaran</span><strong>Rp 13 jt</strong></div></div>
                                <div class="bar-chart" aria-label="Grafik arus kas 7 hari terakhir">
                                    <div class="chart-y-labels"><span>3 jt</span><span>2 jt</span><span>1 jt</span><span>0</span></div>
                                    <div class="chart-bars">
                                        <div><i style="--income:44%;--expense:20%"></i><span>Sen</span></div>
                                        <div><i style="--income:68%;--expense:32%"></i><span>Sel</span></div>
                                        <div><i style="--income:52%;--expense:28%"></i><span>Rab</span></div>
                                        <div><i style="--income:82%;--expense:39%"></i><span>Kam</span></div>
                                        <div><i style="--income:62%;--expense:25%"></i><span>Jum</span></div>
                                        <div><i style="--income:72%;--expense:36%"></i><span>Sab</span></div>
                                        <div><i style="--income:48%;--expense:22%"></i><span>Min</span></div>
                                    </div>
                                </div>
                            </section>
                        </div>

                        <section class="card recent-card">
                            <div class="section-title-row"><div><span class="eyebrow">AKTIVITAS TERBARU</span><h2>Transaksi terakhir</h2></div><button class="text-button" data-nav="transactions">Lihat semua transaksi →</button></div>
                            <div class="table-wrap">
                                <table><thead><tr><th>Transaksi</th><th>Tanggal</th><th>Kategori</th><th>Dompet</th><th class="align-right">Nominal</th></tr></thead>
                                    <tbody id="recent-transactions">
                                        <tr><td><span class="table-item"><span class="table-icon sales-icon">↗</span><span><strong>Penjualan minyak goreng 2L</strong><small>Dicatat melalui suara AI</small></span></span></td><td>Hari ini, 10:42</td><td><span class="category-pill">Penjualan</span></td><td>Kas Usaha</td><td class="align-right amount-positive">+Rp 34.000</td></tr>
                                        <tr><td><span class="table-item"><span class="table-icon expense-icon">↓</span><span><strong>Belanja minyak goreng</strong><small>Dicatat manual</small></span></span></td><td>Hari ini, 09:18</td><td><span class="category-pill category-expense">Belanja dagangan</span></td><td>Kas Usaha</td><td class="align-right amount-negative">−Rp 85.000</td></tr>
                                        <tr><td><span class="table-item"><span class="table-icon personal-icon">⚡</span><span><strong>Bayar listrik rumah</strong><small>Dicatat melalui suara AI</small></span></span></td><td>Kemarin, 19:40</td><td><span class="category-pill category-personal">Operasional</span></td><td>Kas Pribadi</td><td class="align-right amount-negative">−Rp 150.000</td></tr>
                                    </tbody>
                                </table>
                            </div>
                        </section>
                        </div>
                    </section>

                    <section class="view-panel" id="view-transactions" data-view="transactions" hidden>
                        <div class="page-heading">
                            <div><p class="eyebrow">BUKU KAS USAHA</p><h1>Transaksi</h1><p class="heading-copy">Semua pemasukan dan pengeluaran tercatat rapi di sini.</p></div>
                            <button class="button button-primary" data-open-transaction><span class="button-plus">+</span> Catat transaksi</button>
                        </div>
                        <div class="transaction-overview">
                            <article class="card balance-card"><span>Saldo kas usaha</span><strong id="transaction-balance">—</strong><small id="transaction-balance-detail">Tidak tersedia pada ringkasan demo.</small></article>
                            <article class="card balance-card"><span>Pemasukan periode</span><strong class="amount-positive" id="transaction-income">—</strong><small id="transaction-income-detail">Ringkasan demo; bukan data server.</small></article>
                            <article class="card balance-card"><span>Pengeluaran periode</span><strong class="expense-text" id="transaction-expense">—</strong><small id="transaction-expense-detail">Ringkasan demo; bukan data server.</small></article>
                        </div>
                        <p class="mb-3 text-sm text-slate-600" id="transaction-overview-status" role="status" aria-live="polite">Ringkasan demo; angka bukan data tersimpan di server.</p>
                        <section class="card ledger-card">
                            <div class="section-title-row ledger-heading"><div><h2>Riwayat transaksi</h2><p class="heading-copy">Pilih data demo atau ledger tersimpan dari server.</p></div><button class="button button-outline" id="export-transactions">↓ Ekspor CSV demo (browser)</button></div>
                            <p class="mb-3 text-sm text-slate-600" id="server-export-note" hidden>Ekspor server belum tersedia. CSV hanya dapat dibuat dari array demo di browser.</p>
                            <div class="mb-4 flex flex-wrap items-center gap-2" aria-label="Sumber data ledger">
                                <button class="button button-outline" type="button" data-ledger-source="server" aria-pressed="false">Transaksi server</button>
                                <button class="button button-outline" type="button" data-ledger-source="demo" aria-pressed="true">Data demo</button>
                                <span class="text-sm text-slate-600" id="ledger-source-status" role="status" aria-live="polite">Sumber: demo di memori halaman.</span>
                            </div>
                            <div class="filter-toolbar">
                                <label class="search-field" id="demo-search-field"><svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m16 16 4 4"/></svg><input id="transaction-search" type="search" placeholder="Cari transaksi demo..."></label>
                                <label class="form-label" id="ledger-from-label">Dari<input id="ledger-from" type="date" aria-label="Tanggal mulai"></label>
                                <label class="form-label" id="ledger-to-label">Sampai<input id="ledger-to" type="date" aria-label="Tanggal akhir"></label>
                                <select id="type-filter" aria-label="Filter jenis transaksi"><option value="all">Semua jenis</option><option value="pemasukan">Pemasukan</option><option value="pengeluaran">Pengeluaran</option></select>
                                <select id="classification-filter" aria-label="Filter klasifikasi"><option value="all">Semua klasifikasi</option><option value="usaha">Usaha</option><option value="pribadi">Pribadi</option></select>
                                <select id="ledger-sort" aria-label="Urutan transaksi"><option value="terbaru">Terbaru</option><option value="terlama">Terlama</option></select>
                                <label class="form-label" id="ledger-page-size-label">Per halaman<select id="ledger-page-size" aria-label="Jumlah transaksi per halaman"><option value="20">20</option><option value="50">50</option><option value="100">100</option></select></label>
                                <button class="text-button reset-button" id="reset-filters">Reset filter</button>
                            </div>
                            <p class="mb-3 text-sm text-slate-600" id="ledger-status" role="status" aria-live="polite"></p>
                            <div class="table-wrap">
                                <table class="ledger-table"><thead><tr><th>Transaksi</th><th>Tanggal</th><th>Jenis</th><th>Klasifikasi</th><th class="align-right">Nominal</th><th></th></tr></thead><tbody id="transaction-list"></tbody></table>
                                <div class="empty-state" id="empty-transactions" hidden><span>⌕</span><strong id="empty-transactions-title">Transaksi tidak ditemukan</strong><p id="empty-transactions-copy">Coba ubah kata kunci atau filter Anda.</p></div>
                            </div>
                            <div class="ledger-footer"><span id="transaction-count">Menampilkan transaksi terbaru</span><div class="flex items-center gap-3"><button class="text-button" id="ledger-previous" type="button" disabled>← Sebelumnya</button><span id="ledger-page-indicator">—</span><button class="text-button" id="ledger-next" type="button" disabled>Berikutnya →</button></div></div>
                        </section>
                        <section class="audit-card"><div class="audit-copy"><span class="audit-badge">✓</span><div><strong>Audit dompet kas</strong><p>Pemisahan kas usaha dan pribadi membantu menjaga kesehatan keuangan usaha.</p></div></div><div class="audit-bar"><span></span><i></i></div><div class="audit-legend"><span><i class="legend-dot green-dot"></i> Usaha <strong>72%</strong></span><span><i class="legend-dot amber-dot"></i> Pribadi <strong>28%</strong></span><button class="text-button" data-nav="reports">Lihat analisis →</button></div></section>
                    </section>

                    <section class="view-panel" id="view-reports" data-view="reports" hidden>
                        <div class="page-heading">
                            <div><p class="eyebrow">PRATINJAU LAPORAN DEMO</p><h1>Contoh laporan SAK EMKM &amp; KUR</h1><p class="heading-copy">Simulasi tampilan laporan; belum dihasilkan dari data server.</p></div>
                            <button class="button button-outline" data-toast="Periode contoh demo: Oktober 2024">▦ Periode contoh: Oktober 2024 <span>⌄</span></button>
                        </div>
                        <div class="mb-6 rounded-xl border border-amber-300 bg-amber-50 p-4 text-sm text-amber-950" role="note">
                            <strong>Hanya demo sisi klien.</strong> Angka dan grafik di halaman ini adalah contoh statis, bukan data tersimpan di server. Cetak hanya membuka dialog cetak browser; pratinjau ini bukan laporan resmi dan belum diverifikasi sesuai SAK EMKM atau persyaratan KUR.
                        </div>
                        <section class="kur-banner">
                            <div class="kur-banner-top"><span class="kur-emblem">✦</span><span>SIMULASI FORMAT</span><span class="kur-version">DEMO</span></div>
                            <div class="kur-banner-content"><div><h2>Contoh ringkasan keuangan</h2><h3>(Simulasi format SAK EMKM &amp; KUR)</h3><p>Isi contoh ini belum diambil dari server dan tidak menyatakan kesesuaian terhadap standar atau penilaian bank.</p></div><div class="kur-score"><strong>—</strong><span>demo</span></div></div>
                            <div class="kur-status"><span>Contoh arus kas</span><span>Contoh margin 29,5%</span><strong>Pratinjau saja · tidak dinilai</strong></div>
                        </section>
                        <div class="report-layout">
                            <div class="report-main">
                                <div class="section-title-row report-section-heading"><div><p class="eyebrow">PERFORMA USAHA</p><h2>Ringkasan laba-rugi</h2></div><span class="period-pill">Oktober 2024</span></div>
                                <div class="report-metrics">
                                    <article class="card metric-card"><span class="metric-icon income-icon">↗</span><div class="metric-copy"><span>Total penjualan / uang masuk</span><small>128 transaksi tercatat via suara</small></div><div class="metric-value"><strong>Rp 18.450.000</strong><small class="amount-positive">+14,2% vs Sep</small></div></article>
                                    <article class="card metric-card"><span class="metric-icon expense-icon">▤</span><div class="metric-copy"><span>Biaya belanja dagangan</span><small>Kulakan sembako &amp; grosir harian</small></div><div class="metric-value"><strong>Rp 11.200.000</strong><small>60,7% dari omzet</small></div></article>
                                    <article class="card metric-card"><span class="metric-icon personal-icon">▥</span><div class="metric-copy"><span>Biaya operasional</span><small>Listrik, plastik, sewa tempat, bensin</small></div><div class="metric-value"><strong>Rp 1.800.000</strong><small>Terkontrol aman</small></div></article>
                                </div>
                                <article class="profit-banner"><div class="profit-banner-heading"><span>✦</span><div><small>KEUNTUNGAN BERSIH USAHA</small><strong>(LABA BERSIH)</strong></div><span class="margin-pill">MARGIN 29,5%</span></div><strong class="profit-total">Rp 5.450.000</strong><p>Uang bersih hasil usaha yang siap dipakai mencicil angsuran KUR.</p><div class="dscr"><span>Rasio Kapasitas Bayar (DSCR)</span><strong>3,02x · Sangat Layak</strong></div></article>
                            </div>
                            <aside class="card assets-card"><div class="section-title-row"><div><p class="eyebrow">INFORMASI TAMBAHAN</p><h2>Data neraca</h2></div><span class="sync-tag">Demo · tidak tersinkron</span></div><p class="assets-intro">Data pendukung untuk lampiran pengajuan KUR SAK EMKM.</p><label>Saldo kas &amp; rekening toko<div class="asset-input"><span>Rp</span><strong>3.850.000</strong><span>▣</span></div></label><small class="asset-note">Uang tunai di laci kasir + rekening toko</small><div class="asset-pair"><label>Utang supplier<div class="asset-input"><span>Rp</span><strong>1.500.000</strong></div><small class="asset-warning">Jatuh tempo 7 hari</small></label><label>Piutang pelanggan<div class="asset-input"><span>Rp</span><strong>400.000</strong></div><small>3 langganan tetap</small></label></div><label>Estimasi aset &amp; inventaris<div class="asset-input"><span>Rp</span><strong>24.500.000</strong><span>▦</span></div></label><small class="asset-note">Etalase kaca, freezer, motor operasional</small></aside>
                        </div>
                        <div class="report-callout"><span class="callout-seal">CONTOH<br>DEMO</span><div><strong>Contoh susunan laporan</strong><p>Bukan dokumen resmi bank dan belum diverifikasi sebagai laporan SAK EMKM/KUR.</p></div><span class="callout-tag">DEMO</span></div>
                        <div class="report-actions"><button class="button button-primary report-download" id="download-report">Cetak pratinjau demo (sisi klien)</button><button class="button button-outline" data-toast="Berbagi laporan server belum tersedia; konten ini hanya pratinjau demo.">▥ Bagikan pratinjau demo</button></div>
                        <p class="report-disclaimer">Pratinjau ini menggunakan angka contoh statis, bukan data server atau laporan resmi/terverifikasi SAK EMKM/KUR, dan bukan jaminan persetujuan pinjaman.</p>
                    </section>

                    <section class="view-panel" id="view-settings" data-view="settings" hidden>
                        <div class="page-heading"><div><p class="eyebrow">PREFERENSI APLIKASI</p><h1>Pengaturan &amp; privasi</h1><p class="heading-copy">Kelola profil toko, kebiasaan pencatatan, dan data Anda.</p></div><span class="status-pill">Sinkronisasi belum tersedia</span></div>
                        <div class="settings-grid">
                            <section class="card settings-card profile-settings-card"><div class="section-title-row"><div class="settings-title"><span class="settings-icon">⌂</span><div><h2>Akun &amp; profil toko</h2><p id="settings-profile-source">Profil usaha contoh</p></div></div><button class="text-button" data-open-onboarding>Ubah profil</button></div><div class="shop-profile"><span class="large-shop-avatar">⌂</span><div><span class="profile-id">ID: UMKM-IBR-849</span><h3 id="settings-business-name">Usaha Contoh</h3><p id="settings-business-type" hidden></p></div></div><div class="storage-grid"><div class="storage-tile"><span>Data demo di memori halaman <b>▣</b></span><strong>Aktif selama sesi</strong><small>Tidak tersimpan setelah halaman ditutup</small></div><div class="storage-tile"><span>Google Drive <b>↻</b></span><strong>Belum terhubung</strong><small>Belum pernah tersinkron</small></div></div></section>
                            <section class="card settings-card reminder-card"><div class="section-title-row"><div class="settings-title"><span class="settings-icon">♧</span><div><h2>Pengingat ramah</h2><p>Notifikasi ringan agar pencatatan tidak terlewat</p></div></div></div><label class="reminder-row"><span class="reminder-symbol">◷</span><span class="reminder-copy"><strong>Pengingat tutup toko harian</strong><small>Ingatkan saya merekap sisa uang kas sebelum tidur.</small></span><span class="reminder-time">20:00 WIB</span><input type="checkbox" class="toggle-input" checked aria-label="Pengingat tutup toko harian"><span class="toggle-switch"></span></label><label class="reminder-row"><span class="reminder-symbol">▤</span><span class="reminder-copy"><strong>Ringkasan laba mingguan</strong><small>Dikirim setiap Ahad pagi melalui WhatsApp.</small></span><span class="reminder-time">WhatsApp</span><input type="checkbox" class="toggle-input" checked aria-label="Ringkasan laba mingguan"><span class="toggle-switch"></span></label></section>
                            <section class="card settings-card data-card"><div class="section-title-row"><div class="settings-title"><span class="settings-icon">▣</span><div><h2>Manajemen &amp; cadangan data</h2><p>Kelola berkas pembukuan kas warung Anda.</p></div></div></div><button class="export-tile" id="export-backup"><span class="export-icon">↓</span><span><strong>Ekspor CSV demo (sisi klien)</strong><small>CSV dibuat di browser dari array demo; bukan ekspor data server.</small></span><span>›</span></button><div class="privacy-box"><div class="privacy-heading"><span>⚠</span><div><strong>Hapus transaksi demo</strong><p>Hapus daftar transaksi contoh dari tampilan ini.</p></div></div><button class="button button-danger" id="clear-data">Hapus data demo</button></div></section>
                            <section class="card privacy-card"><span class="privacy-shield">✓</span><div><p class="eyebrow">PRIVASI ANDA</p><h2>Data tetap milik Anda</h2><p>SoraFin hanya memproses contoh transaksi pada sesi browser ini. Jangan masukkan data pribadi atau keuangan sensitif ke dalam demo.</p></div></section>
                        </div>
                        <p class="settings-footer">SoraFin · Antarmuka demo UI/UX<br><span>Dirancang ramah pedagang Indonesia</span></p>
                    </section>
                </main>
            </div>
        </div>

        <nav class="mobile-nav" aria-label="Navigasi seluler">
            <button class="mobile-nav-link is-active" data-nav="home"><span>⌂</span>Beranda</button>
            <button class="mobile-nav-link" data-nav="transactions"><span>▤</span>Transaksi</button>
            <button class="mobile-nav-link" data-nav="reports"><span>▥</span>Laporan KUR</button>
            <button class="mobile-nav-link" data-nav="settings"><span>⚙</span>Pengaturan</button>
        </nav>

        <div class="modal-backdrop" id="transaction-modal" hidden>
            <section class="modal-card transaction-modal" role="dialog" aria-modal="true" aria-labelledby="transaction-modal-title">
                <div class="modal-heading"><div><span class="status-pill"><i></i> AI siap membantu</span><h2 id="transaction-modal-title">Catat transaksi</h2></div><button class="icon-button modal-close" data-close-modal aria-label="Tutup">×</button></div>
                <div class="ai-quote"><span>✦</span><div><strong>CONTOH PENGENALAN SUARA</strong><p id="voice-transcript">Ketik transaksi Anda, lalu simpan ke buku kas.</p></div></div>
                <form id="transaction-form">
                    <label class="form-label">Deskripsi transaksi<input id="transaction-description" name="description" required placeholder="Contoh: Penjualan paket sembako"></label>
                    <div class="form-pair"><label class="form-label">Nominal (rupiah)<input id="transaction-amount" name="amount" type="number" min="1" step="1" required placeholder="150000"></label><label class="form-label">Jenis transaksi<select id="transaction-type" name="type"><option value="expense">Pengeluaran</option><option value="income">Pemasukan</option></select></label></div>
                    <label class="form-label">Dompet kas<select id="transaction-wallet" name="wallet"><option>Kas Usaha</option><option>Kas Pribadi</option></select></label>
                    <div class="modal-actions"><button class="button button-outline" type="button" data-close-modal>Batal</button><button class="button button-primary" type="submit">Simpan perubahan demo</button></div>
                </form>
            </section>
        </div>

        <div class="modal-backdrop" id="draft-modal" hidden>
            <section class="modal-card transaction-modal" role="dialog" aria-modal="true" aria-labelledby="draft-title">
                <div class="modal-heading">
                    <div><span class="status-pill"><i></i> Draft dari server</span><h2 id="draft-title">Periksa transaksi</h2></div>
                </div>
                <p class="heading-copy">Periksa dan koreksi hasil ekstraksi. Transaksi baru tersimpan setelah Anda menekan tombol simpan.</p>
                <div class="privacy-box" id="draft-status" role="status" aria-live="polite"></div>
                <form id="draft-form">
                    <label class="form-label">Tanggal<input id="draft-date" name="tanggal" type="date"></label>
                    <label class="form-label">Item / deskripsi<input id="draft-item" name="item" maxlength="255"></label>
                    <div class="form-pair">
                        <label class="form-label">Jumlah<input id="draft-quantity" name="jumlah" type="number" min="0.001" step="0.001" inputmode="decimal"></label>
                        <label class="form-label">Satuan<input id="draft-unit" name="satuan" maxlength="50" placeholder="contoh: kg, gelas"></label>
                    </div>
                    <label class="form-label">Nominal total (rupiah)<input id="draft-total" name="harga_total" type="number" min="0" step="1" inputmode="numeric"></label>
                    <div class="form-pair">
                        <label class="form-label">Jenis transaksi
                            <select id="draft-type" name="jenis">
                                <option value="">Pilih jenis</option>
                                <option value="pemasukan">Pemasukan</option>
                                <option value="pengeluaran">Pengeluaran</option>
                            </select>
                        </label>
                        <label class="form-label">Klasifikasi
                            <select id="draft-classification" name="klasifikasi">
                                <option value="">Pilih klasifikasi</option>
                                <option value="usaha">Usaha</option>
                                <option value="pribadi">Pribadi</option>
                            </select>
                        </label>
                    </div>
                    <div class="modal-actions">
                        <button class="button button-outline" id="cancel-draft" type="button">Batalkan draft</button>
                        <button class="button button-primary" id="save-draft" type="submit">Simpan transaksi</button>
                    </div>
                </form>
            </section>
        </div>

        <div class="modal-backdrop" id="onboarding-modal" hidden>
            <section class="modal-card onboarding-modal" role="dialog" aria-modal="true" aria-labelledby="onboarding-title">
                <div class="modal-heading"><div><span class="eyebrow">PROFIL USAHA</span><h2 id="onboarding-title">Kenali usaha Anda</h2></div><button class="icon-button modal-close" data-close-modal aria-label="Tutup">×</button></div>
                <p class="heading-copy" id="profile-form-description">Lengkapi profil agar ringkasan pembukuan demo lebih sesuai.</p>
                <form id="profile-form">
                    <label class="form-label">Nama usaha<input id="shop-name-input" required></label>
                    <label class="form-label">Jenis usaha<select id="shop-type-input"><option value="">Pilih jenis usaha</option><option value="Toko kelontong">Toko kelontong</option><option value="Kuliner">Kuliner</option><option value="Jasa">Jasa</option><option value="Fashion dan kriya">Fashion dan kriya</option><option value="Lainnya">Lainnya</option></select></label>
                    <div class="privacy-box onboarding-privacy"><strong>Privasi &amp; data</strong><p id="profile-form-privacy-copy">Ini hanya demo tampilan. Profil tidak dikirim ke server atau disimpan setelah halaman ditutup.</p></div>
                    <div class="modal-actions"><button class="button button-outline" type="button" data-close-modal>Batal</button><button class="button button-primary" type="submit">✓ Simpan profil</button></div>
                </form>
            </section>
        </div>

        <div class="modal-backdrop" id="auth-modal" data-google-client-id="{{ config('sorafin_auth.google.client_id') }}" hidden>
            <section class="modal-card onboarding-modal" role="dialog" aria-modal="true" aria-labelledby="auth-title">
                <div class="modal-heading">
                    <div><span class="eyebrow">AKUN SORAFIN</span><h2 id="auth-title">Masuk dengan Google</h2></div>
                    <button class="icon-button modal-close" type="button" data-close-modal aria-label="Tutup">×</button>
                </div>
                <p class="heading-copy" id="auth-message" role="status" aria-live="polite">Memuat informasi akun...</p>
                <div class="privacy-box">
                    <strong>Persetujuan pemrosesan data</strong>
                    <p class="mt-2 text-sm" id="consent-version">Memuat versi resmi...</p>
                    <p class="mt-2 max-h-48 overflow-y-auto text-sm" id="consent-text">Memuat teks resmi...</p>
                </div>
                <div id="google-auth-panel" class="mt-5">
                    <div id="google-button-container" class="flex justify-center"></div>
                </div>
                <form id="registration-form" hidden>
                    <label class="form-label">Nama usaha
                        <input id="registration-business-name" name="nama_usaha" maxlength="255" required autocomplete="organization">
                    </label>
                    <label class="form-label">Jenis usaha
                        <select id="registration-business-type" name="jenis_usaha" required>
                            <option value="">Pilih jenis usaha</option>
                            <option value="Toko kelontong">Toko kelontong</option>
                            <option value="Kuliner">Kuliner</option>
                            <option value="Jasa">Jasa</option>
                            <option value="Fashion dan kriya">Fashion dan kriya</option>
                            <option value="Lainnya">Lainnya</option>
                        </select>
                    </label>
                    <label class="mt-4 flex items-start gap-3 text-sm">
                        <input id="registration-consent" class="mt-1 h-4 w-4 accent-brand" type="checkbox" required>
                        <span>Saya telah membaca dan menyetujui pemrosesan data sesuai teks resmi di atas.</span>
                    </label>
                    <div class="modal-actions">
                        <button class="button button-outline" type="button" data-close-modal>Batal</button>
                        <button class="button button-primary" type="submit">Buat akun &amp; setujui</button>
                    </div>
                </form>
                <form id="existing-consent-form" hidden>
                    <label class="mt-4 flex items-start gap-3 text-sm">
                        <input id="existing-consent" class="mt-1 h-4 w-4 accent-brand" type="checkbox" required>
                        <span>Saya telah membaca dan menyetujui pemrosesan data sesuai teks resmi di atas.</span>
                    </label>
                    <div class="modal-actions">
                        <button class="button button-outline" type="button" data-close-modal>Nanti</button>
                        <button class="button button-primary" type="submit">Saya menyetujui</button>
                    </div>
                </form>
                <div id="auth-session-panel" class="modal-actions" hidden>
                    <button class="button button-outline" type="button" data-close-modal>Tutup</button>
                </div>
            </section>
        </div>

        <div class="toast-message" id="toast-message" role="status" aria-live="polite"></div>
>>>>>>> e40ede6a87b50cf735b161360bd2b90b5662439b
    </body>
</html>
