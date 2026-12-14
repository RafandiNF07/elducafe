import { Head, Link, router } from '@inertiajs/react';
import { X } from 'lucide-react';
import { useState } from 'react';
import AppShell from '../components/AppShell';
import FlashToast from '../components/FlashToast';
import { formatRupiah } from '../money';
import type { PaginationLink, TransactionsPageProps } from '../types';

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

const paginationLabel = (link: PaginationLink): string =>
    link.label.replace('&laquo; Previous', 'Sebelumnya').replace('Next &raquo;', 'Berikutnya');

export default function Transactions({
    auth,
    flash,
    transactions,
    filterDate,
    selected,
    loadError,
}: TransactionsPageProps) {
    const [dateInput, setDateInput] = useState(filterDate ?? '');
    const isOwner = auth.user?.peran === 'Owner' || auth.user?.role === 'owner';

    const applyFilter = () => {
        router.get('/transactions', dateInput === '' ? {} : { date: dateInput }, {
            preserveState: true,
            preserveScroll: true,
        });
    };

    const clearFilter = () => {
        setDateInput('');
        router.get('/transactions', {}, { preserveScroll: true });
    };

    const closeDetail = () => {
        router.get('/transactions', filterDate ? { date: filterDate } : {}, {
            preserveState: true,
            preserveScroll: true,
        });
    };

    const detailHref = (id: string): string =>
        filterDate
            ? `/transactions/${id}?date=${encodeURIComponent(filterDate)}`
            : `/transactions/${id}`;

    const rows = transactions?.data ?? [];

    const detailPanel = selected && (
        <div className={isOwner ? 'owner-rwt-detail' : 'rwt-detail'}>
            <div className="rwt-detail-header">
                <h3>{selected.idTransaksi}</h3>
                <div style={{ display: 'flex', alignItems: 'center', gap: 8 }}>
                    <span
                        className={`badge ${
                            selected.statusPembayaran === 'Lunas' ? 'badge-green' : 'badge-orange'
                        }`}
                    >
                        {selected.statusPembayaran}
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
                Meja {selected.noMeja} · {formatDate(selected.tanggal?.slice(0, 10) ?? null)}
            </div>

            <div style={{ fontSize: 12, color: 'var(--gray-500)', marginBottom: 14 }}>
                {selected.creator ? `Dicatat oleh ${selected.creator}` : 'Pembuat tidak tercatat'} ·{' '}
                {formatDateTime(selected.tanggal)}
            </div>

            <div className="rwt-items">
                {selected.detailTransaksi.map((item) => (
                    <div key={item.idDetail} className="rwt-item">
                        <div className="rwt-item-left">
                            <div className="ri-name">{item.nama}</div>
                            <div className="ri-qty">
                                {item.jumlah} x {formatRupiah(item.hargaSatuan)}
                            </div>
                        </div>
                        <div className="rwt-item-price">{formatRupiah(item.subtotal)}</div>
                    </div>
                ))}
            </div>

            <div className="rwt-total-row">
                <span className="rwt-total-label">Total harga</span>
                <span className="rwt-total-amount">{formatRupiah(selected.totalHarga)}</span>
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
                                        style={{
                                            display: 'block',
                                            fontSize: 12.5,
                                            fontWeight: 700,
                                            marginBottom: 6,
                                        }}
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
                                    <div
                                        className="card"
                                        style={{ padding: 0, overflow: 'hidden' }}
                                    >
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
                                                                key={transaction.idTransaksi}
                                                                className={
                                                                    selected?.idTransaksi ===
                                                                    transaction.idTransaksi
                                                                        ? 'selected'
                                                                        : ''
                                                                }
                                                                onClick={() =>
                                                                    router.get(
                                                                        detailHref(
                                                                            transaction.idTransaksi,
                                                                        ),
                                                                    )
                                                                }
                                                                onKeyDown={(event) => {
                                                                    if (
                                                                        event.key === 'Enter' ||
                                                                        event.key === ' '
                                                                    ) {
                                                                        event.preventDefault();
                                                                        router.get(
                                                                            detailHref(
                                                                                transaction.idTransaksi,
                                                                            ),
                                                                        );
                                                                    }
                                                                }}
                                                                role="button"
                                                                tabIndex={0}
                                                            >
                                                                <td>{transaction.idTransaksi}</td>
                                                                <td>
                                                                    {formatDate(
                                                                        transaction.tanggal?.slice(
                                                                            0,
                                                                            10,
                                                                        ) ?? null,
                                                                    )}
                                                                </td>
                                                                <td>Meja {transaction.noMeja}</td>
                                                                <td>
                                                                    {formatRupiah(
                                                                        transaction.totalHarga,
                                                                    )}
                                                                </td>
                                                                <td>
                                                                    <span
                                                                        className={`badge ${
                                                                            transaction.statusPembayaran ===
                                                                            'Lunas'
                                                                                ? 'badge-green'
                                                                                : 'badge-orange'
                                                                        }`}
                                                                    >
                                                                        {
                                                                            transaction.statusPembayaran
                                                                        }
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
                                                Menampilkan {transactions.from ?? 0}–
                                                {transactions.to ?? 0} dari {transactions.total}{' '}
                                                transaksi
                                            </span>
                                            <div
                                                style={{
                                                    display: 'flex',
                                                    flexWrap: 'wrap',
                                                    gap: 6,
                                                }}
                                            >
                                                {transactions.links.map((link, index) =>
                                                    link.url === null ? (
                                                        <span
                                                            key={`${link.label}-${index}`}
                                                            className="filter-tab"
                                                            style={{
                                                                opacity: 0.5,
                                                                cursor: 'not-allowed',
                                                            }}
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
                                                    ),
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
                                    <p>
                                        Transaksi yang tersimpan, lengkap dengan status
                                        pembayarannya.
                                    </p>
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
                                            style={{
                                                display: 'block',
                                                fontSize: 12.5,
                                                fontWeight: 700,
                                                marginBottom: 6,
                                            }}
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
                                    <button
                                        type="button"
                                        className="btn-tambah"
                                        onClick={applyFilter}
                                    >
                                        Terapkan
                                    </button>
                                    <button
                                        type="button"
                                        className="btn-ubah"
                                        onClick={clearFilter}
                                    >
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
                                                key={transaction.idTransaksi}
                                                href={detailHref(transaction.idTransaksi)}
                                                preserveScroll
                                                preserveState
                                                className={`rwt-card ${
                                                    selected?.idTransaksi ===
                                                    transaction.idTransaksi
                                                        ? 'selected'
                                                        : ''
                                                }`}
                                                style={{ textDecoration: 'none', color: 'inherit' }}
                                            >
                                                <div className="rwt-card-row">
                                                    <div>
                                                        <div className="rwt-card-id">
                                                            {transaction.idTransaksi}
                                                        </div>
                                                        <div className="rwt-card-table">
                                                            Meja {transaction.noMeja} ·{' '}
                                                            {formatDate(
                                                                transaction.tanggal?.slice(0, 10) ??
                                                                    null,
                                                            )}
                                                        </div>
                                                    </div>
                                                    <div className="rwt-card-right">
                                                        <div className="rwt-card-amount">
                                                            {formatRupiah(transaction.totalHarga)}
                                                        </div>
                                                        <span
                                                            className={`badge ${
                                                                transaction.statusPembayaran ===
                                                                'Lunas'
                                                                    ? 'badge-green'
                                                                    : 'badge-orange'
                                                            }`}
                                                        >
                                                            {transaction.statusPembayaran}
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
                                            Menampilkan {transactions.from ?? 0}–
                                            {transactions.to ?? 0} dari {transactions.total}{' '}
                                            transaksi
                                        </span>
                                        <div style={{ display: 'flex', flexWrap: 'wrap', gap: 6 }}>
                                            {transactions.links.map((link, index) =>
                                                link.url === null ? (
                                                    <span
                                                        key={`${link.label}-${index}`}
                                                        className="filter-tab"
                                                        style={{
                                                            opacity: 0.5,
                                                            cursor: 'not-allowed',
                                                        }}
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
                                                ),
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
