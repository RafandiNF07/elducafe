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
import type { TransactionsPageProps } from '../types';

type HistoryFilter = 'Semua' | 'Lunas' | 'Belum Lunas';

const formatDateTime = (value: string | null): string => {
    if (value === null) {
        return '—';
    }

    const date = new Date(value);
    const day = new Intl.DateTimeFormat('id-ID', {
        day: 'numeric',
        month: 'long',
        year: 'numeric',
        timeZone: 'Asia/Jakarta',
    }).format(date);
    const time = new Intl.DateTimeFormat('id-ID', {
        hour: '2-digit',
        minute: '2-digit',
        hour12: false,
        timeZone: 'Asia/Jakarta',
    })
        .format(date)
        .replace(':', '.');

    return `${day}, ${time}`;
};

export default function HalamanRiwayatTransaksi({
    auth,
    flash,
    transactions,
    selected,
    loadError,
}: TransactionsPageProps) {
    const [filter, setFilter] = useState<HistoryFilter>('Semua');
    const isOwner = auth.user?.peran === 'Owner';
    const rows = transactions ?? [];
    const filteredTransactions = rows.filter(
        (transaction) => filter === 'Semua' || transaction.statusPembayaran === filter,
    );

    const openDetail = (idTransaksi: string) => {
        router.get(
            `/transactions/${idTransaksi}`,
            {},
            { preserveScroll: true, preserveState: true },
        );
    };

    const content = (
        <>
            <PageHeader
                title="Riwayat Transaksi"
                subtitle="Daftar transaksi yang tersimpan, lengkap dengan status pembayarannya."
            />

            {loadError && (
                <div className="alert error" role="alert">
                    {loadError}
                </div>
            )}

            <div className="history-layout">
                <section className="card history-list-card">
                    <div className="table-toolbar">
                        <Segments
                            value={filter}
                            options={['Semua', 'Lunas', 'Belum Lunas']}
                            onChange={(value) => setFilter(value as HistoryFilter)}
                        />
                        <span>{filteredTransactions.length} transaksi</span>
                    </div>

                    {filteredTransactions.length > 0 ? (
                        <div className="transaction-list">
                            {filteredTransactions.map((transaction) => (
                                <button
                                    key={transaction.idTransaksi}
                                    type="button"
                                    className={`transaction-row ${
                                        selected?.idTransaksi === transaction.idTransaksi
                                            ? 'selected'
                                            : ''
                                    }`}
                                    onClick={() => openDetail(transaction.idTransaksi)}
                                >
                                    <span>
                                        <b>{transaction.idTransaksi}</b>
                                        <small>Meja {transaction.noMeja}</small>
                                    </span>
                                    <span>
                                        <b>{formatRupiah(transaction.totalHarga)}</b>
                                        <StatusBadge status={transaction.statusPembayaran} />
                                    </span>
                                    <Icon name="chevron" size={18} />
                                </button>
                            ))}
                        </div>
                    ) : (
                        <EmptyState
                            title="Belum ada riwayat transaksi"
                            text="Transaksi yang sesuai filter akan tampil di sini."
                        />
                    )}
                </section>

                {selected ? (
                    <section className="card transaction-detail">
                        <div className="detail-title">
                            <div>
                                <h2>{selected.idTransaksi}</h2>
                                <span>Meja {selected.noMeja}</span>
                                <span>Tanggal transaksi: {formatDateTime(selected.tanggal)}</span>
                            </div>
                            <StatusBadge status={selected.statusPembayaran} />
                        </div>

                        <div className="detail-items">
                            {selected.detailTransaksi.map((item) => (
                                <div key={item.idDetail}>
                                    <span>
                                        <b>{item.nama ?? item.menu_name}</b>
                                        <small>
                                            {item.jumlah} x {formatRupiah(item.hargaSatuan)}
                                        </small>
                                    </span>
                                    <strong>{formatRupiah(item.subtotal)}</strong>
                                </div>
                            ))}
                        </div>

                        <div className="detail-total">
                            <span>Total harga</span>
                            <b>{formatRupiah(selected.totalHarga)}</b>
                        </div>
                    </section>
                ) : (
                    <section className="card transaction-detail">
                        <EmptyState
                            title="Pilih transaksi"
                            text="Detail transaksi yang dipilih akan tampil di sini."
                        />
                    </section>
                )}
            </div>
        </>
    );

    return (
        <>
            <Head title="Riwayat Transaksi | ELDU-SAJI" />

            {auth.user && (
                <AppShell user={auth.user} active="riwayat">
                    {isOwner ? content : <div className="staff-history">{content}</div>}
                </AppShell>
            )}

            <FlashToast success={flash.success} error={flash.error} />
        </>
    );
}
