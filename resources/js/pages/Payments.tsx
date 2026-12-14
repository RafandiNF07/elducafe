import { Head, router } from '@inertiajs/react';
import { Search } from 'lucide-react';
import { useState } from 'react';
import AppShell from '../components/AppShell';
import FlashToast from '../components/FlashToast';
import { formatRupiah } from '../money';
import type { PaymentTransactionDisplay, PaymentsPageProps } from '../types';

const formatDate = (value: string | null): string =>
    value === null
        ? '—'
        : new Date(`${value}T00:00:00`).toLocaleDateString('id-ID', {
              day: '2-digit',
              month: 'long',
              year: 'numeric',
          });

const formatDateTime = (value: string | null): string =>
    value === null
        ? '—'
        : new Date(value).toLocaleString('id-ID', {
              day: '2-digit',
              month: 'short',
              year: 'numeric',
              hour: '2-digit',
              minute: '2-digit',
          });

const AUTO_PAID_REASON = 'Pembayaran diterima dan dikonfirmasi.';

const REVERSAL_REASONS = [
    'Pembayaran dibatalkan pelanggan',
    'Pembayaran belum diterima',
    'Salah konfirmasi pembayaran',
] as const;

const CUSTOM_REASON = 'custom';

export default function Payments({
    auth,
    flash,
    errors,
    transactions,
    loadError,
}: PaymentsPageProps) {
    const [selected, setSelected] = useState<PaymentTransactionDisplay | null>(
        transactions[0] ?? null,
    );
    const [reversalReason, setReversalReason] = useState('');
    const [customReason, setCustomReason] = useState('');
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

    const isMarkingPaid = selected?.statusPembayaran === 'Belum Lunas';
    const targetStatus: 'Belum Lunas' | 'Lunas' = isMarkingPaid ? 'Lunas' : 'Belum Lunas';
    const effectiveReason = isMarkingPaid
        ? AUTO_PAID_REASON
        : reversalReason === CUSTOM_REASON
          ? customReason.trim()
          : reversalReason;
    const canSubmit = isMarkingPaid || effectiveReason.length >= 5;

    const openDetail = (transaction: PaymentTransactionDisplay) => {
        setSelected(transaction);
        setReversalReason('');
        setCustomReason('');
        setConfirming(false);
    };

    const closeDetail = () => {
        if (submitting) {
            return;
        }

        setSelected(null);
        setConfirming(false);
        setReversalReason('');
        setCustomReason('');
    };

    const submitStatusChange = () => {
        if (selected === null || submitting || !canSubmit) {
            return;
        }

        setSubmitting(true);

        router.patch(
            `/transactions/${selected.idTransaksi}/payment`,
            {
                statusPembayaran: targetStatus,
                payment_status: targetStatus,
                reason: effectiveReason,
            },
            {
                preserveScroll: true,
                preserveState: true,
                onSuccess: () => {
                    setSelected(null);
                    setConfirming(false);
                    setReversalReason('');
                    setCustomReason('');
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
                                    Pilih transaksi, lalu perbarui status setelah pembayaran
                                    diterima.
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
                                                    {formatDate(
                                                        transaction.tanggal?.slice(0, 10) ?? null,
                                                    )}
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
                                        <div
                                            className="pay-detail-meja"
                                            style={{ marginBottom: 0 }}
                                        >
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
                                            <span>
                                                {formatDate(selected.tanggal?.slice(0, 10) ?? null)}
                                            </span>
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

                                        {isMarkingPaid ? (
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
                                                Status akan diubah menjadi <strong>Lunas</strong>.
                                            </div>
                                        ) : (
                                            <div style={{ marginBottom: 12 }}>
                                                <p
                                                    style={{
                                                        fontSize: 12.5,
                                                        fontWeight: 700,
                                                        marginBottom: 8,
                                                    }}
                                                >
                                                    Alasan pengembalian ke Belum Lunas
                                                </p>
                                                <div
                                                    style={{
                                                        display: 'flex',
                                                        flexDirection: 'column',
                                                        gap: 6,
                                                    }}
                                                >
                                                    {REVERSAL_REASONS.map((option) => (
                                                        <label
                                                            key={option}
                                                            style={{
                                                                display: 'flex',
                                                                alignItems: 'flex-start',
                                                                gap: 8,
                                                                border: `1.5px solid ${
                                                                    reversalReason === option
                                                                        ? 'var(--orange)'
                                                                        : 'var(--gray-200)'
                                                                }`,
                                                                background:
                                                                    reversalReason === option
                                                                        ? 'var(--orange-light)'
                                                                        : 'white',
                                                                borderRadius: 8,
                                                                padding: '8px 10px',
                                                                fontSize: 12.5,
                                                                cursor: 'pointer',
                                                            }}
                                                        >
                                                            <input
                                                                type="radio"
                                                                name="reversal-reason"
                                                                value={option}
                                                                checked={reversalReason === option}
                                                                onChange={() =>
                                                                    setReversalReason(option)
                                                                }
                                                                style={{ marginTop: 2 }}
                                                            />
                                                            {option}
                                                        </label>
                                                    ))}
                                                    <label
                                                        style={{
                                                            display: 'flex',
                                                            alignItems: 'flex-start',
                                                            gap: 8,
                                                            border: `1.5px solid ${
                                                                reversalReason === CUSTOM_REASON
                                                                    ? 'var(--orange)'
                                                                    : 'var(--gray-200)'
                                                            }`,
                                                            background:
                                                                reversalReason === CUSTOM_REASON
                                                                    ? 'var(--orange-light)'
                                                                    : 'white',
                                                            borderRadius: 8,
                                                            padding: '8px 10px',
                                                            fontSize: 12.5,
                                                            cursor: 'pointer',
                                                        }}
                                                    >
                                                        <input
                                                            type="radio"
                                                            name="reversal-reason"
                                                            value={CUSTOM_REASON}
                                                            checked={
                                                                reversalReason === CUSTOM_REASON
                                                            }
                                                            onChange={() =>
                                                                setReversalReason(CUSTOM_REASON)
                                                            }
                                                            style={{ marginTop: 2 }}
                                                        />
                                                        Alasan lain
                                                    </label>
                                                    {reversalReason === CUSTOM_REASON && (
                                                        <textarea
                                                            value={customReason}
                                                            onChange={(event) =>
                                                                setCustomReason(event.target.value)
                                                            }
                                                            maxLength={255}
                                                            rows={3}
                                                            autoFocus
                                                            placeholder="Contoh: Pelanggan membatalkan pembayaran QR"
                                                            style={{
                                                                width: '100%',
                                                                border: '1.5px solid var(--gray-200)',
                                                                borderRadius: 8,
                                                                padding: '8px 10px',
                                                                fontSize: 12.5,
                                                                fontFamily: 'inherit',
                                                                resize: 'vertical',
                                                            }}
                                                        />
                                                    )}
                                                </div>
                                            </div>
                                        )}

                                        {(errors.statusPembayaran ?? errors.payment_status) && (
                                            <p className="field-error">
                                                {errors.statusPembayaran ?? errors.payment_status}
                                            </p>
                                        )}
                                        {errors.reason && (
                                            <p className="field-error">{errors.reason}</p>
                                        )}

                                        <div className="pay-actions">
                                            <button
                                                type="button"
                                                className="btn-pay-save"
                                                onClick={() => setConfirming(true)}
                                                disabled={!canSubmit || submitting}
                                            >
                                                {isMarkingPaid
                                                    ? 'Tandai Lunas'
                                                    : 'Kembalikan ke Belum Lunas'}
                                            </button>
                                            <button
                                                type="button"
                                                className="btn-pay-cancel"
                                                onClick={closeDetail}
                                                disabled={submitting}
                                            >
                                                Batal
                                            </button>
                                        </div>
                                    </div>

                                    <div style={{ marginTop: 18 }}>
                                        <h3
                                            style={{
                                                fontSize: 14,
                                                fontWeight: 800,
                                                marginBottom: 8,
                                            }}
                                        >
                                            Riwayat Perubahan Status
                                        </h3>
                                        {selected.histories.length === 0 ? (
                                            <p style={{ fontSize: 12.5, color: 'var(--gray-500)' }}>
                                                Belum ada perubahan status.
                                            </p>
                                        ) : (
                                            <div
                                                style={{
                                                    display: 'flex',
                                                    flexDirection: 'column',
                                                    gap: 6,
                                                }}
                                            >
                                                {selected.histories.map((history) => (
                                                    <div
                                                        key={history.id}
                                                        style={{
                                                            border: '1px solid var(--gray-200)',
                                                            borderRadius: 8,
                                                            padding: '8px 10px',
                                                            fontSize: 12.5,
                                                        }}
                                                    >
                                                        <p style={{ fontWeight: 700 }}>
                                                            {history.from_status} →{' '}
                                                            {history.to_status}
                                                        </p>
                                                        <p
                                                            style={{
                                                                color: 'var(--gray-600)',
                                                                marginTop: 2,
                                                            }}
                                                        >
                                                            {history.reason}
                                                        </p>
                                                        <p
                                                            style={{
                                                                color: 'var(--gray-500)',
                                                                marginTop: 2,
                                                                fontSize: 11.5,
                                                            }}
                                                        >
                                                            {history.changed_by ?? 'Pengguna'} ·{' '}
                                                            {formatDateTime(history.created_at)}
                                                        </p>
                                                    </div>
                                                ))}
                                            </div>
                                        )}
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
                        <h3 id="payment-confirm-title">
                            {isMarkingPaid
                                ? 'Konfirmasi pembayaran'
                                : 'Konfirmasi pengembalian status'}
                        </h3>
                        <p style={{ fontSize: 14, color: 'var(--gray-600)', marginBottom: 10 }}>
                            Ubah status <strong>{selected.idTransaksi}</strong> dari{' '}
                            <strong>{selected.statusPembayaran}</strong> menjadi{' '}
                            <strong>{targetStatus}</strong>?
                        </p>
                        <p
                            style={{
                                background: 'var(--gray-50)',
                                borderRadius: 8,
                                padding: '8px 10px',
                                fontSize: 12.5,
                                color: 'var(--gray-600)',
                            }}
                        >
                            Alasan: {effectiveReason}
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
