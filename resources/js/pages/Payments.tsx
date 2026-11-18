import { Head, router } from '@inertiajs/react';
import { useState } from 'react';
import AppNav from '../components/AppNav';
import type { PaymentTransactionDisplay, PaymentsPageProps } from '../types';

const formatRupiah = (value: number): string =>
    `Rp${new Intl.NumberFormat('id-ID').format(value)}`;

const formatDate = (value: string): string =>
    new Date(`${value}T00:00:00`).toLocaleDateString('id-ID', {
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

const statusBadgeClass = (status: string): string =>
    status === 'Lunas'
        ? 'rounded-full bg-emerald-100 px-2.5 py-1 text-xs font-semibold text-emerald-800'
        : 'rounded-full bg-amber-100 px-2.5 py-1 text-xs font-semibold text-amber-800';

export default function Payments({ auth, flash, errors, transactions, loadError }: PaymentsPageProps) {
    const [selected, setSelected] = useState<PaymentTransactionDisplay | null>(null);
    const [targetStatus, setTargetStatus] = useState<'Belum Lunas' | 'Lunas'>('Lunas');
    const [reason, setReason] = useState('');
    const [confirming, setConfirming] = useState(false);
    const [submitting, setSubmitting] = useState(false);

    const openDetail = (transaction: PaymentTransactionDisplay) => {
        setSelected(transaction);
        setTargetStatus(transaction.payment_status === 'Lunas' ? 'Belum Lunas' : 'Lunas');
        setReason('');
        setConfirming(false);
    };

    const closeDetail = () => {
        if (submitting) {
            return;
        }

        setSelected(null);
        setConfirming(false);
        setReason('');
    };

    const submitStatusChange = () => {
        if (selected === null || submitting) {
            return;
        }

        setSubmitting(true);

        router.patch(
            `/transactions/${selected.id}/payment`,
            { payment_status: targetStatus, reason },
            {
                preserveScroll: true,
                preserveState: true,
                onSuccess: () => {
                    setSelected(null);
                    setConfirming(false);
                    setReason('');
                },
                onError: () => {
                    setConfirming(false);
                },
                onFinish: () => {
                    setSubmitting(false);
                },
            }
        );
    };

    const sameStatus = selected !== null && selected.payment_status === targetStatus;

    return (
        <>
            <Head title="Status Pembayaran | ELDU-SAJI" />

            <main className="min-h-screen bg-slate-100 p-6">
                <section className="mx-auto flex max-w-6xl flex-col gap-6 rounded-3xl border border-slate-200 bg-white p-8 shadow-sm">
                    {auth.user && <AppNav user={auth.user} />}

                    <div>
                        <p className="text-sm font-semibold text-emerald-700">Halo, {auth.user?.name}</p>
                        <h1 className="mt-2 text-3xl font-bold text-slate-950">Status Pembayaran</h1>
                        <p className="mt-2 text-sm text-slate-500">
                            Periksa pembayaran yang diterima, lalu ubah status transaksi menjadi Lunas atau kembalikan ke Belum Lunas dengan alasan.
                        </p>
                    </div>

                    {flash.success && (
                        <p className="rounded-xl bg-emerald-50 px-4 py-3 text-sm text-emerald-800" role="status">
                            {flash.success}
                        </p>
                    )}

                    {flash.error && (
                        <p className="rounded-xl bg-red-50 px-4 py-3 text-sm text-red-800" role="alert">
                            {flash.error}
                        </p>
                    )}

                    {loadError && (
                        <p className="rounded-xl bg-red-50 px-4 py-3 text-sm text-red-800" role="alert">
                            {loadError}
                        </p>
                    )}

                    {transactions.length === 0 ? (
                        loadError ? null : (
                            <p className="py-8 text-center text-sm text-slate-500">
                                Belum ada transaksi tersimpan. Catat pesanan terlebih dahulu di halaman Pemesanan.
                            </p>
                        )
                    ) : (
                        <div className="overflow-x-auto">
                            <table className="w-full text-sm">
                                <thead>
                                    <tr className="border-t border-slate-200 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">
                                        <th className="px-4 py-3">Kode</th>
                                        <th className="px-4 py-3">Tanggal</th>
                                        <th className="px-4 py-3">Meja</th>
                                        <th className="px-4 py-3">Total</th>
                                        <th className="px-4 py-3">Status</th>
                                        <th className="px-4 py-3 text-right">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody className="divide-y divide-slate-200">
                                    {transactions.map((transaction) => (
                                        <tr key={transaction.id}>
                                            <td className="px-4 py-3 font-semibold text-slate-900">{transaction.code}</td>
                                            <td className="px-4 py-3 text-slate-700">{formatDate(transaction.transaction_date)}</td>
                                            <td className="px-4 py-3 text-slate-700">Meja {transaction.table_number}</td>
                                            <td className="px-4 py-3 font-medium text-slate-900">{formatRupiah(transaction.total_amount)}</td>
                                            <td className="px-4 py-3">
                                                <span className={statusBadgeClass(transaction.payment_status)}>{transaction.payment_status}</span>
                                            </td>
                                            <td className="px-4 py-3 text-right">
                                                <button
                                                    type="button"
                                                    onClick={() => openDetail(transaction)}
                                                    className="rounded-xl border border-slate-300 px-3 py-1.5 text-xs font-semibold text-slate-700 transition hover:bg-slate-100"
                                                >
                                                    Detail
                                                </button>
                                            </td>
                                        </tr>
                                    ))}
                                </tbody>
                            </table>
                        </div>
                    )}
                </section>
            </main>

            {selected && (
                <section
                    className="fixed inset-0 z-50 flex size-full items-center justify-center bg-slate-900/40 p-6"
                    role="dialog"
                    aria-modal="true"
                    aria-labelledby="payment-detail-title"
                >
                    <div className="max-h-[90vh] w-full max-w-2xl overflow-y-auto rounded-3xl bg-white p-6 shadow-xl">
                        <div className="flex items-start justify-between gap-4">
                            <div>
                                <h2 id="payment-detail-title" className="text-xl font-bold text-slate-900">
                                    Detail {selected.code}
                                </h2>
                                <p className="mt-1 text-sm text-slate-500">
                                    Meja {selected.table_number} · {formatDate(selected.transaction_date)}
                                </p>
                            </div>
                            <button
                                type="button"
                                onClick={closeDetail}
                                className="rounded-xl p-2 text-slate-500 transition hover:bg-slate-100"
                                disabled={submitting}
                            >
                                <span className="sr-only">Tutup</span>
                                ✕
                            </button>
                        </div>

                        <div className="mt-4 flex flex-wrap items-center gap-3">
                            <span className={statusBadgeClass(selected.payment_status)}>{selected.payment_status}</span>
                            <span className="text-sm font-semibold text-slate-900">{formatRupiah(selected.total_amount)}</span>
                            {selected.creator && <span className="text-sm text-slate-500">Dicatat oleh {selected.creator}</span>}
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

                        <div className="mt-6 rounded-2xl border border-slate-200 bg-slate-50 p-4">
                            <h3 className="text-sm font-bold text-slate-900">Ubah Status Pembayaran</h3>
                            <div className="mt-3 grid gap-4 sm:grid-cols-2">
                                <div>
                                    <label htmlFor="payment-status" className="mb-2 block text-sm font-semibold text-slate-700">
                                        Status Baru
                                    </label>
                                    <select
                                        id="payment-status"
                                        value={targetStatus}
                                        onChange={(event) => setTargetStatus(event.target.value as 'Belum Lunas' | 'Lunas')}
                                        className="w-full rounded-xl border border-slate-300 px-4 py-2.5 text-slate-900 outline-none transition focus:border-emerald-600 focus:ring-4 focus:ring-emerald-100"
                                    >
                                        <option value="Lunas">Lunas</option>
                                        <option value="Belum Lunas">Belum Lunas</option>
                                    </select>
                                    {sameStatus && (
                                        <p className="mt-2 text-xs text-amber-700">
                                            Status ini sama dengan status saat ini. Pilih status lain.
                                        </p>
                                    )}
                                    {errors.payment_status && <p className="mt-2 text-sm text-red-700">{errors.payment_status}</p>}
                                </div>

                                <div>
                                    <label htmlFor="payment-reason" className="mb-2 block text-sm font-semibold text-slate-700">
                                        Alasan Perubahan
                                    </label>
                                    <textarea
                                        id="payment-reason"
                                        value={reason}
                                        onChange={(event) => setReason(event.target.value)}
                                        maxLength={255}
                                        rows={3}
                                        className="w-full rounded-xl border border-slate-300 px-4 py-2.5 text-slate-900 outline-none transition placeholder:text-slate-400 focus:border-emerald-600 focus:ring-4 focus:ring-emerald-100"
                                        placeholder="Contoh: Pembayaran tunai sudah diterima"
                                    />
                                    <p className="mt-1 text-xs text-slate-500">Minimal 5 karakter, maksimal 255 karakter.</p>
                                    {errors.reason && <p className="mt-1 text-sm text-red-700">{errors.reason}</p>}
                                </div>
                            </div>

                            <div className="mt-4 flex justify-end gap-3">
                                <button
                                    type="button"
                                    onClick={closeDetail}
                                    className="rounded-xl border border-slate-300 px-4 py-2.5 text-sm font-semibold text-slate-700 transition hover:bg-slate-100"
                                >
                                    Batal
                                </button>
                                <button
                                    type="button"
                                    onClick={() => setConfirming(true)}
                                    disabled={sameStatus || reason.trim().length < 5}
                                    className="rounded-xl bg-emerald-700 px-5 py-2.5 text-sm font-semibold text-white shadow-lg shadow-emerald-700/20 transition hover:bg-emerald-800 disabled:cursor-not-allowed disabled:opacity-60"
                                >
                                    Ubah Status
                                </button>
                            </div>
                        </div>

                        <div className="mt-6">
                            <h3 className="text-sm font-bold text-slate-900">Riwayat Perubahan Status</h3>
                            {selected.histories.length === 0 ? (
                                <p className="mt-2 text-sm text-slate-500">Belum ada perubahan status.</p>
                            ) : (
                                <ul className="mt-2 space-y-2">
                                    {selected.histories.map((history) => (
                                        <li key={history.id} className="rounded-xl border border-slate-200 px-4 py-3 text-sm">
                                            <p className="font-semibold text-slate-900">
                                                {history.from_status} → {history.to_status}
                                            </p>
                                            <p className="mt-1 text-slate-600">{history.reason}</p>
                                            <p className="mt-1 text-xs text-slate-500">
                                                {history.changed_by ?? 'Pengguna'} · {formatDateTime(history.created_at)}
                                            </p>
                                        </li>
                                    ))}
                                </ul>
                            )}
                        </div>
                    </div>
                </section>
            )}

            {selected && confirming && (
                <section
                    className="fixed inset-0 z-[60] flex size-full items-center justify-center bg-slate-900/50 p-6"
                    role="dialog"
                    aria-modal="true"
                    aria-labelledby="payment-confirm-title"
                >
                    <div className="w-full max-w-sm rounded-3xl bg-white p-6 shadow-xl">
                        <h2 id="payment-confirm-title" className="text-lg font-bold text-slate-900">Konfirmasi perubahan status</h2>
                        <p className="mt-2 text-sm text-slate-600">
                            Ubah status <span className="font-semibold text-slate-900">{selected.code}</span> dari{' '}
                            <span className="font-semibold text-slate-900">{selected.payment_status}</span> menjadi{' '}
                            <span className="font-semibold text-slate-900">{targetStatus}</span>?
                        </p>
                        <p className="mt-2 rounded-xl bg-slate-50 px-3 py-2 text-sm text-slate-600">Alasan: {reason}</p>
                        <div className="mt-6 flex justify-end gap-3">
                            <button
                                type="button"
                                onClick={() => setConfirming(false)}
                                disabled={submitting}
                                className="rounded-xl border border-slate-300 px-4 py-2.5 text-sm font-semibold text-slate-700 transition hover:bg-slate-100"
                            >
                                Batal
                            </button>
                            <button
                                type="button"
                                onClick={submitStatusChange}
                                disabled={submitting}
                                className="rounded-xl bg-emerald-700 px-4 py-2.5 text-sm font-semibold text-white shadow-lg shadow-emerald-700/20 transition hover:bg-emerald-800 disabled:cursor-not-allowed disabled:opacity-60"
                            >
                                {submitting ? 'Menyimpan…' : 'Konfirmasi'}
                            </button>
                        </div>
                    </div>
                </section>
            )}
        </>
    );
}
