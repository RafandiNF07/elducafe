import { Link } from '@inertiajs/react';
import { BarChart3, Clock, Home, LogOut, Utensils } from 'lucide-react';
import type { ReactNode } from 'react';
import type { AuthUser } from '../types';

export type ShellActive = 'beranda' | 'pesanan' | 'pembayaran' | 'riwayat' | 'rekap' | 'menu';

interface AppShellProps {
    user: AuthUser;
    active: ShellActive;
    children: ReactNode;
}

const pegawaiLinks = [
    { key: 'beranda', href: '/beranda', label: 'Beranda' },
    { key: 'pesanan', href: '/orders', label: 'Pesanan' },
    { key: 'pembayaran', href: '/payments', label: 'Pembayaran' },
    { key: 'riwayat', href: '/transactions', label: 'Riwayat' },
] as const;

const ownerLinks = [
    { key: 'beranda', href: '/beranda', label: 'Beranda', icon: Home },
    { key: 'rekap', href: '/reports/daily', label: 'Rekapitulasi', icon: BarChart3 },
    { key: 'menu', href: '/menus', label: 'Kelola Menu', icon: Utensils },
    { key: 'riwayat', href: '/transactions', label: 'Riwayat Transaksi', icon: Clock },
] as const;

const initial = (name: string): string => name.trim().charAt(0).toUpperCase() || '?';

export default function AppShell({ user, active, children }: AppShellProps) {
    if (user.peran === 'Owner') {
        return (
            <div className="app-shell">
                <aside className="sidebar">
                    <div className="sidebar-logo">
                        <img src="/assets/logo-horizontal.png" alt="Eldu Saji" className="logo-img-h" />
                    </div>

                    <nav className="sidebar-nav" aria-label="Navigasi owner">
                        {ownerLinks.map((link) => {
                            const Icon = link.icon;

                            return (
                                <Link
                                    key={link.key}
                                    href={link.href}
                                    className={`sidebar-link ${active === link.key ? 'active' : ''}`}
                                >
                                    <Icon size={17} />
                                    {link.label}
                                </Link>
                            );
                        })}
                    </nav>

                    <div className="sidebar-bottom">
                        <div className="sidebar-user">
                            <div className="avatar">{initial(user.name)}</div>
                            <div className="sidebar-user-info">
                                <div className="uname">{user.name}</div>
                                <div className="urole">Akses penuh</div>
                            </div>
                        </div>
                        <Link href="/logout" method="post" as="button" className="sidebar-logout">
                            <LogOut size={14} />
                            Keluar
                        </Link>
                    </div>
                </aside>

                <main className="main-content with-sidebar">{children}</main>
            </div>
        );
    }

    return (
        <>
            <nav className="top-nav" aria-label="Navigasi pegawai">
                <div className="logo">
                    <img src="/assets/logo-horizontal.png" alt="Eldu Saji" className="logo-img-h" />
                </div>

                <div className="top-nav-links">
                    {pegawaiLinks.map((link) => (
                        <Link
                            key={link.key}
                            href={link.href}
                            className={`nav-link ${active === link.key ? 'active' : ''}`}
                        >
                            {link.label}
                        </Link>
                    ))}
                </div>

                <div className="user-area">
                    <div className="avatar">{initial(user.name)}</div>
                    <span className="user-name">{user.name}</span>
                    <Link href="/logout" method="post" as="button" className="logout-btn" title="Keluar" aria-label="Keluar">
                        <LogOut size={16} />
                    </Link>
                </div>
            </nav>

            {children}
        </>
    );
}
