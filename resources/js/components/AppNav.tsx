import { Link } from '@inertiajs/react';
import type { AuthUser } from '../types';

const linksByRole: Record<AuthUser['role'], Array<{ href: string; label: string }>> = {
    owner: [
        { href: '/reports/daily', label: 'Rekapitulasi' },
        { href: '/menus', label: 'Kelola Menu' },
        { href: '/transactions', label: 'Riwayat' },
    ],
    pegawai: [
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
        <nav className="flex flex-wrap items-center justify-between gap-3 border-b border-slate-200 pb-4" aria-label="Navigasi utama">
            <div className="flex flex-wrap gap-2">
                {linksByRole[user.role].map((link) => (
                    <Link
                        key={link.href}
                        href={link.href}
                        className="rounded-xl px-3 py-2 text-sm font-semibold text-slate-600 transition hover:bg-slate-100 hover:text-slate-900"
                    >
                        {link.label}
                    </Link>
                ))}
            </div>
            <Link
                href="/logout"
                method="post"
                as="button"
                className="rounded-xl border border-slate-300 px-4 py-2 text-sm font-semibold text-slate-700 transition hover:bg-slate-100"
            >
                Keluar
            </Link>
        </nav>
    );
}
