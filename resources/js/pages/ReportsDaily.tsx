import { Head } from '@inertiajs/react';
import AppNav from '../components/AppNav';
import type { ReportsDailyPageProps } from '../types';

const formatRupiah = (value: number): string =>
    `Rp${new Intl.NumberFormat('id-ID').format(value)}`;

const formatDate = (value: string): string =>
    new Date(`${value}T00:00:00`).toLocaleDateString('id-ID', {
        weekday: 'long',
        day: '2-digit',
        month: 'long',
        year: 'numeric',
    });

interface SummaryCardProps {
    label: string;
    value: number;
    caption: string;
    tone: 'slate' | 'emerald' | 'amber';
}

const toneClasses: Record<SummaryCardProps['tone'], string> = {
    slate: 'border-slate-200 bg-slate-50 text-slate-950',
    emerald: 'border-emerald-200 bg-emerald-50 text-emerald-900',
    amber: 'border-amber-200 bg-amber-50 text-amber-900',
};

function SummaryCard({ label, value, caption, tone }: SummaryCardProps) {
    return (
        <div className={`rounded-2xl border p-5 ${toneClasses[tone]}`}>
            <p className="text-sm font-semibold">{label}</p>
            <p className="mt-2 text-2xl font-bold">{formatRupiah(value)}</p>
            <p className="mt-1 text-xs opacity-75">{caption}</p>
        </div>
    );
}

export default function ReportsDaily({ auth, flash, summary, loadError }: ReportsDailyPageProps) {
    return (
        <>
            <Head title="Rekapitulasi | ELDU-SAJI" />

            <main className="min-h-screen bg-slate-100 p-4 sm:p-6">
                <section className="mx-auto flex max-w-4xl flex-col gap-6 rounded-2xl border border-slate-200 bg-white p-4 shadow-sm sm:rounded-3xl sm:p-8">
                    {auth.user && <AppNav user={auth.user} />}

                    <div>
                        <p className="text-sm font-semibold text-emerald-700">Halo, {auth.user?.name}</p>
                        <h1 className="mt-2 text-2xl font-bold text-slate-950 sm:text-3xl">Rekapitulasi Harian</h1>
                        <p className="mt-2 text-sm text-slate-500">
                            Ringkasan nilai transaksi hari berjalan (WIB). Total nilai mencakup transaksi Lunas dan Belum Lunas.
                        </p>
                    </div>

                    {flash.success && (
                        <p className="rounded-xl bg-emerald-50 px-4 py-3 text-sm text-emerald-800" role="status">
                            {flash.success}
                        </p>
                    )}

                    {loadError && (
                        <p className="rounded-xl bg-red-50 px-4 py-3 text-sm text-red-800" role="alert">
                            {loadError}
                        </p>
                    )}

                    {summary && (
                        <>
                            <p className="text-sm font-semibold text-slate-600">
                                {formatDate(summary.date)} · {summary.transaction_count} transaksi
                            </p>

                            {summary.transaction_count === 0 && (
                                <p className="rounded-2xl border border-dashed border-slate-300 bg-slate-50 px-5 py-4 text-sm text-slate-600">
                                    Belum ada transaksi pada hari ini. Ketiga nilai rekapitulasi ditampilkan Rp0.
                                </p>
                            )}

                            <div className="grid gap-4 sm:grid-cols-3">
                                <SummaryCard
                                    label="Total Nilai Transaksi"
                                    value={summary.total_amount}
                                    caption="Seluruh transaksi hari ini"
                                    tone="slate"
                                />
                                <SummaryCard
                                    label="Total Lunas"
                                    value={summary.paid_amount}
                                    caption="Transaksi berstatus Lunas"
                                    tone="emerald"
                                />
                                <SummaryCard
                                    label="Total Belum Lunas"
                                    value={summary.unpaid_amount}
                                    caption="Transaksi berstatus Belum Lunas"
                                    tone="amber"
                                />
                            </div>
                        </>
                    )}
                </section>
            </main>
        </>
    );
}
