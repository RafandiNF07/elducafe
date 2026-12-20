import { Link } from '@inertiajs/react';
import type { ReactNode } from 'react';
import type { AuthUser } from '../types';
import Icon, { type IconName } from './Icon';

export type ShellActive = 'beranda' | 'pesanan' | 'pembayaran' | 'riwayat' | 'rekap' | 'menu';

interface AppShellProps {
    user: AuthUser;
    active: ShellActive;
    children: ReactNode;
}

const ownerLinks: ReadonlyArray<{
    key: ShellActive;
    href: string;
    label: string;
    icon: IconName;
}> = [
    { key: 'rekap', href: '/reports/daily', label: 'Rekapitulasi Pendapatan', icon: 'chart' },
    { key: 'menu', href: '/menus', label: 'Kelola Data Menu', icon: 'menu' },
    { key: 'riwayat', href: '/transactions', label: 'Riwayat Transaksi', icon: 'clock' },
];

const pegawaiLinks: ReadonlyArray<{ key: ShellActive; href: string; label: string }> = [
    { key: 'pesanan', href: '/orders', label: 'Pemesanan' },
    { key: 'pembayaran', href: '/payments', label: 'Status Pembayaran' },
    { key: 'riwayat', href: '/transactions', label: 'Riwayat Transaksi' },
];

const initial = (user: AuthUser): string =>
    (user.peran || user.name || user.username).trim().charAt(0).toUpperCase() || '?';

export default function AppShell({ user, active, children }: AppShellProps) {
    if (user.peran === 'Owner') {
        return (
            <div className="owner-shell">
                <aside className="owner-sidebar">
                    <Link href="/beranda" aria-label="Beranda">
                        <img
                            className="sidebar-logo"
                            src="/assets/eldu-saji-dashboard-logo.png"
                            alt="Eldu Saji"
                        />
                    </Link>

                    <nav aria-label="Navigasi owner">
                        {ownerLinks.map((link) => (
                            <Link
                                key={link.key}
                                href={link.href}
                                className={`sidebar-link ${active === link.key ? 'active' : ''}`}
                            >
                                <Icon name={link.icon} size={19} />
                                {link.label}
                            </Link>
                        ))}
                    </nav>

                    <div className="owner-profile">
                        <div className="avatar">{initial(user)}</div>
                        <div>
                            <strong>{user.peran}</strong>
                            <span>Akses penuh</span>
                        </div>
                        <Link href="/logout" method="post" as="button" aria-label="Keluar">
                            <Icon name="logout" size={16} />
                            <span>Keluar</span>
                        </Link>
                    </div>
                </aside>

                <main className="owner-main page-enter">{children}</main>
            </div>
        );
    }

    return (
        <div className="staff-shell">
            <header className="staff-header">
                <Link href="/beranda" aria-label="Beranda">
                    <img src="/assets/eldu-saji-dashboard-logo.png" alt="Eldu Saji" />
                </Link>

                <nav aria-label="Navigasi pegawai">
                    {pegawaiLinks.map((link) => (
                        <Link
                            key={link.key}
                            href={link.href}
                            className={active === link.key ? 'active' : ''}
                        >
                            {link.label}
                        </Link>
                    ))}
                </nav>

                <div className="staff-user">
                    <div className="avatar">{initial(user)}</div>
                    <b>{user.peran}</b>
                    <Link href="/logout" method="post" as="button" aria-label="Keluar">
                        <Icon name="logout" size={18} />
                    </Link>
                </div>
            </header>

            <main className="staff-main page-enter">{children}</main>
        </div>
    );
}
