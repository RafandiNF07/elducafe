import { Head, Link, router } from '@inertiajs/react';
import { useState } from 'react';
import AppNav from '../components/AppNav';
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

const statusBadgeClass = (status: string): string =>
    status === 'Lunas'
        ? 'rounded-full bg-emerald-100 px-2.5 py-1 text-xs font-semibold text-emerald-800'
        : 'rounded-full bg-amber-100 px-2.5 py-1 text-xs font-semibold text-amber-800';

const paginationLabel = (link: PaginationLink): string =>
    link.label
        .replace('&laquo; Previous', 'Sebelumnya')
        .replace('Next &raquo;', 'Berikutnya');

export default function Transactions({ auth, flash, transactions, filterDate, selected, loadError }: TransactionsPageProps) {
    const [dateInput, setDateInput] = useState(filterDate ?? '');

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

    return (
        <>
            <Head title="Riwayat Transaksi | ELDU-SAJI" />

            <main className="min-h-screen bg-slate-100 p-4 sm:p-6">
                <section className="mx-auto flex max-w-6xl flex-col gap-6 rounded-2xl border border-slate-200 bg-white p-4 shadow-sm sm:rounded-3xl sm:p-8">
                    {auth.user && <AppNav user={auth.user} />}

                    <div>
                        <p className="text-sm font-semibold text-emerald-700">Halo, {auth.user?.name}</p>
                        <h1 className="mt-2 text-2xl font-bold text-slate-950 sm:text-3xl">Riwayat Transaksi</h1>
                        <p className="mt-2 text-sm text-slate-500">
                            Daftar transaksi tersimpan beserta status pembayaran terbaru. Halaman ini bersifat baca-saja.
                        </p>
                    </div>

                    {flash.success && (
                        <p className="rounded-xl bg-emerald-50 px-4 py-3 text-sm text-emerald-800" role="status">
                            {flash.success}
                        </p>
                    )}

                    {loadError && (
                        <p className="rounded-xl bg-red-50 px-4 py-3 text-sm text-red-800" role="alert">
                            {loadError}
                        </p>
                    )}

                    <form
                        className="flex flex-col gap-3 rounded-2xl border border-slate-200 bg-slate-50 p-4 sm:flex-row sm:flex-wrap sm:items-end"
                        onSubmit={(event) => {
                            event.preventDefault();
                            applyFilter();
                        }}
                    >
                        <div className="w-full sm:w-auto">
                            <label htmlFor="history-date" className="mb-2 block text-sm font-semibold text-slate-700">
                                Filter Tanggal (opsional)
                            </label>
                            <input
                                id="history-date"
                                type="date"
                                value={dateInput}
                                onChange={(event) => setDateInput(event.target.value)}
                                className="h-11 w-full rounded-xl border border-slate-300 px-4 text-slate-900 outline-none transition focus:border-emerald-600 focus:ring-4 focus:ring-emerald-100 sm:w-auto"
                            />
                        </div>
                        <button
                            type="submit"
                            className="min-h-11 rounded-xl bg-emerald-700 px-4 py-2.5 text-sm font-semibold text-white shadow-lg shadow-emerald-700/20 transition hover:bg-emerald-800 active:scale-[0.98]"
                        >
                            Terapkan
                        </button>
                        <button
                            type="button"
                            onClick={clearFilter}
                            className="min-h-11 rounded-xl border border-slate-300 px-4 py-2.5 text-sm font-semibold text-slate-700 transition hover:bg-slate-100 active:bg-slate-200"
                        >
                            Tampilkan Semua
                        </button>
                    </form>

                    {transactions === null || transactions.data.length === 0 ? (
                        loadError ? null : (
                            <p className="py-8 text-center text-sm text-slate-500">
                                Belum terdapat riwayat transaksi.
                            </p>
                        )
                    ) : (
                        <>
                            <div className="hidden overflow-x-auto md:block">
                                <table className="w-full text-sm">
                                    <thead>
                                        <tr className="border-t border-slate-200 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">
                                            <th className="px-4 py-3">Kode</th>
                                            <th className="px-4 py-3">Tanggal</th>
                                            <th className="px-4 py-3">Meja</th>
                                            <th className="px-4 py-3">Rincian</th>
                                            <th className="px-4 py-3">Total</th>
                                            <th className="px-4 py-3">Status</th>
                                            <th className="px-4 py-3 text-right">Aksi</th>
                                        </tr>
                                    </thead>
                                    <tbody className="divide-y divide-slate-200">
                                        {transactions.data.map((transaction) => (
                                            <tr key={transaction.id}>
                                                <td className="px-4 py-3 font-semibold text-slate-900">{transaction.code}</td>
                                                <td className="px-4 py-3 text-slate-700">{formatDate(transaction.transaction_date)}</td>
                                                <td className="px-4 py-3 text-slate-700">Meja {transaction.table_number}</td>
                                                <td className="px-4 py-3 text-slate-700">
                                                    {transaction.items
                                                        .map((item) => `${item.quantity}× ${item.menu_name}`)
                                                        .join(', ')}
                                                </td>
                                                <td className="px-4 py-3 font-medium text-slate-900">{formatRupiah(transaction.total_amount)}</td>
                                                <td className="px-4 py-3">
                                                    <span className={statusBadgeClass(transaction.payment_status)}>{transaction.payment_status}</span>
                                                </td>
                                                <td className="px-4 py-3 text-right">
                                                    <Link
                                                        href={detailHref(transaction.id)}
                                                        preserveScroll
                                                        preserveState
                                                        className="inline-flex min-h-11 items-center rounded-xl border border-slate-300 px-4 py-2.5 text-sm font-semibold text-slate-700 transition hover:bg-slate-100 active:bg-slate-200"
                                                    >
                                                        Detail
                                                    </Link>
                                                </td>
                                            </tr>
                                        ))}
                                    </tbody>
                                </table>
                            </div>

                            <div className="space-y-3 md:hidden">
                                {transactions.data.map((transaction) => (
                                    <article key={transaction.id} className="rounded-2xl border border-slate-200 p-4">
                                        <div className="flex items-start justify-between gap-3">
                                            <div>
                                                <p className="font-semibold text-slate-900">{transaction.code}</p>
                                                <p className="text-sm text-slate-500">
                                                    Meja {transaction.table_number} · {formatDate(transaction.transaction_date)}
                                                </p>
                                            </div>
                                            <span className={statusBadgeClass(transaction.payment_status)}>{transaction.payment_status}</span>
                                        </div>
                                        <p className="mt-2 text-sm text-slate-700">
                                            {transaction.items
                                                .map((item) => `${item.quantity}× ${item.menu_name}`)
                                                .join(', ')}
                                        </p>
                                        <p className="mt-2 text-lg font-bold text-slate-950">
                                            {formatRupiah(transaction.total_amount)}
                                        </p>
                                        <Link
                                            href={detailHref(transaction.id)}
                                            preserveScroll
                                            preserveState
                                            className="mt-3 flex min-h-11 w-full items-center justify-center rounded-xl border border-slate-300 px-4 py-2.5 text-sm font-semibold text-slate-700 transition hover:bg-slate-100 active:bg-slate-200"
                                        >
                                            Detail
                                        </Link>
                                    </article>
                                ))}
                            </div>

                            <div className="flex flex-wrap items-center justify-between gap-3 text-sm text-slate-600">
                                <p>
                                    Menampilkan {transactions.from ?? 0}–{transactions.to ?? 0} dari {transactions.total} transaksi
                                </p>
                                {transactions.last_page > 1 && (
                                    <div className="flex flex-wrap gap-2">
                                        {transactions.links.map((link, index) =>
                                            link.url === null ? (
                                                <span
                                                    key={`${link.label}-${index}`}
                                                    className="inline-flex min-h-11 items-center rounded-xl border border-slate-200 px-4 py-2.5 text-sm font-semibold text-slate-400"
                                                >
                                                    {paginationLabel(link)}
                                                </span>
                                            ) : (
                                                <Link
                                                    key={`${link.label}-${index}`}
                                                    href={link.url}
                                                    preserveScroll
                                                    preserveState
                                                    className={
                                                        link.active
                                                            ? 'inline-flex min-h-11 items-center rounded-xl bg-emerald-700 px-4 py-2.5 text-sm font-semibold text-white'
                                                            : 'inline-flex min-h-11 items-center rounded-xl border border-slate-300 px-4 py-2.5 text-sm font-semibold text-slate-700 transition hover:bg-slate-100 active:bg-slate-200'
                                                    }
                                                >
                                                    {paginationLabel(link)}
                                                </Link>
                                            )
                                        )}
                                    </div>
                                )}
                            </div>
                        </>
                    )}
                </section>
            </main>

            {selected && (
                <section
                    className="fixed inset-0 z-50 flex size-full items-stretch justify-center bg-slate-900/40 p-0 sm:items-center sm:p-6"
                    role="dialog"
                    aria-modal="true"
                    aria-labelledby="transaction-detail-title"
                >
                    <div className="h-full w-full max-w-2xl overflow-y-auto bg-white p-4 shadow-xl sm:h-auto sm:max-h-[90vh] sm:rounded-3xl sm:p-6">
                        <div className="flex items-start justify-between gap-4">
                            <div>
                                <h2 id="transaction-detail-title" className="text-xl font-bold text-slate-900">
                                    Detail {selected.code}
                                </h2>
                                <p className="mt-1 text-sm text-slate-500">
                                    Meja {selected.table_number} · {formatDate(selected.transaction_date)}
                                </p>
                            </div>
                            <button
                                type="button"
                                onClick={closeDetail}
                                className="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl text-slate-500 transition hover:bg-slate-100 active:bg-slate-200"
                            >
                                <span className="sr-only">Tutup</span>
                                ✕
                            </button>
                        </div>

                        <div className="mt-4 flex flex-wrap items-center gap-3">
                            <span className={statusBadgeClass(selected.payment_status)}>{selected.payment_status}</span>
                            <span className="text-sm font-semibold text-slate-900">{formatRupiah(selected.total_amount)}</span>
                            <span className="text-sm text-slate-500">
                                {selected.creator ? `Dicatat oleh ${selected.creator}` : 'Pembuat tidak tercatat'}
                            </span>
                        </div>

                        <div className="mt-5 overflow-x-auto">
                            <table className="w-full text-sm">
                                <thead>
                                    <tr className="border-t border-slate-200 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">
                                        <th className="px-3 py-2">Menu</th>
                                        <th className="px-3 py-2">Harga</th>
                                        <th className="px-3 py-2">Jumlah</th>
                                        <th className="px-3 py-2 text-right">Subtotal</th>
                                    </tr>
                                </thead>
                                <tbody className="divide-y divide-slate-200">
                                    {selected.items.map((item) => (
                                        <tr key={item.id}>
                                            <td className="px-3 py-2 font-medium text-slate-900">{item.menu_name}</td>
                                            <td className="px-3 py-2 text-slate-700">{formatRupiah(item.unit_price)}</td>
                                            <td className="px-3 py-2 text-slate-700">{item.quantity}</td>
                                            <td className="px-3 py-2 text-right font-medium text-slate-900">{formatRupiah(item.subtotal)}</td>
                                        </tr>
                                    ))}
                                </tbody>
                            </table>
                        </div>

                        <div className="mt-4 flex flex-wrap items-center justify-between gap-2 border-t border-slate-200 pt-4">
                            <p className="text-sm text-slate-500">
                                Dicatat {formatDateTime(selected.created_at)}
                            </p>
                            <p className="text-lg font-bold text-slate-950">
                                Total {formatRupiah(selected.total_amount)}
                            </p>
                        </div>
                    </div>
                </section>
            )}
        </>
    );
}
