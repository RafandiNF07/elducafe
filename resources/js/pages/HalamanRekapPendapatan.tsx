import { Head, router } from '@inertiajs/react';
import AppShell from '../components/AppShell';
import EmptyState from '../components/EmptyState';
import FlashToast from '../components/FlashToast';
import Icon from '../components/Icon';
import PageHeader from '../components/PageHeader';
import StatusBadge from '../components/StatusBadge';
import { formatRupiah } from '../money';
import type { ReportsDailyPageProps } from '../types';

const formatDate = (value: string): string =>
    new Date(`${value}T00:00:00+07:00`).toLocaleDateString('id-ID', {
        weekday: 'long',
        day: '2-digit',
        month: 'long',
        year: 'numeric',
        timeZone: 'Asia/Jakarta',
    });

export default function HalamanRekapPendapatan({
    auth,
    flash,
    summary,
    transactions,
    loadError,
}: ReportsDailyPageProps) {
    const paidCount = transactions.filter(
        (transaction) => transaction.statusPembayaran === 'Lunas',
    ).length;
    const unpaidCount = transactions.length - paidCount;
    const hasTransactions = (summary?.transaction_count ?? 0) > 0;

    return (
        <>
            <Head title="Rekapitulasi | ELDU-SAJI" />

            {auth.user && (
                <AppShell user={auth.user} active="rekap">
                    <PageHeader
                        title="Rekapitulasi Pendapatan"
                        subtitle={
                            summary
                                ? `Ringkasan transaksi untuk ${formatDate(summary.date)}.`
                                : 'Ringkasan dihitung dari transaksi pada hari berjalan.'
                        }
                        action={
                            <div className="date-pill">
                                <Icon name="calendar" size={16} /> Hari ini
                            </div>
                        }
                    />

                    {loadError && (
                        <div className="alert error" role="alert">
                            {loadError}
                        </div>
                    )}

                    {summary && (
                        <>
                            <section className="stat-grid">
                                <article className="stat-card blue">
                                    <span>Total nilai seluruh transaksi</span>
                                    <div className="stat-icon">
                                        <Icon name="receipt" size={20} />
                                    </div>
                                    <strong>{formatRupiah(summary.total_amount)}</strong>
                                    <small>
                                        {hasTransactions
                                            ? `${summary.transaction_count} transaksi tercatat`
                                            : 'Belum ada transaksi pada hari ini'}
                                    </small>
                                </article>

                                <article className="stat-card">
                                    <span>Total pembayaran Lunas</span>
                                    <div className="stat-icon green">
                                        <Icon name="check" size={20} />
                                    </div>
                                    <strong>{formatRupiah(summary.paid_amount)}</strong>
                                    <small>
                                        {hasTransactions
                                            ? `${paidCount} transaksi lunas`
                                            : 'Belum ada transaksi pada hari ini'}
                                    </small>
                                </article>

                                <article className="stat-card">
                                    <span>Total pembayaran Belum Lunas</span>
                                    <div className="stat-icon amber">
                                        <Icon name="clock" size={20} />
                                    </div>
                                    <strong>{formatRupiah(summary.unpaid_amount)}</strong>
                                    <small>
                                        {hasTransactions
                                            ? `${unpaidCount} transaksi menunggu`
                                            : 'Belum ada transaksi pada hari ini'}
                                    </small>
                                </article>
                            </section>

                            <section className="dashboard-grid rekap-list">
                                <article className="card today-card">
                                    <div className="card-title-row">
                                        <h2>Transaksi hari ini</h2>
                                        <button
                                            type="button"
                                            className="text-button"
                                            onClick={() => router.visit('/transactions')}
                                        >
                                            Lihat semua
                                        </button>
                                    </div>

                                    {transactions.length > 0 ? (
                                        <div className="today-list">
                                            {transactions.map((transaction) => (
                                                <button
                                                    key={transaction.idTransaksi}
                                                    type="button"
                                                    className="today-row"
                                                    onClick={() =>
                                                        router.visit(
                                                            `/transactions/${transaction.idTransaksi}`,
                                                        )
                                                    }
                                                >
                                                    <span>
                                                        <b>{transaction.idTransaksi}</b>
                                                        <small>Meja {transaction.noMeja}</small>
                                                    </span>
                                                    <span>
                                                        <b>{formatRupiah(transaction.totalHarga)}</b>
                                                        <StatusBadge
                                                            status={transaction.statusPembayaran}
                                                        />
                                                    </span>
                                                </button>
                                            ))}
                                        </div>
                                    ) : (
                                        <EmptyState
                                            title="Belum ada transaksi pada hari ini"
                                            text="Informasi rekapitulasi akan muncul setelah ada transaksi hari ini."
                                        />
                                    )}

                                    <div className="today-total">
                                        <span>Total</span>
                                        <b>{formatRupiah(summary.total_amount)}</b>
                                    </div>
                                </article>
                            </section>
                        </>
                    )}
                </AppShell>
            )}

            <FlashToast success={flash.success} error={flash.error} />
        </>
    );
}
