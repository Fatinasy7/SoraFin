<!DOCTYPE html>
<html lang="id">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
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
    </body>
</html>
