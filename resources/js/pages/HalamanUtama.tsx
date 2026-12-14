import { Head, Link } from '@inertiajs/react';
import { BarChart3, Clock, CreditCard, ShoppingCart, Utensils } from 'lucide-react';
import AppShell from '../components/AppShell';
import FlashToast from '../components/FlashToast';
import type { SharedProps } from '../types';

const ownerMenus = [
    { href: '/menus', label: 'Kelola Data Menu', icon: Utensils },
    { href: '/reports/daily', label: 'Rekapitulasi Pendapatan', icon: BarChart3 },
    { href: '/transactions', label: 'Riwayat Transaksi', icon: Clock },
] as const;

const pegawaiMenus = [
    { href: '/orders', label: 'Masukkan Pesanan', icon: ShoppingCart },
    { href: '/payments', label: 'Status Pembayaran', icon: CreditCard },
    { href: '/transactions', label: 'Riwayat Transaksi', icon: Clock },
] as const;

export default function HalamanUtama({ auth, flash }: SharedProps) {
    const isOwner = auth.user?.peran === 'Owner';
    const menus = isOwner ? ownerMenus : pegawaiMenus;

    return (
        <>
            <Head title="Halaman Utama | ELDU-SAJI" />

            {auth.user && (
                <AppShell user={auth.user} active="beranda">
                    <div id="menu-page">
                        <div className="page-header" style={{ marginBottom: 20 }}>
                            <h1 style={{ fontSize: 22, fontWeight: 800, marginBottom: 4 }}>
                                Halaman Utama
                            </h1>
                            <p style={{ fontSize: 13, color: 'var(--gray-500)' }}>
                                Selamat datang, {auth.user.username}. Pilih fitur sesuai peran Anda.
                            </p>
                        </div>

                        <div className="rekap-summary">
                            {menus.map((menu) => {
                                const Icon = menu.icon;

                                return (
                                    <Link
                                        key={menu.href}
                                        href={menu.href}
                                        className="rekap-card"
                                        style={{ textDecoration: 'none', color: 'inherit' }}
                                    >
                                        <div className="rekap-card-header">
                                            <span className="rekap-card-title">{menu.label}</span>
                                            <div className="rekap-card-icon gray">
                                                <Icon size={16} color="#2563EB" />
                                            </div>
                                        </div>
                                        <div className="rekap-sub">Buka {menu.label}</div>
                                    </Link>
                                );
                            })}
                        </div>
                    </div>
                </AppShell>
            )}

            <FlashToast success={flash.success} error={flash.error} />
        </>
    );
}
