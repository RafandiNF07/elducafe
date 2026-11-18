import { Head, router, useForm } from '@inertiajs/react';
import { useState } from 'react';
import AppNav from '../components/AppNav';
import type { SharedProps } from '../types';

interface MenuItem {
    id: number;
    name: string;
    price: number;
    category: string;
    description: string | null;
    image_path: string | null;
    image_url: string | null;
    created_at: string | null;
    updated_at: string | null;
}

interface MenusProps extends SharedProps {
    menus: MenuItem[];
    editing?: MenuItem | null;
}

const categoryLabels: Record<string, string> = {
    Makanan: 'Makanan',
    Minuman: 'Minuman',
};

const categoryEmoji: Record<string, string> = {
    Makanan: '🍱',
    Minuman: '🥤',
};

const formatRupiah = (value: number): string =>
    `Rp${new Intl.NumberFormat('id-ID').format(value)}`;

function MenuImage({ imageUrl, category }: { imageUrl: string | null; category: string }) {
    if (imageUrl) {
        return <img src={imageUrl} alt={`Foto ${category}`} className="h-12 w-12 rounded-lg object-cover" />;
    }

    return (
        <span className="flex h-12 w-12 items-center justify-center rounded-lg bg-slate-100 text-xl">
            {categoryEmoji[category] ?? '🍽'}
        </span>
    );
}

export default function Menus({ auth, flash, errors, menus, editing }: MenusProps) {
    const [modal, setModal] = useState<'create' | 'edit' | null>(editing ? 'edit' : null);
    const [menuBeingEdited, setMenuBeingEdited] = useState<MenuItem | null>(editing ?? null);
    const [menuToDelete, setMenuToDelete] = useState<MenuItem | null>(null);
    const [search, setSearch] = useState('');
    const [categoryFilter, setCategoryFilter] = useState<'Semua' | 'Makanan' | 'Minuman'>('Semua');

    const filteredMenus = menus.filter((menu) => {
        const matchesCategory = categoryFilter === 'Semua' || menu.category === categoryFilter;
        const matchesSearch = menu.name.toLowerCase().includes(search.trim().toLowerCase());

        return matchesCategory && matchesSearch;
    });

    const form = useForm({
        name: editing?.name ?? '',
        price: editing ? String(editing.price) : '',
        category: editing?.category ?? 'Makanan',
        description: editing?.description ?? '',
        image: null as File | null,
    });

    const openCreate = () => {
        setMenuBeingEdited(null);
        setModal('create');
        form.setData({
            name: '',
            price: '',
            category: 'Makanan',
            description: '',
            image: null,
        });
        form.clearErrors();
    };

    const openEdit = (menu: MenuItem) => {
        setMenuBeingEdited(menu);
        setModal('edit');
        form.setData({
            name: menu.name,
            price: String(menu.price),
            category: menu.category,
            description: menu.description ?? '',
            image: null,
        });
        form.clearErrors();
    };

    const closeModal = () => {
        if (editing) {
            router.get('/menus', {}, { preserveScroll: true });

            return;
        }

        setModal(null);
        setMenuBeingEdited(null);
    };

    const submitCreate = () => {
        if (modal === 'edit' && menuBeingEdited) {
            form.put(`/menus/${menuBeingEdited.id}`, {
                preserveState: true,
                onSuccess: () => {
                    setModal(null);
                    setMenuBeingEdited(null);
                },
            });

            return;
        }

        form.post('/menus', {
            preserveState: true,
            onSuccess: () => {
                closeModal();
            },
        });
    };

    const submitDelete = () => {
        if (menuToDelete) {
            router.delete(`/menus/${menuToDelete.id}`, {
                preserveState: true,
                onSuccess: () => {
                    setMenuToDelete(null);
                },
            });
        }
    };

    return (
        <>
            <Head title={`Kelola Menu | ELDU-SAJI`} />

            <main className="min-h-screen bg-slate-100 p-4 sm:p-6">
                <section className="mx-auto flex max-w-6xl flex-col gap-6 rounded-2xl border border-slate-200 bg-white p-4 shadow-sm sm:rounded-3xl sm:p-8">
                    {auth.user && <AppNav user={auth.user} />}

                    <div>
                        <p className="text-sm font-semibold text-emerald-700">Halo, {auth.user?.name}</p>
                        <h1 className="mt-2 text-2xl font-bold text-slate-950 sm:text-3xl">Kelola Menu</h1>
                        <p className="mt-2 text-sm text-slate-500">
                            Tambah, ubah, atau hapus menu makanan dan minuman.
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
                        <p className="text-sm font-semibold text-slate-600">
                            Menu ({filteredMenus.length}
                            {filteredMenus.length !== menus.length ? ` dari ${menus.length}` : ''})
                        </p>
                        <button
                            type="button"
                            onClick={openCreate}
                            className="min-h-11 rounded-xl bg-emerald-700 px-5 py-2.5 text-sm font-semibold text-white shadow-lg shadow-emerald-700/20 transition hover:bg-emerald-800 active:scale-[0.98]"
                        >
                            Tambah Menu
                        </button>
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
                            Belum ada menu. Klik tombol "Tambah Menu" untuk membuat menu pertama.
                        </p>
                    ) : filteredMenus.length === 0 ? (
                        <p className="py-8 text-center text-sm text-slate-500">
                            Menu tidak ditemukan. Coba kata kunci atau kategori lain.
                        </p>
                    ) : (
                        <>
                            <div className="hidden overflow-x-auto md:block">
                                <table className="w-full text-sm">
                                    <thead>
                                        <tr className="border-t border-slate-200 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">
                                            <th className="px-4 py-3">Foto</th>
                                            <th className="px-4 py-3">Nama Menu</th>
                                            <th className="px-4 py-3">Kategori</th>
                                            <th className="px-4 py-3">Harga</th>
                                            <th className="px-4 py-3 text-right">Aksi</th>
                                        </tr>
                                    </thead>
                                    <tbody className="divide-y divide-slate-200">
                                        {filteredMenus.map((menu) => (
                                            <tr key={menu.id}>
                                                <td className="px-4 py-3">
                                                    <MenuImage imageUrl={menu.image_url} category={menu.category} />
                                                </td>
                                                <td className="px-4 py-3 font-semibold text-slate-900">{menu.name}</td>
                                                <td className="px-4 py-3">
                                                    <span className="rounded-full bg-emerald-100 px-2.5 py-1 text-xs font-semibold text-emerald-800">
                                                        {categoryLabels[menu.category] ?? menu.category}
                                                    </span>
                                                </td>
                                                <td className="px-4 py-3 text-slate-700">{formatRupiah(menu.price)}</td>
                                                <td className="px-4 py-3 text-right">
                                                    <div className="flex justify-end gap-2">
                                                        <button
                                                            type="button"
                                                            onClick={() => openEdit(menu)}
                                                            className="min-h-11 rounded-xl border border-slate-300 px-4 py-2.5 text-sm font-semibold text-slate-700 transition hover:bg-slate-100 active:bg-slate-200"
                                                        >
                                                            Edit
                                                        </button>
                                                        <button
                                                            type="button"
                                                            onClick={() => setMenuToDelete(menu)}
                                                            className="min-h-11 rounded-xl border border-red-200 px-4 py-2.5 text-sm font-semibold text-red-700 transition hover:bg-red-50 active:bg-red-100"
                                                        >
                                                            Hapus
                                                        </button>
                                                    </div>
                                                </td>
                                            </tr>
                                        ))}
                                    </tbody>
                                </table>
                            </div>

                            <div className="space-y-3 md:hidden">
                                {filteredMenus.map((menu) => (
                                    <article key={menu.id} className="rounded-2xl border border-slate-200 p-4">
                                        <div className="flex items-start gap-3">
                                            <MenuImage imageUrl={menu.image_url} category={menu.category} />
                                            <div className="min-w-0 flex-1">
                                                <p className="font-semibold text-slate-900">{menu.name}</p>
                                                <div className="mt-1 flex flex-wrap items-center gap-2">
                                                    <span className="rounded-full bg-emerald-100 px-2.5 py-1 text-xs font-semibold text-emerald-800">
                                                        {categoryLabels[menu.category] ?? menu.category}
                                                    </span>
                                                    <span className="text-sm text-slate-600">{formatRupiah(menu.price)}</span>
                                                </div>
                                            </div>
                                        </div>
                                        <div className="mt-3 grid grid-cols-2 gap-2">
                                            <button
                                                type="button"
                                                onClick={() => openEdit(menu)}
                                                className="min-h-11 rounded-xl border border-slate-300 px-4 py-2.5 text-sm font-semibold text-slate-700 transition hover:bg-slate-100 active:bg-slate-200"
                                            >
                                                Edit
                                            </button>
                                            <button
                                                type="button"
                                                onClick={() => setMenuToDelete(menu)}
                                                className="min-h-11 rounded-xl border border-red-200 px-4 py-2.5 text-sm font-semibold text-red-700 transition hover:bg-red-50 active:bg-red-100"
                                            >
                                                Hapus
                                            </button>
                                        </div>
                                    </article>
                                ))}
                            </div>
                        </>
                    )}
                </section>
            </main>

            {modal !== null && (
                <section
                    className="fixed inset-0 z-50 flex size-full items-stretch justify-center bg-slate-900/40 p-0 sm:items-center sm:p-6"
                    role="dialog"
                    aria-modal="true"
                >
                    <div className="h-full w-full max-w-xl overflow-y-auto bg-white p-4 shadow-xl sm:h-auto sm:max-h-[90vh] sm:rounded-3xl sm:p-6">
                        <div className="flex items-center justify-between">
                            <h2 className="text-xl font-bold text-slate-900">{modal === 'create' ? 'Tambah Menu' : 'Ubah Menu'}</h2>
                            <button
                                type="button"
                                onClick={closeModal}
                                className="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl text-slate-500 transition hover:bg-slate-100 active:bg-slate-200"
                            >
                                <span className="sr-only">Batal</span>
                                ✕
                            </button>
                        </div>

                        <form className="space-y-5" onSubmit={(event) => { event.preventDefault(); submitCreate(); }}>
                            <div className="grid grid-cols-1 gap-4 sm:grid-cols-2">
                                <div>
                                    <label htmlFor="menu-name" className="mb-2 block text-sm font-semibold text-slate-700">Nama Menu</label>
                                    <input
                                        id="menu-name"
                                        name="name"
                                        type="text"
                                        required
                                        autoFocus
                                        maxLength={100}
                                        autoComplete="off"
                                        value={form.data.name}
                                        onChange={(event) => form.setData('name', event.target.value)}
                                        className="w-full rounded-xl border border-slate-300 px-4 py-3 text-slate-900 outline-none transition placeholder:text-slate-400 focus:border-emerald-600 focus:ring-4 focus:ring-emerald-100"
                                        placeholder="Contoh: Nasi Goreng"
                                    />
                                    {errors.name && <p className="mt-2 text-sm text-red-700">{errors.name}</p>}
                                </div>

                                <div>
                                    <label htmlFor="menu-price" className="mb-2 block text-sm font-semibold text-slate-700">Harga</label>
                                    <input
                                        id="menu-price"
                                        name="price"
                                        type="number"
                                        min={1}
                                        required
                                        value={form.data.price}
                                        onChange={(event) => form.setData('price', event.target.value)}
                                        className="w-full rounded-xl border border-slate-300 px-4 py-3 text-slate-900 outline-none transition placeholder:text-slate-400 focus:border-emerald-600 focus:ring-4 focus:ring-emerald-100"
                                        placeholder="15000"
                                    />
                                    {errors.price && <p className="mt-2 text-sm text-red-700">{errors.price}</p>}
                                </div>
                            </div>

                            <div className="grid grid-cols-1 gap-4 sm:grid-cols-2">
                                <div>
                                    <label htmlFor="menu-category" className="mb-2 block text-sm font-semibold text-slate-700">Kategori</label>
                                    <select
                                        id="menu-category"
                                        name="category"
                                        required
                                        value={form.data.category}
                                        onChange={(event) => form.setData('category', event.target.value)}
                                        className="w-full rounded-xl border border-slate-300 px-4 py-3 text-slate-900 outline-none transition focus:border-emerald-600 focus:ring-4 focus:ring-emerald-100"
                                    >
                                        <option value="Makanan">Makanan</option>
                                        <option value="Minuman">Minuman</option>
                                    </select>
                                    {errors.category && <p className="mt-2 text-sm text-red-700">{errors.category}</p>}
                                </div>

                                <div>
                                    <label htmlFor="menu-image-input" className="mb-2 block text-sm font-semibold text-slate-700">Gambar</label>
                                    <input
                                        id="menu-image-input"
                                        name="image"
                                        type="file"
                                        accept=".jpg,.jpeg,.png,.webp"
                                        onChange={(event) => {
                                            const file = event.target.files?.[0];
                                            form.setData('image', file ?? null);
                                        }}
                                        className="sr-only"
                                    />
                                    <label
                                        htmlFor="menu-image-input"
                                        className="flex min-h-11 cursor-pointer items-center justify-center rounded-xl border border-dashed border-slate-300 px-4 py-2.5 text-sm font-semibold text-slate-600 transition hover:bg-slate-50 active:bg-slate-100"
                                    >
                                        {form.data.image
                                            ? form.data.image.name
                                            : menuBeingEdited?.image_url
                                              ? 'Ganti Gambar'
                                              : 'Pilih Gambar'}
                                    </label>
                                    <p className="mt-1 text-xs text-slate-500">JPG, PNG, atau WEBP. Maks. 2 MB.</p>
                                    {errors.image && <p className="mt-2 text-sm text-red-700">{errors.image}</p>}
                                </div>
                            </div>

                            <div>
                                <label htmlFor="menu-description" className="mb-2 block text-sm font-semibold text-slate-700">Deskripsi</label>
                                <textarea
                                    id="menu-description"
                                    name="description"
                                    maxLength={500}
                                    value={form.data.description}
                                    onChange={(event) => form.setData('description', event.target.value)}
                                    className="w-full rounded-xl border border-slate-300 px-4 py-3 text-slate-900 outline-none transition placeholder:text-slate-400 focus:border-emerald-600 focus:ring-4 focus:ring-emerald-100"
                                    rows={4}
                                    placeholder="Deskripsi singkat (opsional)"
                                />
                                <p className="mt-1 text-xs text-slate-500">Maksimal 500 karakter.</p>
                                {errors.description && <p className="mt-2 text-sm text-red-700">{errors.description}</p>}
                            </div>

                            <div className="flex flex-col-reverse gap-2 sm:flex-row sm:justify-end sm:gap-3">
                                <button
                                    type="button"
                                    onClick={closeModal}
                                    className="min-h-11 rounded-xl border border-slate-300 px-4 py-3 text-sm font-semibold text-slate-700 transition hover:bg-slate-100 active:bg-slate-200"
                                >
                                    Batal
                                </button>
                                <button
                                    type="submit"
                                    disabled={form.processing}
                                    className="min-h-11 rounded-xl bg-emerald-700 px-5 py-3 text-sm font-semibold text-white shadow-lg shadow-emerald-700/20 transition hover:bg-emerald-800 active:scale-[0.98] disabled:cursor-not-allowed disabled:opacity-60"
                                >
                                    {modal === 'create' ? 'Simpan Menu' : 'Perbarui Menu'}
                                </button>
                            </div>
                        </form>
                    </div>
                </section>
            )}

            {menuToDelete && (
                <section
                    className="fixed inset-0 z-50 flex size-full items-center justify-center bg-slate-900/40 p-4 sm:p-6"
                    role="dialog"
                    aria-modal="true"
                >
                    <div className="w-full max-w-sm rounded-2xl bg-white p-5 shadow-xl sm:rounded-3xl sm:p-6">
                        <h2 className="text-lg font-bold text-slate-900">Hapus menu?</h2>
                        <p className="mt-2 text-sm text-slate-600">
                            Menu <span className="font-semibold text-slate-900">{menuToDelete.name}</span> akan dihapus. Tindakan ini tidak dapat dibatalkan.
                        </p>
                        <div className="mt-6 flex flex-col-reverse gap-2 sm:flex-row sm:justify-end sm:gap-3">
                            <button
                                type="button"
                                onClick={() => setMenuToDelete(null)}
                                className="min-h-11 rounded-xl border border-slate-300 px-4 py-2.5 text-sm font-semibold text-slate-700 transition hover:bg-slate-100 active:bg-slate-200"
                            >
                                Batal
                            </button>
                            <button
                                type="button"
                                onClick={submitDelete}
                                disabled={form.processing}
                                className="min-h-11 rounded-xl bg-red-700 px-4 py-2.5 text-sm font-semibold text-white shadow-lg shadow-red-700/20 transition hover:bg-red-800 active:scale-[0.98] disabled:cursor-not-allowed disabled:opacity-60"
                            >
                                {form.processing ? 'Memproses…' : 'Hapus'}
                            </button>
                        </div>
                    </div>
                </section>
            )}
        </>
    );
}