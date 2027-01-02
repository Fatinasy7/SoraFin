const pageTitles = {
    home: 'Beranda',
    transactions: 'Transaksi',
    reports: 'Laporan KUR',
    settings: 'Pengaturan',
};

const API_BASE_PATH = '/api/v1';
let accessToken = null;

class ApiError extends Error {
    constructor(status, code, validationFields = [], consent = null, details = null) {
        super('Permintaan ke server gagal.');
        this.name = 'ApiError';
        this.status = status;
        this.code = code;
        this.validationFields = validationFields;
        this.consent = consent;
        this.details = details;
    }
}

const apiClient = {
    setAccessToken(token) {
        if (typeof token !== 'string' || token.trim() === '') {
            throw new TypeError('Token sesi tidak valid.');
        }

        accessToken = token;
    },
    clearAccessToken() {
        accessToken = null;
    },
    hasAccessToken() {
        return accessToken !== null;
    },
    async request(path, { method = 'GET', body, retrySafe = false } = {}) {
        const url = `${API_BASE_PATH}${path.startsWith('/') ? path : `/${path}`}`;
        let retryCount = 0;

        while (true) {
            const requestToken = accessToken;
            const headers = new Headers({ Accept: 'application/json' });
            let requestBody;

            if (requestToken) {
                headers.set('Authorization', `Bearer ${requestToken}`);
            }

            if (body instanceof FormData) {
                requestBody = body;
            } else if (body !== undefined) {
                headers.set('Content-Type', 'application/json');
                requestBody = JSON.stringify(body);
            }

            let response;

            try {
                response = await fetch(url, { method, headers, body: requestBody });
            } catch {
                if (retrySafe && retryCount === 0) {
                    retryCount += 1;
                    await new Promise((resolve) => window.setTimeout(resolve, 250));
                    continue;
                }

                throw new ApiError(null, 'network_error');
            }

            const payload = response.status === 204
                ? null
                : response.headers.get('content-type')?.includes('application/json')
                    ? await response.json()
                    : null;

            if (response.status === 401 && requestToken) {
                apiClient.clearAccessToken();
                window.dispatchEvent(new Event('sorafin:session-expired'));
            }

            const code = typeof payload?.code === 'string' ? payload.code : null;

            if (response.status === 403 && code === 'consent_required') {
                window.dispatchEvent(new Event('sorafin:consent-required'));
            }

            if (!response.ok) {
                if (retrySafe && retryCount === 0 && response.status >= 500) {
                    retryCount += 1;
                    await new Promise((resolve) => window.setTimeout(resolve, 250));
                    continue;
                }

                const validationFields = payload?.errors && typeof payload.errors === 'object'
                    ? Object.keys(payload.errors)
                    : [];
                const consent = typeof payload?.consent?.version === 'string'
                    && typeof payload.consent.text === 'string'
                    ? payload.consent
                    : null;
                const details = {
                    missingFields: Array.isArray(payload?.missing_fields) ? payload.missing_fields : [],
                    message: typeof payload?.message === 'string' ? payload.message : null,
                    validationErrors: payload?.errors && typeof payload.errors === 'object'
                        ? payload.errors
                        : {},
                    serverDetails: payload?.details && typeof payload.details === 'object' && !Array.isArray(payload.details)
                        ? payload.details
                        : null,
                };

                throw new ApiError(response.status, code, validationFields, consent, details);
            }

            return payload;
        }
    },
};

const createClientId = () => {
    if (typeof window.crypto?.randomUUID === 'function') {
        return window.crypto.randomUUID();
    }

    if (typeof window.crypto?.getRandomValues !== 'function') {
        throw new Error('Peramban ini tidak menyediakan generator ID yang aman.');
    }

    const bytes = window.crypto.getRandomValues(new Uint8Array(16));

    return Array.from(bytes, (byte) => byte.toString(16).padStart(2, '0')).join('');
};

const transactions = [
    { id: 1, description: 'Penjualan minyak goreng 2L', date: 'Hari ini, 10:42', category: 'Penjualan', wallet: 'Kas Usaha', amount: 34000, type: 'income', source: 'Suara AI' },
    { id: 2, description: 'Belanja minyak goreng', date: 'Hari ini, 09:18', category: 'Belanja dagangan', wallet: 'Kas Usaha', amount: 85000, type: 'expense', source: 'Teks' },
    { id: 3, description: 'Penjualan paket sembako', date: 'Kemarin, 16:20', category: 'Penjualan', wallet: 'Kas Usaha', amount: 320000, type: 'income', source: 'Suara AI' },
    { id: 4, description: 'Bayar listrik rumah', date: 'Kemarin, 19:40', category: 'Operasional', wallet: 'Kas Pribadi', amount: 150000, type: 'expense', source: 'Suara AI' },
    { id: 5, description: 'Beli bensin motor', date: '23 Okt 2024, 08:15', category: 'Transportasi', wallet: 'Kas Pribadi', amount: 20000, type: 'expense', source: 'Teks' },
];

const modal = document.querySelector('#transaction-modal');
const draftModal = document.querySelector('#draft-modal');
const onboardingModal = document.querySelector('#onboarding-modal');
const authModal = document.querySelector('#auth-modal');
const authButton = document.querySelector('#auth-button');
const transactionForm = document.querySelector('#transaction-form');
const quickEntryForm = document.querySelector('#quick-entry-form');
const audioIntakeForm = document.querySelector('#audio-intake-form');
const intakeStatus = document.querySelector('#intake-status');
const retryIntakeButton = document.querySelector('#retry-intake');
const draftForm = document.querySelector('#draft-form');
const draftStatus = document.querySelector('#draft-status');
const toast = document.querySelector('#toast-message');
const apiNotice = document.querySelector('#api-notice');
const authMessage = document.querySelector('#auth-message');
const consentVersionLabel = document.querySelector('#consent-version');
const consentText = document.querySelector('#consent-text');
const googleButtonContainer = document.querySelector('#google-button-container');
const googleAuthPanel = document.querySelector('#google-auth-panel');
const registrationForm = document.querySelector('#registration-form');
const existingConsentForm = document.querySelector('#existing-consent-form');
const authSessionPanel = document.querySelector('#auth-session-panel');
const profileForm = document.querySelector('#profile-form');
const profileFormStatus = document.querySelector('#profile-form-status');
const serverAccountDeleteSection = document.querySelector('#server-account-delete');
const deleteAccountButton = document.querySelector('#delete-account');
const deleteAccountStatus = document.querySelector('#delete-account-status');
const reloadDraftButton = document.querySelector('#reload-draft');
const dismissDraftButton = document.querySelector('#dismiss-draft');
let editingTransactionId = null;
let toastTimer;
let recognition = null;
let consentDocument = null;
let pendingGoogleCredential = null;
let signedInUserName = null;
let googleClientInitialized = false;
let authRequestPending = false;
let pendingIntakeOperation = null;
let intakeRequestPending = false;
let intakeRequiresConsent = false;
let currentDraft = null;
let confirmationRequestPending = false;
let ledgerSource = 'demo';
let serverLedgerData = [];
let serverLedgerMeta = null;
let serverLedgerLoading = false;
let serverLedgerError = null;
let serverLedgerPage = 1;
let ledgerRequestVersion = 0;
let serverSummary = null;
let serverSummaryLoading = false;
let serverSummaryError = null;
let summaryRequestVersion = 0;
let demoBusinessName = 'Warung Contoh';
let demoBusinessType = null;
let serverProfile = null;
let pendingServerProfile = null;
let serverSessionState = 'inactive';
let lastServerSyncAt = null;
let profileRequestVersion = 0;
let profileFormPending = false;
let accountDeletionPending = false;

const formatRupiah = (amount) => new Intl.NumberFormat('id-ID').format(amount);

const readServerVersion = (transaction) => {
    const version = Number(transaction?.versi);

    return Number.isSafeInteger(version) && version >= 1 ? version : null;
};

const firstNonEmptyText = (...values) => values.find(
    (value) => typeof value === 'string' && value.trim() !== '',
)?.trim() ?? null;

const createServerProfile = (response) => {
    const businessId = Number(response?.profil?.id_usaha);
    const businessName = firstNonEmptyText(response?.profil?.nama_usaha);
    const businessType = firstNonEmptyText(response?.profil?.jenis_usaha);

    if (!Number.isSafeInteger(businessId) || businessId < 1 || !businessName || !businessType) {
        throw new ApiError(null, 'invalid_profile_response');
    }

    return {
        businessId,
        businessName,
        businessType,
        avatarName: businessName,
    };
};

const getInitials = (name) => Array.from(String(name ?? '').trim())
    .slice(0, 2)
    .join('')
    .toLocaleUpperCase('id-ID') || '—';

const formatJakartaDate = () => new Intl.DateTimeFormat('id-ID', {
        timeZone: 'Asia/Jakarta',
        weekday: 'long',
        day: 'numeric',
        month: 'long',
        year: 'numeric',
    }).format(new Date());

const updateHeaderDate = () => {
    const date = formatJakartaDate();
    document.querySelector('#header-date').textContent = date;
    document.querySelector('#home-date').textContent = date;
};

const hasActiveServerSession = () => serverSessionState === 'active' && apiClient.hasAccessToken();

const renderActiveBusinessProfile = () => {
    const isServerMode = ledgerSource === 'server';
    const isServerSessionActive = hasActiveServerSession();
    const greetingBusinessName = isServerMode
        ? (isServerSessionActive ? firstNonEmptyText(serverProfile?.businessName) : null) ?? 'Usaha Anda'
        : firstNonEmptyText(demoBusinessName) ?? 'Warung Contoh';
    const businessName = isServerSessionActive
        ? serverProfile?.businessName ?? 'Nama usaha belum tersedia'
        : isServerMode
            ? 'Profil server'
            : demoBusinessName;
    const avatarName = isServerSessionActive
        ? serverProfile?.businessName ?? serverProfile?.avatarName ?? businessName
        : isServerMode
            ? businessName
            : demoBusinessName;
    const businessType = isServerSessionActive
        ? serverProfile?.businessType
        : isServerMode
            ? null
            : demoBusinessType;
    const sessionStatus = isServerSessionActive
        ? 'Sesi server aktif'
        : !isServerMode
            ? 'Mode Demo'
            : serverSessionState === 'expired'
                ? 'Sesi berakhir'
                : serverSessionState === 'consent_required'
                    ? 'Consent diperlukan'
                    : 'Belum terhubung';
    const syncTitle = !isServerMode
        ? 'Data demo'
        : isServerSessionActive
            ? 'Terhubung ke server'
            : 'Server belum tersambung';
    const syncDetail = !isServerMode
        ? 'Contoh transaksi hanya di browser'
        : isServerSessionActive && lastServerSyncAt
            ? `Sinkron terakhir ${new Intl.DateTimeFormat('id-ID', {
                timeZone: 'Asia/Jakarta',
                hour: '2-digit',
                minute: '2-digit',
                hourCycle: 'h23',
            }).format(lastServerSyncAt)} WIB`
            : isServerSessionActive
                ? 'Sesi aktif; menunggu sinkronisasi data'
                : serverSessionState === 'consent_required'
                    ? 'Persetujuan aktif diperlukan'
                    : serverSessionState === 'expired'
                        ? 'Masuk kembali untuk menyambungkan sesi'
                        : 'Masuk untuk menyinkronkan data';

    const sidebarBusinessName = document.querySelector('#sidebar-business-name');
    const settingsBusinessType = document.querySelector('#settings-business-type');

    document.querySelector('#home-greeting').firstChild.textContent = `Haloo, ${greetingBusinessName} !! `;
    sidebarBusinessName.textContent = businessName;
    sidebarBusinessName.title = businessName;
    sidebarBusinessName.setAttribute('aria-label', businessName);
    document.querySelector('#sidebar-business-initials').textContent = getInitials(avatarName);
    document.querySelector('#sidebar-session-status').textContent = sessionStatus;
    document.querySelector('#sidebar-sync-title').textContent = syncTitle;
    document.querySelector('#sidebar-sync-detail').textContent = syncDetail;
    document.querySelector('#sidebar-mode-label').textContent = isServerMode
        ? 'SoraFin · Mode server'
        : 'SoraFin · Mode Demo';
    document.querySelector('#settings-business-name').textContent = businessName;
    settingsBusinessType.textContent = businessType ?? '';
    settingsBusinessType.hidden = !businessType;
    document.querySelector('#settings-profile-source').textContent = isServerSessionActive
        ? 'Profil usaha aktif pada sesi server'
        : isServerMode
            ? 'Profil server belum tersedia'
            : 'Profil usaha contoh (demo)';
    serverAccountDeleteSection.hidden = !isServerSessionActive;

    if (isServerSessionActive) {
        authButton.querySelector('span:nth-child(2)').textContent = businessName;
    } else {
        authButton.querySelector('span:nth-child(2)').textContent = 'Masuk dengan Google';
    }
};

const setProfileFormStatus = (message, isError = false) => {
    profileFormStatus.textContent = message;
    profileFormStatus.hidden = message === '';
    profileFormStatus.classList.toggle('text-rose-700', isError);
    profileFormStatus.classList.toggle('text-slate-600', !isError);
};

const setProfileFormLoading = (isLoading) => {
    profileFormPending = isLoading;
    profileForm.querySelectorAll('input, select, button[type="submit"]').forEach((control) => {
        control.disabled = isLoading;
    });
};

const setProfileTypeInput = (businessType) => {
    const typeInput = document.querySelector('#shop-type-input');
    const hasOption = Array.from(typeInput.options).some((option) => option.value === businessType);

    if (businessType && !hasOption) {
        const option = document.createElement('option');
        option.value = businessType;
        option.textContent = businessType;
        typeInput.add(option);
    }

    typeInput.value = businessType ?? '';
};

const profileRequestErrorMessage = (error, action) => {
    if (!(error instanceof ApiError)) {
        return `Profil tidak dapat ${action}. Coba lagi.`;
    }

    if (error.status === 401) {
        return 'Sesi server berakhir. Masuk kembali sebelum mengubah profil.';
    }

    if (error.code === 'network_error' || error.status === null || error.status >= 500) {
        return `Koneksi atau server bermasalah. Profil belum ${action}; periksa koneksi lalu coba lagi.`;
    }

    if (error.status === 422) {
        const validationMessage = Object.values(error.details?.validationErrors ?? {})
            .flat()
            .find((message) => typeof message === 'string' && message.trim() !== '');

        return validationMessage ?? 'Nama dan jenis usaha harus diisi dengan format yang valid.';
    }

    return error.details?.message ?? `Profil tidak dapat ${action}. Periksa sesi lalu coba lagi.`;
};

const refreshServerProfile = async ({ updateForm = false } = {}) => {
    if (!hasActiveServerSession()) {
        return;
    }

    const requestVersion = ++profileRequestVersion;

    if (updateForm) {
        setProfileFormLoading(true);
        setProfileFormStatus('Memuat profil terbaru dari server…');
    }

    try {
        const response = await apiClient.request('/me');
        const profile = createServerProfile(response);

        if (requestVersion !== profileRequestVersion || !hasActiveServerSession()) {
            return;
        }

        serverProfile = profile;
        renderActiveBusinessProfile();

        if (updateForm) {
            document.querySelector('#shop-name-input').value = profile.businessName;
            setProfileTypeInput(profile.businessType);
            setProfileFormStatus('Profil terbaru berhasil dimuat dari server.');
        }
    } catch (error) {
        if (requestVersion === profileRequestVersion) {
            const message = profileRequestErrorMessage(error, 'dimuat');

            if (updateForm) {
                setProfileFormStatus(message, true);
            } else {
                showApiNotice(message);
            }
        }
    } finally {
        if (updateForm && requestVersion === profileRequestVersion) {
            setProfileFormLoading(false);
        }
    }
};

const updateTransactionNavCount = () => {
    const badge = document.querySelector('#transaction-nav-count');

    if (ledgerSource !== 'server') {
        badge.hidden = false;
        badge.textContent = String(transactions.length);
        return;
    }

    const rawTotal = serverLedgerMeta?.total;
    const total = typeof rawTotal === 'number'
        || (typeof rawTotal === 'string' && rawTotal.trim() !== '')
        ? Number(rawTotal)
        : Number.NaN;
    const hasServerTotal = serverSessionState === 'active'
        && apiClient.hasAccessToken()
        && !serverLedgerLoading
        && !serverLedgerError
        && Number.isSafeInteger(total)
        && total >= 0;

    badge.hidden = !hasServerTotal;

    if (hasServerTotal) {
        badge.textContent = String(total);
    }
};

const recordServerSync = () => {
    if (serverSessionState !== 'active' || !apiClient.hasAccessToken()) {
        return;
    }

    lastServerSyncAt = new Date();
    renderActiveBusinessProfile();
};

const escapeHtml = (value) => String(value).replace(/[&<>"']/g, (character) => ({
    '&': '&amp;',
    '<': '&lt;',
    '>': '&gt;',
    '"': '&quot;',
    "'": '&#039;',
}[character]));

const transactionCategoryClass = (transaction) => {
    if (transaction.type === 'income') {
        return 'category-pill';
    }

    return transaction.wallet === 'Kas Pribadi' ? 'category-pill category-personal' : 'category-pill category-expense';
};

const renderTransactionRow = (transaction, showActions = false) => {
    const isIncome = transaction.type === 'income';
    const amountClass = isIncome ? 'amount-positive' : 'amount-negative';
    const sign = isIncome ? '+' : '−';
    const walletClass = transaction.wallet === 'Kas Pribadi' ? 'wallet-pill wallet-personal' : 'wallet-pill';
    const actions = showActions
        ? `<td class="action-cell"><button class="row-action" data-edit="${transaction.id}" aria-label="Ubah ${escapeHtml(transaction.description)}">✎</button><button class="row-action" data-delete="${transaction.id}" aria-label="Hapus ${escapeHtml(transaction.description)}">×</button></td>`
        : '';

    return `<tr>
        <td><span class="table-item"><span class="table-icon ${isIncome ? 'sales-icon' : 'expense-icon'}">${isIncome ? '↗' : '↓'}</span><span><strong>${escapeHtml(transaction.description)}</strong><small>Dicatat melalui ${escapeHtml(transaction.source)}</small></span></span></td>
        <td>${escapeHtml(transaction.date)}</td>
        <td><span class="${transactionCategoryClass(transaction)}">${escapeHtml(transaction.category)}</span></td>
        <td><span class="${walletClass}">${escapeHtml(transaction.wallet)}</span></td>
        <td class="align-right ${amountClass}">${sign}Rp ${formatRupiah(transaction.amount)}</td>
        ${actions}
    </tr>`;
};

const renderDemoTransactions = () => {
    const recent = document.querySelector('#recent-transactions');
    const list = document.querySelector('#transaction-list');
    const searchTerm = document.querySelector('#transaction-search').value.trim().toLocaleLowerCase('id');
    const selectedClassification = document.querySelector('#classification-filter').value;
    const selectedType = document.querySelector('#type-filter').value;
    const filteredTransactions = transactions.filter((transaction) => {
        const matchesSearch = `${transaction.description} ${transaction.category}`.toLocaleLowerCase('id').includes(searchTerm);
        const matchesClassification = selectedClassification === 'all'
            || (selectedClassification === 'pribadi' && transaction.wallet === 'Kas Pribadi')
            || (selectedClassification === 'usaha' && transaction.wallet === 'Kas Usaha');
        const matchesType = selectedType === 'all'
            || (selectedType === 'pemasukan' && transaction.type === 'income')
            || (selectedType === 'pengeluaran' && transaction.type === 'expense');

        return matchesSearch && matchesClassification && matchesType;
    });

    recent.innerHTML = transactions.slice(0, 3).map((transaction) => renderTransactionRow(transaction)).join('');
    list.innerHTML = filteredTransactions.map((transaction) => renderTransactionRow(transaction, true)).join('');
    document.querySelector('#empty-transactions').hidden = filteredTransactions.length > 0;
    document.querySelector('#empty-transactions-title').textContent = 'Transaksi demo tidak ditemukan';
    document.querySelector('#empty-transactions-copy').textContent = 'Coba ubah kata kunci atau filter data demo.';
    document.querySelector('.ledger-table').hidden = filteredTransactions.length === 0;
    document.querySelector('#transaction-count').textContent = `Menampilkan ${filteredTransactions.length} dari ${transactions.length} transaksi demo`;
    document.querySelector('#ledger-status').textContent = 'Sumber: array demo di memori halaman; bukan data tersimpan di server.';
    document.querySelector('#server-recent-transactions').replaceChildren();
    document.querySelector('#empty-server-recent').hidden = true;
    document.querySelector('#server-recent-table').hidden = true;
    document.querySelector('#server-recent-status').textContent = '';
    document.querySelector('#ledger-previous').disabled = true;
    document.querySelector('#ledger-next').disabled = true;
    document.querySelector('#ledger-page-indicator').textContent = 'Demo';
    document.querySelector('#demo-search-field').hidden = false;
    document.querySelector('#ledger-from-label').hidden = true;
    document.querySelector('#ledger-to-label').hidden = true;
    document.querySelector('#ledger-sort').hidden = true;
    document.querySelector('#ledger-page-size-label').hidden = true;
};

const formatLedgerDate = (date) => {
    if (typeof date !== 'string' || !/^\d{4}-\d{2}-\d{2}$/.test(date)) {
        return date ?? '—';
    }

    return new Intl.DateTimeFormat('id-ID', {
        day: 'numeric',
        month: 'short',
        year: 'numeric',
    }).format(new Date(`${date}T00:00:00`));
};

const formatServerAmount = (amount) => `Rp ${formatRupiah(Number(amount ?? 0))}`;

const renderServerLedgerRow = (transaction, includeActionCell = true) => {
    const isIncome = transaction.jenis === 'pemasukan';
    const quantity = transaction.jumlah === null || transaction.jumlah === undefined
        ? ''
        : `${transaction.jumlah}${transaction.satuan ? ` ${transaction.satuan}` : ''}`;
    const description = typeof transaction.item === 'string' && transaction.item.trim() !== ''
        ? transaction.item
        : 'Item transaksi';
    const classification = transaction.klasifikasi === 'pribadi' ? 'Pribadi' : 'Usaha';
    const actionCell = includeActionCell ? '<td></td>' : '';

    return `<tr>
        <td><span class="table-item"><span class="table-icon ${isIncome ? 'sales-icon' : 'expense-icon'}">${isIncome ? '↗' : '↓'}</span><span><strong>${escapeHtml(description)}</strong><small>${escapeHtml(quantity || 'Transaksi tersimpan')}</small></span></span></td>
        <td>${escapeHtml(formatLedgerDate(transaction.tanggal))}</td>
        <td><span class="${isIncome ? 'category-pill' : 'category-pill category-expense'}">${isIncome ? 'Pemasukan' : 'Pengeluaran'}</span></td>
        <td><span class="${classification === 'Pribadi' ? 'wallet-pill wallet-personal' : 'wallet-pill'}">${classification}</span></td>
        <td class="align-right ${isIncome ? 'amount-positive' : 'amount-negative'}">${isIncome ? '+' : '−'}${escapeHtml(formatServerAmount(transaction.harga_total))}</td>
        ${actionCell}
    </tr>`;
};

const renderServerTransactions = () => {
    const list = document.querySelector('#transaction-list');
    const table = document.querySelector('.ledger-table');
    const emptyState = document.querySelector('#empty-transactions');
    const status = document.querySelector('#ledger-status');
    const previousButton = document.querySelector('#ledger-previous');
    const nextButton = document.querySelector('#ledger-next');
    const pageIndicator = document.querySelector('#ledger-page-indicator');
    const recent = serverLedgerData.slice(0, 5);

    document.querySelector('#recent-transactions').replaceChildren();
    document.querySelector('#demo-search-field').hidden = true;
    document.querySelector('#ledger-from-label').hidden = false;
    document.querySelector('#ledger-to-label').hidden = false;
    document.querySelector('#ledger-sort').hidden = false;
    document.querySelector('#ledger-page-size-label').hidden = false;
    document.querySelector('#server-recent-transactions').innerHTML = recent
        .map((transaction) => renderServerLedgerRow(transaction, false))
        .join('');
    document.querySelector('#empty-server-recent').hidden = serverLedgerLoading || Boolean(serverLedgerError) || recent.length > 0;
    document.querySelector('#server-recent-table').hidden = serverLedgerLoading
        || Boolean(serverLedgerError)
        || recent.length === 0;
    document.querySelector('#server-recent-status').textContent = serverLedgerError
        ?? (serverLedgerLoading ? 'Memuat transaksi tersimpan terbaru…' : `${serverLedgerMeta?.total ?? 0} transaksi tersimpan di ledger.`);

    list.innerHTML = serverLedgerData.map((transaction) => renderServerLedgerRow(transaction)).join('');
    table.hidden = serverLedgerLoading || Boolean(serverLedgerError) || serverLedgerData.length === 0;
    emptyState.hidden = serverLedgerLoading || Boolean(serverLedgerError) || serverLedgerData.length > 0;
    document.querySelector('#empty-transactions-title').textContent = 'Belum ada transaksi tersimpan';
    document.querySelector('#empty-transactions-copy').textContent = 'Transaksi tersimpan yang sesuai filter akan muncul di sini.';
    status.textContent = serverLedgerError
        ?? (serverLedgerLoading ? 'Memuat ledger tersimpan dari server…' : `Sumber: server · ${serverLedgerMeta?.total ?? 0} transaksi tersimpan.`);
    document.querySelector('#transaction-count').textContent = serverLedgerLoading || serverLedgerError
        ? 'Ledger server belum tersedia'
        : `Menampilkan ${serverLedgerData.length} dari ${serverLedgerMeta?.total ?? 0} transaksi tersimpan`;

    const currentPage = Number(serverLedgerMeta?.current_page ?? serverLedgerPage);
    const lastPage = Number(serverLedgerMeta?.last_page ?? 1);
    pageIndicator.textContent = serverLedgerLoading || serverLedgerError ? '—' : `Halaman ${currentPage} dari ${lastPage}`;
    previousButton.disabled = serverLedgerLoading || Boolean(serverLedgerError) || currentPage <= 1;
    nextButton.disabled = serverLedgerLoading || Boolean(serverLedgerError) || currentPage >= lastPage;
    document.querySelector('#ledger-page-size').value = String(serverLedgerMeta?.per_page ?? document.querySelector('#ledger-page-size').value);
    document.querySelector('#ledger-previous').dataset.page = String(Math.max(1, currentPage - 1));
    document.querySelector('#ledger-next').dataset.page = String(Math.min(lastPage, currentPage + 1));
};

const renderTransactions = () => {
    renderActiveBusinessProfile();
    renderTransactionOverview();
    updateTransactionNavCount();

    document.querySelectorAll('[data-ledger-source]').forEach((button) => {
        const isCurrent = button.dataset.ledgerSource === ledgerSource;
        button.setAttribute('aria-pressed', String(isCurrent));
    });

    document.querySelector('#demo-mode-notice').hidden = ledgerSource !== 'demo';
    document.querySelector('#server-mode-notice').hidden = ledgerSource !== 'server';
    document.querySelector('#demo-home-dashboard').hidden = ledgerSource !== 'demo';
    document.querySelector('#server-home-dashboard').hidden = ledgerSource !== 'server';
    document.querySelector('#export-transactions').hidden = ledgerSource === 'server';
    document.querySelector('#server-export-note').hidden = ledgerSource !== 'server';
    document.querySelector('#ledger-source-status').textContent = ledgerSource === 'server'
        ? 'Sumber: endpoint ledger server; hanya transaksi tersimpan.'
        : 'Sumber: demo di memori halaman.';

    if (ledgerSource === 'server') {
        renderServerTransactions();
        return;
    }

    renderDemoTransactions();
};

const localDateString = (date) => {
    const year = date.getFullYear();
    const month = String(date.getMonth() + 1).padStart(2, '0');
    const day = String(date.getDate()).padStart(2, '0');

    return `${year}-${month}-${day}`;
};

const setCurrentMonthPeriod = () => {
    const now = new Date();
    const monthStart = new Date(now.getFullYear(), now.getMonth(), 1);
    const monthEnd = new Date(now.getFullYear(), now.getMonth() + 1, 0);

    document.querySelector('#summary-from').value = localDateString(monthStart);
    document.querySelector('#summary-to').value = localDateString(monthEnd);
};

const renderTransactionOverview = () => {
    const balance = document.querySelector('#transaction-balance');
    const balanceDetail = document.querySelector('#transaction-balance-detail');
    const income = document.querySelector('#transaction-income');
    const incomeDetail = document.querySelector('#transaction-income-detail');
    const expense = document.querySelector('#transaction-expense');
    const expenseDetail = document.querySelector('#transaction-expense-detail');
    const status = document.querySelector('#transaction-overview-status');
    const clearValues = (detail) => {
        balance.textContent = '—';
        income.textContent = '—';
        expense.textContent = '—';
        balanceDetail.textContent = detail;
        incomeDetail.textContent = detail;
        expenseDetail.textContent = detail;
    };

    if (ledgerSource !== 'server') {
        clearValues('Ringkasan demo; bukan data server.');
        balanceDetail.textContent = 'Saldo tidak tersedia pada ringkasan demo.';
        status.textContent = 'Ringkasan demo; angka bukan data tersimpan di server.';
        return;
    }

    if (serverSummaryError) {
        clearValues('Ringkasan server tidak tersedia.');
        status.textContent = serverSummaryError;
        return;
    }

    if (serverSummaryLoading) {
        clearValues('Memuat ringkasan server…');
        status.textContent = 'Memuat ringkasan server…';
        return;
    }

    if (!serverSummary) {
        clearValues('Ringkasan server belum dimuat.');
        status.textContent = 'Ringkasan server belum dimuat.';
        return;
    }

    const business = serverSummary.ringkasan.usaha;

    balanceDetail.textContent = 'Saldo tidak disediakan oleh ringkasan server.';
    income.textContent = formatServerAmount(business.pemasukan);
    incomeDetail.textContent = 'Sesuai ringkasan server.';
    expense.textContent = formatServerAmount(business.pengeluaran);
    expenseDetail.textContent = 'Sesuai ringkasan server.';
    status.textContent = `Ringkasan server · ${serverSummary.periode.dari}–${serverSummary.periode.sampai} · ${business.jumlah_transaksi} transaksi usaha.`;
};

const renderServerSummary = () => {
    renderTransactionOverview();
    const status = document.querySelector('#summary-status');
    const summaryValues = [
        '#summary-business-income',
        '#summary-business-expense',
        '#summary-business-net',
        '#summary-personal-income',
        '#summary-personal-expense',
        '#summary-personal-net',
    ];
    const summaryCounts = ['#summary-business-count', '#summary-personal-count'];

    const clearValues = () => {
        summaryValues.forEach((selector) => {
            document.querySelector(selector).textContent = '—';
        });
        summaryCounts.forEach((selector) => {
            document.querySelector(selector).textContent = 'Ringkasan belum tersedia';
        });
    };

    if (serverSummaryError) {
        clearValues();
        status.textContent = serverSummaryError;
        return;
    }

    if (serverSummaryLoading) {
        clearValues();
        status.textContent = 'Memuat ringkasan periode dari server…';
        return;
    }

    if (!serverSummary) {
        clearValues();
        status.textContent = 'Ringkasan server belum dimuat.';
        return;
    }

    const business = serverSummary.ringkasan.usaha;
    const personal = serverSummary.ringkasan.pribadi;

    document.querySelector('#summary-business-income').textContent = formatServerAmount(business.pemasukan);
    document.querySelector('#summary-business-expense').textContent = formatServerAmount(business.pengeluaran);
    document.querySelector('#summary-business-net').textContent = formatServerAmount(business.selisih);
    document.querySelector('#summary-business-count').textContent = `${business.jumlah_transaksi} transaksi tersimpan`;
    document.querySelector('#summary-personal-income').textContent = formatServerAmount(personal.pemasukan);
    document.querySelector('#summary-personal-expense').textContent = formatServerAmount(personal.pengeluaran);
    document.querySelector('#summary-personal-net').textContent = formatServerAmount(personal.selisih);
    document.querySelector('#summary-personal-count').textContent = `${personal.jumlah_transaksi} transaksi tersimpan`;
    status.textContent = `Sumber: ringkasan server · ${serverSummary.periode.dari}–${serverSummary.periode.sampai} · ${serverSummary.periode.zona_waktu ?? 'zona waktu usaha'}.`;
};

const serverErrorMessage = (error, resource) => {
    if (error instanceof ApiError && error.code === 'consent_required') {
        return 'Consent aktif diperlukan untuk membaca data server.';
    }

    if (error instanceof ApiError && error.status === 401) {
        return 'Sesi berakhir atau dicabut. Masuk kembali untuk memuat data server.';
    }

    if (error instanceof ApiError && error.status === 422) {
        return resource === 'ledger'
            ? 'Filter ledger tidak valid. Periksa rentang tanggal dan pilihan filter.'
            : 'Periode ringkasan tidak valid. Pilih rentang tanggal yang benar.';
    }

    if (error instanceof ApiError && error.code === 'network_error') {
        return resource === 'ledger'
            ? 'Ledger server tidak dapat dijangkau. Periksa koneksi lalu muat ulang.'
            : 'Ringkasan server tidak dapat dijangkau. Periksa koneksi lalu coba lagi.';
    }

    return resource === 'ledger'
        ? 'Ledger server gagal dimuat. Coba lagi nanti.'
        : 'Ringkasan server gagal dimuat. Coba lagi nanti.';
};

const failServerData = (error) => {
    ledgerRequestVersion += 1;
    summaryRequestVersion += 1;
    serverLedgerData = [];
    serverLedgerMeta = null;
    serverSummary = null;
    serverLedgerLoading = false;
    serverSummaryLoading = false;
    serverLedgerError = serverErrorMessage(error, 'ledger');
    serverSummaryError = serverErrorMessage(error, 'summary');

    renderTransactions();
    renderServerSummary();
};

const failLedgerRequest = (error) => {
    serverLedgerData = [];
    serverLedgerMeta = null;
    serverLedgerLoading = false;
    serverLedgerError = serverErrorMessage(error, 'ledger');
    renderTransactions();
};

const failSummaryRequest = (error) => {
    serverSummary = null;
    serverSummaryLoading = false;
    serverSummaryError = serverErrorMessage(error, 'summary');
    renderServerSummary();
};

const loadServerLedger = async (page = 1) => {
    const requestVersion = ++ledgerRequestVersion;

    if (!apiClient.hasAccessToken()) {
        serverLedgerError = 'Masuk dengan akun aktif untuk melihat ledger server.';
        serverLedgerData = [];
        serverLedgerMeta = null;
        serverLedgerLoading = false;
        renderTransactions();
        return;
    }

    const from = document.querySelector('#ledger-from').value;
    const to = document.querySelector('#ledger-to').value;

    if (from && to && from > to) {
        serverLedgerError = 'Tanggal mulai tidak boleh melewati tanggal akhir.';
        serverLedgerData = [];
        serverLedgerMeta = null;
        serverLedgerLoading = false;
        renderTransactions();
        return;
    }

    const query = new URLSearchParams({
        page: String(page),
        per_page: document.querySelector('#ledger-page-size').value,
        sort: document.querySelector('#ledger-sort').value,
    });

    if (from) {
        query.set('dari', from);
    }
    if (to) {
        query.set('sampai', to);
    }

    const kind = document.querySelector('#type-filter').value;
    const classification = document.querySelector('#classification-filter').value;

    if (kind !== 'all') {
        query.set('jenis', kind);
    }
    if (classification !== 'all') {
        query.set('klasifikasi', classification);
    }

    serverLedgerPage = page;
    serverLedgerLoading = true;
    serverLedgerError = null;
    renderTransactions();

    try {
        const response = await apiClient.request(`/transaksi?${query.toString()}`, { retrySafe: true });

        if (requestVersion !== ledgerRequestVersion) {
            return;
        }

        if (!Array.isArray(response?.data) || !response.meta || typeof response.meta !== 'object') {
            throw new ApiError(null, 'invalid_ledger_response');
        }

        serverLedgerData = response.data;
        serverLedgerMeta = response.meta;
        if (currentDraft) {
            const matchingTransaction = response.data.find(
                (transaction) => Number(transaction?.id_transaksi) === currentDraft.id,
            );
            const latestVersion = readServerVersion(matchingTransaction);

            if (latestVersion !== null) {
                currentDraft.version = latestVersion;
                currentDraft.status = matchingTransaction.status;
            }
        }
        serverLedgerLoading = false;
        recordServerSync();
        renderTransactions();
    } catch (error) {
        if (requestVersion === ledgerRequestVersion) {
            failLedgerRequest(error);
        }
    }
};

const loadServerSummary = async () => {
    const requestVersion = ++summaryRequestVersion;

    if (!apiClient.hasAccessToken()) {
        serverSummaryError = 'Masuk dengan akun aktif untuk melihat ringkasan server.';
        serverSummary = null;
        serverSummaryLoading = false;
        renderServerSummary();
        return;
    }

    const from = document.querySelector('#summary-from').value;
    const to = document.querySelector('#summary-to').value;

    if (!from || !to || from > to) {
        serverSummaryError = 'Pilih rentang tanggal yang valid sebelum memuat ringkasan.';
        serverSummary = null;
        serverSummaryLoading = false;
        renderServerSummary();
        return;
    }

    serverSummaryLoading = true;
    serverSummary = null;
    serverSummaryError = null;
    renderServerSummary();

    try {
        const query = new URLSearchParams({ dari: from, sampai: to });
        const response = await apiClient.request(`/dashboard/ringkasan?${query.toString()}`, { retrySafe: true });

        if (requestVersion !== summaryRequestVersion) {
            return;
        }

        if (!response?.periode || !response?.ringkasan?.usaha || !response?.ringkasan?.pribadi) {
            throw new ApiError(null, 'invalid_summary_response');
        }

        serverSummary = response;
        serverSummaryLoading = false;
        recordServerSync();
        renderServerSummary();
    } catch (error) {
        if (requestVersion === summaryRequestVersion) {
            failSummaryRequest(error);
        }
    }
};

const selectLedgerSource = (source) => {
    if (source === 'demo') {
        ledgerSource = 'demo';
        renderTransactions();
        return;
    }

    if (!apiClient.hasAccessToken()) {
        showApiNotice('Masuk dan berikan consent aktif untuk melihat data ledger server.');
        openAuthModal();
        return;
    }

    ledgerSource = 'server';
    serverLedgerPage = 1;
    renderTransactions();
    loadServerLedger(serverLedgerPage);
    loadServerSummary();
};

const showToast = (message) => {
    toast.textContent = message;
    toast.classList.add('is-visible');
    window.clearTimeout(toastTimer);
    toastTimer = window.setTimeout(() => toast.classList.remove('is-visible'), 3000);
};

const showAuthMessage = (message) => {
    authMessage.textContent = message;
};

const showApiNotice = (message) => {
    apiNotice.textContent = message;
    apiNotice.hidden = false;
};

const setIntakeStatus = (message, isError = false) => {
    intakeStatus.textContent = message;
    intakeStatus.hidden = message === '';
    intakeStatus.classList.toggle('border-rose-200', isError);
    intakeStatus.classList.toggle('bg-rose-50', isError);
    intakeStatus.classList.toggle('text-rose-900', isError);
    retryIntakeButton.hidden = true;
};

const setIntakeLoading = (isLoading) => {
    intakeRequestPending = isLoading;
    quickEntryForm.querySelector('button[type="submit"]').disabled = isLoading;
    audioIntakeForm.querySelector('button[type="submit"]').disabled = isLoading;
    retryIntakeButton.disabled = isLoading;
};

const intakeErrorMessage = (error) => {
    if (!(error instanceof ApiError)) {
        return 'Input tidak dapat diproses. Periksa isian dan coba lagi.';
    }

    if (error.code === 'consent_required') {
        return 'Persetujuan aktif diperlukan. Tinjau persetujuan lalu ulangi operasi yang sama.';
    }

    if (error.status === 409 && error.code === 'id_klien_conflict') {
        const serverMessage = error.details?.message;

        return typeof serverMessage === 'string' && serverMessage.trim() !== ''
            ? serverMessage
            : 'ID klien ini sudah digunakan untuk payload yang berbeda.';
    }

    if (error.status === 401) {
        return 'Sesi berakhir atau tidak aktif. Masuk kembali, lalu ulangi operasi yang sama.';
    }

    if (error.code === 'stt_unavailable') {
        return 'Layanan transkripsi sedang tidak tersedia. Anda dapat mengulangi pengiriman yang sama.';
    }

    if (error.code === 'extraction_unavailable') {
        return 'Draft belum dapat dibuat karena layanan ekstraksi sedang tidak tersedia. Ulangi pengiriman yang sama.';
    }

    if (error.code === 'network_error' || error.status === null || error.status >= 500) {
        return 'Koneksi atau server bermasalah. Operasi ini belum terkonfirmasi; ulangi pengiriman yang sama.';
    }

    if (error.status === 422) {
        return 'Input tidak memenuhi ketentuan. Periksa teks atau format/ukuran/durasi audio.';
    }

    return 'Input gagal diproses. Periksa status sesi dan coba lagi.';
};

const isRetryableIntakeError = (error) => error instanceof ApiError
    && (
        error.code === 'network_error'
        || error.status >= 500
        || error.status === 401
        || error.code === 'consent_required'
    );

const draftFieldLabel = (field) => ({
    tanggal: 'tanggal',
    item: 'item',
    jumlah: 'jumlah',
    satuan: 'satuan',
    harga_total: 'nominal total',
    jenis: 'jenis transaksi',
    klasifikasi: 'klasifikasi',
}[field] ?? field);

const showDraft = (response, operation = null) => {
    const transaction = response?.transaksi;
    const extraction = transaction?.ekstraksi;
    const id = Number(transaction?.id_transaksi);
    const version = readServerVersion(transaction);

    if (!Number.isSafeInteger(id) || id < 1 || version === null || !extraction) {
        throw new ApiError(null, 'invalid_intake_response');
    }

    currentDraft = {
        id,
        version,
        operation,
        status: transaction.status,
    };
    document.querySelector('#draft-date').value = extraction.tanggal ?? '';
    document.querySelector('#draft-item').value = extraction.item ?? '';
    document.querySelector('#draft-quantity').value = extraction.jumlah ?? '';
    document.querySelector('#draft-unit').value = extraction.satuan ?? '';
    document.querySelector('#draft-total').value = extraction.harga_total ?? '';
    document.querySelector('#draft-type').value = extraction.jenis ?? '';
    document.querySelector('#draft-classification').value = extraction.klasifikasi ?? '';

    const isEditable = transaction.status === 'Menunggu Konfirmasi';
    const canReload = isEditable && operation !== null;
    reloadDraftButton.hidden = !canReload;
    dismissDraftButton.hidden = isEditable;
    draftForm.querySelectorAll('input, select, #save-draft, #cancel-draft').forEach((control) => {
        control.disabled = !isEditable;
    });
    dismissDraftButton.disabled = false;

    const missingFields = Array.isArray(extraction.field_kosong) ? extraction.field_kosong : [];
    const uncertainFields = Array.isArray(extraction.field_ragu) ? extraction.field_ragu : [];
    const notices = [];

    if (missingFields.length > 0) {
        notices.push(`Perlu dilengkapi: ${missingFields.map(draftFieldLabel).join(', ')}.`);
    }

    if (uncertainFields.length > 0) {
        notices.push(`Perlu ditinjau: ${uncertainFields.map(draftFieldLabel).join(', ')}.`);
    }

    draftStatus.textContent = !isEditable
        ? `Draft berstatus ${transaction.status ?? 'tidak diketahui'} dan tidak dapat dikoreksi lagi. Periksa ledger server.`
        : notices.length > 0
            ? notices.join(' ')
            : 'Periksa semua rincian sebelum menyimpan.';
    openModal(draftModal);
};

const createTextIntakeOperation = (text) => {
    const key = `text:${text}`;

    if (pendingIntakeOperation?.key === key) {
        return pendingIntakeOperation;
    }

    return {
        key,
        type: 'text',
        inputText: text,
        body: {
            id_klien: createClientId(),
            text,
        },
    };
};

const createAudioIntakeOperation = (file) => {
    const key = `audio:${file.name}:${file.size}:${file.lastModified}:${file.type}`;

    if (pendingIntakeOperation?.key === key) {
        return pendingIntakeOperation;
    }

    const body = new FormData();
    body.append('id_klien', createClientId());
    body.append('audio', file);

    return { key, type: 'audio', file, body };
};

const runIntakeOperation = async (operation) => {
    if (intakeRequestPending) {
        return;
    }

    if (!apiClient.hasAccessToken()) {
        pendingIntakeOperation = operation;
        setIntakeStatus('Masuk dan pastikan persetujuan aktif sebelum mengirim. Setelah itu, ulangi operasi ini.', true);
        retryIntakeButton.hidden = false;
        retryIntakeButton.textContent = 'Masuk / ulangi operasi yang sama';
        openAuthModal();
        return;
    }

    pendingIntakeOperation = operation;
    setIntakeStatus('Mengirim input dan menyiapkan draft…');
    setIntakeLoading(true);

    try {
        const response = await apiClient.request('/input', {
            method: 'POST',
            body: operation.body,
            retrySafe: true,
        });

        pendingIntakeOperation = null;
        intakeRequiresConsent = false;
        if (operation.type === 'text' && document.querySelector('#quick-entry').value.trim() === operation.inputText) {
            document.querySelector('#quick-entry').value = '';
        }
        if (operation.type === 'audio' && document.querySelector('#audio-intake-file').files[0] === operation.file) {
            audioIntakeForm.reset();
        }
        setIntakeStatus('');
        showDraft(response, operation);
    } catch (error) {
        const message = error instanceof ApiError && error.code === 'invalid_intake_response'
            ? 'Server mengembalikan draft yang tidak dapat ditampilkan.'
            : intakeErrorMessage(error);

        setIntakeStatus(message, true);

        if (isRetryableIntakeError(error)) {
            retryIntakeButton.hidden = false;
            retryIntakeButton.textContent = apiClient.hasAccessToken()
                ? 'Ulangi pengiriman yang sama'
                : 'Masuk / ulangi operasi yang sama';
            intakeRequiresConsent = error instanceof ApiError && error.code === 'consent_required';
        } else {
            pendingIntakeOperation = null;
            intakeRequiresConsent = false;
        }
    } finally {
        setIntakeLoading(false);
    }
};

const draftUpdatePayload = () => {
    const quantityInput = document.querySelector('#draft-quantity');
    const totalInput = document.querySelector('#draft-total');

    return {
        tanggal: document.querySelector('#draft-date').value || null,
        item: document.querySelector('#draft-item').value.trim() || null,
        jumlah: quantityInput.value === '' ? null : Number(quantityInput.value),
        satuan: document.querySelector('#draft-unit').value.trim() || null,
        harga_total: totalInput.value === '' ? null : Number(totalInput.value),
        jenis: document.querySelector('#draft-type').value || null,
        klasifikasi: document.querySelector('#draft-classification').value || null,
    };
};

const setConfirmationLoading = (isLoading) => {
    confirmationRequestPending = isLoading;
    const isEditable = currentDraft?.status === 'Menunggu Konfirmasi';
    draftForm.querySelectorAll('input, select, #save-draft, #cancel-draft').forEach((control) => {
        control.disabled = isLoading || !isEditable;
    });
    reloadDraftButton.disabled = isLoading;
    dismissDraftButton.disabled = isLoading;
};

const confirmationErrorMessage = (error) => {
    if (!(error instanceof ApiError)) {
        return 'Perubahan transaksi gagal diproses.';
    }

    if (error.code === 'consent_required') {
        return 'Persetujuan tidak aktif. Setujui kembali sebelum melanjutkan.';
    }

    if (error.status === 401) {
        return 'Sesi berakhir atau dicabut. Masuk kembali sebelum melanjutkan.';
    }

    if (error.status === 422 && error.details?.missingFields.length > 0) {
        return `Lengkapi field berikut sebelum menyimpan: ${error.details.missingFields.map(draftFieldLabel).join(', ')}.`;
    }

    if (error.status === 422) {
        return 'Ada nilai yang tidak valid. Koreksi field yang ditandai lalu coba lagi.';
    }

    if (error.status === 409 && error.code === 'version_conflict') {
        const serverMessage = firstNonEmptyText(error.details?.message)
            ?? 'Draft telah berubah. Muat ulang data sebelum mengirim koreksi.';
        const requestedVersion = error.details?.serverDetails?.versi_diminta;
        const latestVersion = error.details?.serverDetails?.versi_terkini;
        const versionDetails = requestedVersion !== undefined || latestVersion !== undefined
            ? ` Versi dikirim: ${requestedVersion ?? '—'}; versi terbaru: ${latestVersion ?? '—'}.`
            : '';

        return `${serverMessage}${versionDetails} Muat ulang draft terbaru sebelum koreksi ulang.`;
    }

    if (error.status === 409) {
        return 'Draft tidak lagi dapat diubah. Status penyimpanan mungkin sudah berubah; periksa ledger sebelum mengulangi.';
    }

    if (error.code === 'network_error') {
        return 'Koneksi terputus. Status penyimpanan belum dapat dipastikan; jangan kirim intake baru untuk transaksi ini.';
    }

    return 'Perubahan transaksi gagal. Coba lagi atau periksa status transaksi.';
};

const saveDraft = async (event) => {
    event.preventDefault();

    if (confirmationRequestPending || !currentDraft) {
        return;
    }

    if (currentDraft.status !== 'Menunggu Konfirmasi') {
        draftStatus.textContent = 'Draft ini tidak lagi menunggu konfirmasi dan tidak dapat dikoreksi.';
        return;
    }

    if (!apiClient.hasAccessToken()) {
        draftStatus.textContent = 'Sesi tidak aktif. Masuk kembali sebelum menyimpan draft.';
        openAuthModal();
        return;
    }

    setConfirmationLoading(true);
    draftStatus.textContent = 'Menyimpan koreksi dan mengonfirmasi transaksi…';

    try {
        const patchResponse = await apiClient.request(`/transaksi/${currentDraft.id}`, {
            method: 'PATCH',
            body: {
                ...draftUpdatePayload(),
                versi: currentDraft.version,
            },
        });
        const patchedVersion = readServerVersion(patchResponse?.transaksi);

        if (patchedVersion === null) {
            throw new ApiError(null, 'invalid_transaction_response');
        }

        currentDraft.version = patchedVersion;

        const saveResponse = await apiClient.request(`/transaksi/${currentDraft.id}/simpan`, {
            method: 'POST',
        });

        const savedVersion = readServerVersion(saveResponse?.transaksi);

        if (savedVersion === null) {
            throw new ApiError(null, 'invalid_transaction_response');
        }

        currentDraft.version = savedVersion;
        currentDraft = null;
        closeModal(draftModal, true);
        showToast('Transaksi berhasil disimpan di server.');
        showApiNotice('Transaksi tersimpan di server.');

        if (ledgerSource === 'server') {
            loadServerLedger(1);
            loadServerSummary();
        }
    } catch (error) {
        if (error instanceof ApiError && error.status === 409 && error.code === 'version_conflict') {
            reloadDraftButton.hidden = !currentDraft?.operation;
        }
        draftStatus.textContent = confirmationErrorMessage(error);
    } finally {
        setConfirmationLoading(false);
    }
};

const reloadLatestDraft = async () => {
    if (confirmationRequestPending || !currentDraft) {
        return;
    }

    if (!hasActiveServerSession()) {
        draftStatus.textContent = 'Sesi tidak aktif. Masuk kembali sebelum memuat ulang draft.';
        openAuthModal();
        return;
    }

    if (!currentDraft.operation) {
        draftStatus.textContent = 'Operasi sumber draft tidak tersedia untuk pemuatan ulang. Jangan kirim intake baru.';
        return;
    }

    const operation = currentDraft.operation;
    setConfirmationLoading(true);
    draftStatus.textContent = 'Memuat draft terbaru dari server…';

    try {
        const response = await apiClient.request('/input', {
            method: 'POST',
            body: operation.body,
            retrySafe: true,
        });

        if (!hasActiveServerSession() || !currentDraft) {
            return;
        }

        showDraft(response, operation);

        if (currentDraft.status === 'Menunggu Konfirmasi') {
            draftStatus.textContent = 'Draft terbaru dimuat. Periksa kembali isian sebelum mengirim koreksi.';
        }
    } catch (error) {
        if (error instanceof ApiError && error.status === 409 && error.code === 'id_klien_conflict') {
            draftStatus.textContent = intakeErrorMessage(error);
        } else {
            draftStatus.textContent = confirmationErrorMessage(error);
        }
    } finally {
        setConfirmationLoading(false);
    }
};

const cancelDraft = async () => {
    if (confirmationRequestPending || !currentDraft) {
        return;
    }

    if (!apiClient.hasAccessToken()) {
        draftStatus.textContent = 'Sesi tidak aktif. Masuk kembali sebelum membatalkan draft.';
        openAuthModal();
        return;
    }

    setConfirmationLoading(true);
    draftStatus.textContent = 'Membatalkan draft…';

    try {
        await apiClient.request(`/transaksi/${currentDraft.id}/batal`, {
            method: 'POST',
        });

        currentDraft = null;
        closeModal(draftModal, true);
        showToast('Draft dibatalkan di server.');
    } catch (error) {
        draftStatus.textContent = confirmationErrorMessage(error);
    } finally {
        setConfirmationLoading(false);
    }
};

const updateConsentDocument = (document) => {
    if (typeof document?.version !== 'string' || typeof document.text !== 'string') {
        throw new ApiError(null, 'invalid_consent_response');
    }

    consentDocument = { version: document.version, text: document.text };
    consentVersionLabel.textContent = `Versi persetujuan: ${consentDocument.version}`;
    consentText.textContent = consentDocument.text;
};

const loadConsentText = async () => {
    const response = await apiClient.request('/consent/text');
    updateConsentDocument(response);

    return consentDocument;
};

const setAuthStep = (step) => {
    googleAuthPanel.hidden = step !== 'login';
    registrationForm.hidden = step !== 'register';
    existingConsentForm.hidden = step !== 'consent';
    authSessionPanel.hidden = step !== 'session';

    if (step === 'register') {
        document.querySelector('#registration-consent').checked = false;
    }

    if (step === 'consent') {
        document.querySelector('#existing-consent').checked = false;
    }
};

const renderGoogleButton = () => {
    const clientId = authModal.dataset.googleClientId;
    const googleIdentity = window.google?.accounts?.id;

    if (!clientId) {
        showAuthMessage('Login Google belum dikonfigurasi untuk environment ini.');
        return;
    }

    if (!googleIdentity) {
        showAuthMessage('Layanan login Google sedang dimuat. Coba beberapa saat lagi.');
        return;
    }

    if (!googleClientInitialized) {
        googleIdentity.initialize({
            client_id: clientId,
            callback: handleGoogleCredential,
        });
        googleClientInitialized = true;
    }

    googleButtonContainer.replaceChildren();
    googleIdentity.renderButton(googleButtonContainer, {
        theme: 'outline',
        size: 'large',
        text: 'continue_with',
        shape: 'rectangular',
        width: 320,
    });
    showAuthMessage('Masuk dengan akun Google untuk melanjutkan.');
};

const authErrorMessage = (error) => {
    if (!(error instanceof ApiError)) {
        return 'Login tidak dapat diselesaikan. Periksa koneksi lalu coba lagi.';
    }

    if (error.code === 'invalid_google_credential') {
        return 'Credential Google tidak valid atau sudah kedaluwarsa. Coba masuk kembali.';
    }

    if (error.code === 'google_auth_unavailable' || error.status === 503) {
        return 'Verifikasi login sedang tidak tersedia. Coba lagi nanti.';
    }

    if (error.code === 'account_inactive') {
        return 'Akun ini tidak aktif. Hubungi pengelola untuk bantuan.';
    }

    if (error.code === 'account_link_conflict') {
        return 'Akun Google ini tidak dapat ditautkan ke akun yang ada.';
    }

    if (error.status === 422) {
        return 'Data pendaftaran belum lengkap atau tidak valid. Periksa kembali isian Anda.';
    }

    if (error.code === 'network_error') {
        return 'Server tidak dapat dijangkau. Periksa koneksi lalu coba lagi.';
    }

    return 'Login atau persetujuan gagal. Coba lagi.';
};

const showRegistrationForm = () => {
    setAuthStep('register');
    showAuthMessage('Akun baru terdeteksi. Lengkapi profil usaha dan tinjau persetujuan sebelum membuat akun.');
};

const showExistingConsentForm = (response) => {
    updateConsentDocument(response);
    setAuthStep('consent');
    showAuthMessage('Baca persetujuan resmi berikut. Persetujuan tidak dicentang otomatis.');
};

const resetServerSessionData = () => {
    apiClient.clearAccessToken();
    profileRequestVersion += 1;
    ledgerRequestVersion += 1;
    summaryRequestVersion += 1;
    signedInUserName = null;
    serverProfile = null;
    pendingServerProfile = null;
    pendingGoogleCredential = null;
    lastServerSyncAt = null;
    currentDraft = null;
    pendingIntakeOperation = null;
    intakeRequestPending = false;
    intakeRequiresConsent = false;
    confirmationRequestPending = false;
    accountDeletionPending = false;
    serverLedgerData = [];
    serverLedgerMeta = null;
    serverLedgerLoading = false;
    serverLedgerError = null;
    serverLedgerPage = 1;
    serverSummary = null;
    serverSummaryLoading = false;
    serverSummaryError = null;
    profileFormPending = false;
    setIntakeLoading(false);
    setConfirmationLoading(false);
    setProfileFormLoading(false);
    setIntakeStatus('');
    deleteAccountButton.disabled = false;
    deleteAccountStatus.textContent = '';
    deleteAccountStatus.hidden = true;
    document.querySelectorAll('.modal-backdrop').forEach((backdrop) => {
        backdrop.hidden = true;
    });
    document.body.classList.remove('modal-open');
};

const deleteServerAccount = async () => {
    if (accountDeletionPending || !hasActiveServerSession()) {
        return;
    }

    if (!window.confirm('Hapus akun SoraFin secara permanen? Semua data usaha dan pengguna terkait akan dihapus dan tidak dapat dipulihkan.')) {
        return;
    }

    accountDeletionPending = true;
    deleteAccountButton.disabled = true;
    deleteAccountStatus.textContent = 'Menghapus akun dan data server…';
    deleteAccountStatus.hidden = false;

    try {
        const response = await apiClient.request('/akun', { method: 'DELETE' });

        if (response !== null) {
            throw new ApiError(null, 'invalid_delete_response');
        }

        resetServerSessionData();
        serverSessionState = 'inactive';
        ledgerSource = 'demo';
        renderTransactions();
        showApiNotice('Akun server berhasil dihapus. Anda sekarang menggunakan mode demo.');
        showToast('Akun server dan data terkait berhasil dihapus.');
    } catch (error) {
        if (error instanceof ApiError && error.status === 401) {
            showApiNotice('Sesi server tidak aktif. Penghapusan akun belum dikonfirmasi; masuk kembali untuk memeriksa status akun.');
        } else if (error instanceof ApiError && error.code === 'network_error') {
            deleteAccountStatus.textContent = 'Koneksi terputus dan server belum mengonfirmasi hasilnya. Jangan anggap akun terhapus; periksa koneksi dan status akun sebelum mencoba lagi.';
        } else {
            deleteAccountStatus.textContent = 'Akun belum dapat dihapus. Periksa koneksi dan status sesi, lalu coba lagi.';
        }

        deleteAccountStatus.hidden = false;
    } finally {
        accountDeletionPending = false;
        deleteAccountButton.disabled = false;
    }
};

const finishAuthentication = () => {
    pendingGoogleCredential = null;
    serverProfile = pendingServerProfile;
    pendingServerProfile = null;
    serverSessionState = 'active';
    lastServerSyncAt = null;
    renderActiveBusinessProfile();
    closeModal(authModal);
    showApiNotice('Login berhasil. Data ledger dan ringkasan server sedang dimuat.');
    selectLedgerSource('server');
    void refreshServerProfile();

    if (currentDraft) {
        openModal(draftModal);
    } else if (pendingIntakeOperation) {
        intakeRequiresConsent = false;
        runIntakeOperation(pendingIntakeOperation);
    }
};

const activateSession = async (response) => {
    if (typeof response?.access_token !== 'string' || response.access_token === '') {
        throw new ApiError(null, 'invalid_login_response');
    }

    pendingServerProfile = createServerProfile(response);
    apiClient.setAccessToken(response.access_token);
    pendingGoogleCredential = null;
    signedInUserName = typeof response.pengguna?.nama === 'string' ? response.pengguna.nama : 'akun Anda';

    if (response.consent?.accepted === true) {
        finishAuthentication();
        return;
    }

    const currentConsent = await apiClient.request('/consent');

    if (currentConsent.accepted === true) {
        finishAuthentication();
        return;
    }

    showExistingConsentForm(currentConsent);
};

const handleGoogleCredential = async (googleResponse) => {
    const credential = googleResponse?.credential;

    if (typeof credential !== 'string' || credential === '' || authRequestPending) {
        return;
    }

    authRequestPending = true;

    try {
        const response = await apiClient.request('/auth/google', {
            method: 'POST',
            body: { credential },
        });

        await activateSession(response);
    } catch (error) {
        if (authModal.hidden) {
            return;
        }

        if (
            error instanceof ApiError
            && error.status === 422
            && error.validationFields.includes('consent_accepted')
        ) {
            pendingGoogleCredential = credential;
            showRegistrationForm();
        } else if (
            error instanceof ApiError
            && error.status === 409
            && error.code === 'consent_version_mismatch'
            && error.consent
        ) {
            pendingGoogleCredential = credential;
            updateConsentDocument(error.consent);
            showRegistrationForm();
            showAuthMessage('Teks atau versi persetujuan berubah. Tinjau versi terbaru sebelum melanjutkan.');
        } else {
            showAuthMessage(authErrorMessage(error));
        }
    } finally {
        authRequestPending = false;
    }
};

const openAuthModal = async () => {
    openModal(authModal);
    googleButtonContainer.replaceChildren();
    setAuthStep('login');

    if (apiClient.hasAccessToken()) {
        try {
            const currentConsent = await apiClient.request('/consent');

            if (currentConsent.accepted === true) {
                setAuthStep('session');
                showAuthMessage(`Sesi aktif untuk ${signedInUserName ?? 'akun Anda'}.`);
            } else {
                showExistingConsentForm(currentConsent);
            }
        } catch (error) {
            showAuthMessage(authErrorMessage(error));
        }

        return;
    }

    showAuthMessage('Memuat teks persetujuan resmi...');

    try {
        await loadConsentText();
        renderGoogleButton();
    } catch (error) {
        showAuthMessage(error instanceof ApiError && error.code === 'network_error'
            ? 'Teks persetujuan tidak dapat dimuat. Periksa koneksi lalu coba lagi.'
            : 'Teks persetujuan resmi tidak dapat dimuat. Login ditahan sampai teks tersedia.');
    }
};

window.addEventListener('sorafin:session-expired', () => {
    resetServerSessionData();
    serverSessionState = 'expired';
    closeModal(draftModal, true);
    closeModal(onboardingModal, true);
    renderActiveBusinessProfile();
    updateTransactionNavCount();
    showApiNotice('Sesi berakhir atau telah dicabut. Masuk kembali untuk melanjutkan.');

    if (ledgerSource === 'server') {
        failServerData(new ApiError(401, 'unauthenticated'));
    }
});

window.addEventListener('sorafin:consent-required', () => {
    serverSessionState = 'consent_required';
    renderActiveBusinessProfile();
    updateTransactionNavCount();
    showApiNotice('Persetujuan aktif diperlukan sebelum data dapat diproses.');

    if (ledgerSource === 'server') {
        failServerData(new ApiError(403, 'consent_required'));
    }
});

const navigateTo = (viewName) => {
    if (!pageTitles[viewName]) {
        return;
    }

    document.querySelectorAll('[data-view]').forEach((panel) => {
        panel.hidden = panel.dataset.view !== viewName;
        panel.classList.toggle('is-visible', panel.dataset.view === viewName);
    });

    document.querySelectorAll('[data-nav]').forEach((button) => {
        const isCurrent = button.dataset.nav === viewName;
        button.classList.toggle('is-active', isCurrent);

        if (isCurrent) {
            button.setAttribute('aria-current', 'page');
        } else {
            button.removeAttribute('aria-current');
        }
    });

    document.querySelector('#page-title').textContent = pageTitles[viewName];
    window.scrollTo({ top: 0, behavior: 'smooth' });
};

const closeModal = (dialog, force = false) => {
    if (dialog === draftModal && currentDraft && !force) {
        return;
    }

    dialog.hidden = true;
    document.body.classList.remove('modal-open');

    if (dialog === authModal) {
        pendingGoogleCredential = null;
    }
};

const openModal = (dialog) => {
    document.querySelectorAll('.modal-backdrop').forEach((backdrop) => {
        backdrop.hidden = backdrop !== dialog;
    });
    document.body.classList.add('modal-open');
    window.setTimeout(() => {
        const firstInput = dialog.querySelector('input, select, button');
        firstInput?.focus();
    }, 0);
};

const openBusinessProfileModal = () => {
    const isServerSessionActive = hasActiveServerSession();
    const profileName = isServerSessionActive ? serverProfile?.businessName : demoBusinessName;
    const profileType = isServerSessionActive ? serverProfile?.businessType : demoBusinessType;

    document.querySelector('#shop-name-input').value = profileName ?? '';
    setProfileTypeInput(profileType);
    document.querySelector('#shop-type-input').required = isServerSessionActive;
    document.querySelector('#profile-form-description').textContent = isServerSessionActive
        ? 'Perbarui nama dan jenis usaha. Perubahan disimpan ke profil server.'
        : 'Lengkapi profil agar ringkasan pembukuan demo lebih sesuai.';
    document.querySelector('#profile-form-privacy-copy').textContent = isServerSessionActive
        ? 'Profil hanya diperbarui setelah server mengonfirmasi penyimpanan.'
        : 'Ini hanya demo tampilan. Profil tidak dikirim ke server atau disimpan setelah halaman ditutup.';
    setProfileFormStatus('');
    openModal(onboardingModal);

    if (isServerSessionActive) {
        void refreshServerProfile({ updateForm: true });
    }
};

const exportCsv = () => {
    const rows = [
        ['Deskripsi', 'Tanggal', 'Kategori', 'Dompet', 'Jenis', 'Nominal'],
        ...transactions.map((transaction) => [
            transaction.description,
            transaction.date,
            transaction.category,
            transaction.wallet,
            transaction.type === 'income' ? 'Pemasukan' : 'Pengeluaran',
            transaction.amount,
        ]),
    ];
    const csv = `\uFEFF${rows.map((row) => row.map((cell) => `"${String(cell).replace(/"/g, '""')}"`).join(',')).join('\r\n')}`;
    const file = new Blob([csv], { type: 'text/csv;charset=utf-8' });
    const link = document.createElement('a');
    const fileUrl = URL.createObjectURL(file);

    link.href = fileUrl;
    link.download = 'sorafin-transaksi-demo.csv';
    document.body.append(link);
    link.click();
    link.remove();
    URL.revokeObjectURL(fileUrl);
    showToast('CSV demo dibuat di browser; ini bukan ekspor data server.');
};

document.querySelectorAll('[data-nav]').forEach((button) => {
    button.addEventListener('click', () => navigateTo(button.dataset.nav));
});

document.querySelectorAll('[data-open-transaction]').forEach((button) => {
    button.addEventListener('click', () => {
        navigateTo('home');
        const quickEntry = document.querySelector('#quick-entry');
        quickEntry.scrollIntoView({ behavior: 'smooth', block: 'center' });
        quickEntry.focus({ preventScroll: true });
    });
});

document.querySelectorAll('[data-open-onboarding]').forEach((button) => {
    button.addEventListener('click', openBusinessProfileModal);
});

authButton.addEventListener('click', openAuthModal);

const googleIdentityScript = document.querySelector('#google-identity-services');

googleIdentityScript.addEventListener('load', () => {
    if (!authModal.hidden && !apiClient.hasAccessToken()) {
        renderGoogleButton();
    }
});

googleIdentityScript.addEventListener('error', () => {
    if (!authModal.hidden) {
        showAuthMessage('Layanan login Google tidak dapat dimuat. Coba lagi nanti.');
    }
});

document.querySelectorAll('[data-close-modal]').forEach((button) => {
    button.addEventListener('click', () => closeModal(button.closest('.modal-backdrop')));
});

document.querySelectorAll('.modal-backdrop').forEach((backdrop) => {
    backdrop.addEventListener('click', (event) => {
        if (event.target === backdrop) {
            closeModal(backdrop);
        }
    });
});

document.addEventListener('keydown', (event) => {
    if (event.key === 'Escape') {
        document.querySelectorAll('.modal-backdrop:not([hidden])').forEach(closeModal);
    }
});

document.querySelectorAll('[data-toast]').forEach((button) => {
    button.addEventListener('click', () => showToast(button.dataset.toast));
});

document.querySelector('#transaction-search').addEventListener('input', () => {
    if (ledgerSource === 'demo') {
        renderTransactions();
    }
});

document.querySelector('#type-filter').addEventListener('change', () => {
    if (ledgerSource === 'server') {
        loadServerLedger(1);
    } else {
        renderTransactions();
    }
});

document.querySelector('#classification-filter').addEventListener('change', () => {
    if (ledgerSource === 'server') {
        loadServerLedger(1);
    } else {
        renderTransactions();
    }
});

document.querySelector('#ledger-from').addEventListener('change', () => {
    if (ledgerSource === 'server') {
        loadServerLedger(1);
    }
});

document.querySelector('#ledger-to').addEventListener('change', () => {
    if (ledgerSource === 'server') {
        loadServerLedger(1);
    }
});

document.querySelector('#ledger-sort').addEventListener('change', () => {
    if (ledgerSource === 'server') {
        loadServerLedger(1);
    }
});

document.querySelector('#ledger-page-size').addEventListener('change', () => {
    if (ledgerSource === 'server') {
        loadServerLedger(1);
    }
});

document.querySelector('#ledger-previous').addEventListener('click', (event) => {
    if (ledgerSource === 'server') {
        loadServerLedger(Number(event.currentTarget.dataset.page));
    }
});

document.querySelector('#ledger-next').addEventListener('click', (event) => {
    if (ledgerSource === 'server') {
        loadServerLedger(Number(event.currentTarget.dataset.page));
    }
});

document.querySelectorAll('[data-ledger-source]').forEach((button) => {
    button.addEventListener('click', () => selectLedgerSource(button.dataset.ledgerSource));
});

document.querySelector('#summary-period-form').addEventListener('submit', (event) => {
    event.preventDefault();

    if (ledgerSource === 'server') {
        loadServerSummary();
    }
});

document.querySelector('#reset-filters').addEventListener('click', () => {
    document.querySelector('#transaction-search').value = '';
    document.querySelector('#ledger-from').value = '';
    document.querySelector('#ledger-to').value = '';
    document.querySelector('#type-filter').value = 'all';
    document.querySelector('#classification-filter').value = 'all';
    document.querySelector('#ledger-sort').value = 'terbaru';
    document.querySelector('#ledger-page-size').value = '20';

    if (ledgerSource === 'server') {
        loadServerLedger(1);
    } else {
        renderTransactions();
    }
});

document.querySelector('#transaction-list').addEventListener('click', (event) => {
    const editButton = event.target.closest('[data-edit]');
    const deleteButton = event.target.closest('[data-delete]');

    if (editButton) {
        const transaction = transactions.find((item) => item.id === Number(editButton.dataset.edit));

        if (transaction) {
            editingTransactionId = transaction.id;
            document.querySelector('#transaction-modal-title').textContent = 'Ubah transaksi demo';
            document.querySelector('#voice-transcript').textContent = 'Perubahan hanya berlaku pada data demo di memori halaman ini.';
            document.querySelector('#transaction-description').value = transaction.description;
            document.querySelector('#transaction-amount').value = transaction.amount;
            document.querySelector('#transaction-type').value = transaction.type;
            document.querySelector('#transaction-wallet').value = transaction.wallet;
            openModal(modal);
        }
    }

    if (deleteButton) {
        const transactionId = Number(deleteButton.dataset.delete);
        const transactionIndex = transactions.findIndex((item) => item.id === transactionId);

        if (transactionIndex !== -1 && window.confirm('Hapus transaksi demo ini?')) {
            transactions.splice(transactionIndex, 1);
            renderTransactions();
            showToast('Transaksi demo berhasil dihapus.');
        }
    }
});

transactionForm.addEventListener('submit', (event) => {
    event.preventDefault();
    const description = document.querySelector('#transaction-description').value.trim();
    const amount = Number(document.querySelector('#transaction-amount').value);

    if (!description || !Number.isSafeInteger(amount) || amount < 1) {
        showToast('Masukkan deskripsi dan nominal rupiah yang valid.');
        return;
    }

    const transaction = {
        id: editingTransactionId ?? Date.now(),
        description,
        date: 'Hari ini, baru saja',
        category: document.querySelector('#transaction-type').value === 'income' ? 'Penjualan' : 'Belanja dagangan',
        wallet: document.querySelector('#transaction-wallet').value,
        amount,
        type: document.querySelector('#transaction-type').value,
        source: 'Teks',
    };

    if (editingTransactionId === null) {
        transactions.unshift(transaction);
    } else {
        const index = transactions.findIndex((item) => item.id === editingTransactionId);

        if (index !== -1) {
            transactions[index] = transaction;
        }
    }

    renderTransactions();
    closeModal(modal);
    showToast(editingTransactionId === null ? 'Transaksi demo tersimpan untuk sesi ini.' : 'Perubahan transaksi demo tersimpan.');
    editingTransactionId = null;
});

document.querySelector('#quick-entry-form').addEventListener('submit', (event) => {
    event.preventDefault();
    const description = document.querySelector('#quick-entry').value.trim();

    if (!description) {
        return;
    }

    try {
        const operation = createTextIntakeOperation(description);
        runIntakeOperation(operation);
    } catch {
        setIntakeStatus('Peramban tidak dapat membuat ID operasi yang aman. Gunakan peramban yang diperbarui.', true);
    }
});

audioIntakeForm.addEventListener('submit', (event) => {
    event.preventDefault();
    const audioFile = document.querySelector('#audio-intake-file').files[0];

    if (!audioFile) {
        setIntakeStatus('Pilih berkas audio sebelum mengirim.', true);
        return;
    }

    try {
        const operation = createAudioIntakeOperation(audioFile);
        runIntakeOperation(operation);
    } catch {
        setIntakeStatus('Peramban tidak dapat membuat ID operasi yang aman. Gunakan peramban yang diperbarui.', true);
    }
});

retryIntakeButton.addEventListener('click', () => {
    if (!pendingIntakeOperation) {
        setIntakeStatus('Tidak ada operasi intake yang menunggu untuk diulangi.', true);
        return;
    }

    if (!apiClient.hasAccessToken() || intakeRequiresConsent) {
        openAuthModal();
        return;
    }

    runIntakeOperation(pendingIntakeOperation);
});

document.querySelectorAll('[data-voice-example]').forEach((button) => {
    button.addEventListener('click', () => {
        const quickEntry = document.querySelector('#quick-entry');
        quickEntry.value = button.dataset.voiceExample;
        quickEntry.focus();
    });
});

document.querySelector('#voice-button').addEventListener('click', () => {
    const SpeechRecognition = window.SpeechRecognition || window.webkitSpeechRecognition;

    if (!SpeechRecognition) {
        showToast('Pengenalan suara tidak tersedia di browser ini. Gunakan input manual.');
        return;
    }

    if (recognition) {
        recognition.stop();
    }

    recognition = new SpeechRecognition();
    recognition.lang = 'id-ID';
    recognition.interimResults = false;
    recognition.maxAlternatives = 1;
    const button = document.querySelector('#voice-button');
    const state = document.querySelector('#voice-state');
    const hint = document.querySelector('#voice-hint');

    recognition.onstart = () => {
        button.classList.add('is-listening');
        state.textContent = 'Mendengarkan...';
        hint.textContent = 'Ucapkan satu transaksi dengan jelas';
    };

    recognition.onresult = (event) => {
        const description = event.results[0][0].transcript.trim();
        document.querySelector('#quick-entry').value = description;
        setIntakeStatus('Hasil pengenalan suara browser masih berupa teks di halaman ini. Tekan Kirim untuk memprosesnya di server.');
    };

    recognition.onerror = (event) => {
        showToast(event.error === 'not-allowed'
            ? 'Akses mikrofon ditolak. Anda tetap bisa mengetik transaksi.'
            : 'Suara belum tertangkap. Silakan coba lagi atau gunakan input manual.');
    };

    recognition.onend = () => {
        button.classList.remove('is-listening');
        state.textContent = 'Isi teks dengan suara browser';
        hint.textContent = 'Hasil ucapan masuk sebagai teks; belum terkirim';
    };

    recognition.start();
});

draftForm.addEventListener('submit', saveDraft);
document.querySelector('#cancel-draft').addEventListener('click', cancelDraft);
reloadDraftButton.addEventListener('click', reloadLatestDraft);
dismissDraftButton.addEventListener('click', () => {
    currentDraft = null;
    closeModal(draftModal, true);
});

profileForm.addEventListener('submit', async (event) => {
    event.preventDefault();

    if (profileFormPending) {
        return;
    }

    const shopName = document.querySelector('#shop-name-input').value.trim();
    const shopType = document.querySelector('#shop-type-input').value.trim();
    const isServerSessionActive = hasActiveServerSession();

    if (!shopName) {
        setProfileFormStatus('Nama usaha tidak boleh kosong.', true);
        return;
    }

    if (isServerSessionActive && !shopType) {
        setProfileFormStatus('Jenis usaha wajib dipilih untuk menyimpan profil server.', true);
        return;
    }

    if (isServerSessionActive) {
        const requestVersion = ++profileRequestVersion;
        setProfileFormLoading(true);
        setProfileFormStatus('Menyimpan profil ke server…');

        try {
            const response = await apiClient.request('/me', {
                method: 'PATCH',
                body: {
                    nama_usaha: shopName,
                    jenis_usaha: shopType,
                },
            });
            const profile = createServerProfile(response);

            if (requestVersion !== profileRequestVersion || !hasActiveServerSession()) {
                return;
            }

            serverProfile = profile;
            renderActiveBusinessProfile();
            setProfileFormStatus('Profil berhasil disimpan ke server.');
            closeModal(onboardingModal);
            showToast('Profil usaha berhasil disimpan ke server.');
        } catch (error) {
            if (requestVersion === profileRequestVersion) {
                setProfileFormStatus(profileRequestErrorMessage(error, 'disimpan'), true);
            }
        } finally {
            if (requestVersion === profileRequestVersion) {
                setProfileFormLoading(false);
            }
        }

        return;
    }

    demoBusinessName = shopName;
    demoBusinessType = shopType || null;
    renderActiveBusinessProfile();
    closeModal(onboardingModal);
    showToast('Profil diperbarui untuk sesi demo ini.');
});

registrationForm.addEventListener('submit', async (event) => {
    event.preventDefault();

    if (authRequestPending) {
        return;
    }

    if (!pendingGoogleCredential || !consentDocument) {
        showAuthMessage('Sesi pendaftaran tidak tersedia. Mulai login Google kembali.');
        return;
    }

    authRequestPending = true;

    try {
        const registrationProfile = {
            nama_usaha: document.querySelector('#registration-business-name').value.trim(),
            jenis_usaha: document.querySelector('#registration-business-type').value,
        };
        const response = await apiClient.request('/auth/google', {
            method: 'POST',
            body: {
                credential: pendingGoogleCredential,
                ...registrationProfile,
                consent_accepted: true,
                consent_version: consentDocument.version,
            },
        });

        await activateSession(response);
    } catch (error) {
        if (
            error instanceof ApiError
            && error.status === 409
            && error.code === 'consent_version_mismatch'
            && error.consent
        ) {
            updateConsentDocument(error.consent);
            document.querySelector('#registration-consent').checked = false;
            showAuthMessage('Teks atau versi persetujuan berubah. Tinjau versi terbaru sebelum melanjutkan.');
        } else {
            showAuthMessage(authErrorMessage(error));
        }
    } finally {
        authRequestPending = false;
    }
});

existingConsentForm.addEventListener('submit', async (event) => {
    event.preventDefault();

    if (authRequestPending || !consentDocument) {
        return;
    }

    authRequestPending = true;

    try {
        const response = await apiClient.request('/consent', {
            method: 'POST',
            body: {
                accepted: true,
                version: consentDocument.version,
            },
        });

        if (response.accepted === true) {
            updateConsentDocument(response);
            finishAuthentication();
        } else {
            showAuthMessage('Persetujuan belum aktif. Periksa kembali lalu coba lagi.');
        }
    } catch (error) {
        if (
            error instanceof ApiError
            && error.status === 409
            && error.code === 'consent_version_mismatch'
            && error.consent
        ) {
            updateConsentDocument(error.consent);
            document.querySelector('#existing-consent').checked = false;
            showAuthMessage('Teks atau versi persetujuan berubah. Tinjau versi terbaru sebelum melanjutkan.');
        } else {
            showAuthMessage(authErrorMessage(error));
        }
    } finally {
        authRequestPending = false;
    }
});

document.querySelector('#export-transactions').addEventListener('click', exportCsv);
document.querySelector('#export-backup').addEventListener('click', exportCsv);

document.querySelector('#download-report').addEventListener('click', () => {
    showToast('Pratinjau demo dicetak melalui browser; bukan laporan server atau PDF resmi.');
    window.setTimeout(() => window.print(), 250);
});

document.querySelector('#clear-data').addEventListener('click', () => {
    if (!window.confirm('Hapus semua transaksi demo dari sesi browser ini?')) {
        return;
    }

    transactions.splice(0, transactions.length);
    renderTransactions();
    showToast('Transaksi demo sudah dihapus dari tampilan ini.');
});

deleteAccountButton.addEventListener('click', deleteServerAccount);

document.querySelectorAll('.toggle-input').forEach((toggle) => {
    toggle.addEventListener('change', () => {
        const settingName = toggle.getAttribute('aria-label');
        showToast(`${settingName} ${toggle.checked ? 'diaktifkan' : 'dinonaktifkan'} untuk sesi demo.`);
    });
});

updateHeaderDate();
setCurrentMonthPeriod();
renderTransactions();
