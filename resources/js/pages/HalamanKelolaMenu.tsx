import { Head, router, useForm } from '@inertiajs/react';
import { Plus, Search } from 'lucide-react';
import { useState } from 'react';
import AppShell from '../components/AppShell';
import FlashToast from '../components/FlashToast';
import { formatRupiah } from '../money';
import type { MenuItem, SharedProps } from '../types';

interface MenusProps extends SharedProps {
    menus: MenuItem[];
    editing?: MenuItem | null;
}

const categoryEmoji: Record<string, string> = {
    Makanan: '🍱',
    Minuman: '🥤',
};

export default function HalamanKelolaMenu({ auth, flash, errors, menus, editing }: MenusProps) {
    const [modal, setModal] = useState<'create' | 'edit' | null>(editing ? 'edit' : null);
    const [menuBeingEdited, setMenuBeingEdited] = useState<MenuItem | null>(editing ?? null);
    const [menuToDelete, setMenuToDelete] = useState<MenuItem | null>(null);
    const [search, setSearch] = useState('');
    const [categoryFilter, setCategoryFilter] = useState<'Semua' | 'Makanan' | 'Minuman'>('Semua');

    const filteredMenus = menus.filter((menu) => {
        const matchesCategory = categoryFilter === 'Semua' || menu.kategori === categoryFilter;
        const matchesSearch = menu.nama.toLowerCase().includes(search.trim().toLowerCase());

        return matchesCategory && matchesSearch;
    });

    const form = useForm({
        nama: editing?.nama ?? '',
        harga: editing?.harga ?? '',
        kategori: editing?.kategori ?? 'Makanan',
    });

    const openCreate = () => {
        setMenuBeingEdited(null);
        setModal('create');
        form.setData({
            nama: '',
            harga: '',
            kategori: 'Makanan',
        });
        form.clearErrors();
    };

    const openEdit = (menu: MenuItem) => {
        setMenuBeingEdited(menu);
        setModal('edit');
        form.setData({
            nama: menu.nama,
            harga: menu.harga,
            kategori: menu.kategori,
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
            form.put(`/menus/${menuBeingEdited.idMenu}`, {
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
            router.delete(`/menus/${menuToDelete.idMenu}`, {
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
                                    Tambah, ubah, atau hapus menu makanan dan minuman yang tampil di
                                    halaman kasir.
                                </p>
                            </div>
                            <button type="button" className="btn-tambah" onClick={openCreate}>
                                <Plus size={16} />
                                Tambah Menu
                            </button>
                        </div>

                        {errors.menu && (
                            <p className="field-error" role="alert" style={{ marginBottom: 12 }}>
                                {errors.menu}
                            </p>
                        )}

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
                                    <p>
                                        Belum ada menu. Klik tombol "Tambah Menu" untuk membuat menu
                                        pertama.
                                    </p>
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
                                                <tr key={menu.idMenu}>
                                                    <td>
                                                        <div
                                                            style={{
                                                                display: 'flex',
                                                                alignItems: 'center',
                                                                gap: 12,
                                                            }}
                                                        >
                                                            <div className="menu-table-thumb">
                                                                {categoryEmoji[menu.kategori] ??
                                                                    '🍽️'}
                                                            </div>
                                                            <div>
                                                                <div className="menu-name-cell">
                                                                    {menu.nama}
                                                                </div>
                                                            </div>
                                                        </div>
                                                    </td>
                                                    <td>
                                                        <span
                                                            className={`cat-badge ${
                                                                menu.kategori === 'Minuman'
                                                                    ? 'minuman'
                                                                    : ''
                                                            }`}
                                                        >
                                                            {menu.kategori}
                                                        </span>
                                                    </td>
                                                    <td>{formatRupiah(menu.harga)}</td>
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
                <div
                    className="modal-overlay"
                    role="dialog"
                    aria-modal="true"
                    aria-labelledby="menu-modal-title"
                >
                    <div className="modal" style={{ maxHeight: '90vh', overflowY: 'auto' }}>
                        <h3 id="menu-modal-title">
                            {modal === 'create' ? 'Tambah Menu' : 'Ubah Menu'}
                        </h3>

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
                                    name="nama"
                                    type="text"
                                    required
                                    autoFocus
                                    maxLength={100}
                                    autoComplete="off"
                                    value={form.data.nama}
                                    onChange={(event) => form.setData('nama', event.target.value)}
                                    placeholder="Contoh: Nasi Goreng Spesial"
                                />
                                {errors.nama && <p className="field-error">{errors.nama}</p>}
                            </div>

                            <div className="form-group">
                                <label htmlFor="menu-category">Kategori</label>
                                <select
                                    id="menu-category"
                                    name="kategori"
                                    required
                                    value={form.data.kategori}
                                    onChange={(event) =>
                                        form.setData(
                                            'kategori',
                                            event.target.value as 'Makanan' | 'Minuman',
                                        )
                                    }
                                >
                                    <option value="Makanan">Makanan</option>
                                    <option value="Minuman">Minuman</option>
                                </select>
                                {errors.kategori && (
                                    <p className="field-error">{errors.kategori}</p>
                                )}
                            </div>

                            <div className="form-group">
                                <label htmlFor="menu-price">Harga (Rp)</label>
                                <input
                                    id="menu-price"
                                    name="harga"
                                    type="number"
                                    min={0.01}
                                    step="0.01"
                                    required
                                    value={form.data.harga}
                                    onChange={(event) => form.setData('harga', event.target.value)}
                                    placeholder="Contoh: 15000"
                                />
                                {errors.harga && <p className="field-error">{errors.harga}</p>}
                            </div>

                            <div className="modal-actions">
                                <button type="button" className="btn-cancel" onClick={closeModal}>
                                    Batal
                                </button>
                                <button
                                    type="submit"
                                    className="btn-save"
                                    disabled={form.processing}
                                >
                                    {form.processing ? 'Menyimpan…' : 'Simpan'}
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            )}

            {menuToDelete && (
                <div
                    className="modal-overlay"
                    role="dialog"
                    aria-modal="true"
                    aria-labelledby="delete-modal-title"
                >
                    <div className="modal confirm-modal">
                        <h3 id="delete-modal-title">Konfirmasi Hapus</h3>
                        <p style={{ fontSize: 14, color: 'var(--gray-600)', marginBottom: 24 }}>
                            Apakah Anda yakin ingin menghapus menu "{menuToDelete.nama}"?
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
                                {form.processing ? 'Memproses…' : 'Konfirmasi'}
                            </button>
                        </div>
                    </div>
                </div>
            )}

            <FlashToast success={flash.success} error={flash.error} />
        </>
    );
}
