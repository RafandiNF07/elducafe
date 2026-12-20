import { Head, router, usePage } from '@inertiajs/react';
import { useEffect, useState } from 'react';
import AppShell from '../components/AppShell';
import EmptyState from '../components/EmptyState';
import FlashToast from '../components/FlashToast';
import Icon from '../components/Icon';
import Segments from '../components/Segments';
import StatusBadge from '../components/StatusBadge';
import { formatRupiah } from '../money';
import type { MenuItem, OrderTransactionSummary, OrdersPageProps } from '../types';

type Category = 'Makanan' | 'Minuman';
type OrderTab = 'new' | 'saved';

interface CartEntry {
    menu: MenuItem;
    quantity: number;
}

const getCsrfHeaders = (): Record<string, string> => {
    const xsrfMatch = document.cookie.match(/(?:^|;\s*)XSRF-TOKEN=([^;]+)/);

    if (xsrfMatch?.[1]) {
        return { 'X-XSRF-TOKEN': decodeURIComponent(xsrfMatch[1]) };
    }

    const metaToken =
        document.querySelector<HTMLMetaElement>('meta[name="csrf-token"]')?.content ?? '';

    return metaToken !== '' ? { 'X-CSRF-TOKEN': metaToken } : {};
};

export default function HalamanPemesanan({
    auth,
    flash,
    errors,
    menus,
    transactions,
    selected,
}: OrdersPageProps) {
    const { url } = usePage();
    const onSavedDetail = selected !== null && selected !== undefined;
    const [search, setSearch] = useState('');
    const [categoryFilter, setCategoryFilter] = useState<'Semua' | Category>('Semua');
    const [cart, setCart] = useState<CartEntry[]>([]);
    const [tableNumber, setTableNumber] = useState('');
    const [tab, setTab] = useState<OrderTab>(selected ? 'saved' : 'new');
    const activeTab: OrderTab = onSavedDetail ? 'saved' : tab;
    const selectedSaved = onSavedDetail ? selected : null;
    const [newTableNumber, setNewTableNumber] = useState(
        selected ? String(selected.noMeja) : '',
    );
    const [tableFormFor, setTableFormFor] = useState<string | null>(
        selected ? selected.idTransaksi : null,
    );
    const [validationError, setValidationError] = useState<string | null>(null);
    const [submitting, setSubmitting] = useState(false);
    const [updatingTableSubmitting, setUpdatingTableSubmitting] = useState(false);

    const filteredMenus = menus.filter((menu) => {
        const matchesCategory = categoryFilter === 'Semua' || menu.kategori === categoryFilter;
        const matchesSearch = menu.nama.toLowerCase().includes(search.trim().toLowerCase());

        return matchesCategory && matchesSearch;
    });

    const cartKey = cart.map((entry) => `${entry.menu.idMenu}:${entry.quantity}`).join('|');
    const [preview, setPreview] = useState<{
        cartKey: string;
        rincian: { menu_id: number; subtotal: string }[];
        totalHarga: string;
    } | null>(null);
    const [previewError, setPreviewError] = useState<{
        cartKey: string;
        message: string;
        itemErrors: Record<number, string>;
    } | null>(null);

    useEffect(() => {
        if (cart.length === 0) {
            return;
        }

        let ignore = false;
        const controller = new AbortController();
        const timer = window.setTimeout(() => {
            fetch('/orders/preview', {
                method: 'POST',
                credentials: 'same-origin',
                headers: {
                    'Content-Type': 'application/json',
                    Accept: 'application/json',
                    ...getCsrfHeaders(),
                },
                body: JSON.stringify({
                    noMeja:
                        tableNumber.trim() !== '' && Number(tableNumber) >= 1
                            ? Number(tableNumber)
                            : null,
                    items: cart.map((entry) => ({
                        idMenu: entry.menu.idMenu,
                        jumlah: entry.quantity,
                    })),
                }),
                signal: controller.signal,
            })
                .then(async (response) => {
                    const data = await response.json().catch(() => null);

                    if (ignore) {
                        return;
                    }

                    if (!response.ok || data === null) {
                        const rawErrors =
                            data && typeof data.errors === 'object' && data.errors !== null
                                ? (data.errors as Record<string, string[]>)
                                : {};
                        const itemErrors: Record<number, string> = {};

                        for (const [key, messages] of Object.entries(rawErrors)) {
                            const match = key.match(/^items\.(\d+)\./);

                            if (match && messages[0]) {
                                const entry = cart[Number(match[1])];

                                if (entry) {
                                    itemErrors[entry.menu.idMenu] = messages[0];
                                }
                            }
                        }

                        const firstMessage =
                            Object.values(rawErrors)[0]?.[0] ??
                            (typeof data?.message === 'string'
                                ? data.message
                                : 'Jumlah pesanan tidak valid.');

                        setPreview(null);
                        setPreviewError({
                            cartKey,
                            message: firstMessage,
                            itemErrors,
                        });

                        return;
                    }

                    setPreviewError(null);
                    setPreview({
                        cartKey,
                        rincian: data.rincian,
                        totalHarga: data.totalHarga,
                    });
                })
                .catch(() => {
                    if (!ignore) {
                        setPreview(null);
                    }
                });
        }, 120);

        return () => {
            ignore = true;
            window.clearTimeout(timer);
            controller.abort();
        };
    }, [cart, cartKey, tableNumber]);

    const activePreviewError =
        cart.length > 0 && previewError?.cartKey === cartKey ? previewError : null;

    const serverSubtotalLabel = (entry: CartEntry): string => {
        if (activePreviewError?.itemErrors[entry.menu.idMenu] || entry.quantity < 1) {
            return formatRupiah('0.00');
        }

        const matched = preview?.rincian.find((item) => item.menu_id === entry.menu.idMenu);

        if (matched) {
            return formatRupiah(matched.subtotal);
        }

        return '…';
    };

    const serverTotalLabel = (): string => {
        if (cart.length === 0) {
            return formatRupiah('0.00');
        }

        if (activePreviewError !== null) {
            return '—';
        }

        if (preview !== null) {
            return formatRupiah(preview.totalHarga);
        }

        return 'Menghitung…';
    };

    const serverOrderError =
        errors.items ??
        Object.entries(errors).find(([key]) => key.startsWith('items.'))?.[1] ??
        null;
    const serverTableError = errors.noMeja ?? errors.table_number ?? null;

    const addItem = (menu: MenuItem) => {
        if (url.startsWith('/orders/')) {
            router.get('/orders', {}, { preserveScroll: true, preserveState: true });
        }

        setTab('new');
        setValidationError(null);
        setCart((current) => {
            const existing = current.find((entry) => entry.menu.idMenu === menu.idMenu);

            if (existing) {
                return current.map((entry) =>
                    entry.menu.idMenu === menu.idMenu
                        ? { ...entry, quantity: entry.quantity + 1 }
                        : entry,
                );
            }

            return [...current, { menu, quantity: 1 }];
        });
    };

    const setQuantity = (menuId: number, quantity: number) => {
        setValidationError(null);
        setCart((current) =>
            current.map((entry) =>
                entry.menu.idMenu === menuId
                    ? { ...entry, quantity: Number.isFinite(quantity) ? quantity : 0 }
                    : entry,
            ),
        );
    };

    const removeItem = (menuId: number) => {
        setValidationError(null);
        const next = cart.filter((entry) => entry.menu.idMenu !== menuId);
        setCart(next);

        if (next.length === 0) {
            setPreview(null);
            setPreviewError(null);
        }
    };

    const resetNewOrder = () => {
        setCart([]);
        setPreview(null);
        setPreviewError(null);
        setTableNumber('');
        setValidationError(null);
    };

    const submitOrder = () => {
        if (submitting) {
            return;
        }

        setValidationError(null);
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
            },
            {
                preserveScroll: true,
                preserveState: true,
                onSuccess: () => {
                    setCart([]);
                    setPreview(null);
                    setPreviewError(null);
                    setTableNumber('');
                    setValidationError(null);
                },
                onFinish: () => {
                    setSubmitting(false);
                },
            },
        );
    };

    const showSavedTab = () => {
        if (url.startsWith('/orders/')) {
            router.get('/orders', {}, { preserveScroll: true, preserveState: true });
        }
        setTab('saved');
        setNewTableNumber('');
        setValidationError(null);
    };

    const openSaved = (transaction: OrderTransactionSummary) => {
        setValidationError(null);
        router.get(
            `/orders/${transaction.idTransaksi}`,
            {},
            { preserveScroll: true, preserveState: true },
        );
    };

    const closeSaved = () => {
        setNewTableNumber('');
        setValidationError(null);
        setTab('new');
        router.get('/orders', {}, { preserveScroll: true, preserveState: true });
    };

    const saveTable = () => {
        if (!selectedSaved || updatingTableSubmitting) {
            return;
        }

        if (tableInputValue.trim() === '' || Number(tableInputValue) < 1) {
            setValidationError('Nomor meja wajib diisi dengan benar.');

            return;
        }

        setUpdatingTableSubmitting(true);
        setValidationError(null);

        router.patch(
            `/transactions/${selectedSaved.idTransaksi}/table`,
            { noMeja: tableInputValue, table_number: tableInputValue },
            {
                preserveScroll: true,
                preserveState: true,
                onFinish: () => {
                    setUpdatingTableSubmitting(false);
                },
            },
        );
    };

    const tableInputValue =
        selectedSaved && tableFormFor === selectedSaved.idTransaksi
            ? newTableNumber
            : selectedSaved
              ? String(selectedSaved.noMeja)
              : '';

    const tableError =
        validationError === 'Nomor meja wajib diisi dengan benar.' || Boolean(serverTableError);
    const orderError =
        validationError ?? activePreviewError?.message ?? serverOrderError ?? serverTableError;

    return (
        <>
            <Head title="Pemesanan | ELDU-SAJI" />

            {auth.user && (
                <AppShell user={auth.user} active="pesanan">
                    <div className="order-layout">
                        <section className="menu-picker">
                            <div className="picker-toolbar">
                                <div className="search-input">
                                    <Icon name="search" size={18} />
                                    <input
                                        value={search}
                                        onChange={(event) => setSearch(event.target.value)}
                                        placeholder="Cari menu"
                                        aria-label="Cari menu"
                                    />
                                </div>
                                <Segments
                                    value={categoryFilter}
                                    options={['Semua', 'Makanan', 'Minuman']}
                                    onChange={(value) =>
                                        setCategoryFilter(value as 'Semua' | Category)
                                    }
                                />
                            </div>

                            <div className="mt-[18px] grid auto-rows-fr grid-cols-2 gap-4 max-[560px]:gap-2.5 min-[1051px]:grid-cols-3">
                                {filteredMenus.map((menu) => (
                                    <article
                                        key={menu.idMenu}
                                        className="grid min-h-[80px] grid-cols-[minmax(0,1fr)_auto] content-center items-center gap-x-3 gap-y-0.5 rounded-2xl border border-(--line) bg-white px-4 py-3 max-[560px]:content-between max-[560px]:gap-x-1.5 max-[560px]:gap-y-1.5 max-[560px]:p-2.5"
                                    >
                                        <h3 className="text-sm leading-snug font-bold wrap-anywhere max-[560px]:col-span-2">
                                            {menu.nama}
                                        </h3>
                                        <p className="col-start-1 text-sm font-semibold wrap-anywhere text-(--blue-dark)">
                                            {formatRupiah(menu.harga)}
                                        </p>
                                        <button
                                            className="col-start-2 row-start-1 row-span-2 grid size-11 place-items-center rounded-[11px] bg-(--blue) text-white hover:bg-(--blue-dark) focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-(--blue-dark) max-[560px]:row-start-2 max-[560px]:row-span-1"
                                            type="button"
                                            onClick={() => addItem(menu)}
                                            aria-label={`Tambah ${menu.nama}`}
                                        >
                                            <Icon name="plus" size={20} />
                                        </button>
                                    </article>
                                ))}
                            </div>

                            {filteredMenus.length === 0 && (
                                <EmptyState
                                    title="Menu tidak ditemukan"
                                    text="Coba kata kunci atau kategori lain."
                                />
                            )}
                        </section>

                        <aside className="order-panel">
                            <div className="order-switch">
                                <button
                                    type="button"
                                    className={activeTab === 'new' ? 'active' : ''}
                                    onClick={() => {
                                        if (url.startsWith('/orders/')) {
                                            router.get(
                                                '/orders',
                                                {},
                                                { preserveScroll: true, preserveState: true },
                                            );
                                        }
                                        setTab('new');
                                        setValidationError(null);
                                    }}
                                >
                                    Pesanan Baru
                                </button>
                                <button
                                    type="button"
                                    className={activeTab === 'saved' ? 'active' : ''}
                                    onClick={showSavedTab}
                                >
                                    Tersimpan ({transactions.length})
                                </button>
                            </div>

                            {activeTab === 'new' ? (
                                <>
                                    <div className="order-title">
                                        <h2>Pesanan Baru</h2>
                                        <span>Belum disimpan</span>
                                    </div>

                                    {orderError && (
                                        <div className="alert error" role="alert">
                                            {orderError}
                                        </div>
                                    )}

                                    <label className="table-number">
                                        <span>Nomor meja</span>
                                        <input
                                            className={tableError ? 'invalid' : ''}
                                            inputMode="numeric"
                                            value={tableNumber}
                                            onChange={(event) => {
                                                setTableNumber(
                                                    event.target.value.replace(/\D/g, ''),
                                                );
                                                setValidationError(null);
                                            }}
                                            placeholder="Contoh: 5"
                                        />
                                    </label>

                                    <div className="cart-list">
                                        {cart.map((entry) => (
                                            <div key={entry.menu.idMenu} className="cart-item">
                                                <div>
                                                    <b>{entry.menu.nama}</b>
                                                    <small>
                                                        {formatRupiah(entry.menu.harga)} per porsi
                                                    </small>
                                                </div>
                                                <strong>{serverSubtotalLabel(entry)}</strong>
                                                <div className="quantity-control">
                                                    <button
                                                        type="button"
                                                        onClick={() =>
                                                            setQuantity(
                                                                entry.menu.idMenu,
                                                                entry.quantity - 1,
                                                            )
                                                        }
                                                        aria-label={`Kurangi jumlah ${entry.menu.nama}`}
                                                    >
                                                        <Icon name="minus" size={17} />
                                                    </button>
                                                    <input
                                                        aria-label={`Jumlah ${entry.menu.nama}`}
                                                        className={
                                                            entry.quantity < 1 ? 'invalid' : ''
                                                        }
                                                        type="number"
                                                        min="0"
                                                        value={entry.quantity}
                                                        onChange={(event) =>
                                                            setQuantity(
                                                                entry.menu.idMenu,
                                                                Number(event.target.value),
                                                            )
                                                        }
                                                    />
                                                    <button
                                                        type="button"
                                                        onClick={() =>
                                                            setQuantity(
                                                                entry.menu.idMenu,
                                                                entry.quantity + 1,
                                                            )
                                                        }
                                                        aria-label={`Tambah jumlah ${entry.menu.nama}`}
                                                    >
                                                        <Icon name="plus" size={17} />
                                                    </button>
                                                </div>
                                                <button
                                                    type="button"
                                                    className="remove-item"
                                                    onClick={() => removeItem(entry.menu.idMenu)}
                                                >
                                                    Hapus
                                                </button>
                                                {activePreviewError?.itemErrors[
                                                    entry.menu.idMenu
                                                ] && (
                                                    <span className="quantity-error">
                                                        {
                                                            activePreviewError.itemErrors[
                                                                entry.menu.idMenu
                                                            ]
                                                        }
                                                    </span>
                                                )}
                                            </div>
                                        ))}

                                        {cart.length === 0 && (
                                            <EmptyState
                                                title="Belum ada item"
                                                text="Pilih menu untuk memulai pesanan."
                                            />
                                        )}
                                    </div>

                                    <div className="order-footer">
                                        <div>
                                            <span>Total harga</span>
                                            <b>{serverTotalLabel()}</b>
                                        </div>
                                        <button
                                            type="button"
                                            className="primary"
                                            onClick={submitOrder}
                                            disabled={submitting}
                                        >
                                            {submitting ? 'Menyimpan…' : 'Simpan Pesanan'}
                                        </button>
                                        <button
                                            type="button"
                                            className="secondary"
                                            onClick={resetNewOrder}
                                            disabled={submitting}
                                        >
                                            Batalkan Pesanan
                                        </button>
                                    </div>
                                </>
                            ) : selectedSaved ? (
                                <>
                                    <div className="order-title">
                                        <div>
                                            <h2>{selectedSaved.idTransaksi}</h2>
                                            <small>Pesanan tersimpan</small>
                                        </div>
                                        <StatusBadge status={selectedSaved.statusPembayaran} />
                                    </div>

                                    {orderError && (
                                        <div className="alert error" role="alert">
                                            {orderError}
                                        </div>
                                    )}

                                    <label className="table-number">
                                        <span>Nomor meja</span>
                                        <input
                                            className={tableError ? 'invalid' : ''}
                                            inputMode="numeric"
                                            value={tableInputValue}
                                            onChange={(event) => {
                                                setNewTableNumber(
                                                    event.target.value.replace(/\D/g, ''),
                                                );
                                                setTableFormFor(selectedSaved.idTransaksi);
                                                setValidationError(null);
                                            }}
                                        />
                                    </label>

                                    <div className="cart-list saved">
                                        {(selectedSaved.detailTransaksi ?? []).map((item) => (
                                            <div key={item.idDetail} className="saved-item">
                                                <span>
                                                    <b>{item.nama ?? item.menu_name}</b>
                                                    <small>
                                                        {item.jumlah} x{' '}
                                                        {formatRupiah(item.hargaSatuan)}
                                                    </small>
                                                </span>
                                                <strong>{formatRupiah(item.subtotal)}</strong>
                                            </div>
                                        ))}
                                    </div>

                                    <div className="order-footer">
                                        <div>
                                            <span>Total harga</span>
                                            <b>{formatRupiah(selectedSaved.totalHarga)}</b>
                                        </div>
                                        <button
                                            type="button"
                                            className="primary"
                                            onClick={saveTable}
                                            disabled={updatingTableSubmitting}
                                        >
                                            {updatingTableSubmitting
                                                ? 'Menyimpan…'
                                                : 'Simpan Nomor Meja'}
                                        </button>
                                        <button
                                            type="button"
                                            className="secondary"
                                            onClick={closeSaved}
                                            disabled={updatingTableSubmitting}
                                        >
                                            Batal
                                        </button>
                                    </div>
                                </>
                            ) : (
                                <div className="saved-order-list">
                                    {transactions.map((transaction) => (
                                        <button
                                            key={transaction.idTransaksi}
                                            type="button"
                                            className="payment-card"
                                            onClick={() => openSaved(transaction)}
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

                                    {transactions.length === 0 && (
                                        <EmptyState
                                            title="Belum ada transaksi"
                                            text="Pesanan yang tersimpan hari ini akan tampil di sini."
                                        />
                                    )}
                                </div>
                            )}
                        </aside>
                    </div>
                </AppShell>
            )}

            <FlashToast success={flash.success} error={flash.error} />
        </>
    );
}
