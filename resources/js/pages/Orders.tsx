import { Head, Link } from '@inertiajs/react';
import type { SharedProps } from '../types';

export default function Orders({ auth }: SharedProps) {
    return (
        <>
            <Head title="Pemesanan | ELDU-SAJI" />
            <main className="min-h-screen bg-slate-100 p-6">
                <section className="mx-auto flex max-w-3xl flex-col gap-6 rounded-3xl border border-slate-200 bg-white p-8 shadow-sm">
                    <div>
                        <p className="text-sm font-semibold text-emerald-700">Halo, {auth.user?.name}</p>
                        <h1 className="mt-2 text-3xl font-bold text-slate-950">Pemesanan</h1>
                        <p className="mt-2 text-slate-500">Halaman ini akan diisi pada Fase 4.</p>
                    </div>
                    <div className="flex flex-wrap gap-3">
                        <Link href="/logout" method="post" as="button" className="rounded-xl border border-slate-300 px-4 py-2.5 text-sm font-semibold text-slate-700">
                            Keluar
                        </Link>
                    </div>
                </section>
            </main>
        </>
    );
}
