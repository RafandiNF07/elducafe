import { Head, router, useForm } from '@inertiajs/react';
import { Image as ImageIcon, Plus, Search } from 'lucide-react';
import { useState } from 'react';
import AppShell from '../components/AppShell';
import FlashToast from '../components/FlashToast';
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

const categoryEmoji: Record<string, string> = {
    Makanan: '🍱',
    Minuman: '🥤',
};

const formatRupiah = (value: number): string =>
    `Rp${new Intl.NumberFormat('id-ID').format(value)}`;

export default function Menus({ auth, flash, errors, menus, editing }: MenusProps) {
    const [modal, setModal] = useState<'create' | 'edit' | null>(editing ? 'edit' : null);
    const [menuBeingEdited, setMenuBeingEdited] = useState<MenuItem | null>(editing ?? null);
    const [menuToDelete, setMenuToDelete] = useState<MenuItem | null>(null);
    const [search, setSearch] = useState('');
    const [categoryFilter, setCategoryFilter] = useState<'Semua' | 'Makanan' | 'Minuman'>('Semua');
    const [imagePreview, setImagePreview] = useState<string | null>(editing?.image_url ?? null);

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
        setImagePreview(null);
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
        setImagePreview(menu.image_url);
        form.setData({
            name: menu.name,
            price: String(menu.price),
            category: menu.category,
            description: menu.description ?? '',
            image: null,
        });
        form.clearErrors();
    };

    const handleImageChange = (file: File | null) => {
        form.setData('image', file);

        if (!file) {
            setImagePreview(null);

            return;
        }

        const reader = new FileReader();
        reader.onload = (event) => {
            setImagePreview(typeof event.target?.result === 'string' ? event.target.result : null);
        };
        reader.readAsDataURL(file);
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
            <Head title="Kelola Menu | ELDU-SAJI" />

            {auth.user && (
                <AppShell user={auth.user} active="menu">
                    <div id="menu-page">
                        <div className="page-header-row">
                            <div>
                                <h1 style={{ fontSize: 22, fontWeight: 800, marginBottom: 2 }}>
                                    Kelola Data Menu
                                </h1>
                                <p style={{ fontSize: 13, color: 'var(--gray-500)' }}>
                                    Tambah, ubah, atau hapus menu makanan dan minuman yang tampil di halaman kasir.
                                </p>
                            </div>
                            <button type="button" className="btn-tambah" onClick={openCreate}>
                                <Plus size={16} />
                                Tambah Menu
                            </button>
                        </div>

                        <div
                            style={{
                                display: 'flex',
                                flexWrap: 'wrap',
                                alignItems: 'center',
                                gap: 10,
                                marginBottom: 16,
                            }}
                        >
                            <div className="search-wrap" style={{ flex: 1, minWidth: 220 }}>
                                <Search size={16} />
                                <input
                                    className="search-input"
                                    type="search"
                                    value={search}
                                    onChange={(event) => setSearch(event.target.value)}
                                    placeholder="Cari menu..."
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
                            <span style={{ fontSize: 13, color: 'var(--gray-500)' }}>
                                {filteredMenus.length} menu
                            </span>
                        </div>

                        <div className="card" style={{ padding: 0, overflow: 'hidden' }}>
                            {menus.length === 0 ? (
                                <div className="empty-state">
                                    <div className="empty-icon">🍽️</div>
                                    <p>Belum ada menu. Klik tombol "Tambah Menu" untuk membuat menu pertama.</p>
                                </div>
                            ) : filteredMenus.length === 0 ? (
                                <div className="empty-state">
                                    <div className="empty-icon">🔍</div>
                                    <p>Menu tidak ditemukan. Coba kata kunci atau kategori lain.</p>
                                </div>
                            ) : (
                                <div style={{ overflowX: 'auto' }}>
                                    <table className="menu-table">
                                        <thead>
                                            <tr>
                                                <th>NAMA MENU</th>
                                                <th>KATEGORI</th>
                                                <th>HARGA</th>
                                                <th>AKSI</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            {filteredMenus.map((menu) => (
                                                <tr key={menu.id}>
                                                    <td>
                                                        <div style={{ display: 'flex', alignItems: 'center', gap: 12 }}>
                                                            {menu.image_url ? (
                                                                <img
                                                                    src={menu.image_url}
                                                                    alt={`Foto ${menu.name}`}
                                                                    className="menu-table-thumb"
                                                                />
                                                            ) : (
                                                                <div className="menu-table-thumb">
                                                                    {categoryEmoji[menu.category] ?? '🍽️'}
                                                                </div>
                                                            )}
                                                            <div>
                                                                <div className="menu-name-cell">{menu.name}</div>
                                                                {menu.description && (
                                                                    <div
                                                                        style={{
                                                                            fontSize: 11.5,
                                                                            color: 'var(--gray-500)',
                                                                            marginTop: 2,
                                                                            maxWidth: 260,
                                                                        }}
                                                                    >
                                                                        {menu.description}
                                                                    </div>
                                                                )}
                                                            </div>
                                                        </div>
                                                    </td>
                                                    <td>
                                                        <span
                                                            className={`cat-badge ${
                                                                menu.category === 'Minuman' ? 'minuman' : ''
                                                            }`}
                                                        >
                                                            {menu.category}
                                                        </span>
                                                    </td>
                                                    <td>{formatRupiah(menu.price)}</td>
                                                    <td>
                                                        <button
                                                            type="button"
                                                            className="btn-ubah"
                                                            onClick={() => openEdit(menu)}
                                                        >
                                                            Ubah
                                                        </button>
                                                        <button
                                                            type="button"
                                                            className="btn-hapus"
                                                            onClick={() => setMenuToDelete(menu)}
                                                        >
                                                            Hapus
                                                        </button>
                                                    </td>
                                                </tr>
                                            ))}
                                        </tbody>
                                    </table>
                                </div>
                            )}
                        </div>
                    </div>
                </AppShell>
            )}

            {modal !== null && (
                <div className="modal-overlay" role="dialog" aria-modal="true" aria-labelledby="menu-modal-title">
                    <div className="modal" style={{ maxHeight: '90vh', overflowY: 'auto' }}>
                        <h3 id="menu-modal-title">{modal === 'create' ? 'Tambah Menu' : 'Ubah Menu'}</h3>

                        <form
                            onSubmit={(event) => {
                                event.preventDefault();
                                submitCreate();
                            }}
                        >
                            <div className="form-group">
                                <label htmlFor="menu-name">Nama Menu</label>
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
                                    placeholder="Contoh: Nasi Goreng Spesial"
                                />
                                {errors.name && <p className="field-error">{errors.name}</p>}
                            </div>

                            <div className="form-group">
                                <label htmlFor="menu-description">Deskripsi Menu</label>
                                <textarea
                                    id="menu-description"
                                    name="description"
                                    maxLength={500}
                                    rows={2}
                                    value={form.data.description}
                                    onChange={(event) => form.setData('description', event.target.value)}
                                    placeholder="Deskripsi singkat produk, bahan, atau rasa..."
                                />
                                {errors.description && <p className="field-error">{errors.description}</p>}
                            </div>

                            <div className="form-group">
                                <label htmlFor="menu-category">Kategori</label>
                                <select
                                    id="menu-category"
                                    name="category"
                                    required
                                    value={form.data.category}
                                    onChange={(event) => form.setData('category', event.target.value)}
                                >
                                    <option value="Makanan">Makanan</option>
                                    <option value="Minuman">Minuman</option>
                                </select>
                                {errors.category && <p className="field-error">{errors.category}</p>}
                            </div>

                            <div className="form-group">
                                <label htmlFor="menu-price">Harga (Rp)</label>
                                <input
                                    id="menu-price"
                                    name="price"
                                    type="number"
                                    min={1}
                                    required
                                    value={form.data.price}
                                    onChange={(event) => form.setData('price', event.target.value)}
                                    placeholder="Contoh: 15000"
                                />
                                {errors.price && <p className="field-error">{errors.price}</p>}
                            </div>

                            <div className="form-group">
                                <label>Foto Menu</label>
                                <label className="menu-img-upload-box" htmlFor="menu-image-input">
                                    <input
                                        id="menu-image-input"
                                        name="image"
                                        type="file"
                                        accept=".jpg,.jpeg,.png,.webp"
                                        style={{ display: 'none' }}
                                        onChange={(event) => {
                                            const file = event.target.files?.[0];
                                            handleImageChange(file ?? null);
                                        }}
                                    />
                                    {imagePreview ? (
                                        <div>
                                            <img
                                                src={imagePreview}
                                                alt="Pratinjau menu"
                                                className="menu-img-preview-thumb"
                                            />
                                            <div
                                                style={{
                                                    fontSize: 11,
                                                    color: 'var(--blue)',
                                                    fontWeight: 600,
                                                    marginTop: 6,
                                                }}
                                            >
                                                Klik untuk ganti foto
                                            </div>
                                        </div>
                                    ) : (
                                        <div>
                                            <ImageIcon size={28} color="#94A3B8" style={{ margin: '0 auto' }} />
                                            <div
                                                style={{
                                                    fontSize: 12,
                                                    color: '#64748B',
                                                    fontWeight: 600,
                                                    marginTop: 4,
                                                }}
                                            >
                                                Klik untuk upload foto
                                            </div>
                                            <div style={{ fontSize: 11, color: '#94A3B8' }}>
                                                PNG, JPG, atau WEBP. Maks. 2 MB.
                                            </div>
                                        </div>
                                    )}
                                </label>
                                {errors.image && <p className="field-error">{errors.image}</p>}
                            </div>

                            <div className="modal-actions">
                                <button type="button" className="btn-cancel" onClick={closeModal}>
                                    Batal
                                </button>
                                <button type="submit" className="btn-save" disabled={form.processing}>
                                    {form.processing ? 'Menyimpan…' : 'Simpan'}
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            )}

            {menuToDelete && (
                <div className="modal-overlay" role="dialog" aria-modal="true" aria-labelledby="delete-modal-title">
                    <div className="modal confirm-modal">
                        <h3 id="delete-modal-title">Konfirmasi Hapus</h3>
                        <p style={{ fontSize: 14, color: 'var(--gray-600)', marginBottom: 24 }}>
                            Apakah Anda yakin ingin menghapus menu "{menuToDelete.name}"?
                        </p>
                        <div className="modal-actions">
                            <button
                                type="button"
                                className="btn-cancel"
                                onClick={() => setMenuToDelete(null)}
                            >
                                Batal
                            </button>
                            <button
                                type="button"
                                className="btn-danger"
                                onClick={submitDelete}
                                disabled={form.processing}
                            >
                                {form.processing ? 'Memproses…' : 'Hapus'}
                            </button>
                        </div>
                    </div>
                </div>
            )}

            <FlashToast success={flash.success} error={flash.error} />
        </>
    );
}
