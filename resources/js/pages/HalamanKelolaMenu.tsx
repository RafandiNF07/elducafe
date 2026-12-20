import { Head, router, useForm } from '@inertiajs/react';
import { useState } from 'react';
import AppShell from '../components/AppShell';
import EmptyState from '../components/EmptyState';
import FlashToast from '../components/FlashToast';
import Icon from '../components/Icon';
import PageHeader from '../components/PageHeader';
import Segments from '../components/Segments';
import { formatRupiah } from '../money';
import type { MenuItem, SharedProps } from '../types';

interface MenusProps extends SharedProps {
    menus: MenuItem[];
    editing?: MenuItem | null;
    formDefaults?: { nama: string; harga: string; kategori: Category };
}

type Category = 'Makanan' | 'Minuman';
type ModalMode = 'create' | 'edit' | null;

const priceInputValue = (value: string | undefined): string => {
    const normalized = (value ?? '').replace(',', '.');

    if (normalized === '' || Number(normalized) === 0) {
        return '';
    }

    return normalized.replace(/\.00$/, '');
};

const sanitizePriceInput = (value: string): string => {
    const normalized = value.replace(',', '.').replace(/[^\d.]/g, '');
    const [whole, ...fraction] = normalized.split('.');

    return fraction.length > 0 ? `${whole}.${fraction.join('').slice(0, 2)}` : whole;
};

export default function HalamanKelolaMenu({
    auth,
    flash,
    errors,
    menus,
    editing,
    formDefaults,
}: MenusProps) {
    const [modal, setModal] = useState<ModalMode>(editing ? 'edit' : null);
    const [menuBeingEdited, setMenuBeingEdited] = useState<MenuItem | null>(editing ?? null);
    const [menuToDelete, setMenuToDelete] = useState<MenuItem | null>(null);
    const [deleting, setDeleting] = useState(false);
    const [showModalErrors, setShowModalErrors] = useState(Boolean(editing));
    const [categoryFilter, setCategoryFilter] = useState<'Semua' | Category>('Semua');

    const filteredMenus = menus.filter(
        (menu) => categoryFilter === 'Semua' || menu.kategori === categoryFilter,
    );

    const emptyForm = {
        nama: formDefaults?.nama ?? '',
        harga: priceInputValue(formDefaults?.harga),
        kategori: (formDefaults?.kategori ?? 'Makanan') as Category,
    };

    const form = useForm({
        nama: editing?.nama ?? emptyForm.nama,
        harga: priceInputValue(editing?.harga ?? emptyForm.harga),
        kategori: (editing?.kategori ?? emptyForm.kategori) as Category,
    });

    const openCreate = () => {
        setMenuBeingEdited(null);
        setModal('create');
        setShowModalErrors(false);
        form.setData(emptyForm);
        form.clearErrors();
    };

    const openEdit = (menu: MenuItem) => {
        setMenuBeingEdited(menu);
        setModal('edit');
        setShowModalErrors(false);
        form.setData({
            nama: menu.nama,
            harga: priceInputValue(menu.harga),
            kategori: menu.kategori,
        });
        form.clearErrors();
    };

    const closeModal = () => {
        setShowModalErrors(false);
        form.clearErrors();

        if (editing) {
            router.get('/menus', {}, { preserveScroll: true });

            return;
        }

        setModal(null);
        setMenuBeingEdited(null);
    };

    const submitCreate = () => {
        setShowModalErrors(true);

        if (modal === 'edit' && menuBeingEdited) {
            form.put(`/menus/${menuBeingEdited.idMenu}`, {
                preserveState: true,
                onSuccess: () => {
                    setShowModalErrors(false);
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
        if (menuToDelete === null || deleting) {
            return;
        }

        setDeleting(true);

        router.delete(`/menus/${menuToDelete.idMenu}`, {
            preserveState: true,
            onSuccess: () => {
                setMenuToDelete(null);
            },
            onFinish: () => {
                setDeleting(false);
            },
        });
    };

    const menuError = errors.menu;
    const modalNamaError = showModalErrors ? form.errors.nama : undefined;
    const modalKategoriError = showModalErrors ? form.errors.kategori : undefined;
    const modalHargaError = showModalErrors ? form.errors.harga : undefined;
    const modalGeneralError = showModalErrors
        ? (menuError ??
          (modalNamaError || modalKategoriError || modalHargaError
              ? 'Lengkapi informasi menu dengan benar sebelum menyimpan.'
              : undefined))
        : undefined;

    return (
        <>
            <Head title="Kelola Menu | ELDU-SAJI" />

            {auth.user && (
                <AppShell user={auth.user} active="menu">
                    <PageHeader
                        title="Kelola Data Menu"
                        subtitle="Tambah, ubah, atau hapus menu makanan dan minuman yang tampil di halaman kasir."
                        action={
                            <button type="button" className="primary header-button" onClick={openCreate}>
                                <Icon name="plus" size={17} />
                                Tambah Menu
                            </button>
                        }
                    />

                    {menuError && !modal && !menuToDelete && (
                        <div className="alert error" role="alert">
                            {menuError}
                        </div>
                    )}

                    <section className="card menu-table-card">
                        <div className="table-toolbar">
                            <Segments
                                value={categoryFilter}
                                options={['Semua', 'Makanan', 'Minuman']}
                                onChange={(value) => setCategoryFilter(value as 'Semua' | Category)}
                            />
                            <span>{filteredMenus.length} menu</span>
                        </div>

                        <div className="menu-table">
                            <div className="menu-row menu-head">
                                <span>Nama menu</span>
                                <span>Kategori</span>
                                <span>Harga</span>
                                <span>Aksi</span>
                            </div>

                            {filteredMenus.map((menu) => (
                                <div key={menu.idMenu} className="menu-row">
                                    <strong>{menu.nama}</strong>
                                    <span>
                                        <i
                                            className={`category-chip ${
                                                menu.kategori === 'Minuman' ? 'drink' : ''
                                            }`}
                                        >
                                            {menu.kategori}
                                        </i>
                                    </span>
                                    <b>{formatRupiah(menu.harga)}</b>
                                    <span className="row-actions">
                                        <button type="button" onClick={() => openEdit(menu)}>
                                            Ubah
                                        </button>
                                        <button
                                            type="button"
                                            className="danger-outline"
                                            onClick={() => setMenuToDelete(menu)}
                                        >
                                            Hapus
                                        </button>
                                    </span>
                                </div>
                            ))}
                        </div>

                        {filteredMenus.length === 0 && (
                            <EmptyState
                                title={menus.length === 0 ? 'Belum ada menu' : 'Menu tidak ditemukan'}
                                text={
                                    menus.length === 0
                                        ? 'Klik tombol Tambah Menu untuk membuat menu pertama.'
                                        : 'Coba kategori lain atau tambahkan menu baru.'
                                }
                            />
                        )}
                    </section>

                    {modal !== null && (
                        <div
                            className="modal-backdrop"
                            role="presentation"
                            onMouseDown={closeModal}
                        >
                            <form
                                className="modal menu-modal"
                                onSubmit={(event) => {
                                    event.preventDefault();
                                    submitCreate();
                                }}
                                onMouseDown={(event) => event.stopPropagation()}
                            >
                                <h2>{modal === 'create' ? 'Tambah Menu' : 'Ubah Menu'}</h2>
                                <p>
                                    {modal === 'create'
                                        ? 'Isi nama, kategori, dan harga menu baru.'
                                        : 'Perbarui informasi menu yang dipilih.'}
                                </p>

                                {modalGeneralError && (
                                    <div className="alert error" role="alert">
                                        {modalGeneralError}
                                    </div>
                                )}

                                <label htmlFor="menu-name">Nama menu</label>
                                <input
                                    id="menu-name"
                                    name="nama"
                                    type="text"
                                    autoFocus
                                    maxLength={100}
                                    autoComplete="off"
                                    className={modalNamaError ? 'invalid' : ''}
                                    value={form.data.nama}
                                    onChange={(event) => {
                                        form.setData('nama', event.target.value);
                                        form.clearErrors('nama');
                                    }}
                                    placeholder="Contoh: Teh Tarik"
                                />
                                {modalNamaError && (
                                    <span className="field-error">{modalNamaError}</span>
                                )}

                                <label>Kategori</label>
                                <Segments
                                    value={form.data.kategori}
                                    options={['Makanan', 'Minuman']}
                                    onChange={(value) => {
                                        form.setData('kategori', value as Category);
                                        form.clearErrors('kategori');
                                    }}
                                />
                                {modalKategoriError && (
                                    <span className="field-error">{modalKategoriError}</span>
                                )}

                                <label htmlFor="menu-price">Harga</label>
                                <div className={`price-input ${modalHargaError ? 'invalid' : ''}`}>
                                    <span>Rp</span>
                                    <input
                                        id="menu-price"
                                        name="harga"
                                        inputMode="decimal"
                                        value={form.data.harga}
                                        onChange={(event) => {
                                            form.setData(
                                                'harga',
                                                sanitizePriceInput(event.target.value),
                                            );
                                            form.clearErrors('harga');
                                        }}
                                        placeholder="0"
                                    />
                                </div>
                                {modalHargaError && (
                                    <span className="field-error">{modalHargaError}</span>
                                )}

                                <div className="modal-actions">
                                    <button
                                        type="button"
                                        className="secondary"
                                        onClick={closeModal}
                                    >
                                        Batal
                                    </button>
                                    <button
                                        type="submit"
                                        className="primary"
                                        disabled={form.processing}
                                    >
                                        Simpan
                                    </button>
                                </div>
                            </form>
                        </div>
                    )}

                    {menuToDelete && (
                        <div
                            className="modal-backdrop"
                            role="presentation"
                            onMouseDown={() => setMenuToDelete(null)}
                        >
                            <div
                                className="modal confirm-modal"
                                role="dialog"
                                aria-modal="true"
                                aria-labelledby="delete-modal-title"
                                onMouseDown={(event) => event.stopPropagation()}
                            >
                                <div className="danger-icon">
                                    <Icon name="trash" size={23} />
                                </div>
                                <h2 id="delete-modal-title">Hapus menu {menuToDelete.nama}?</h2>
                                <p>
                                    Menu yang dihapus tidak akan tampil lagi di halaman kasir.
                                    Tindakan ini tidak dapat dibatalkan.
                                </p>
                                {menuError && (
                                    <div className="alert error" role="alert">
                                        {menuError}
                                    </div>
                                )}
                                <div className="modal-actions">
                                    <button
                                        type="button"
                                        className="secondary"
                                        onClick={() => setMenuToDelete(null)}
                                        disabled={deleting}
                                    >
                                        Batal
                                    </button>
                                    <button
                                        type="button"
                                        className="danger"
                                        onClick={submitDelete}
                                        disabled={deleting}
                                    >
                                        {deleting ? 'Menghapus…' : 'Konfirmasi'}
                                    </button>
                                </div>
                            </div>
                        </div>
                    )}
                </AppShell>
            )}

            <FlashToast success={flash.success} error={flash.error} />
        </>
    );
}
