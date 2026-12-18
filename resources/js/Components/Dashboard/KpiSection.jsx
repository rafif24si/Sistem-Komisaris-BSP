import { useState } from 'react';
import { router, usePage } from '@inertiajs/react';
import ActionButtons from '@/Components/Common/ActionButtons';
import KpiModal from '@/Components/Dashboard/KpiModal';
import KpiProgressModal from '@/Components/Dashboard/KpiProgressModal';
import KpiReportSummaryModal from '@/Components/Dashboard/KpiReportSummaryModal';
import {
    calculateKpiPercentage,
    formatKpiNumber,
    resolveAutoPolarity,
    resolveKpiUnitLabel,
} from '@/Utils/kpiHelper';
import { Target, Plus, Award, TrendingUp, AlertCircle, CheckCircle2, Download, BarChart3 } from 'lucide-react';

export default function KpiSection({ kpis = [], canManage = false, canCreate, canEdit, canDelete, kpiCategories = [], kpiPeriods = [], kpiUnits = [], selectedPeriodId = null }) {
    const authUser = usePage().props.auth?.user;
    const canDownloadEvidence = !authUser?.is_department_scoped || Boolean(authUser?.is_pjs_active);
    const allowCreate = canCreate ?? canManage;
    const allowEdit = canEdit ?? canManage;
    const allowDelete = canDelete ?? canManage;
    const [isModalOpen, setIsModalOpen] = useState(false);
    const [selectedKpi, setSelectedKpi] = useState(null);
    const [isProgressModalOpen, setIsProgressModalOpen] = useState(false);
    const [selectedProgressKpiId, setSelectedProgressKpiId] = useState(null);
    const [isReportOpen, setIsReportOpen] = useState(false);

    const activePeriod = kpiPeriods.find((p) => String(p.id) === String(selectedPeriodId)) || kpiPeriods.find((p) => p.is_active);
    const selectedProgressKpi = selectedProgressKpiId ? kpis.find((item) => item.id === selectedProgressKpiId) || null : null;

    const handleCreate = () => { setSelectedKpi(null); setIsModalOpen(true); };
    const handleEdit = (kpi) => { setSelectedKpi(kpi); setIsModalOpen(true); };
    const handleOpenProgress = (kpi) => { setSelectedProgressKpiId(kpi.id); setIsProgressModalOpen(true); };

    const handleDelete = (kpi) => {
        if (confirm(`Yakin ingin menghapus indikator kinerja '${kpi.title}'?`)) {
            router.delete(route('kpis.destroy', kpi.id));
        }
    };

    const getStatusBadge = (status) => {
        if (status === 'Tercapai') return { bg: 'bg-emerald-50 text-emerald-700 border-emerald-200', icon: CheckCircle2, bar: 'bg-emerald-600', text: 'text-emerald-700' };
        if (status === 'Dalam Proses') return { bg: 'bg-blue-50 text-blue-700 border-blue-200', icon: TrendingUp, bar: 'bg-blue-600', text: 'text-blue-700' };
        if (status === 'Perlu Perhatian') return { bg: 'bg-amber-50 text-amber-700 border-amber-200', icon: AlertCircle, bar: 'bg-amber-500', text: 'text-amber-700' };
        return { bg: 'bg-rose-50 text-rose-700 border-rose-200', icon: AlertCircle, bar: 'bg-rose-500', text: 'text-rose-700' };
    };

    return (
        <div className="bg-white rounded-2xl p-6 shadow-sm border border-gray-100">
            <div className="flex flex-col sm:flex-row sm:items-center sm:justify-between pb-5 border-b border-gray-100 gap-3">
                <div className="flex items-center space-x-3">
                    <div className="h-10 w-10 rounded-xl bg-emerald-50 text-emerald-700 flex items-center justify-center">
                        <Target className="h-5 w-5" />
                    </div>
                    <div>
                        <div className="flex flex-wrap items-center gap-2">
                            <h3 className="text-base font-bold text-gray-900 leading-tight">Target &amp; Capaian Kinerja</h3>
                            <span className="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-bold bg-emerald-50 text-emerald-800 border border-emerald-200">
                                {kpis.length} Indikator
                            </span>
                        </div>
                        <p className="text-xs text-gray-500 mt-0.5">
                            Pencatatan target &amp; realisasi capaian kinerja tahunan Komisaris secara fleksibel tanpa batas jumlah indikator
                        </p>
                    </div>
                </div>

                <div className="flex flex-wrap items-center gap-2">
                    <button
                        type="button"
                        onClick={() => setIsReportOpen(true)}
                        className="inline-flex items-center rounded-lg border border-gray-300 bg-white px-3 py-1.5 text-xs font-semibold text-gray-700 shadow-2xs hover:bg-gray-50 transition"
                        title="Buka Ringkasan Laporan KPI"
                    >
                        <BarChart3 className="h-3.5 w-3.5 me-1 text-emerald-700" />
                        Report Summary
                    </button>
                    {allowCreate && (
                        <button
                            type="button"
                            onClick={handleCreate}
                            className="inline-flex items-center rounded-lg bg-[#194f2b] px-3 py-1.5 text-xs font-semibold text-white shadow-2xs hover:bg-[#123b20] transition"
                        >
                            <Plus className="h-3.5 w-3.5 me-1" />
                            Tambah Target KPI
                        </button>
                    )}
                </div>
            </div>

            {kpis.length === 0 ? (
                <div className="py-10 text-center text-gray-400">
                    <Award className="mx-auto h-8 w-8 text-gray-300 mb-2" />
                    <p className="text-sm font-medium">Belum ada indikator kinerja (KPI) yang tercatat.</p>
                    {allowCreate && (
                        <p className="text-xs text-gray-400 mt-1">
                            Klik tombol &quot;Tambah Target KPI&quot; di atas untuk menambahkan indikator baru.
                        </p>
                    )}
                </div>
            ) : (
                <div className="grid grid-cols-1 md:grid-cols-2 gap-4 mt-5">
                    {kpis.map((kpi) => {
                        const style = getStatusBadge(kpi.status);
                        const StatusIcon = style.icon;
                        const computedPct = calculateKpiPercentage(kpi.target_value, kpi.realization_value);
                        const barWidth = Math.min(Math.max(computedPct, 0), 100);
                        const polarity = resolveAutoPolarity(kpi.target_value, kpi.realization_value);
                        const unitLabel = resolveKpiUnitLabel(kpi, kpiUnits);

                        return (
                            <div
                                key={kpi.id}
                                className="relative rounded-xl border border-gray-200 bg-slate-50/60 p-4 hover:shadow-sm hover:border-gray-300 transition duration-150 flex flex-col justify-between"
                            >
                                <div>
                                    <div className="flex items-center justify-between gap-2 mb-2">
                                        <div className="flex items-center space-x-1.5 flex-wrap gap-y-1">
                                            <span className="text-[10px] font-bold text-gray-500 bg-white border border-gray-200 px-2 py-0.5 rounded-md">
                                                {kpi.category}
                                            </span>
                                            <span className={`text-[10px] font-semibold px-2 py-0.5 rounded border ${
                                                polarity === 'negative'
                                                    ? 'bg-rose-50 text-rose-700 border-rose-200'
                                                    : 'bg-emerald-50 text-emerald-700 border-emerald-200'
                                            }`}>
                                                Polaritas: {polarity === 'negative' ? 'Negatif' : 'Positif'}
                                            </span>
                                            <span className="text-[10px] text-gray-400 font-medium">
                                                {kpi.kpi_period?.year ? `Tahun ${kpi.kpi_period.year}` : ''}
                                            </span>
                                        </div>
                                        <div className="flex items-center space-x-1">
                                            <span className={`inline-flex items-center px-2 py-0.5 rounded-md text-[10px] font-semibold border ${style.bg}`}>
                                                <StatusIcon className="h-3 w-3 me-1" />
                                                {kpi.status}
                                            </span>
                                            {(allowEdit || allowDelete) && (
                                                <ActionButtons
                                                    onEdit={allowEdit ? () => handleEdit(kpi) : undefined}
                                                    editTitle="Sesuaikan Parameter KPI"
                                                    onDelete={allowDelete ? () => handleDelete(kpi) : undefined}
                                                    deleteTitle="Hapus KPI"
                                                />
                                            )}
                                        </div>
                                    </div>

                                    <h4 className="text-sm font-bold text-gray-900 leading-snug">{kpi.title}</h4>

                                    {kpi.notes && (
                                        <p className="text-[11px] text-gray-500 mt-1.5 italic line-clamp-2">&quot;{kpi.notes}&quot;</p>
                                    )}
                                </div>

                                <div className="mt-4 pt-3 border-t border-gray-200/70">
                                    <div className="flex items-end justify-between gap-3 mb-2">
                                        <div>
                                            <span className="block text-[10px] font-bold uppercase tracking-wider text-gray-500">
                                                Capaian Target
                                            </span>
                                            <span className={`text-2xl sm:text-3xl font-extrabold leading-none ${style.text}`}>
                                                {formatKpiNumber(computedPct)}%
                                            </span>
                                        </div>
                                        <div className="text-right text-xs text-gray-600">
                                            <span className="block text-[10px] font-semibold uppercase text-gray-400">Realisasi / Target</span>
                                            <strong className="text-sm font-bold text-gray-900">
                                                {formatKpiNumber(kpi.realization_value)} / {formatKpiNumber(kpi.target_value)}{unitLabel ? ` ${unitLabel}` : ''}
                                            </strong>
                                        </div>
                                    </div>

                                    <div className="h-2.5 w-full rounded-full bg-gray-200 overflow-hidden mb-3">
                                        <div
                                            className={`h-full rounded-full transition-all duration-500 ${style.bar}`}
                                            style={{ width: `${barWidth}%` }}
                                        />
                                    </div>

                                    <div className="flex items-center justify-between pt-1">
                                        {(kpi.evidence_path || (Array.isArray(kpi.attachments) && kpi.attachments.length > 0)) ? (
                                            canDownloadEvidence ? (
                                                <a
                                                    href={kpi.attachments?.[0] ? route('attachments.download', kpi.attachments[0].id) : route('kpis.evidence', kpi.id)}
                                                    className="inline-flex items-center text-xs font-semibold text-emerald-700 hover:text-emerald-900 underline"
                                                    title="Unduh Berkas Bukti Capaian"
                                                >
                                                    <Download className="h-3.5 w-3.5 me-1" />
                                                    Unduh Bukti{kpi.attachments?.length > 1 ? ` (${kpi.attachments.length} file)` : ''}
                                                </a>
                                            ) : (
                                                <span className="text-[11px] text-gray-400 italic">Bukti tersimpan (Internal)</span>
                                            )
                                        ) : (
                                            <span className="text-[11px] text-gray-400 italic">Belum ada bukti</span>
                                        )}

                                        {allowEdit && (
                                            <button
                                                type="button"
                                                onClick={() => handleOpenProgress(kpi)}
                                                className="inline-flex items-center text-xs font-semibold px-2.5 py-1 bg-emerald-700 text-white rounded-lg hover:bg-emerald-800 transition shadow-2xs"
                                                title="Catat Realisasi & Bukti Kinerja Terbaru"
                                            >
                                                <TrendingUp className="h-3 w-3 me-1" />
                                                Update Progres
                                            </button>
                                        )}
                                    </div>
                                </div>
                            </div>
                        );
                    })}
                </div>
            )}

            <KpiModal
                isOpen={isModalOpen}
                onClose={() => setIsModalOpen(false)}
                kpi={selectedKpi}
                kpiCategories={kpiCategories}
                kpiPeriods={kpiPeriods}
                kpiUnits={kpiUnits}
            />

            <KpiProgressModal
                isOpen={isProgressModalOpen}
                onClose={() => setIsProgressModalOpen(false)}
                kpi={selectedProgressKpi}
                kpiUnits={kpiUnits}
            />

            <KpiReportSummaryModal
                isOpen={isReportOpen}
                onClose={() => setIsReportOpen(false)}
                kpis={kpis}
                kpiUnits={kpiUnits}
                periodYear={activePeriod?.year}
                periodId={activePeriod?.id}
            />
        </div>
    );
}
