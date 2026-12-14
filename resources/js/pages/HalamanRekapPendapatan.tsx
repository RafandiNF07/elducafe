import { Head } from '@inertiajs/react';
import { Calendar, CheckCircle, Clock, Receipt } from 'lucide-react';
import AppShell from '../components/AppShell';
import FlashToast from '../components/FlashToast';
import { formatRupiah } from '../money';
import type { ReportsDailyPageProps } from '../types';

const formatDate = (value: string): string =>
    new Date(`${value}T00:00:00+07:00`).toLocaleDateString('id-ID', {
        weekday: 'long',
        day: '2-digit',
        month: 'long',
        year: 'numeric',
        timeZone: 'Asia/Jakarta',
    });

export default function HalamanRekapPendapatan({ auth, flash, summary, loadError }: ReportsDailyPageProps) {
    return (
        <>
            <Head title="Rekapitulasi | ELDU-SAJI" />

            {auth.user && (
                <AppShell user={auth.user} active="rekap">
                    <div id="rekap-page">
                        <div className="page-header-row">
                            <div>
                                <h1 style={{ fontSize: 22, fontWeight: 800, marginBottom: 2 }}>
                                    Rekapitulasi Pendapatan
                                </h1>
                                <p style={{ fontSize: 13, color: 'var(--gray-500)' }}>
                                    {summary
                                        ? `${formatDate(summary.date)}. Dihitung dari seluruh transaksi hari ini.`
                                        : 'Ringkasan nilai transaksi hari berjalan (WIB).'}
                                </p>
                            </div>

                            {summary && (
                                <div className="date-btn" style={{ cursor: 'default' }}>
                                    <Calendar size={14} />
                                    Hari ini
                                </div>
                            )}
                        </div>

                        {loadError && <p className="field-error">{loadError}</p>}

                        {summary && (
                            <>
                                {summary.transaction_count === 0 && (
                                    <div
                                        className="card"
                                        style={{
                                            border: '1.5px dashed var(--gray-300)',
                                            background: 'var(--gray-50)',
                                            marginBottom: 20,
                                            fontSize: 13,
                                            color: 'var(--gray-600)',
                                        }}
                                    >
                                        Belum ada transaksi pada hari ini. Ketiga nilai rekapitulasi
                                        ditampilkan Rp0.
                                    </div>
                                )}

                                <div className="rekap-summary">
                                    <div className="rekap-card blue">
                                        <div className="rekap-card-header">
                                            <span className="rekap-card-title">
                                                Total Nilai Transaksi
                                            </span>
                                            <div className="rekap-card-icon">
                                                <Receipt size={16} color="white" />
                                            </div>
                                        </div>
                                        <div className="rekap-amount">
                                            {formatRupiah(summary.total_amount)}
                                        </div>
                                        <div className="rekap-sub">
                                            {summary.transaction_count} transaksi tercatat
                                        </div>
                                    </div>

                                    <div className="rekap-card">
                                        <div className="rekap-card-header">
                                            <span
                                                className="rekap-card-title"
                                                style={{ color: 'var(--gray-500)' }}
                                            >
                                                Total Lunas
                                            </span>
                                            <div className="rekap-card-icon gray">
                                                <CheckCircle size={16} color="#16A34A" />
                                            </div>
                                        </div>
                                        <div
                                            className="rekap-amount"
                                            style={{ color: 'var(--gray-900)' }}
                                        >
                                            {formatRupiah(summary.paid_amount)}
                                        </div>
                                        <div
                                            className="rekap-sub"
                                            style={{ color: 'var(--gray-500)' }}
                                        >
                                            Transaksi berstatus Lunas
                                        </div>
                                    </div>

                                    <div className="rekap-card">
                                        <div className="rekap-card-header">
                                            <span
                                                className="rekap-card-title"
                                                style={{ color: 'var(--gray-500)' }}
                                            >
                                                Total Belum Lunas
                                            </span>
                                            <div className="rekap-card-icon gray">
                                                <Clock size={16} color="#D97706" />
                                            </div>
                                        </div>
                                        <div
                                            className="rekap-amount"
                                            style={{ color: 'var(--gray-900)' }}
                                        >
                                            {formatRupiah(summary.unpaid_amount)}
                                        </div>
                                        <div
                                            className="rekap-sub"
                                            style={{ color: 'var(--gray-500)' }}
                                        >
                                            Transaksi berstatus Belum Lunas
                                        </div>
                                    </div>
                                </div>
                            </>
                        )}
                    </div>
                </AppShell>
            )}

            <FlashToast success={flash.success} error={flash.error} />
        </>
    );
}
