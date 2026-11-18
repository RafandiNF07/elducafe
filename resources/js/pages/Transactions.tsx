import { Head, Link, router } from '@inertiajs/react';
import { X } from 'lucide-react';
import { useState } from 'react';
import AppShell from '../components/AppShell';
import FlashToast from '../components/FlashToast';
import type { PaginationLink, TransactionsPageProps } from '../types';

const formatRupiah = (value: number): string =>
    `Rp${new Intl.NumberFormat('id-ID').format(value)}`;

const formatDate = (value: string): string =>
    new Date(`${value}T00:00:00`).toLocaleDateString('id-ID', {
        day: '2-digit',
        month: 'long',
        year: 'numeric',
    });

const formatDateTime = (value: string): string =>
    new Date(value).toLocaleString('id-ID', {
        day: '2-digit',
        month: 'short',
        year: 'numeric',
        hour: '2-digit',
        minute: '2-digit',
    });

const paginationLabel = (link: PaginationLink): string =>
    link.label
        .replace('&laquo; Previous', 'Sebelumnya')
        .replace('Next &raquo;', 'Berikutnya');

export default function Transactions({
    auth,
    flash,
    transactions,
    filterDate,
    selected,
    loadError,
}: TransactionsPageProps) {
    const [dateInput, setDateInput] = useState(filterDate ?? '');
    const isOwner = auth.user?.role === 'owner';

    const applyFilter = () => {
        router.get(
            '/transactions',
            dateInput === '' ? {} : { date: dateInput },
            { preserveState: true, preserveScroll: true }
        );
    };

    const clearFilter = () => {
        setDateInput('');
        router.get('/transactions', {}, { preserveScroll: true });
    };

    const closeDetail = () => {
        router.get(
            '/transactions',
            filterDate ? { date: filterDate } : {},
            { preserveState: true, preserveScroll: true }
        );
    };

    const detailHref = (id: number): string =>
        filterDate ? `/transactions/${id}?date=${encodeURIComponent(filterDate)}` : `/transactions/${id}`;

    const rows = transactions?.data ?? [];

    const detailPanel = selected && (
        <div className={isOwner ? 'owner-rwt-detail' : 'rwt-detail'}>
            <div className="rwt-detail-header">
                <h3>{selected.code}</h3>
                <div style={{ display: 'flex', alignItems: 'center', gap: 8 }}>
                    <span
                        className={`badge ${
                            selected.payment_status === 'Lunas' ? 'badge-green' : 'badge-orange'
                        }`}
                    >
                        {selected.payment_status}
                    </span>
                    <button
                        type="button"
                        onClick={closeDetail}
                        aria-label="Tutup detail"
                        style={{
                            border: 'none',
                            background: 'none',
                            cursor: 'pointer',
                            color: 'var(--gray-500)',
                            display: 'flex',
                            alignItems: 'center',
                        }}
                    >
                        <X size={18} />
                    </button>
                </div>
            </div>

            <div className="rwt-detail-meja">
                Meja {selected.table_number} · {formatDate(selected.transaction_date)}
            </div>

            <div style={{ fontSize: 12, color: 'var(--gray-500)', marginBottom: 14 }}>
                {selected.creator ? `Dicatat oleh ${selected.creator}` : 'Pembuat tidak tercatat'} ·{' '}
                {formatDateTime(selected.created_at)}
            </div>

            <div className="rwt-items">
                {selected.items.map((item) => (
                    <div key={item.id} className="rwt-item">
                        <div className="rwt-item-left">
                            <div className="ri-name">{item.menu_name}</div>
                            <div className="ri-qty">
                                {item.quantity} x {formatRupiah(item.unit_price)}
                            </div>
                        </div>
                        <div className="rwt-item-price">{formatRupiah(item.subtotal)}</div>
                    </div>
                ))}
            </div>

            <div className="rwt-total-row">
                <span className="rwt-total-label">Total harga</span>
                <span className="rwt-total-amount">{formatRupiah(selected.total_amount)}</span>
            </div>
        </div>
    );

    return (
        <>
            <Head title="Riwayat Transaksi | ELDU-SAJI" />

            {auth.user && (
                <AppShell user={auth.user} active="riwayat">
                    {isOwner ? (
                        <div id="riwayat-owner-page">
                            <div className="page-header" style={{ marginBottom: 16 }}>
                                <h1>Riwayat Transaksi</h1>
                                <p>Daftar seluruh transaksi yang tersimpan di sistem ELDU-SAJI.</p>
                            </div>

                            <div
                                className="card"
                                style={{
                                    display: 'flex',
                                    flexWrap: 'wrap',
                                    alignItems: 'flex-end',
                                    gap: 10,
                                    marginBottom: 16,
                                }}
                            >
                                <div>
                                    <label
                                        htmlFor="history-date"
                                        style={{ display: 'block', fontSize: 12.5, fontWeight: 700, marginBottom: 6 }}
                                    >
                                        Filter Tanggal (opsional)
                                    </label>
                                    <input
                                        id="history-date"
                                        className="table-input"
                                        type="date"
                                        value={dateInput}
                                        onChange={(event) => setDateInput(event.target.value)}
                                        style={{ width: 190 }}
                                    />
                                </div>
                                <button type="button" className="btn-tambah" onClick={applyFilter}>
                                    Terapkan
                                </button>
                                <button type="button" className="btn-ubah" onClick={clearFilter}>
                                    Tampilkan Semua
                                </button>
                            </div>

                            {loadError && <p className="field-error">{loadError}</p>}

                            <div className="owner-rwt">
                                <div className="owner-rwt-left">
                                    <div className="card" style={{ padding: 0, overflow: 'hidden' }}>
                                        {rows.length === 0 ? (
                                            <div className="empty-state">
                                                <div className="empty-icon">📭</div>
                                                <p>Belum terdapat riwayat transaksi.</p>
                                            </div>
                                        ) : (
                                            <div style={{ overflowX: 'auto' }}>
                                                <table className="trx-table">
                                                    <thead>
                                                        <tr>
                                                            <th>TRANSAKSI</th>
                                                            <th>TANGGAL</th>
                                                            <th>MEJA</th>
                                                            <th>TOTAL</th>
                                                            <th>PEMBAYARAN</th>
                                                        </tr>
                                                    </thead>
                                                    <tbody>
                                                        {rows.map((transaction) => (
                                                            <tr
                                                                key={transaction.id}
                                                                className={
                                                                    selected?.id === transaction.id ? 'selected' : ''
                                                                }
                                                                onClick={() => router.get(detailHref(transaction.id))}
                                                                onKeyDown={(event) => {
                                                                    if (event.key === 'Enter' || event.key === ' ') {
                                                                        event.preventDefault();
                                                                        router.get(detailHref(transaction.id));
                                                                    }
                                                                }}
                                                                role="button"
                                                                tabIndex={0}
                                                            >
                                                                <td>{transaction.code}</td>
                                                                <td>{formatDate(transaction.transaction_date)}</td>
                                                                <td>Meja {transaction.table_number}</td>
                                                                <td>{formatRupiah(transaction.total_amount)}</td>
                                                                <td>
                                                                    <span
                                                                        className={`badge ${
                                                                            transaction.payment_status === 'Lunas'
                                                                                ? 'badge-green'
                                                                                : 'badge-orange'
                                                                        }`}
                                                                    >
                                                                        {transaction.payment_status}
                                                                    </span>
                                                                </td>
                                                            </tr>
                                                        ))}
                                                    </tbody>
                                                </table>
                                            </div>
                                        )}
                                    </div>

                                    {transactions && transactions.last_page > 1 && (
                                        <div
                                            style={{
                                                display: 'flex',
                                                flexWrap: 'wrap',
                                                alignItems: 'center',
                                                justifyContent: 'space-between',
                                                gap: 10,
                                                marginTop: 12,
                                                fontSize: 12.5,
                                                color: 'var(--gray-500)',
                                            }}
                                        >
                                            <span>
                                                Menampilkan {transactions.from ?? 0}–{transactions.to ?? 0} dari{' '}
                                                {transactions.total} transaksi
                                            </span>
                                            <div style={{ display: 'flex', flexWrap: 'wrap', gap: 6 }}>
                                                {transactions.links.map((link, index) =>
                                                    link.url === null ? (
                                                        <span
                                                            key={`${link.label}-${index}`}
                                                            className="filter-tab"
                                                            style={{ opacity: 0.5, cursor: 'not-allowed' }}
                                                        >
                                                            {paginationLabel(link)}
                                                        </span>
                                                    ) : (
                                                        <Link
                                                            key={`${link.label}-${index}`}
                                                            href={link.url}
                                                            preserveScroll
                                                            preserveState
                                                            className={`filter-tab ${link.active ? 'active' : ''}`}
                                                            style={{ textDecoration: 'none' }}
                                                        >
                                                            {paginationLabel(link)}
                                                        </Link>
                                                    )
                                                )}
                                            </div>
                                        </div>
                                    )}
                                </div>

                                {detailPanel}
                            </div>
                        </div>
                    ) : (
                        <div id="riwayat-pegawai-page">
                            <div className="rwt-left">
                                <div className="rwt-header">
                                    <h2>Riwayat Transaksi</h2>
                                    <p>Transaksi yang tersimpan, lengkap dengan status pembayarannya.</p>
                                </div>

                                <div
                                    className="card"
                                    style={{
                                        display: 'flex',
                                        flexWrap: 'wrap',
                                        alignItems: 'flex-end',
                                        gap: 10,
                                        padding: 14,
                                    }}
                                >
                                    <div>
                                        <label
                                            htmlFor="history-date"
                                            style={{ display: 'block', fontSize: 12.5, fontWeight: 700, marginBottom: 6 }}
                                        >
                                            Filter Tanggal (opsional)
                                        </label>
                                        <input
                                            id="history-date"
                                            className="table-input"
                                            type="date"
                                            value={dateInput}
                                            onChange={(event) => setDateInput(event.target.value)}
                                            style={{ width: 190 }}
                                        />
                                    </div>
                                    <button type="button" className="btn-tambah" onClick={applyFilter}>
                                        Terapkan
                                    </button>
                                    <button type="button" className="btn-ubah" onClick={clearFilter}>
                                        Tampilkan Semua
                                    </button>
                                </div>

                                {loadError && <p className="field-error">{loadError}</p>}

                                <div className="rwt-filter-row">
                                    <span className="filter-count">{rows.length} transaksi</span>
                                </div>

                                <div className="rwt-cards">
                                    {rows.length === 0 ? (
                                        <div className="empty-state">
                                            <div className="empty-icon">📭</div>
                                            <p>Belum terdapat riwayat transaksi.</p>
                                        </div>
                                    ) : (
                                        rows.map((transaction) => (
                                            <Link
                                                key={transaction.id}
                                                href={detailHref(transaction.id)}
                                                preserveScroll
                                                preserveState
                                                className={`rwt-card ${
                                                    selected?.id === transaction.id ? 'selected' : ''
                                                }`}
                                                style={{ textDecoration: 'none', color: 'inherit' }}
                                            >
                                                <div className="rwt-card-row">
                                                    <div>
                                                        <div className="rwt-card-id">{transaction.code}</div>
                                                        <div className="rwt-card-table">
                                                            Meja {transaction.table_number} ·{' '}
                                                            {formatDate(transaction.transaction_date)}
                                                        </div>
                                                    </div>
                                                    <div className="rwt-card-right">
                                                        <div className="rwt-card-amount">
                                                            {formatRupiah(transaction.total_amount)}
                                                        </div>
                                                        <span
                                                            className={`badge ${
                                                                transaction.payment_status === 'Lunas'
                                                                    ? 'badge-green'
                                                                    : 'badge-orange'
                                                            }`}
                                                        >
                                                            {transaction.payment_status}
                                                        </span>
                                                    </div>
                                                </div>
                                            </Link>
                                        ))
                                    )}
                                </div>

                                {transactions && transactions.last_page > 1 && (
                                    <div
                                        style={{
                                            display: 'flex',
                                            flexWrap: 'wrap',
                                            alignItems: 'center',
                                            justifyContent: 'space-between',
                                            gap: 10,
                                            fontSize: 12.5,
                                            color: 'var(--gray-500)',
                                        }}
                                    >
                                        <span>
                                            Menampilkan {transactions.from ?? 0}–{transactions.to ?? 0} dari{' '}
                                            {transactions.total} transaksi
                                        </span>
                                        <div style={{ display: 'flex', flexWrap: 'wrap', gap: 6 }}>
                                            {transactions.links.map((link, index) =>
                                                link.url === null ? (
                                                    <span
                                                        key={`${link.label}-${index}`}
                                                        className="filter-tab"
                                                        style={{ opacity: 0.5, cursor: 'not-allowed' }}
                                                    >
                                                        {paginationLabel(link)}
                                                    </span>
                                                ) : (
                                                    <Link
                                                        key={`${link.label}-${index}`}
                                                        href={link.url}
                                                        preserveScroll
                                                        preserveState
                                                        className={`filter-tab ${link.active ? 'active' : ''}`}
                                                        style={{ textDecoration: 'none' }}
                                                    >
                                                        {paginationLabel(link)}
                                                    </Link>
                                                )
                                            )}
                                        </div>
                                    </div>
                                )}
                            </div>

                            {detailPanel}
                        </div>
                    )}
                </AppShell>
            )}

            <FlashToast success={flash.success} error={flash.error} />
        </>
    );
}
