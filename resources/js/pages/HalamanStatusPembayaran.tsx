import { Head, router } from '@inertiajs/react';
import { useState } from 'react';
import AppShell from '../components/AppShell';
import EmptyState from '../components/EmptyState';
import FlashToast from '../components/FlashToast';
import Icon from '../components/Icon';
import PageHeader from '../components/PageHeader';
import Segments from '../components/Segments';
import StatusBadge from '../components/StatusBadge';
import { formatRupiah } from '../money';
import type { PaymentsPageProps, TransactionSummary } from '../types';

type PaymentFilter = 'Semua' | 'Belum Lunas' | 'Lunas';

export default function HalamanStatusPembayaran({
    auth,
    flash,
    errors,
    transactions,
    selected,
    loadError,
}: PaymentsPageProps) {
    const [submitting, setSubmitting] = useState(false);
    const [search, setSearch] = useState('');
    const [filter, setFilter] = useState<PaymentFilter>('Semua');
    const activeSelected = selected;
    const selectedId = activeSelected?.idTransaksi ?? null;
    const [pendingChoice, setPendingChoice] = useState<{
        id: string | null;
        status: 'Belum Lunas' | 'Lunas';
    }>({
        id: selectedId,
        status: activeSelected?.statusPembayaran ?? 'Belum Lunas',
    });
    const pendingStatus =
        pendingChoice.id === selectedId
            ? pendingChoice.status
            : (activeSelected?.statusPembayaran ?? 'Belum Lunas');

    const setPendingStatus = (status: 'Belum Lunas' | 'Lunas') => {
        setPendingChoice({ id: selectedId, status });
    };

    const filteredTransactions = transactions.filter((transaction) => {
        const matchesFilter = filter === 'Semua' || transaction.statusPembayaran === filter;
        const keyword = search.trim().toLowerCase();
        const matchesSearch =
            keyword === '' || transaction.idTransaksi.toLowerCase().includes(keyword);

        return matchesFilter && matchesSearch;
    });

    const canMarkPaid = activeSelected?.statusPembayaran === 'Belum Lunas';
    const statusError = errors.statusPembayaran ?? errors.payment_status;

    const openDetail = (transaction: TransactionSummary) => {
        router.get(
            `/payments/${transaction.idTransaksi}`,
            {},
            { preserveScroll: true, preserveState: true },
        );
    };

    const cancelStatusChange = () => {
        setPendingStatus(activeSelected?.statusPembayaran ?? 'Belum Lunas');
        router.get('/payments', {}, { preserveScroll: true, preserveState: true });
    };

    const submitStatusChange = () => {
        if (activeSelected === null || submitting || !canMarkPaid || pendingStatus !== 'Lunas') {
            return;
        }

        setSubmitting(true);

        router.patch(
            `/transactions/${activeSelected.idTransaksi}/payment`,
            { statusPembayaran: 'Lunas', payment_status: 'Lunas' },
            {
                preserveScroll: true,
                preserveState: true,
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
                    <PageHeader
                        title="Status Pembayaran"
                        subtitle="Pilih transaksi, lalu perbarui status setelah pembayaran diterima."
                    />

                    <div className="payment-layout">
                        <section className="payment-list">
                            <div className="search-input">
                                <Icon name="search" size={18} />
                                <input
                                    type="search"
                                    value={search}
                                    onChange={(event) => setSearch(event.target.value)}
                                    placeholder="Cari kode transaksi, contoh TRX002"
                                    aria-label="Cari transaksi"
                                />
                            </div>

                            <Segments
                                value={filter}
                                options={['Semua', 'Belum Lunas', 'Lunas']}
                                onChange={setFilter}
                            />

                            {loadError && <p className="field-error">{loadError}</p>}
                            {!activeSelected && statusError && (
                                <div className="alert error" role="alert">
                                    {statusError}
                                </div>
                            )}

                            <div className="payment-cards">
                                {filteredTransactions.map((transaction) => (
                                    <button
                                        key={transaction.idTransaksi}
                                        type="button"
                                        className={`payment-card ${
                                            activeSelected?.idTransaksi === transaction.idTransaksi
                                                ? 'selected'
                                                : ''
                                        }`}
                                        onClick={() => openDetail(transaction)}
                                    >
                                        <span>
                                            <b>{transaction.idTransaksi}</b>
                                            <small>Meja {transaction.noMeja}</small>
                                        </span>
                                        <span>
                                            <b>{formatRupiah(transaction.totalHarga)}</b>
                                            <StatusBadge status={transaction.statusPembayaran} />
                                        </span>
                                    </button>
                                ))}
                            </div>

                            {filteredTransactions.length === 0 &&
                                (transactions.length === 0 ? (
                                    <EmptyState
                                        title="Belum ada transaksi"
                                        text="Transaksi yang tersimpan akan tampil di sini."
                                    />
                                ) : (
                                    <EmptyState
                                        error
                                        title="Transaksi tidak ditemukan"
                                        text="Periksa kembali kode transaksi atau filter yang dipilih."
                                    />
                                ))}
                        </section>

                        {activeSelected ? (
                            <section className="card payment-detail">
                                <div className="detail-title">
                                    <div>
                                        <h2>{activeSelected.idTransaksi}</h2>
                                        <span>Meja {activeSelected.noMeja}</span>
                                    </div>
                                    <StatusBadge status={activeSelected.statusPembayaran} />
                                </div>

                                <div className="detail-items">
                                    {activeSelected.detailTransaksi.map((item) => (
                                        <div key={item.idDetail}>
                                            <span>
                                                <b>{item.nama ?? item.menu_name}</b>
                                                <small>
                                                    {item.jumlah} x{' '}
                                                    {formatRupiah(item.hargaSatuan)}
                                                </small>
                                            </span>
                                            <strong>{formatRupiah(item.subtotal)}</strong>
                                        </div>
                                    ))}
                                </div>

                                <div className="payment-total">
                                    <span>Total yang harus dibayar</span>
                                    <b>{formatRupiah(activeSelected.totalHarga)}</b>
                                </div>

                                <div className="status-form">
                                    {activeSelected.statusPembayaran === 'Lunas' ? (
                                        <label>Pembayaran sudah lunas</label>
                                    ) : (
                                        <>
                                            <label>Ubah status pembayaran</label>
                                            <Segments
                                                value={pendingStatus}
                                                options={['Lunas'] as const}
                                                onChange={setPendingStatus}
                                            />
                                        </>
                                    )}

                                    {statusError && <p className="field-error">{statusError}</p>}

                                    <div>
                                        <button
                                            type="button"
                                            className="primary"
                                            onClick={submitStatusChange}
                                            disabled={
                                                activeSelected.statusPembayaran === 'Lunas' ||
                                                pendingStatus !== 'Lunas' ||
                                                submitting
                                            }
                                        >
                                            Simpan
                                        </button>
                                        <button
                                            type="button"
                                            className="secondary"
                                            onClick={cancelStatusChange}
                                            disabled={submitting}
                                        >
                                            Batal
                                        </button>
                                    </div>
                                </div>
                            </section>
                        ) : (
                            <section className="card payment-detail">
                                <EmptyState
                                    title="Pilih transaksi"
                                    text="Pilih transaksi untuk melihat detail dan mengubah status pembayaran."
                                />
                            </section>
                        )}
                    </div>
                </AppShell>
            )}

            <FlashToast success={flash.success} error={flash.error} />
        </>
    );
}
