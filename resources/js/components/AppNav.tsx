import { Link } from '@inertiajs/react';
import type { AuthUser } from '../types';

const linksByRole: Record<AuthUser['role'], Array<{ href: string; label: string }>> = {
    owner: [
        { href: '/beranda', label: 'Beranda' },
        { href: '/reports/daily', label: 'Rekapitulasi' },
        { href: '/menus', label: 'Kelola Menu' },
        { href: '/transactions', label: 'Riwayat' },
    ],
    pegawai: [
        { href: '/beranda', label: 'Beranda' },
        { href: '/orders', label: 'Pemesanan' },
        { href: '/payments', label: 'Pembayaran' },
        { href: '/transactions', label: 'Riwayat' },
    ],
};

interface AppNavProps {
    user: AuthUser;
}

export default function AppNav({ user }: AppNavProps) {
    return (
        <nav className="flex flex-wrap items-center justify-between gap-2 border-b border-slate-200 pb-4" aria-label="Navigasi utama">
            <div className="flex flex-wrap gap-1">
                {linksByRole[user.role].map((link) => (
                    <Link
                        key={link.href}
                        href={link.href}
                        className="flex min-h-11 items-center rounded-xl px-2.5 py-2.5 text-sm font-semibold text-slate-600 transition hover:bg-slate-100 hover:text-slate-900 active:bg-slate-200"
                    >
                        {link.label}
                    </Link>
                ))}
            </div>
            <Link
                href="/logout"
                method="post"
                as="button"
                className="flex min-h-11 items-center rounded-xl border border-slate-300 px-3 py-2.5 text-sm font-semibold text-slate-700 transition hover:bg-slate-100 active:bg-slate-200"
            >
                Keluar
            </Link>
        </nav>
    );
}
