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

const AUTO_PAID_REASON = 'Pembayaran diterima dan dikonfirmasi.';

const REVERSAL_REASONS = [
    'Pembayaran dibatalkan pelanggan',
    'Pembayaran belum diterima',
    'Salah konfirmasi pembayaran',
] as const;

const CUSTOM_REASON = 'custom';

export default function Payments({ auth, flash, errors, transactions, loadError }: PaymentsPageProps) {
    const [selected, setSelected] = useState<PaymentTransactionDisplay | null>(null);
    const [reversalReason, setReversalReason] = useState('');
    const [customReason, setCustomReason] = useState('');
    const [confirming, setConfirming] = useState(false);
    const [submitting, setSubmitting] = useState(false);

    const isMarkingPaid = selected?.payment_status === 'Belum Lunas';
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
            `/transactions/${selected.id}/payment`,
            { payment_status: targetStatus, reason: effectiveReason },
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
            }
        );
    };

    return (
        <>
            <Head title="Status Pembayaran | ELDU-SAJI" />

            <main className="min-h-screen bg-slate-100 p-4 sm:p-6">
                <section className="mx-auto flex max-w-6xl flex-col gap-6 rounded-2xl border border-slate-200 bg-white p-4 shadow-sm sm:rounded-3xl sm:p-8">
                    {auth.user && <AppNav user={auth.user} />}

                    <div>
                        <p className="text-sm font-semibold text-emerald-700">Halo, {auth.user?.name}</p>
                        <h1 className="mt-2 text-2xl font-bold text-slate-950 sm:text-3xl">Status Pembayaran</h1>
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
                        <>
                            <div className="hidden overflow-x-auto md:block">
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
                                                        className="min-h-11 rounded-xl border border-slate-300 px-4 py-2.5 text-sm font-semibold text-slate-700 transition hover:bg-slate-100 active:bg-slate-200"
                                                    >
                                                        Detail
                                                    </button>
                                                </td>
                                            </tr>
                                        ))}
                                    </tbody>
                                </table>
                            </div>

                            <div className="space-y-3 md:hidden">
                                {transactions.map((transaction) => (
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
                                        <p className="mt-3 text-lg font-bold text-slate-950">{formatRupiah(transaction.total_amount)}</p>
                                        <button
                                            type="button"
                                            onClick={() => openDetail(transaction)}
                                            className="mt-3 min-h-11 w-full rounded-xl border border-slate-300 px-4 py-2.5 text-sm font-semibold text-slate-700 transition hover:bg-slate-100 active:bg-slate-200"
                                        >
                                            Detail
                                        </button>
                                    </article>
                                ))}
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
                    aria-labelledby="payment-detail-title"
                >
                    <div className="h-full w-full max-w-2xl overflow-y-auto bg-white p-4 shadow-xl sm:h-auto sm:max-h-[90vh] sm:rounded-3xl sm:p-6">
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
                                className="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl text-slate-500 transition hover:bg-slate-100 active:bg-slate-200"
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

                            {isMarkingPaid ? (
                                <div className="mt-3 rounded-xl border border-emerald-200 bg-emerald-50 p-4">
                                    <p className="text-sm font-semibold text-emerald-900">Pembayaran sudah diterima?</p>
                                    <p className="mt-1 text-sm text-emerald-800">
                                        Status akan diubah menjadi <span className="font-semibold">Lunas</span>. Alasan standar{' '}
                                        <span className="font-semibold">“{AUTO_PAID_REASON}”</span> otomatis dicatat pada riwayat.
                                    </p>
                                </div>
                            ) : (
                                <div className="mt-3">
                                    <p className="text-sm font-semibold text-slate-700">Alasan pengembalian ke Belum Lunas</p>
                                    <div className="mt-2 space-y-2">
                                        {REVERSAL_REASONS.map((option) => (
                                            <label
                                                key={option}
                                                className={`flex cursor-pointer items-start gap-3 rounded-xl border px-4 py-3 transition ${
                                                    reversalReason === option
                                                        ? 'border-amber-400 bg-amber-50'
                                                        : 'border-slate-200 bg-white hover:bg-slate-50'
                                                }`}
                                            >
                                                <input
                                                    type="radio"
                                                    name="reversal-reason"
                                                    value={option}
                                                    checked={reversalReason === option}
                                                    onChange={() => setReversalReason(option)}
                                                    className="mt-0.5 accent-amber-600"
                                                />
                                                <span className="text-sm text-slate-700">{option}</span>
                                            </label>
                                        ))}

                                        <label
                                            className={`flex cursor-pointer items-start gap-3 rounded-xl border px-4 py-3 transition ${
                                                reversalReason === CUSTOM_REASON
                                                    ? 'border-amber-400 bg-amber-50'
                                                    : 'border-slate-200 bg-white hover:bg-slate-50'
                                            }`}
                                        >
                                            <input
                                                type="radio"
                                                name="reversal-reason"
                                                value={CUSTOM_REASON}
                                                checked={reversalReason === CUSTOM_REASON}
                                                onChange={() => setReversalReason(CUSTOM_REASON)}
                                                className="mt-0.5 accent-amber-600"
                                            />
                                            <span className="text-sm text-slate-700">Alasan lain</span>
                                        </label>

                                        {reversalReason === CUSTOM_REASON && (
                                            <div className="pl-7">
                                                <label htmlFor="payment-reason" className="mb-2 block text-sm font-semibold text-slate-700">
                                                    Tulis alasan
                                                </label>
                                                <textarea
                                                    id="payment-reason"
                                                    value={customReason}
                                                    onChange={(event) => setCustomReason(event.target.value)}
                                                    maxLength={255}
                                                    rows={3}
                                                    autoFocus
                                                    className="w-full rounded-xl border border-slate-300 px-4 py-2.5 text-slate-900 outline-none transition placeholder:text-slate-400 focus:border-amber-500 focus:ring-4 focus:ring-amber-100"
                                                    placeholder="Contoh: Pelanggan membatalkan pembayaran QR"
                                                />
                                                <p className="mt-1 text-xs text-slate-500">Minimal 5 karakter, maksimal 255 karakter.</p>
                                            </div>
                                        )}
                                    </div>
                                    <p className="mt-2 text-xs text-slate-500">
                                        Pilih satu alasan agar perubahan tetap dapat ditelusuri.
                                    </p>
                                </div>
                            )}

                            {errors.payment_status && <p className="mt-2 text-sm text-red-700">{errors.payment_status}</p>}
                            {errors.reason && <p className="mt-2 text-sm text-red-700">{errors.reason}</p>}

                            <div className="mt-4 flex flex-wrap justify-end gap-3">
                                <button
                                    type="button"
                                    onClick={closeDetail}
                                    className="min-h-11 rounded-xl border border-slate-300 px-4 py-2.5 text-sm font-semibold text-slate-700 transition hover:bg-slate-100 active:bg-slate-200"
                                >
                                    Batal
                                </button>
                                <button
                                    type="button"
                                    onClick={() => setConfirming(true)}
                                    disabled={!canSubmit}
                                    className={
                                        isMarkingPaid
                                            ? 'min-h-11 rounded-xl bg-emerald-700 px-5 py-2.5 text-sm font-semibold text-white shadow-lg shadow-emerald-700/20 transition hover:bg-emerald-800 active:scale-[0.98] disabled:cursor-not-allowed disabled:opacity-60'
                                            : 'min-h-11 rounded-xl bg-amber-600 px-5 py-2.5 text-sm font-semibold text-white shadow-lg shadow-amber-600/20 transition hover:bg-amber-700 active:scale-[0.98] disabled:cursor-not-allowed disabled:opacity-60'
                                    }
                                >
                                    {isMarkingPaid ? 'Tandai Lunas' : 'Kembalikan ke Belum Lunas'}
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
                    className="fixed inset-0 z-[60] flex size-full items-center justify-center bg-slate-900/50 p-4 sm:p-6"
                    role="dialog"
                    aria-modal="true"
                    aria-labelledby="payment-confirm-title"
                >
                    <div className="w-full max-w-sm rounded-2xl bg-white p-5 shadow-xl sm:rounded-3xl sm:p-6">
                        <h2 id="payment-confirm-title" className="text-lg font-bold text-slate-900">
                            {isMarkingPaid ? 'Konfirmasi pembayaran' : 'Konfirmasi pengembalian status'}
                        </h2>
                        <p className="mt-2 text-sm text-slate-600">
                            Ubah status <span className="font-semibold text-slate-900">{selected.code}</span> dari{' '}
                            <span className="font-semibold text-slate-900">{selected.payment_status}</span> menjadi{' '}
                            <span className="font-semibold text-slate-900">{targetStatus}</span>?
                        </p>
                        <p className="mt-2 rounded-xl bg-slate-50 px-3 py-2 text-sm text-slate-600">Alasan: {effectiveReason}</p>
                        <div className="mt-6 flex flex-wrap justify-end gap-3">
                            <button
                                type="button"
                                onClick={() => setConfirming(false)}
                                disabled={submitting}
                                className="min-h-11 rounded-xl border border-slate-300 px-4 py-2.5 text-sm font-semibold text-slate-700 transition hover:bg-slate-100 active:bg-slate-200"
                            >
                                Batal
                            </button>
                            <button
                                type="button"
                                onClick={submitStatusChange}
                                disabled={submitting}
                                className={
                                    isMarkingPaid
                                        ? 'min-h-11 rounded-xl bg-emerald-700 px-4 py-2.5 text-sm font-semibold text-white shadow-lg shadow-emerald-700/20 transition hover:bg-emerald-800 active:scale-[0.98] disabled:cursor-not-allowed disabled:opacity-60'
                                        : 'min-h-11 rounded-xl bg-amber-600 px-4 py-2.5 text-sm font-semibold text-white shadow-lg shadow-amber-600/20 transition hover:bg-amber-700 active:scale-[0.98] disabled:cursor-not-allowed disabled:opacity-60'
                                }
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
