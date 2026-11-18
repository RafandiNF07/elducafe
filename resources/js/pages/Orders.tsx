import { Head, router } from '@inertiajs/react';
import { useState } from 'react';
import AppNav from '../components/AppNav';
import type { MenuItem, OrdersPageProps, TransactionDisplay } from '../types';

const categoryEmoji: Record<string, string> = {
    Makanan: '🍱',
    Minuman: '🥤',
};

const formatRupiah = (value: number): string =>
    `Rp${new Intl.NumberFormat('id-ID').format(value)}`;

interface CartEntry {
    menu: MenuItem;
    quantity: number;
}

export default function Orders({ auth, flash, errors, menus, transactions }: OrdersPageProps) {
    const [cart, setCart] = useState<CartEntry[]>([]);
    const [tableNumber, setTableNumber] = useState('');
    const [submitting, setSubmitting] = useState(false);
    const [updatingTableId, setUpdatingTableId] = useState<number | null>(null);
    const [newTableNumber, setNewTableNumber] = useState('');

    const addItem = (menu: MenuItem, delta: number) => {
        setCart((current) => {
            const existing = current.find((entry) => entry.menu.id === menu.id);

            if (existing) {
                const next = existing.quantity + delta;

                if (next < 1) {
                    return current.filter((entry) => entry.menu.id !== menu.id);
                }

                return current.map((entry) =>
                    entry.menu.id === menu.id ? { ...entry, quantity: next } : entry
                );
            }

            if (delta < 1) {
                return current;
            }

            return [...current, { menu, quantity: delta }];
        });
    };

    const total = cart.reduce((sum, entry) => sum + entry.menu.price * entry.quantity, 0);

    const submitOrder = () => {
        if (submitting || cart.length === 0) {
            return;
        }

        setSubmitting(true);

        router.post(
            '/orders',
            {
                table_number: tableNumber,
                items: cart.map((entry) => ({ menu_id: entry.menu.id, quantity: entry.quantity })),
            },
            {
                preserveScroll: true,
                onSuccess: () => {
                    setCart([]);
                },
                onFinish: () => {
                    setSubmitting(false);
                },
            }
        );
    };

    const updateTable = (transaction: TransactionDisplay) => {
        if (newTableNumber === '') {
            return;
        }

        setUpdatingTableId(transaction.id);

        router.patch(
            `/transactions/${transaction.id}/table`,
            { table_number: newTableNumber },
            {
                preserveScroll: true,
                onSuccess: () => {
                    setUpdatingTableId(null);
                    setNewTableNumber('');
                },
                onError: () => {
                    setUpdatingTableId(null);
                },
            }
        );
    };

    return (
        <>
            <Head title="Pemesanan | ELDU-SAJI" />

            <main className="min-h-screen bg-slate-100 p-6">
                <section className="mx-auto flex max-w-6xl flex-col gap-6 rounded-3xl border border-slate-200 bg-white p-8 shadow-sm">
                    {auth.user && <AppNav user={auth.user} />}

                    <div>
                        <p className="text-sm font-semibold text-emerald-700">Halo, {auth.user?.name}</p>
                        <h1 className="mt-2 text-3xl font-bold text-slate-950">Pemesanan</h1>
                        <p className="mt-2 text-sm text-slate-500">
                            Masukkan pesanan pelanggan, simpan sebagai transaksi, atau ubah nomor meja transaksi yang sudah tersimpan.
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

                    <div className="flex flex-wrap items-center justify-between gap-4">
                        <label htmlFor="order-table" className="flex items-center gap-2 text-sm font-semibold text-slate-700">
                            Nomor Meja
                            <input
                                id="order-table"
                                name="table_number"
                                type="number"
                                min={1}
                                step={1}
                                required
                                value={tableNumber}
                                onChange={(event) => setTableNumber(event.target.value)}
                                className="w-24 rounded-xl border border-slate-300 px-3 py-2 text-slate-900 outline-none transition placeholder:text-slate-400 focus:border-emerald-600 focus:ring-4 focus:ring-emerald-100"
                                placeholder="Contoh: 5"
                            />
                        </label>
                        <p className="text-sm font-semibold text-slate-600">Pilih menu yang dipesan</p>
                    </div>

                    {errors.table_number && (
                        <p className="rounded-xl bg-red-50 px-4 py-3 text-sm text-red-800" role="alert">
                            {errors.table_number}
                        </p>
                    )}
                    {errors.items && (
                        <p className="rounded-xl bg-red-50 px-4 py-3 text-sm text-red-800" role="alert">
                            {errors.items}
                        </p>
                    )}
                    {Object.entries(errors)
                        .filter(([key]) => key.startsWith('items.') && key !== 'items')
                        .map(([key, message]) => (
                            <p
                                key={key}
                                className="rounded-xl bg-red-50 px-4 py-3 text-sm text-red-800"
                                role="alert"
                            >
                                {message}
                            </p>
                        ))}

                    {menus.length === 0 ? (
                        <p className="py-8 text-center text-sm text-slate-500">
                            Belum ada menu tersedia. Hubungi Owner untuk mengelola menu.
                        </p>
                    ) : (
                        <div className="overflow-x-auto">
                            <table className="w-full text-sm">
                                <thead>
                                    <tr className="border-t border-slate-200 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">
                                        <th className="px-4 py-3">Foto</th>
                                        <th className="px-4 py-3">Nama Menu</th>
                                        <th className="px-4 py-3">Kategori</th>
                                        <th className="px-4 py-3">Harga</th>
                                        <th className="px-4 py-3">Jumlah</th>
                                        <th className="px-4 py-3 text-right">Subtotal</th>
                                    </tr>
                                </thead>
                                <tbody className="divide-y divide-slate-200">
                                    {menus.map((menu) => {
                                        const entry = cart.find((item) => item.menu.id === menu.id);
                                        const quantity = entry?.quantity ?? 0;

                                        return (
                                            <tr key={menu.id}>
                                                <td className="px-4 py-3">
                                                    {menu.image_url ? (
                                                        <img src={menu.image_url} alt={`Foto ${menu.name}`} className="h-12 w-12 rounded-lg object-cover" />
                                                    ) : (
                                                        <span className="flex h-12 w-12 items-center justify-center rounded-lg bg-slate-100 text-xl">
                                                            {categoryEmoji[menu.category] ?? '🍽'}
                                                        </span>
                                                    )}
                                                </td>
                                                <td className="px-4 py-3 font-semibold text-slate-900">{menu.name}</td>
                                                <td className="px-4 py-3">
                                                    <span className="rounded-full bg-emerald-100 px-2.5 py-1 text-xs font-semibold text-emerald-800">
                                                        {menu.category}
                                                    </span>
                                                </td>
                                                <td className="px-4 py-3 text-slate-700">{formatRupiah(menu.price)}</td>
                                                <td className="px-4 py-3">
                                                    <div className="flex items-center gap-2">
                                                        <button
                                                            type="button"
                                                            onClick={() => addItem(menu, -1)}
                                                            disabled={quantity === 0}
                                                            className="h-8 w-8 rounded-full border border-slate-300 text-base font-bold text-slate-700 transition hover:bg-slate-100 disabled:opacity-40"
                                                            aria-label={`Kurangi jumlah ${menu.name}`}
                                                        >
                                                            −
                                                        </button>
                                                        <span className="w-8 text-center font-semibold text-slate-900">{quantity}</span>
                                                        <button
                                                            type="button"
                                                            onClick={() => addItem(menu, 1)}
                                                            className="h-8 w-8 rounded-full border border-slate-300 text-base font-bold text-slate-700 transition hover:bg-slate-100"
                                                            aria-label={`Tambah jumlah ${menu.name}`}
                                                        >
                                                            +
                                                        </button>
                                                    </div>
                                                </td>
                                                <td className="px-4 py-3 text-right font-medium text-emerald-700">
                                                    {quantity > 0 ? formatRupiah(menu.price * quantity) : '—'}
                                                </td>
                                            </tr>
                                        );
                                    })}
                                </tbody>
                            </table>
                        </div>
                    )}

                    <div className="flex flex-wrap items-center justify-between gap-4 rounded-2xl border border-slate-200 bg-slate-50 px-5 py-4">
                        <div>
                            <p className="text-sm text-slate-600">
                                Total pesanan ({cart.length} menu{cart.length === 1 ? '' : 's'})
                            </p>
                            <p className="text-2xl font-bold text-slate-950">{formatRupiah(total)}</p>
                        </div>
                        <div className="flex flex-wrap gap-3">
                            <button
                                type="button"
                                onClick={() => setCart([])}
                                disabled={cart.length === 0 || submitting}
                                className="rounded-xl border border-slate-300 px-4 py-2.5 text-sm font-semibold text-slate-700 transition hover:bg-slate-100 disabled:opacity-40"
                            >
                                Batal
                            </button>
                            <button
                                type="button"
                                onClick={submitOrder}
                                disabled={cart.length === 0 || submitting}
                                className="rounded-xl bg-emerald-700 px-5 py-2.5 text-sm font-semibold text-white shadow-lg shadow-emerald-700/20 transition hover:bg-emerald-800 disabled:cursor-not-allowed disabled:opacity-60"
                            >
                                {submitting ? 'Menyimpan…' : 'Simpan Pesanan'}
                            </button>
                        </div>
                    </div>
                </section>

                {transactions.length > 0 && (
                    <section className="mx-auto mt-6 flex max-w-6xl flex-col gap-4 rounded-3xl border border-slate-200 bg-white p-8 shadow-sm">
                        <div>
                            <h2 className="text-xl font-bold text-slate-950">Transaksi Hari Ini</h2>
                            <p className="mt-1 text-sm text-slate-500">
                                Ubah nomor meja untuk pesanan yang sudah tersimpan (item, harga, dan total tidak berubah).
                            </p>
                        </div>

                        <div className="overflow-x-auto">
                            <table className="w-full text-sm">
                                <thead>
                                    <tr className="border-t border-slate-200 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">
                                        <th className="px-4 py-3">Kode</th>
                                        <th className="px-4 py-3">Meja</th>
                                        <th className="px-4 py-3">Rincian</th>
                                        <th className="px-4 py-3">Total</th>
                                        <th className="px-4 py-3">Status</th>
                                        <th className="px-4 py-3 text-right">Ubah Meja</th>
                                    </tr>
                                </thead>
                                <tbody className="divide-y divide-slate-200">
                                    {transactions.map((transaction) => (
                                        <tr key={transaction.id}>
                                            <td className="px-4 py-3 font-semibold text-slate-900">{transaction.code}</td>
                                            <td className="px-4 py-3 text-slate-700">Meja {transaction.table_number}</td>
                                            <td className="px-4 py-3 text-slate-700">
                                                {transaction.items
                                                    .map((item) => `${item.quantity}× ${item.menu_name}`)
                                                    .join(', ')}
                                            </td>
                                            <td className="px-4 py-3 font-medium text-slate-900">
                                                {formatRupiah(transaction.total_amount)}
                                            </td>
                                            <td className="px-4 py-3">
                                                <span
                                                    className={
                                                        transaction.payment_status === 'Lunas'
                                                            ? 'rounded-full bg-emerald-100 px-2.5 py-1 text-xs font-semibold text-emerald-800'
                                                            : 'rounded-full bg-amber-100 px-2.5 py-1 text-xs font-semibold text-amber-800'
                                                    }
                                                >
                                                    {transaction.payment_status}
                                                </span>
                                            </td>
                                            <td className="px-4 py-3 text-right">
                                                {updatingTableId === transaction.id ? (
                                                    <div className="flex items-center justify-end gap-2">
                                                        <input
                                                            type="number"
                                                            min={1}
                                                            step={1}
                                                            required
                                                            autoFocus
                                                            value={newTableNumber}
                                                            onChange={(event) => setNewTableNumber(event.target.value)}
                                                            className="w-20 rounded-xl border border-slate-300 px-3 py-1.5 text-slate-900 outline-none transition focus:border-emerald-600 focus:ring-4 focus:ring-emerald-100"
                                                            placeholder="Meja baru"
                                                            aria-label={`Nomor meja baru untuk ${transaction.code}`}
                                                        />
                                                        {errors[`transactions.${transaction.id}.table_number`] && (
                                                            <p className="text-xs text-red-700">
                                                                {errors[`transactions.${transaction.id}.table_number`]}
                                                            </p>
                                                        )}
                                                        <button
                                                            type="button"
                                                            onClick={() => updateTable(transaction)}
                                                            disabled={newTableNumber === ''}
                                                            className="rounded-xl bg-emerald-700 px-3 py-1.5 text-xs font-semibold text-white transition hover:bg-emerald-800 disabled:cursor-not-allowed disabled:opacity-60"
                                                        >
                                                            Simpan
                                                        </button>
                                                        <button
                                                            type="button"
                                                            onClick={() => {
                                                                setUpdatingTableId(null);
                                                                setNewTableNumber('');
                                                            }}
                                                            className="rounded-xl border border-slate-300 px-3 py-1.5 text-xs font-semibold text-slate-700 transition hover:bg-slate-100"
                                                        >
                                                            Batal
                                                        </button>
                                                    </div>
                                                ) : (
                                                    <button
                                                        type="button"
                                                        onClick={() => {
                                                            setUpdatingTableId(transaction.id);
                                                            setNewTableNumber('');
                                                        }}
                                                        className="rounded-xl border border-slate-300 px-3 py-1.5 text-xs font-semibold text-slate-700 transition hover:bg-slate-100"
                                                    >
                                                        Ubah
                                                    </button>
                                                )}
                                            </td>
                                        </tr>
                                    ))}
                                </tbody>
                            </table>
                        </div>
                    </section>
                )}
            </main>
        </>
    );
}
