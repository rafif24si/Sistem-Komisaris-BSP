import { useEffect } from 'react';
import { useForm, usePage } from '@inertiajs/react';
import InputLabel from '@/Components/InputLabel';
import TextInput from '@/Components/TextInput';
import InputError from '@/Components/InputError';
import MultiFileUpload, { getAttachmentError } from '@/Components/Common/MultiFileUpload';
import AttachmentList from '@/Components/Common/AttachmentList';
import {
    calculateKpiPercentage,
    formatKpiNumber,
    resolveAutoPolarity,
    resolveAutoStatus,
    resolveKpiUnitLabel,
} from '@/Utils/kpiHelper';
import { X, TrendingUp, UploadCloud } from 'lucide-react';

export default function KpiProgressModal({ isOpen, onClose, kpi = null, kpiUnits = [] }) {
    const authUser = usePage().props.auth?.user;
    const canDownloadEvidence = !authUser?.is_department_scoped || Boolean(authUser?.is_pjs_active);
    const { data, setData, post, processing, errors, reset, clearErrors } = useForm({
        realization_value: kpi?.realization_value ?? 0,
        status: 'Belum Tercapai',
        notes: kpi?.notes || '',
        attachments: [],
        remove_attachment_ids: [],
    });

    useEffect(() => {
        if (isOpen && kpi) {
            clearErrors();
            setData({
                realization_value: kpi.realization_value ?? 0,
                status: resolveAutoStatus(kpi.target_value, kpi.realization_value ?? 0),
                notes: kpi.notes || '',
                attachments: [],
                remove_attachment_ids: [],
            });
        }
    }, [kpi, isOpen]);

    if (!kpi || !isOpen) return null;

    const unitLabel = resolveKpiUnitLabel(kpi, kpiUnits);
    const autoPct = calculateKpiPercentage(kpi.target_value, data.realization_value);
    const autoPolarity = resolveAutoPolarity(kpi.target_value, data.realization_value);
    const autoStatus = resolveAutoStatus(kpi.target_value, data.realization_value);

    const handleRealizationChange = (rawVal) => {
        setData({
            ...data,
            realization_value: rawVal,
            status: resolveAutoStatus(kpi.target_value, rawVal),
        });
    };

    const toggleRemoveExisting = (attId) => {
        const current = data.remove_attachment_ids || [];
        setData('remove_attachment_ids', current.includes(attId) ? current.filter((id) => id !== attId) : [...current, attId]);
    };

    const submit = (e) => {
        e.preventDefault();
        post(route('kpis.update-progress', kpi.id), {
            forceFormData: true,
            onSuccess: () => { reset(); onClose(); },
        });
    };

    const statusBadgeClass = autoStatus === 'Tercapai'
        ? 'bg-emerald-200 text-emerald-950'
        : autoStatus === 'Dalam Proses'
            ? 'bg-blue-100 text-blue-900'
            : autoStatus === 'Perlu Perhatian'
                ? 'bg-amber-100 text-amber-900'
                : 'bg-rose-100 text-rose-800';

    return (
        <div className="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-sm overflow-y-auto">
            <div className="relative w-full max-w-lg rounded-2xl bg-white shadow-2xl my-8 overflow-hidden">
                <div className="flex items-center justify-between border-b border-gray-100 bg-[#194f2b] px-6 py-4 text-white">
                    <div className="flex items-center space-x-2">
                        <TrendingUp className="h-5 w-5 text-emerald-300" />
                        <div>
                            <h3 className="text-base font-bold">Update Progres Capaian KPI</h3>
                            <p className="text-xs text-emerald-100">Input angka realisasi terbaru; persentase, polaritas &amp; status otomatis</p>
                        </div>
                    </div>
                    <button type="button" onClick={onClose} className="rounded-lg p-1 text-emerald-200 hover:bg-white/10"><X className="h-5 w-5" /></button>
                </div>

                <form onSubmit={submit} className="p-6 space-y-4 max-h-[85vh] overflow-y-auto">
                    <div className="rounded-xl bg-slate-50 border border-slate-200 p-3.5 space-y-1.5">
                        <span className="text-[10px] font-bold text-gray-500 uppercase tracking-wider">{kpi.category}</span>
                        <h4 className="text-sm font-bold text-gray-900">{kpi.title}</h4>
                        <div className="flex items-center space-x-3 text-xs text-gray-600 pt-1">
                            <span>Target: <strong>{formatKpiNumber(kpi.target_value)} {unitLabel}</strong></span>
                            <span>&bull;</span>
                            <span>Periode: <strong>{kpi.kpi_period?.year ?? '-'}</strong></span>
                        </div>
                    </div>

                    <div>
                        <InputLabel htmlFor="realization_value" value={`Realisasi Baru${unitLabel ? ` (${unitLabel})` : ''}`} />
                        <div className="mt-1 flex items-center gap-2">
                            <TextInput
                                id="realization_value"
                                type="number"
                                step="any"
                                min="0"
                                value={data.realization_value}
                                className="block w-full text-base font-semibold text-gray-900"
                                onChange={(e) => handleRealizationChange(e.target.value)}
                                required
                            />
                            {unitLabel && (
                                <span className="shrink-0 rounded-lg border border-gray-200 bg-slate-100 px-3 py-2 text-xs font-bold text-gray-700">
                                    {unitLabel}
                                </span>
                            )}
                        </div>
                        <p className="mt-1 text-[11px] text-gray-500">
                            Masukkan angka realisasi aktual (bukan persentase), contoh: dari 5 menjadi 6 {unitLabel || 'unit'}.
                        </p>
                        <InputError message={errors.realization_value} className="mt-1" />
                    </div>

                    <div className="grid grid-cols-3 gap-2.5 rounded-xl border border-emerald-200 bg-emerald-50/70 p-3 text-xs">
                        <div>
                            <span className="text-[10px] font-bold uppercase text-emerald-800 block">Capaian Target</span>
                            <span className="text-xl font-black text-emerald-950">{formatKpiNumber(autoPct)}%</span>
                        </div>
                        <div>
                            <span className="text-[10px] font-bold uppercase text-emerald-800 block">Polaritas</span>
                            <span className={`inline-flex mt-1 px-2 py-0.5 rounded-full text-xs font-bold ${
                                autoPolarity === 'positive' ? 'bg-emerald-200 text-emerald-950' : 'bg-rose-100 text-rose-800'
                            }`}>
                                {autoPolarity === 'positive' ? 'Positif' : 'Negatif'}
                            </span>
                        </div>
                        <div>
                            <span className="text-[10px] font-bold uppercase text-emerald-800 block">Status</span>
                            <span className={`inline-flex mt-1 px-2 py-0.5 rounded-full text-xs font-bold ${statusBadgeClass}`}>
                                {autoStatus}
                            </span>
                        </div>
                    </div>

                    <div>
                        <InputLabel htmlFor="notes" value="Catatan Evaluasi (Manual)" />
                        <textarea id="notes" rows={3} value={data.notes} placeholder="Tuliskan evaluasi capaian, kendala lapangan, atau justifikasi hasil..." className="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-emerald-600 focus:ring-emerald-600 sm:text-sm" onChange={(e) => setData('notes', e.target.value)} />
                        <InputError message={errors.notes} className="mt-1" />
                    </div>

                    <MultiFileUpload
                        label="Unggah Dokumen Bukti Kinerja (Bisa Lebih Dari Satu File)"
                        files={data.attachments}
                        onChange={(files) => setData('attachments', files)}
                        existingAttachments={kpi.attachments || []}
                        removedIds={data.remove_attachment_ids}
                        onToggleRemoveExisting={toggleRemoveExisting}
                        error={getAttachmentError(errors, 'attachments', 'evidence')}
                    />

                    {(kpi.attachments?.length > 0 || kpi.evidence_path) && (
                        <div>
                            <span className="text-[11px] font-semibold text-gray-600 block mb-1">Bukti Tersimpan:</span>
                            <AttachmentList
                                attachments={kpi.attachments || []}
                                legacyHref={kpi.evidence_path ? route('kpis.evidence', kpi.id) : null}
                                legacyLabel="Bukti Capaian KPI"
                                canDownload={canDownloadEvidence}
                            />
                        </div>
                    )}

                    <div className="flex items-center justify-end space-x-3 pt-4 border-t border-gray-100">
                        <button type="button" onClick={onClose} className="rounded-lg border border-gray-300 bg-white px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50">Batal</button>
                        <button type="submit" disabled={processing} className="inline-flex items-center rounded-lg bg-[#194f2b] px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-[#123b20] disabled:opacity-75">
                            <UploadCloud className="h-4 w-4 me-1.5" />
                            {processing ? 'Menyimpan...' : 'Simpan Progres Capaian'}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    );
}
