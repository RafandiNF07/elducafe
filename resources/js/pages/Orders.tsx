import { Head, router } from '@inertiajs/react';
import { Calendar, Clock, Search, User } from 'lucide-react';
import { useEffect, useState } from 'react';
import AppShell from '../components/AppShell';
import FlashToast from '../components/FlashToast';
import { formatRupiah, fromCents, mulPrice } from '../money';
import type { MenuItem, OrdersPageProps, TransactionDisplay } from '../types';

const categoryEmoji: Record<string, string> = {
    Makanan: '🍱',
    Minuman: '🥤',
};

const formatDate = (date: Date): string =>
    date.toLocaleDateString('id-ID', {
        day: 'numeric',
        month: 'short',
        year: 'numeric',
    });

const formatTime = (date: Date): string =>
    `${date.toLocaleTimeString('id-ID', {
        hour: '2-digit',
        minute: '2-digit',
    })} WIB`;

interface CartEntry {
    menu: MenuItem;
    quantity: number;
}

function StatusBadge({ status }: { status: string }) {
    return (
        <span className={`badge ${status === 'Lunas' ? 'badge-green' : 'badge-orange'}`}>
            {status}
        </span>
    );
}

export default function Orders({ auth, flash, errors, menus, transactions }: OrdersPageProps) {
    const [cart, setCart] = useState<CartEntry[]>([]);
    const [tableNumber, setTableNumber] = useState('');
    const [submitting, setSubmitting] = useState(false);
    const [confirmingPayNow, setConfirmingPayNow] = useState(false);
    const [updatingTableId, setUpdatingTableId] = useState<string | null>(null);
    const [newTableNumber, setNewTableNumber] = useState('');
    const [search, setSearch] = useState('');
    const [categoryFilter, setCategoryFilter] = useState<'Semua' | 'Makanan' | 'Minuman'>('Semua');
    const [now, setNow] = useState(new Date());

    useEffect(() => {
        const timer = setInterval(() => setNow(new Date()), 1000);

        return () => clearInterval(timer);
    }, []);

    const filteredMenus = menus.filter((menu) => {
        const matchesCategory = categoryFilter === 'Semua' || menu.kategori === categoryFilter;
        const matchesSearch = menu.nama.toLowerCase().includes(search.trim().toLowerCase());

        return matchesCategory && matchesSearch;
    });

    const addItem = (menu: MenuItem, delta: number) => {
        setCart((current) => {
            const existing = current.find((entry) => entry.menu.idMenu === menu.idMenu);

            if (existing) {
                const next = existing.quantity + delta;

                if (next < 1) {
                    return current.filter((entry) => entry.menu.idMenu !== menu.idMenu);
                }

                return current.map((entry) =>
                    entry.menu.idMenu === menu.idMenu ? { ...entry, quantity: next } : entry,
                );
            }

            if (delta < 1) {
                return current;
            }

            return [...current, { menu, quantity: delta }];
        });
    };

    const removeItem = (menuId: number) => {
        setCart((current) => current.filter((entry) => entry.menu.idMenu !== menuId));
    };

    const total = cart.reduce((sum, entry) => sum + mulPrice(entry.menu.harga, entry.quantity), 0);

    const orderError =
        errors.noMeja ??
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
                noMeja: tableNumber,
                table_number: tableNumber,
                items: cart.map((entry) => ({
                    idMenu: entry.menu.idMenu,
                    menu_id: entry.menu.idMenu,
                    jumlah: entry.quantity,
                    quantity: entry.quantity,
                })),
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
            },
        );
    };

    const updateTable = (transaction: TransactionDisplay) => {
        if (newTableNumber === '') {
            return;
        }

        setUpdatingTableId(transaction.idTransaksi);

        router.patch(
            `/transactions/${transaction.idTransaksi}/table`,
            { noMeja: newTableNumber, table_number: newTableNumber },
            {
                preserveScroll: true,
                onSuccess: () => {
                    setUpdatingTableId(null);
                    setNewTableNumber('');
                },
            },
        );
    };

    return (
        <>
            <Head title="Pemesanan | ELDU-SAJI" />

            {auth.user && (
                <AppShell user={auth.user} active="pesanan">
                    <div id="pesanan-page">
                        <div className="menu-panel">
                            <div className="menu-search-row">
                                <div className="search-wrap" style={{ flex: 1 }}>
                                    <Search size={16} />
                                    <input
                                        className="search-input"
                                        type="search"
                                        value={search}
                                        onChange={(event) => setSearch(event.target.value)}
                                        placeholder="Cari menu makanan atau minuman..."
                                        aria-label="Cari menu"
                                    />
                                </div>
                                <div className="filter-tabs">
                                    {(['Semua', 'Makanan', 'Minuman'] as const).map((category) => (
                                        <button
                                            key={category}
                                            type="button"
                                            className={`filter-tab ${categoryFilter === category ? 'active' : ''}`}
                                            onClick={() => setCategoryFilter(category)}
                                            aria-pressed={categoryFilter === category}
                                        >
                                            {category}
                                        </button>
                                    ))}
                                </div>
                            </div>

                            {menus.length === 0 ? (
                                <div className="empty-state">
                                    <div className="empty-icon">🍽️</div>
                                    <p>
                                        Belum ada menu tersedia. Hubungi Owner untuk mengelola menu.
                                    </p>
                                </div>
                            ) : filteredMenus.length === 0 ? (
                                <div className="empty-state">
                                    <div className="empty-icon">🔍</div>
                                    <p>Menu tidak ditemukan. Coba kata kunci atau kategori lain.</p>
                                </div>
                            ) : (
                                <div className="menu-grid">
                                    {filteredMenus.map((menu) => {
                                        const entry = cart.find(
                                            (item) => item.menu.idMenu === menu.idMenu,
                                        );
                                        const quantity = entry?.quantity ?? 0;

                                        return (
                                            <div key={menu.idMenu} className="menu-card">
                                                <div
                                                    className="menu-card-img"
                                                    style={{
                                                        background:
                                                            menu.kategori === 'Makanan'
                                                                ? '#EEF2FF'
                                                                : '#E0F2FE',
                                                        color:
                                                            menu.kategori === 'Makanan'
                                                                ? '#2563EB'
                                                                : '#0284C7',
                                                        overflow: 'hidden',
                                                    }}
                                                >
                                                    <span style={{ fontSize: 38 }}>
                                                        {categoryEmoji[menu.kategori] ?? '🍽️'}
                                                    </span>
                                                </div>
                                                <div className="menu-card-body">
                                                    <div
                                                        style={{
                                                            flex: 1,
                                                            minWidth: 0,
                                                            paddingRight: 8,
                                                        }}
                                                    >
                                                        <div className="menu-card-name">
                                                            {menu.nama}
                                                        </div>
                                                        <div className="menu-card-price">
                                                            {formatRupiah(menu.harga)}
                                                        </div>
                                                    </div>
                                                    <div
                                                        style={{
                                                            display: 'flex',
                                                            alignItems: 'center',
                                                            gap: 6,
                                                        }}
                                                    >
                                                        {quantity > 0 && (
                                                            <>
                                                                <button
                                                                    type="button"
                                                                    className="qty-btn"
                                                                    onClick={() =>
                                                                        addItem(menu, -1)
                                                                    }
                                                                    aria-label={`Kurangi jumlah ${menu.nama}`}
                                                                >
                                                                    −
                                                                </button>
                                                                <span className="qty-num">
                                                                    {quantity}
                                                                </span>
                                                            </>
                                                        )}
                                                        <button
                                                            type="button"
                                                            className="menu-add-btn"
                                                            onClick={() => addItem(menu, 1)}
                                                            aria-label={`Tambah ${menu.nama}`}
                                                        >
                                                            +
                                                        </button>
                                                    </div>
                                                </div>
                                            </div>
                                        );
                                    })}
                                </div>
                            )}
                        </div>

                        <div className="order-panel">
                            <div className="order-panel-header">
                                <h3>Pesanan Baru</h3>
                                <span
                                    className={`order-status-badge ${cart.length === 0 ? 'saved' : ''}`}
                                >
                                    {cart.length === 0 ? 'Kosong' : 'Belum disimpan'}
                                </span>
                            </div>

                            <div className="order-meta-box">
                                <div className="order-meta-row">
                                    <span className="order-meta-label">
                                        <User
                                            size={13}
                                            style={{
                                                display: 'inline',
                                                marginRight: 4,
                                                verticalAlign: -1,
                                            }}
                                        />
                                        Kasir:
                                    </span>
                                    <span style={{ fontSize: 13, fontWeight: 600 }}>
                                        {auth.user.name}
                                    </span>
                                </div>
                                <div
                                    className="order-meta-row"
                                    style={{
                                        marginTop: 6,
                                        fontSize: 11.5,
                                        color: 'var(--gray-500)',
                                    }}
                                >
                                    <span
                                        style={{
                                            display: 'inline-flex',
                                            alignItems: 'center',
                                            gap: 4,
                                        }}
                                    >
                                        <Calendar size={13} color="#2563EB" />
                                        {formatDate(now)}
                                    </span>
                                    <span
                                        style={{
                                            display: 'inline-flex',
                                            alignItems: 'center',
                                            gap: 4,
                                        }}
                                    >
                                        <Clock size={13} color="#2563EB" />
                                        {formatTime(now)}
                                    </span>
                                </div>
                            </div>

                            <div className="table-row">
                                <span className="table-label">Nomor meja</span>
                                <input
                                    className="table-input"
                                    type="number"
                                    inputMode="numeric"
                                    min={1}
                                    step={1}
                                    required
                                    value={tableNumber}
                                    onChange={(event) => setTableNumber(event.target.value)}
                                    placeholder="Contoh: 1"
                                    aria-label="Nomor meja"
                                />
                            </div>

                            <div
                                className="order-items"
                                style={{ maxHeight: 220, overflowY: 'auto' }}
                            >
                                {cart.length === 0 ? (
                                    <div className="empty-order">
                                        Belum ada item. Tambahkan dari menu sebelah kiri.
                                    </div>
                                ) : (
                                    cart.map((entry) => (
                                        <div key={entry.menu.idMenu} className="order-item">
                                            <div className="order-item-top">
                                                <span className="order-item-name">
                                                    {entry.menu.nama}
                                                </span>
                                                <span className="order-item-total">
                                                    {formatRupiah(
                                                        fromCents(
                                                            mulPrice(
                                                                entry.menu.harga,
                                                                entry.quantity,
                                                            ),
                                                        ),
                                                    )}
                                                </span>
                                            </div>
                                            <div className="order-item-sub">
                                                {formatRupiah(entry.menu.harga)} per porsi
                                            </div>
                                            <div className="qty-row">
                                                <button
                                                    type="button"
                                                    className="qty-btn"
                                                    onClick={() => addItem(entry.menu, -1)}
                                                    aria-label={`Kurangi jumlah ${entry.menu.nama}`}
                                                >
                                                    −
                                                </button>
                                                <span className="qty-num">{entry.quantity}</span>
                                                <button
                                                    type="button"
                                                    className="qty-btn"
                                                    onClick={() => addItem(entry.menu, 1)}
                                                    aria-label={`Tambah jumlah ${entry.menu.nama}`}
                                                >
                                                    +
                                                </button>
                                                <button
                                                    type="button"
                                                    className="qty-delete"
                                                    onClick={() => removeItem(entry.menu.idMenu)}
                                                >
                                                    Hapus
                                                </button>
                                            </div>
                                        </div>
                                    ))
                                )}
                            </div>

                            <div className="order-total-row">
                                <span className="order-total-label">Total harga</span>
                                <span className="order-total-amount">
                                    {formatRupiah(fromCents(total))}
                                </span>
                            </div>

                            {orderError && <p className="field-error">{orderError}</p>}

                            <div className="order-actions">
                                <button
                                    type="button"
                                    className="btn-save-order"
                                    onClick={() => setConfirmingPayNow(true)}
                                    disabled={cart.length === 0 || submitting}
                                >
                                    Simpan &amp; Lunas
                                </button>
                                <button
                                    type="button"
                                    className="btn-secondary-order"
                                    onClick={() => submitOrder(false)}
                                    disabled={cart.length === 0 || submitting}
                                >
                                    {submitting ? 'Menyimpan…' : 'Simpan Pesanan'}
                                </button>
                                <button
                                    type="button"
                                    className="btn-cancel-order"
                                    onClick={() => setCart([])}
                                    disabled={cart.length === 0 || submitting}
                                >
                                    Batalkan Pesanan
                                </button>
                            </div>
                        </div>
                    </div>

                    <section className="card" style={{ margin: '0 20px 20px' }}>
                        <div className="page-header-row" style={{ marginBottom: 16 }}>
                            <div>
                                <h2 style={{ fontSize: 18, fontWeight: 800 }}>
                                    Transaksi Hari Ini
                                </h2>
                                <p style={{ fontSize: 13, color: 'var(--gray-500)' }}>
                                    Ubah nomor meja untuk pesanan yang sudah tersimpan. Item, harga,
                                    dan total tidak berubah.
                                </p>
                            </div>
                        </div>

                        {transactions.length === 0 ? (
                            <div className="empty-state">
                                <div className="empty-icon">🧾</div>
                                <p>Belum ada transaksi hari ini.</p>
                            </div>
                        ) : (
                            <div style={{ overflowX: 'auto' }}>
                                <table className="trx-table">
                                    <thead>
                                        <tr>
                                            <th>Kode</th>
                                            <th>Meja</th>
                                            <th>Rincian</th>
                                            <th>Total</th>
                                            <th>Status</th>
                                            <th style={{ textAlign: 'right' }}>Ubah Meja</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        {transactions.map((transaction) => (
                                            <tr key={transaction.idTransaksi}>
                                                <td>{transaction.idTransaksi}</td>
                                                <td>Meja {transaction.noMeja}</td>
                                                <td>
                                                    {transaction.detailTransaksi
                                                        .map(
                                                            (item) =>
                                                                `${item.jumlah}× ${item.nama ?? item.menu_name}`,
                                                        )
                                                        .join(', ')}
                                                </td>
                                                <td>{formatRupiah(transaction.totalHarga)}</td>
                                                <td>
                                                    <StatusBadge
                                                        status={transaction.statusPembayaran}
                                                    />
                                                </td>
                                                <td style={{ textAlign: 'right' }}>
                                                    {updatingTableId === transaction.idTransaksi ? (
                                                        <div
                                                            style={{
                                                                display: 'flex',
                                                                flexWrap: 'wrap',
                                                                alignItems: 'center',
                                                                justifyContent: 'flex-end',
                                                                gap: 6,
                                                            }}
                                                        >
                                                            <input
                                                                className="table-input"
                                                                type="number"
                                                                inputMode="numeric"
                                                                min={1}
                                                                step={1}
                                                                required
                                                                autoFocus
                                                                value={newTableNumber}
                                                                onChange={(event) =>
                                                                    setNewTableNumber(
                                                                        event.target.value,
                                                                    )
                                                                }
                                                                placeholder="Meja baru"
                                                                aria-label={`Nomor meja baru untuk ${transaction.idTransaksi}`}
                                                                style={{ width: 100, flex: 'none' }}
                                                            />
                                                            <button
                                                                type="button"
                                                                className="btn-ubah"
                                                                onClick={() =>
                                                                    updateTable(transaction)
                                                                }
                                                                disabled={newTableNumber === ''}
                                                            >
                                                                Simpan
                                                            </button>
                                                            <button
                                                                type="button"
                                                                className="btn-ubah"
                                                                onClick={() => {
                                                                    setUpdatingTableId(null);
                                                                    setNewTableNumber('');
                                                                }}
                                                            >
                                                                Batal
                                                            </button>
                                                        </div>
                                                    ) : (
                                                        <button
                                                            type="button"
                                                            className="btn-ubah"
                                                            onClick={() => {
                                                                setUpdatingTableId(
                                                                    transaction.idTransaksi,
                                                                );
                                                                setNewTableNumber('');
                                                            }}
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
                        )}
                    </section>
                </AppShell>
            )}

            {confirmingPayNow && (
                <div
                    className="modal-overlay"
                    role="dialog"
                    aria-modal="true"
                    aria-labelledby="pay-now-title"
                >
                    <div className="modal">
                        <h3 id="pay-now-title">Pembayaran sudah diterima?</h3>
                        <p style={{ fontSize: 14, color: 'var(--gray-600)', marginBottom: 12 }}>
                            Pesanan <strong>{cart.length} menu</strong> untuk meja{' '}
                            <strong>{tableNumber || '—'}</strong> akan disimpan dan langsung
                            ditandai <strong>Lunas</strong>.
                        </p>
                        <p style={{ fontSize: 18, fontWeight: 800, marginBottom: 12 }}>
                            Total {formatRupiah(fromCents(total))}
                        </p>
                        {orderError && <p className="field-error">{orderError}</p>}
                        <div className="modal-actions">
                            <button
                                type="button"
                                className="btn-cancel"
                                onClick={() => setConfirmingPayNow(false)}
                                disabled={submitting}
                            >
                                Batal
                            </button>
                            <button
                                type="button"
                                className="btn-save"
                                onClick={() => submitOrder(true)}
                                disabled={submitting || cart.length === 0}
                            >
                                {submitting ? 'Menyimpan…' : 'Konfirmasi & Simpan'}
                            </button>
                        </div>
                    </div>
                </div>
            )}

            <FlashToast success={flash.success} error={flash.error} />
        </>
    );
}
