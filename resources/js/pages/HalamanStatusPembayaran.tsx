import { Head, router } from '@inertiajs/react';
import { Search } from 'lucide-react';
import { useState } from 'react';
import AppShell from '../components/AppShell';
import FlashToast from '../components/FlashToast';
import { formatRupiah } from '../money';
import type { PaymentsPageProps, TransactionDisplay } from '../types';

const formatDate = (value: string | null): string =>
    value === null
        ? '—'
        : new Date(`${value}T00:00:00+07:00`).toLocaleDateString('id-ID', {
              day: '2-digit',
              month: 'long',
              year: 'numeric',
              timeZone: 'Asia/Jakarta',
          });

export default function HalamanStatusPembayaran({
    auth,
    flash,
    errors,
    transactions,
    loadError,
}: PaymentsPageProps) {
    const [selected, setSelected] = useState<TransactionDisplay | null>(
        transactions[0] ?? null,
    );
    const [confirming, setConfirming] = useState(false);
    const [submitting, setSubmitting] = useState(false);
    const [search, setSearch] = useState('');
    const [filter, setFilter] = useState<'Semua' | 'Belum Lunas' | 'Lunas'>('Semua');

    const filteredTransactions = transactions.filter((transaction) => {
        const matchesFilter = filter === 'Semua' || transaction.statusPembayaran === filter;
        const keyword = search.trim().toLowerCase();
        const matchesSearch =
            keyword === '' ||
            transaction.idTransaksi.toLowerCase().includes(keyword) ||
            `meja ${transaction.noMeja}`.includes(keyword);

        return matchesFilter && matchesSearch;
    });

    const canMarkPaid = selected?.statusPembayaran === 'Belum Lunas';

    const openDetail = (transaction: TransactionDisplay) => {
        setSelected(transaction);
        setConfirming(false);
    };

    const submitStatusChange = () => {
        if (selected === null || submitting || !canMarkPaid) {
            return;
        }

        setSubmitting(true);

        router.patch(
            `/transactions/${selected.idTransaksi}/payment`,
            { statusPembayaran: 'Lunas', payment_status: 'Lunas' },
            {
                preserveScroll: true,
                preserveState: true,
                onSuccess: () => {
                    setSelected(null);
                    setConfirming(false);
                },
                onError: () => {
                    setConfirming(false);
                },
                onFinish: () => {
                    setSubmitting(false);
                },
            },
        );
    };

    return (
        <>
            <Head title="Status Pembayaran | ELDU-SAJI" />

            {auth.user && (
                <AppShell user={auth.user} active="pembayaran">
                    <div id="pembayaran-page">
                        <div className="pay-left">
                            <div className="pay-header">
                                <h2>Status Pembayaran</h2>
                                <p>
                                    Pilih transaksi, lalu tandai Lunas setelah pembayaran diterima
                                    dan dikonfirmasi.
                                </p>
                            </div>

                            <div className="search-wrap">
                                <Search size={16} />
                                <input
                                    className="search-input"
                                    type="search"
                                    value={search}
                                    onChange={(event) => setSearch(event.target.value)}
                                    placeholder="Cari kode transaksi, contoh TRX002..."
                                    aria-label="Cari transaksi"
                                />
                            </div>

                            <div className="filter-tabs">
                                {(['Semua', 'Belum Lunas', 'Lunas'] as const).map((status) => (
                                    <button
                                        key={status}
                                        type="button"
                                        className={`filter-tab ${filter === status ? 'active' : ''}`}
                                        onClick={() => setFilter(status)}
                                        aria-pressed={filter === status}
                                    >
                                        {status}
                                    </button>
                                ))}
                            </div>

                            {loadError && <p className="field-error">{loadError}</p>}

                            <div className="trx-list">
                                {filteredTransactions.length === 0 ? (
                                    <div className="empty-state">
                                        <div className="empty-icon">🧾</div>
                                        <p>Tidak ada transaksi ditemukan.</p>
                                    </div>
                                ) : (
                                    filteredTransactions.map((transaction) => (
                                        <div
                                            key={transaction.idTransaksi}
                                            className={`trx-card ${
                                                selected?.idTransaksi === transaction.idTransaksi
                                                    ? 'selected'
                                                    : ''
                                            }`}
                                            onClick={() => openDetail(transaction)}
                                            role="button"
                                            tabIndex={0}
                                            onKeyDown={(event) => {
                                                if (event.key === 'Enter' || event.key === ' ') {
                                                    event.preventDefault();
                                                    openDetail(transaction);
                                                }
                                            }}
                                        >
                                            <div className="trx-card-left">
                                                <div className="trx-id">
                                                    {transaction.idTransaksi}
                                                </div>
                                                <div className="trx-table">
                                                    Meja {transaction.noMeja} ·{' '}
                                                    {formatDate(transaction.transaction_date)}
                                                </div>
                                            </div>
                                            <div className="trx-card-right">
                                                <span className="trx-amount">
                                                    {formatRupiah(transaction.totalHarga)}
                                                </span>
                                                <span
                                                    className={`badge ${
                                                        transaction.statusPembayaran === 'Lunas'
                                                            ? 'badge-green'
                                                            : 'badge-orange'
                                                    }`}
                                                >
                                                    {transaction.statusPembayaran}
                                                </span>
                                            </div>
                                        </div>
                                    ))
                                )}
                            </div>
                        </div>

                        <div className="pay-detail">
                            {!selected ? (
                                <div className="empty-state">
                                    <div className="empty-icon">🧾</div>
                                    <p>Pilih transaksi dari daftar di sebelah kiri.</p>
                                </div>
                            ) : (
                                <div>
                                    <div className="pay-detail-header">
                                        <h3>{selected.idTransaksi}</h3>
                                        <span
                                            className={`badge ${
                                                selected.statusPembayaran === 'Lunas'
                                                    ? 'badge-green'
                                                    : 'badge-orange'
                                            }`}
                                        >
                                            {selected.statusPembayaran}
                                        </span>
                                    </div>

                                    <div
                                        style={{
                                            display: 'flex',
                                            justifyContent: 'space-between',
                                            alignItems: 'center',
                                            marginBottom: 12,
                                        }}
                                    >
                                        <div className="pay-detail-meja" style={{ marginBottom: 0 }}>
                                            🍽️ Meja {selected.noMeja}
                                        </div>
                                        <div
                                            style={{
                                                fontSize: 12,
                                                color: 'var(--gray-500)',
                                                display: 'flex',
                                                gap: 8,
                                            }}
                                        >
                                            <span>{selected.creator ?? 'Kasir'}</span>
                                            <span>•</span>
                                            <span>{formatDate(selected.transaction_date)}</span>
                                        </div>
                                    </div>

                                    <div className="pay-detail-items">
                                        {selected.detailTransaksi.map((item) => (
                                            <div key={item.idDetail} className="pay-item">
                                                <div className="pay-item-left">
                                                    <div className="pitem-name">{item.nama}</div>
                                                    <div className="pitem-qty">
                                                        {item.jumlah} x{' '}
                                                        {formatRupiah(item.hargaSatuan)}
                                                    </div>
                                                </div>
                                                <div className="pay-item-price">
                                                    {formatRupiah(item.subtotal)}
                                                </div>
                                            </div>
                                        ))}
                                    </div>

                                    <div className="pay-total-row">
                                        <span className="pay-total-label">
                                            Total yang harus dibayar
                                        </span>
                                        <span className="pay-total-amount">
                                            {formatRupiah(selected.totalHarga)}
                                        </span>
                                    </div>

                                    <div className="pay-status-section">
                                        <div className="pay-status-label">
                                            Ubah status pembayaran
                                        </div>

                                        <div className="pay-status-buttons">
                                            <button
                                                type="button"
                                                className={`status-btn ${
                                                    selected.statusPembayaran === 'Belum Lunas'
                                                        ? 'active-orange'
                                                        : ''
                                                }`}
                                                disabled
                                            >
                                                Belum Lunas
                                            </button>
                                            <button
                                                type="button"
                                                className={`status-btn ${
                                                    selected.statusPembayaran === 'Lunas'
                                                        ? 'active-green'
                                                        : ''
                                                }`}
                                                disabled
                                            >
                                                Lunas
                                            </button>
                                        </div>

                                        {canMarkPaid ? (
                                            <div
                                                style={{
                                                    background: '#F0FDF4',
                                                    border: '1px solid #BBF7D0',
                                                    borderRadius: 10,
                                                    padding: '10px 12px',
                                                    fontSize: 12.5,
                                                    color: '#166534',
                                                    marginBottom: 12,
                                                }}
                                            >
                                                Status akan diubah menjadi{' '}
                                                <strong>Lunas</strong>.
                                            </div>
                                        ) : (
                                            <div
                                                style={{
                                                    background: 'var(--gray-50)',
                                                    borderRadius: 8,
                                                    padding: '8px 10px',
                                                    fontSize: 12.5,
                                                    color: 'var(--gray-600)',
                                                    marginBottom: 12,
                                                }}
                                            >
                                                Transaksi ini sudah berstatus Lunas.
                                            </div>
                                        )}

                                        {(errors.statusPembayaran ?? errors.payment_status) && (
                                            <p className="field-error">
                                                {errors.statusPembayaran ?? errors.payment_status}
                                            </p>
                                        )}

                                        <div className="pay-actions">
                                            {canMarkPaid && (
                                                <button
                                                    type="button"
                                                    className="btn-pay-save"
                                                    onClick={() => setConfirming(true)}
                                                    disabled={submitting}
                                                >
                                                    Tandai Lunas
                                                </button>
                                            )}
                                            <button
                                                type="button"
                                                className="btn-pay-cancel"
                                                onClick={() => setSelected(null)}
                                                disabled={submitting}
                                            >
                                                Batal
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            )}
                        </div>
                    </div>
                </AppShell>
            )}

            {selected && confirming && (
                <div
                    className="modal-overlay"
                    role="dialog"
                    aria-modal="true"
                    aria-labelledby="payment-confirm-title"
                >
                    <div className="modal">
                        <h3 id="payment-confirm-title">Konfirmasi pembayaran</h3>
                        <p style={{ fontSize: 14, color: 'var(--gray-600)', marginBottom: 10 }}>
                            Ubah status <strong>{selected.idTransaksi}</strong> dari{' '}
                            <strong>{selected.statusPembayaran}</strong> menjadi{' '}
                            <strong>Lunas</strong>?
                        </p>
                        <div className="modal-actions">
                            <button
                                type="button"
                                className="btn-cancel"
                                onClick={() => setConfirming(false)}
                                disabled={submitting}
                            >
                                Batal
                            </button>
                            <button
                                type="button"
                                className="btn-save"
                                onClick={submitStatusChange}
                                disabled={submitting}
                            >
                                {submitting ? 'Menyimpan…' : 'Konfirmasi'}
                            </button>
                        </div>
                    </div>
                </div>
            )}

            <FlashToast success={flash.success} error={flash.error} />
        </>
    );
}
