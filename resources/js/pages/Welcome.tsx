import { Head } from '@inertiajs/react';

export default function Welcome() {
    return (
        <>
            <Head title="ELDU-SAJI" />

            <main className="flex min-h-screen items-center justify-center p-6">
                <section className="w-full max-w-lg rounded-xl border border-slate-200 bg-white p-8 shadow-sm">
                    <p className="text-sm font-medium text-emerald-700">EL DU Cafe</p>
                    <h1 className="mt-2 text-2xl font-semibold text-slate-900">ELDU-SAJI</h1>
                    <p className="mt-3 text-slate-600">
                        Fondasi aplikasi berhasil dijalankan. Halaman fitur akan dikerjakan pada
                        fase berikutnya.
                    </p>
                </section>
            </main>
        </>
    );
}
