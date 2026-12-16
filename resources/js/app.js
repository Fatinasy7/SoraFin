//
const onboarding = document.querySelector('#onboarding');
const mainApp = document.querySelector('#main-app');
const toast = document.querySelector('#toast');
const aiModal = document.querySelector('#ai-modal');
const transactionList = document.querySelector('#transaction-list');
const manualText = document.querySelector('#manual-text');
const transactionAmount = document.querySelector('#transaction-amount');
const transactionName = document.querySelector('#transaction-name');
const transactionQuantity = document.querySelector('#transaction-quantity');
const transcriptText = document.querySelector('#transcript-text');
let selectedWallet = 'usaha';
let transactionType = 'expense';
let editingCard = null;
let toastTimeout;

function showToast(message) {
    toast.textContent = message;
    toast.classList.add('is-visible');
    window.clearTimeout(toastTimeout);
    toastTimeout = window.setTimeout(() => toast.classList.remove('is-visible'), 2800);
}

function setScreen(screenName) {
    document.querySelectorAll('.app-screen').forEach((screen) => {
        screen.hidden = screen.dataset.screen !== screenName;
    });

    document.querySelectorAll('.nav-item').forEach((item) => {
        const isActive = item.dataset.nav === screenName;
        item.classList.toggle('is-active', isActive);
        item.setAttribute('aria-current', isActive ? 'page' : 'false');
    });

    document.querySelector('#floating-add').hidden = screenName !== 'home';
    document.querySelector('.screen-content').scrollTo({ top: 0, behavior: 'smooth' });
}

function openAiModal(text = '') {
    if (text) {
        transcriptText.textContent = `“${text}”`;
        transactionName.value = text;
        transactionQuantity.value = '1 item';

        const amountMatch = text.match(/(\d+(?:[.,]\d+)?)\s*(rb|ribu|jt|juta)?/i);
        if (amountMatch) {
            const amount = Number(amountMatch[1].replace(',', '.'));
            const multiplier = /^(rb|ribu)$/i.test(amountMatch[2] ?? '')
                ? 1000
                : /^(jt|juta)$/i.test(amountMatch[2] ?? '')
                    ? 1000000
                    : 1;
            transactionAmount.value = String(Math.round(amount * multiplier));
        }

        const isIncome = /\b(jual|jualan|terima|pemasukan)\b/i.test(text);
        setTransactionType(isIncome ? 'income' : 'expense');
        setWallet(/\b(pribadi|personal)\b/i.test(text) ? 'pribadi' : 'usaha');
    }

    aiModal.hidden = false;
    document.body.style.overflow = 'hidden';
    document.querySelector('#close-modal').focus();
}

function closeAiModal() {
    aiModal.hidden = true;
    document.body.style.overflow = '';
}

function setTransactionType(type) {
    transactionType = type;
    document.querySelector('#type-expense').classList.toggle('is-expense', type === 'expense');
    document.querySelector('#type-income').classList.toggle('is-income', type === 'income');
}

function setWallet(wallet) {
    selectedWallet = wallet;
    document.querySelectorAll('[data-wallet-choice]').forEach((choice) => {
        choice.classList.toggle('is-selected', choice.dataset.walletChoice === wallet);
    });
}

function formatRupiah(amount) {
    return new Intl.NumberFormat('id-ID').format(amount);
}

function updateTodayCount() {
    const children = [...transactionList.children];
    const yesterdayHeading = transactionList.querySelector('.yesterday-heading');
    const todayTransactions = children
        .slice(0, children.indexOf(yesterdayHeading))
        .filter((child) => child.classList.contains('transaction-card'));
    document.querySelector('.group-heading .count-pill').textContent = `${todayTransactions.length} entri`;
}

function createTransactionCard({ name, amount, wallet, type }) {
    const card = document.createElement('article');
    card.className = 'transaction-card';
    card.dataset.wallet = wallet;
    card.dataset.search = name.toLocaleLowerCase('id-ID');
    card.dataset.type = type;
    card.dataset.amount = String(amount);

    const icon = document.createElement('span');
    icon.className = `category-icon ${type === 'income' ? 'category-green' : 'category-red'}`;
    icon.textContent = type === 'income' ? '♧' : '▣';

    const details = document.createElement('div');
    details.className = 'transaction-main';

    const title = document.createElement('strong');
    title.textContent = name;

    const validation = document.createElement('span');
    validation.className = 'tag tag-green';
    validation.textContent = '◉ Tervalidasi';

    const metadata = document.createElement('div');
    metadata.className = 'transaction-meta';
    const walletTag = document.createElement('span');
    walletTag.className = 'tag tag-blue';
    walletTag.textContent = `• Kas ${wallet === 'usaha' ? 'Usaha' : 'Pribadi'}`;
    const source = document.createElement('small');
    source.textContent = '🎙 Suara AI · Baru saja';
    metadata.append(walletTag, source);
    details.append(title, validation, metadata);

    const value = document.createElement('strong');
    value.className = `transaction-amount ${type === 'income' ? 'positive-text' : 'negative-text'}`;
    value.textContent = `${type === 'income' ? '+' : '−'}Rp ${formatRupiah(amount)}`;

    const more = document.createElement('button');
    more.className = 'more-button';
    more.type = 'button';
    more.setAttribute('aria-label', 'Opsi transaksi');
    more.textContent = '⋮';

    const footer = document.createElement('div');
    footer.className = 'transaction-footer';
    const timestamp = document.createElement('small');
    timestamp.textContent = '◴ Terakhir diubah Baru saja';
    const edit = document.createElement('button');
    edit.type = 'button';
    edit.textContent = '✎ Edit Nominal';
    edit.addEventListener('click', () => {
        editingCard = card;
        transactionName.value = name;
        transactionAmount.value = String(amount);
        setTransactionType(type);
        setWallet(wallet);
        openAiModal();
    });
    const remove = document.createElement('button');
    remove.type = 'button';
    remove.className = 'delete-entry';
    remove.textContent = '▤ Hapus';
    footer.append(timestamp, edit, remove);
    card.append(icon, details, value, more, footer);

    return card;
}

document.querySelector('#start-app').addEventListener('click', () => {
    if (!document.querySelector('#privacy-consent').checked) {
        showToast('Mohon setujui pemrosesan data untuk melanjutkan.');
        return;
    }

    const businessName = document.querySelector('#business-name').value.trim();
    if (!businessName) {
        showToast('Nama usaha tidak boleh kosong.');
        document.querySelector('#business-name').focus();
        return;
    }

    const initials = businessName
        .split(/\s+/)
        .slice(0, 2)
        .map((word) => word.charAt(0).toLocaleUpperCase('id-ID'))
        .join('');
    document.querySelector('#header-title').textContent = businessName;
    document.querySelector('#header-mark').textContent = initials;
    onboarding.hidden = true;
    mainApp.hidden = false;
    setScreen('home');
});

document.querySelectorAll('.choice').forEach((choice) => {
    choice.addEventListener('click', () => {
        document.querySelectorAll('.choice').forEach((item) => item.classList.remove('is-selected'));
        choice.classList.add('is-selected');
    });
});

document.querySelectorAll('[data-nav]').forEach((button) => {
    button.addEventListener('click', () => setScreen(button.dataset.nav));
});

document.querySelector('#open-ai').addEventListener('click', () => openAiModal());
document.querySelector('#close-modal').addEventListener('click', closeAiModal);
document.querySelector('#cancel-modal').addEventListener('click', closeAiModal);

aiModal.addEventListener('click', (event) => {
    if (event.target === aiModal) {
        closeAiModal();
    }
});

document.addEventListener('keydown', (event) => {
    if (event.key === 'Escape' && !aiModal.hidden) {
        closeAiModal();
    }
});

document.querySelector('#type-expense').addEventListener('click', () => setTransactionType('expense'));
document.querySelector('#type-income').addEventListener('click', () => setTransactionType('income'));

document.querySelectorAll('[data-wallet-choice]').forEach((choice) => {
    choice.addEventListener('click', () => setWallet(choice.dataset.walletChoice));
});

document.querySelectorAll('[data-fill]').forEach((button) => {
    button.addEventListener('click', () => {
        manualText.value = button.dataset.fill;
        manualText.focus();
    });
});

document.querySelector('#manual-entry').addEventListener('submit', (event) => {
    event.preventDefault();
    const text = manualText.value.trim();
    if (!text) {
        showToast('Ketik transaksi yang ingin dicatat terlebih dahulu.');
        manualText.focus();
        return;
    }

    openAiModal(text);
});

document.querySelector('#save-transaction').addEventListener('click', () => {
    const name = transactionName.value.trim();
    const amount = Number(transactionAmount.value);
    if (!name || !Number.isFinite(amount) || amount <= 0) {
        showToast('Isi nama aktivitas dan nominal transaksi yang valid.');
        return;
    }

    const transaction = { name, amount, wallet: selectedWallet, type: transactionType };
    const card = createTransactionCard(transaction);
    if (editingCard) {
        editingCard.replaceWith(card);
        editingCard = null;
    } else {
        const yesterdayHeading = transactionList.querySelector('.yesterday-heading');
        transactionList.insertBefore(card, yesterdayHeading);
        updateTodayCount();
    }

    const activeFilter = document.querySelector('[data-filter].is-active')?.dataset.filter ?? 'all';
    card.hidden = activeFilter !== 'all' && card.dataset.wallet !== activeFilter;
    document.querySelector('.recent-copy strong').textContent = name;
    document.querySelector('.recent-value strong').textContent = `${transactionType === 'income' ? '+' : '−'}Rp ${formatRupiah(amount)}`;
    document.querySelector('.recent-value strong').className = transactionType === 'income' ? 'positive-text' : 'negative-text';
    const recentMeta = document.querySelector('.recent-copy small');
    recentMeta.replaceChildren(document.createTextNode('Baru saja '));
    const walletTag = document.createElement('span');
    walletTag.className = 'tag tag-blue';
    walletTag.textContent = selectedWallet === 'usaha' ? 'Usaha' : 'Pribadi';
    recentMeta.append(walletTag);
    manualText.value = '';
    closeAiModal();
    showToast('Transaksi berhasil disimpan ke buku kas.');
});

document.querySelector('#manual-correction').addEventListener('click', () => {
    transactionName.focus();
    showToast('Silakan koreksi nama, jumlah, atau nominal transaksi.');
});

document.querySelectorAll('[data-filter]').forEach((filter) => {
    filter.addEventListener('click', () => {
        document.querySelectorAll('[data-filter]').forEach((item) => item.classList.remove('is-active'));
        filter.classList.add('is-active');
        transactionList.querySelectorAll('.transaction-card').forEach((card) => {
            card.hidden = filter.dataset.filter !== 'all' && card.dataset.wallet !== filter.dataset.filter;
        });
    });
});

document.querySelector('#reset-filters').addEventListener('click', () => {
    document.querySelectorAll('[data-filter]').forEach((filter) => {
        filter.classList.toggle('is-active', filter.dataset.filter === 'all');
    });
    transactionList.querySelectorAll('.transaction-card').forEach((card) => {
        card.hidden = false;
    });
});

transactionList.addEventListener('click', (event) => {
    const deleteButton = event.target.closest('.delete-entry');
    if (!deleteButton) {
        return;
    }

    const card = deleteButton.closest('.transaction-card');
    if (card && window.confirm('Hapus transaksi ini dari buku kas?')) {
        card.remove();
        updateTodayCount();
        showToast('Transaksi berhasil dihapus.');
    }
});

document.querySelector('#download-report').addEventListener('click', () => {
    window.print();
});

document.querySelector('#export-data').addEventListener('click', () => {
    const rows = [
        ['Nama transaksi', 'Dompet', 'Jenis', 'Nominal'],
        ['Penjualan Paket Sembako', 'Usaha', 'Pemasukan', '320000'],
        ['Belanja Minyak Goreng 2 Jerigen', 'Usaha', 'Pengeluaran', '180000'],
        ['Bayar Listrik Rumah', 'Pribadi', 'Pengeluaran', '150000'],
        ...[...transactionList.querySelectorAll('.transaction-card[data-amount]')].map((card) => [
            card.querySelector('.transaction-main > strong').textContent,
            card.dataset.wallet === 'usaha' ? 'Usaha' : 'Pribadi',
            card.dataset.type === 'income' ? 'Pemasukan' : 'Pengeluaran',
            card.dataset.amount,
        ]),
    ];
    const csv = rows.map((row) => row.map((value) => `"${value.replaceAll('"', '""')}"`).join(',')).join('\r\n');
    const file = new Blob([`\uFEFF${csv}`], { type: 'text/csv;charset=utf-8' });
    const url = URL.createObjectURL(file);
    const link = document.createElement('a');
    link.href = url;
    link.download = 'catatsuara-transaksi.csv';
    link.click();
    URL.revokeObjectURL(url);
    showToast('Data transaksi berhasil diekspor sebagai CSV.');
});

document.querySelector('#delete-account').addEventListener('click', () => {
    if (window.confirm('Hapus akun dan seluruh data suara secara permanen? Tindakan ini tidak dapat dibatalkan.')) {
        showToast('Penghapusan akun harus dikonfirmasi melalui layanan akun.');
    }
});

document.querySelectorAll('[data-toast]').forEach((button) => {
    button.addEventListener('click', () => showToast(button.dataset.toast));
});
