import { Head, Link } from '@inertiajs/react';
import AppShell from '../components/AppShell';
import FlashToast from '../components/FlashToast';
import Icon, { type IconName } from '../components/Icon';
import PageHeader from '../components/PageHeader';
import type { SharedProps } from '../types';

const ownerMenus: ReadonlyArray<{ href: string; label: string; text: string; icon: IconName }> = [
    {
        href: '/reports/daily',
        label: 'Rekapitulasi Pendapatan',
        text: 'Ringkasan pendapatan hari berjalan.',
        icon: 'chart',
    },
    {
        href: '/menus',
        label: 'Kelola Data Menu',
        text: 'Tambah, ubah, atau hapus menu.',
        icon: 'menu',
    },
    {
        href: '/transactions',
        label: 'Riwayat Transaksi',
        text: 'Daftar seluruh transaksi tersimpan.',
        icon: 'clock',
    },
];

const pegawaiMenus: ReadonlyArray<{ href: string; label: string; text: string; icon: IconName }> = [
    {
        href: '/orders',
        label: 'Pemesanan',
        text: 'Catat pesanan pelanggan.',
        icon: 'receipt',
    },
    {
        href: '/payments',
        label: 'Status Pembayaran',
        text: 'Perbarui status pembayaran transaksi.',
        icon: 'check',
    },
    {
        href: '/transactions',
        label: 'Riwayat Transaksi',
        text: 'Daftar seluruh transaksi tersimpan.',
        icon: 'clock',
    },
];

export default function HalamanUtama({ auth, flash }: SharedProps) {
    const isOwner = auth.user?.peran === 'Owner';
    const menus = isOwner ? ownerMenus : pegawaiMenus;

    const content = auth.user && (
        <>
            <PageHeader
                title="Halaman Utama"
                subtitle={`Selamat datang, ${auth.user.username}. Pilih fitur sesuai peran Anda.`}
            />

            <div className="home-grid">
                {menus.map((menu) => (
                    <Link key={menu.href} href={menu.href} className="home-card">
                        <div className="stat-icon">
                            <Icon name={menu.icon} size={20} />
                        </div>
                        <strong>{menu.label}</strong>
                        <small>{menu.text}</small>
                    </Link>
                ))}
            </div>
        </>
    );

    return (
        <>
            <Head title="Halaman Utama | ELDU-SAJI" />

            {auth.user && (
                <AppShell user={auth.user} active="beranda">
                    {isOwner ? content : <div className="staff-home">{content}</div>}
                </AppShell>
            )}

            <FlashToast success={flash.success} error={flash.error} />
        </>
    );
}
