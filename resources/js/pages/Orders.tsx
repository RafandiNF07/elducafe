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

function MenuThumb({ menu }: { menu: MenuItem }) {
    if (menu.image_url) {
        return <img src={menu.image_url} alt={`Foto ${menu.name}`} className="h-14 w-14 rounded-xl object-cover" />;
    }

    return (
        <span className="flex h-14 w-14 items-center justify-center rounded-xl bg-slate-100 text-2xl">
            {categoryEmoji[menu.category] ?? '🍽'}
        </span>
    );
}

function StatusBadge({ status }: { status: string }) {
    return (
        <span
            className={
                status === 'Lunas'
                    ? 'rounded-full bg-emerald-100 px-2.5 py-1 text-xs font-semibold text-emerald-800'
                    : 'rounded-full bg-amber-100 px-2.5 py-1 text-xs font-semibold text-amber-800'
            }
        >
            {status}
        </span>
    );
}

function QuantityStepper({
    menu,
    quantity,
    onChange,
}: {
    menu: MenuItem;
    quantity: number;
    onChange: (delta: number) => void;
}) {
    return (
        <div className="flex items-center gap-2">
            <button
                type="button"
                onClick={() => onChange(-1)}
                disabled={quantity === 0}
                className="flex h-11 w-11 items-center justify-center rounded-full border border-slate-300 text-lg font-bold text-slate-700 transition hover:bg-slate-100 active:scale-95 active:bg-slate-200 disabled:opacity-40"
                aria-label={`Kurangi jumlah ${menu.name}`}
            >
                −
            </button>
            <span className="w-10 text-center text-lg font-semibold text-slate-900">{quantity}</span>
            <button
                type="button"
                onClick={() => onChange(1)}
                className="flex h-11 w-11 items-center justify-center rounded-full border border-slate-300 text-lg font-bold text-slate-700 transition hover:bg-slate-100 active:scale-95 active:bg-slate-200"
                aria-label={`Tambah jumlah ${menu.name}`}
            >
                +
            </button>
        </div>
    );
}

export default function Orders({ auth, flash, errors, menus, transactions }: OrdersPageProps) {
    const [cart, setCart] = useState<CartEntry[]>([]);
    const [tableNumber, setTableNumber] = useState('');
    const [submitting, setSubmitting] = useState(false);
    const [confirmingPayNow, setConfirmingPayNow] = useState(false);
    const [updatingTableId, setUpdatingTableId] = useState<number | null>(null);
    const [newTableNumber, setNewTableNumber] = useState('');
    const [search, setSearch] = useState('');
    const [categoryFilter, setCategoryFilter] = useState<'Semua' | 'Makanan' | 'Minuman'>('Semua');

    const filteredMenus = menus.filter((menu) => {
        const matchesCategory = categoryFilter === 'Semua' || menu.category === categoryFilter;
        const matchesSearch = menu.name.toLowerCase().includes(search.trim().toLowerCase());

        return matchesCategory && matchesSearch;
    });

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

    const removeItem = (menuId: number) => {
        setCart((current) => current.filter((entry) => entry.menu.id !== menuId));
    };

    const total = cart.reduce((sum, entry) => sum + entry.menu.price * entry.quantity, 0);

    const orderError =
        errors.table_number ??
        errors.items ??
        Object.entries(errors).find(([key]) => key.startsWith('items.'))?.[1];

    const submitOrder = (payNow = false) => {
        if (submitting || cart.length === 0) {
            return;
        }

        setSubmitting(true);

        router.post(
            '/orders',
            {
                table_number: tableNumber,
                items: cart.map((entry) => ({ menu_id: entry.menu.id, quantity: entry.quantity })),
                pay_now: payNow,
            },
            {
                preserveScroll: true,
                preserveState: true,
                onSuccess: () => {
                    setCart([]);
                    setConfirmingPayNow(false);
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
            }
        );
    };

    return (
        <>
            <Head title="Pemesanan | ELDU-SAJI" />

            <main className="min-h-screen bg-slate-100 p-4 pb-56 sm:p-6 md:pb-6">
                <section className="mx-auto flex max-w-6xl flex-col gap-6 rounded-2xl border border-slate-200 bg-white p-4 shadow-sm sm:rounded-3xl sm:p-8">
                    {auth.user && <AppNav user={auth.user} />}

                    <div>
                        <p className="text-sm font-semibold text-emerald-700">Halo, {auth.user?.name}</p>
                        <h1 className="mt-2 text-2xl font-bold text-slate-950 sm:text-3xl">Pemesanan</h1>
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

                    <div className="grid gap-6 lg:grid-cols-3">
                        <div className="flex flex-col gap-4 lg:col-span-2">
                            <div className="flex flex-wrap items-center justify-between gap-4 lg:hidden">
                                <label htmlFor="order-table" className="flex flex-wrap items-center gap-2 text-sm font-semibold text-slate-700">
                                    Nomor Meja
                                    <input
                                        id="order-table"
                                        name="table_number"
                                        type="number"
                                        inputMode="numeric"
                                        min={1}
                                        step={1}
                                        required
                                        value={tableNumber}
                                        onChange={(event) => setTableNumber(event.target.value)}
                                        className="h-11 w-24 rounded-xl border border-slate-300 px-3 text-lg text-slate-900 outline-none transition placeholder:text-base placeholder:text-slate-400 focus:border-emerald-600 focus:ring-4 focus:ring-emerald-100"
                                        placeholder="5"
                                        aria-label="Nomor meja"
                                    />
                                </label>
                                <p className="text-sm font-semibold text-slate-600">Pilih menu yang dipesan</p>
                            </div>

                            <div className="flex flex-col gap-3 rounded-2xl border border-slate-200 bg-slate-50 p-3 sm:flex-row sm:items-center">
                                <input
                                    type="search"
                                    value={search}
                                    onChange={(event) => setSearch(event.target.value)}
                                    placeholder="Cari menu…"
                                    aria-label="Cari menu"
                                    className="h-11 w-full rounded-xl border border-slate-300 px-4 text-slate-900 outline-none transition placeholder:text-slate-400 focus:border-emerald-600 focus:ring-4 focus:ring-emerald-100 sm:max-w-xs"
                                />
                                <div className="grid grid-cols-3 gap-1 sm:flex">
                                    {(['Semua', 'Makanan', 'Minuman'] as const).map((category) => (
                                        <button
                                            key={category}
                                            type="button"
                                            onClick={() => setCategoryFilter(category)}
                                            aria-pressed={categoryFilter === category}
                                            className={
                                                categoryFilter === category
                                                    ? 'min-h-11 rounded-xl bg-emerald-700 px-3 py-2 text-sm font-semibold text-white'
                                                    : 'min-h-11 rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm font-semibold text-slate-700 transition hover:bg-slate-100 active:bg-slate-200'
                                            }
                                        >
                                            {category}
                                        </button>
                                    ))}
                                </div>
                            </div>

                            {menus.length === 0 ? (
                                <p className="py-8 text-center text-sm text-slate-500">
                                    Belum ada menu tersedia. Hubungi Owner untuk mengelola menu.
                                </p>
                            ) : filteredMenus.length === 0 ? (
                                <p className="py-8 text-center text-sm text-slate-500">
                                    Menu tidak ditemukan. Coba kata kunci atau kategori lain.
                                </p>
                            ) : (
                                <div className="grid gap-3 sm:grid-cols-2 xl:grid-cols-3">
                                    {filteredMenus.map((menu) => {
                                        const entry = cart.find((item) => item.menu.id === menu.id);
                                        const quantity = entry?.quantity ?? 0;

                                        return (
                                            <article key={menu.id} className="flex flex-col gap-3 rounded-2xl border border-slate-200 p-4">
                                                <div className="flex items-start gap-3">
                                                    <MenuThumb menu={menu} />
                                                    <div className="min-w-0 flex-1">
                                                        <p className="font-semibold text-slate-900">{menu.name}</p>
                                                        <div className="mt-1 flex flex-wrap items-center gap-2">
                                                            <span className="rounded-full bg-emerald-100 px-2.5 py-1 text-xs font-semibold text-emerald-800">
                                                                {menu.category}
                                                            </span>
                                                            <span className="text-sm text-slate-600">{formatRupiah(menu.price)}</span>
                                                        </div>
                                                    </div>
                                                </div>
                                                <div className="mt-auto flex items-center justify-between gap-3">
                                                    <QuantityStepper
                                                        menu={menu}
                                                        quantity={quantity}
                                                        onChange={(delta) => addItem(menu, delta)}
                                                    />
                                                    <p className="text-sm font-semibold text-emerald-700">
                                                        {quantity > 0 ? formatRupiah(menu.price * quantity) : '—'}
                                                    </p>
                                                </div>
                                            </article>
                                        );
                                    })}
                                </div>
                            )}
                        </div>

                        <aside className="hidden flex-col gap-4 self-start rounded-2xl border border-slate-200 bg-slate-50 p-4 lg:sticky lg:top-6 lg:flex">
                            <div>
                                <h2 className="text-lg font-bold text-slate-950">Pesanan</h2>
                                <label htmlFor="cart-table" className="mt-3 block text-sm font-semibold text-slate-700">
                                    Nomor Meja
                                </label>
                                <input
                                    id="cart-table"
                                    name="table_number"
                                    type="number"
                                    inputMode="numeric"
                                    min={1}
                                    step={1}
                                    required
                                    value={tableNumber}
                                    onChange={(event) => setTableNumber(event.target.value)}
                                    className="mt-1 h-11 w-full rounded-xl border border-slate-300 px-3 text-lg text-slate-900 outline-none transition placeholder:text-base placeholder:text-slate-400 focus:border-emerald-600 focus:ring-4 focus:ring-emerald-100"
                                    placeholder="5"
                                    aria-label="Nomor meja"
                                />
                            </div>

                            <div className="max-h-[40vh] space-y-2 overflow-y-auto pr-1">
                                {cart.length === 0 ? (
                                    <p className="rounded-xl border border-dashed border-slate-300 bg-white px-4 py-6 text-center text-sm text-slate-500">
                                        Belum ada menu dipilih.
                                    </p>
                                ) : (
                                    cart.map((entry) => (
                                        <div key={entry.menu.id} className="rounded-xl border border-slate-200 bg-white p-3">
                                            <div className="flex items-start justify-between gap-2">
                                                <p className="text-sm font-semibold text-slate-900">{entry.menu.name}</p>
                                                <p className="text-sm font-semibold text-emerald-700">
                                                    {formatRupiah(entry.menu.price * entry.quantity)}
                                                </p>
                                            </div>
                                            <div className="mt-2 flex items-center justify-between gap-2">
                                                <QuantityStepper
                                                    menu={entry.menu}
                                                    quantity={entry.quantity}
                                                    onChange={(delta) => addItem(entry.menu, delta)}
                                                />
                                                <button
                                                    type="button"
                                                    onClick={() => removeItem(entry.menu.id)}
                                                    className="min-h-11 rounded-xl px-3 text-sm font-semibold text-red-700 transition hover:bg-red-50 active:bg-red-100"
                                                >
                                                    Hapus
                                                </button>
                                            </div>
                                        </div>
                                    ))
                                )}
                            </div>

                            <div className="border-t border-slate-200 pt-3">
                                <p className="text-sm text-slate-600">
                                    Total pesanan ({cart.length} menu{cart.length === 1 ? '' : 's'})
                                </p>
                                <p className="text-2xl font-bold text-slate-950">{formatRupiah(total)}</p>
                            </div>

                            <div className="space-y-2">
                                <button
                                    type="button"
                                    onClick={() => setConfirmingPayNow(true)}
                                    disabled={cart.length === 0 || submitting}
                                    className="min-h-11 w-full rounded-xl bg-emerald-700 px-4 py-2.5 text-sm font-semibold text-white shadow-lg shadow-emerald-700/20 transition hover:bg-emerald-800 active:scale-[0.98] disabled:cursor-not-allowed disabled:opacity-60"
                                >
                                    Simpan &amp; Lunas
                                </button>
                                <div className="grid grid-cols-2 gap-2">
                                    <button
                                        type="button"
                                        onClick={() => setCart([])}
                                        disabled={cart.length === 0 || submitting}
                                        className="min-h-11 rounded-xl border border-slate-300 px-4 py-2.5 text-sm font-semibold text-slate-700 transition hover:bg-slate-100 active:scale-[0.98] active:bg-slate-200 disabled:opacity-40"
                                    >
                                        Batal
                                    </button>
                                    <button
                                        type="button"
                                        onClick={() => submitOrder(false)}
                                        disabled={cart.length === 0 || submitting}
                                        className="min-h-11 rounded-xl border border-emerald-700 px-4 py-2.5 text-sm font-semibold text-emerald-800 transition hover:bg-emerald-50 active:scale-[0.98] disabled:cursor-not-allowed disabled:opacity-60"
                                    >
                                        {submitting ? 'Menyimpan…' : 'Simpan'}
                                    </button>
                                </div>
                            </div>
                        </aside>
                    </div>

                    <div className="fixed inset-x-0 bottom-0 z-30 border-t border-slate-200 bg-white p-4 shadow-[0_-8px_24px_rgba(15,23,42,0.08)] md:static md:mt-0 md:rounded-2xl md:border md:bg-slate-50 md:p-4 md:shadow-none lg:hidden">
                        <div className="mx-auto flex max-w-6xl flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                            <div>
                                <p className="text-sm text-slate-600">
                                    Total pesanan ({cart.length} menu{cart.length === 1 ? '' : 's'})
                                </p>
                                <p className="text-2xl font-bold text-slate-950">{formatRupiah(total)}</p>
                            </div>
                            <div className="space-y-2 sm:flex sm:flex-wrap sm:items-center sm:gap-3">
                                <button
                                    type="button"
                                    onClick={() => setConfirmingPayNow(true)}
                                    disabled={cart.length === 0 || submitting}
                                    className="min-h-11 w-full rounded-xl bg-emerald-700 px-5 py-2.5 text-sm font-semibold text-white shadow-lg shadow-emerald-700/20 transition hover:bg-emerald-800 active:scale-[0.98] disabled:cursor-not-allowed disabled:opacity-60 sm:w-auto"
                                >
                                    Simpan &amp; Lunas
                                </button>
                                <div className="grid grid-cols-2 gap-2 sm:flex sm:gap-3">
                                    <button
                                        type="button"
                                        onClick={() => setCart([])}
                                        disabled={cart.length === 0 || submitting}
                                        className="min-h-11 rounded-xl border border-slate-300 px-4 py-2.5 text-sm font-semibold text-slate-700 transition hover:bg-slate-100 active:scale-[0.98] active:bg-slate-200 disabled:opacity-40"
                                    >
                                        Batal
                                    </button>
                                    <button
                                        type="button"
                                        onClick={() => submitOrder(false)}
                                        disabled={cart.length === 0 || submitting}
                                        className="min-h-11 rounded-xl border border-emerald-700 px-5 py-2.5 text-sm font-semibold text-emerald-800 transition hover:bg-emerald-50 active:scale-[0.98] disabled:cursor-not-allowed disabled:opacity-60"
                                    >
                                        {submitting ? 'Menyimpan…' : 'Simpan Pesanan'}
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                </section>

                {transactions.length > 0 && (
                    <section className="mx-auto mt-6 flex max-w-6xl flex-col gap-4 rounded-2xl border border-slate-200 bg-white p-4 shadow-sm sm:rounded-3xl sm:p-8">
                        <div>
                            <h2 className="text-xl font-bold text-slate-950">Transaksi Hari Ini</h2>
                            <p className="mt-1 text-sm text-slate-500">
                                Ubah nomor meja untuk pesanan yang sudah tersimpan (item, harga, dan total tidak berubah).
                            </p>
                        </div>

                        <div className="hidden overflow-x-auto md:block">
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
                                                <StatusBadge status={transaction.payment_status} />
                                            </td>
                                            <td className="px-4 py-3 text-right">
                                                {updatingTableId === transaction.id ? (
                                                    <div className="flex flex-wrap items-center justify-end gap-2">
                                                        <input
                                                            type="number"
                                                            inputMode="numeric"
                                                            min={1}
                                                            step={1}
                                                            required
                                                            autoFocus
                                                            value={newTableNumber}
                                                            onChange={(event) => setNewTableNumber(event.target.value)}
                                                            className="h-11 w-24 rounded-xl border border-slate-300 px-3 text-slate-900 outline-none transition focus:border-emerald-600 focus:ring-4 focus:ring-emerald-100"
                                                            placeholder="Meja baru"
                                                            aria-label={`Nomor meja baru untuk ${transaction.code}`}
                                                        />
                                                        {errors.table_number && (
                                                            <p className="w-full text-right text-xs text-red-700">{errors.table_number}</p>
                                                        )}
                                                        <button
                                                            type="button"
                                                            onClick={() => updateTable(transaction)}
                                                            disabled={newTableNumber === ''}
                                                            className="min-h-11 rounded-xl bg-emerald-700 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-emerald-800 active:scale-[0.98] disabled:cursor-not-allowed disabled:opacity-60"
                                                        >
                                                            Simpan
                                                        </button>
                                                        <button
                                                            type="button"
                                                            onClick={() => {
                                                                setUpdatingTableId(null);
                                                                setNewTableNumber('');
                                                            }}
                                                            className="min-h-11 rounded-xl border border-slate-300 px-4 py-2.5 text-sm font-semibold text-slate-700 transition hover:bg-slate-100 active:bg-slate-200"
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
                                                        className="min-h-11 rounded-xl border border-slate-300 px-4 py-2.5 text-sm font-semibold text-slate-700 transition hover:bg-slate-100 active:bg-slate-200"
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

                        <div className="space-y-3 md:hidden">
                            {transactions.map((transaction) => (
                                <article key={transaction.id} className="rounded-2xl border border-slate-200 p-4">
                                    <div className="flex items-start justify-between gap-3">
                                        <div>
                                            <p className="font-semibold text-slate-900">{transaction.code}</p>
                                            <p className="text-sm text-slate-500">Meja {transaction.table_number}</p>
                                        </div>
                                        <StatusBadge status={transaction.payment_status} />
                                    </div>
                                    <p className="mt-2 text-sm text-slate-700">
                                        {transaction.items
                                            .map((item) => `${item.quantity}× ${item.menu_name}`)
                                            .join(', ')}
                                    </p>
                                    <p className="mt-2 text-lg font-bold text-slate-950">
                                        {formatRupiah(transaction.total_amount)}
                                    </p>

                                    <div className="mt-3">
                                        {updatingTableId === transaction.id ? (
                                            <div className="space-y-2">
                                                <input
                                                    type="number"
                                                    inputMode="numeric"
                                                    min={1}
                                                    step={1}
                                                    required
                                                    autoFocus
                                                    value={newTableNumber}
                                                    onChange={(event) => setNewTableNumber(event.target.value)}
                                                    className="h-11 w-full rounded-xl border border-slate-300 px-3 text-slate-900 outline-none transition focus:border-emerald-600 focus:ring-4 focus:ring-emerald-100"
                                                    placeholder="Nomor meja baru"
                                                    aria-label={`Nomor meja baru untuk ${transaction.code}`}
                                                />
                                                {errors.table_number && (
                                                    <p className="text-sm text-red-700">{errors.table_number}</p>
                                                )}
                                                <div className="grid grid-cols-2 gap-2">
                                                    <button
                                                        type="button"
                                                        onClick={() => updateTable(transaction)}
                                                        disabled={newTableNumber === ''}
                                                        className="min-h-11 rounded-xl bg-emerald-700 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-emerald-800 active:scale-[0.98] disabled:cursor-not-allowed disabled:opacity-60"
                                                    >
                                                        Simpan
                                                    </button>
                                                    <button
                                                        type="button"
                                                        onClick={() => {
                                                            setUpdatingTableId(null);
                                                            setNewTableNumber('');
                                                        }}
                                                        className="min-h-11 rounded-xl border border-slate-300 px-4 py-2.5 text-sm font-semibold text-slate-700 transition hover:bg-slate-100 active:bg-slate-200"
                                                    >
                                                        Batal
                                                    </button>
                                                </div>
                                            </div>
                                        ) : (
                                            <button
                                                type="button"
                                                onClick={() => {
                                                    setUpdatingTableId(transaction.id);
                                                    setNewTableNumber('');
                                                }}
                                                className="min-h-11 w-full rounded-xl border border-slate-300 px-4 py-2.5 text-sm font-semibold text-slate-700 transition hover:bg-slate-100 active:bg-slate-200"
                                            >
                                                Ubah Meja
                                            </button>
                                        )}
                                    </div>
                                </article>
                            ))}
                        </div>
                    </section>
                )}
            </main>

            {confirmingPayNow && (
                <section
                    className="fixed inset-0 z-[60] flex size-full items-center justify-center bg-slate-900/50 p-4 sm:p-6"
                    role="dialog"
                    aria-modal="true"
                    aria-labelledby="pay-now-title"
                >
                    <div className="w-full max-w-sm rounded-2xl bg-white p-5 shadow-xl sm:rounded-3xl sm:p-6">
                        <h2 id="pay-now-title" className="text-lg font-bold text-slate-900">
                            Pembayaran sudah diterima?
                        </h2>
                        <p className="mt-2 text-sm text-slate-600">
                            Pesanan <span className="font-semibold text-slate-900">{cart.length} menu</span> untuk meja{' '}
                            <span className="font-semibold text-slate-900">{tableNumber || '—'}</span> akan disimpan dan
                            langsung ditandai <span className="font-semibold text-slate-900">Lunas</span>.
                        </p>
                        <p className="mt-2 text-lg font-bold text-slate-950">Total {formatRupiah(total)}</p>
                        {orderError && (
                            <p className="mt-2 rounded-xl bg-red-50 px-3 py-2 text-sm text-red-800" role="alert">
                                {orderError}
                            </p>
                        )}
                        <div className="mt-5 flex flex-col-reverse gap-2 sm:flex-row sm:justify-end sm:gap-3">
                            <button
                                type="button"
                                onClick={() => setConfirmingPayNow(false)}
                                disabled={submitting}
                                className="min-h-11 rounded-xl border border-slate-300 px-4 py-2.5 text-sm font-semibold text-slate-700 transition hover:bg-slate-100 active:bg-slate-200"
                            >
                                Batal
                            </button>
                            <button
                                type="button"
                                onClick={() => submitOrder(true)}
                                disabled={submitting || cart.length === 0}
                                className="min-h-11 rounded-xl bg-emerald-700 px-4 py-2.5 text-sm font-semibold text-white shadow-lg shadow-emerald-700/20 transition hover:bg-emerald-800 active:scale-[0.98] disabled:cursor-not-allowed disabled:opacity-60"
                            >
                                {submitting ? 'Menyimpan…' : 'Konfirmasi & Simpan'}
                            </button>
                        </div>
                    </div>
                </section>
            )}
        </>
    );
}
