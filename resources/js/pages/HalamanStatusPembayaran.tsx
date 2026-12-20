import { Head, router } from '@inertiajs/react';
import { useEffect, useState } from 'react';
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
    search: initialSearch = '',
    searchError = null,
    loadError,
}: PaymentsPageProps) {
    const [submitting, setSubmitting] = useState(false);
    const [search, setSearch] = useState(initialSearch);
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

    const trimmedSearch = search.trim();
    const activeSearchError =
        searchError !== null && trimmedSearch === initialSearch.trim() ? searchError : null;
    const shouldLookupMissing =
        trimmedSearch !== '' &&
        trimmedSearch !== initialSearch.trim() &&
        filteredTransactions.length === 0;

    useEffect(() => {
        if (!shouldLookupMissing) {
            return;
        }

        const timer = window.setTimeout(() => {
            router.get(
                '/payments',
                { search: trimmedSearch },
                { preserveScroll: true, preserveState: true, replace: true },
            );
        }, 300);

        return () => {
            window.clearTimeout(timer);
        };
    }, [shouldLookupMissing, trimmedSearch]);

    const canMarkPaid = activeSelected?.statusPembayaran === 'Belum Lunas';
    const statusError = errors.statusPembayaran ?? errors.payment_status;

    const submitSearch = (event: React.FormEvent<HTMLFormElement>) => {
        event.preventDefault();

        router.get(
            '/payments',
            trimmedSearch !== '' ? { search: trimmedSearch } : {},
            { preserveScroll: true, preserveState: true, replace: true },
        );
    };

    const resetSearch = () => {
        setSearch('');
        setFilter('Semua');
        router.get('/payments', {}, { preserveScroll: true, preserveState: true, replace: true });
    };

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
                            <form className="search-input" onSubmit={submitSearch}>
                                <Icon name="search" size={18} />
                                <input
                                    value={search}
                                    onChange={(event) => setSearch(event.target.value)}
                                    placeholder="Cari kode transaksi, contoh TRX002"
                                    aria-label="Cari transaksi"
                                />
                                <button
                                    type="submit"
                                    className="shrink-0 rounded-lg bg-(--blue-tint) px-2.5 py-1 text-xs font-semibold text-(--blue-dark) hover:bg-(--blue) hover:text-white"
                                >
                                    Cari
                                </button>
                            </form>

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
                                (transactions.length === 0 && !activeSearchError ? (
                                    <EmptyState
                                        title="Belum ada transaksi"
                                        text="Transaksi yang tersimpan akan tampil di sini."
                                    />
                                ) : (
                                    <div className="flex flex-col items-center gap-3">
                                        <EmptyState
                                            error
                                            title={
                                                activeSearchError ?? 'Transaksi tidak ditemukan.'
                                            }
                                            text="Periksa kembali kode transaksi atau pilih transaksi yang tersedia di daftar."
                                        />
                                        {(search.trim() !== '' || activeSearchError) && (
                                            <button
                                                type="button"
                                                className="secondary"
                                                onClick={resetSearch}
                                            >
                                                Kembali ke daftar transaksi
                                            </button>
                                        )}
                                    </div>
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
                                {activeSearchError ? (
                                    <div className="flex flex-col items-center gap-3">
                                        <EmptyState
                                            error
                                            title={activeSearchError}
                                            text="Kembali ke daftar transaksi lalu pilih transaksi yang tersedia."
                                        />
                                        <button
                                            type="button"
                                            className="secondary"
                                            onClick={resetSearch}
                                        >
                                            Kembali ke daftar transaksi
                                        </button>
                                    </div>
                                ) : (
                                    <EmptyState
                                        title="Pilih transaksi"
                                        text="Pilih transaksi untuk melihat detail dan mengubah status pembayaran."
                                    />
                                )}
                            </section>
                        )}
                    </div>
                </AppShell>
            )}

            <FlashToast success={flash.success} error={flash.error} />
        </>
    );
}
