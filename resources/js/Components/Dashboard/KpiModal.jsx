import { useEffect } from 'react';
import { useForm } from '@inertiajs/react';
import InputLabel from '@/Components/InputLabel';
import TextInput from '@/Components/TextInput';
import InputError from '@/Components/InputError';
import MultiFileUpload, { getAttachmentError } from '@/Components/Common/MultiFileUpload';
import {
    calculateKpiPercentage,
    formatKpiNumber,
    resolveAutoPolarity,
    resolveAutoStatus,
    resolveKpiUnitLabel,
} from '@/Utils/kpiHelper';
import { X, Target } from 'lucide-react';

export default function KpiModal({ isOpen, onClose, kpi = null, kpiCategories = [], kpiPeriods = [], kpiUnits = [] }) {
    const isEdit = !!kpi;
    const defaultPeriodId = kpiPeriods.find((p) => p.is_active)?.id || kpiPeriods[0]?.id || '';
    const defaultCategory = kpiCategories[0]?.name || '';
    const defaultUnitId = kpiUnits[0]?.id || '';
    const defaultUnitName = kpiUnits[0]?.name || '';

    const { data, setData, post, processing, errors, reset, clearErrors } = useForm({
        _method: isEdit ? 'PUT' : 'POST',
        title: '',
        category: defaultCategory,
        target_value: 0,
        realization_value: 0,
        kpi_unit_id: defaultUnitId,
        unit: defaultUnitName,
        kpi_period_id: defaultPeriodId,
        status: 'Belum Tercapai',
        notes: '',
        order_index: 0,
        attachments: [],
        remove_attachment_ids: [],
    });

    useEffect(() => {
        clearErrors();
        if (kpi) {
            const matchedUnit = kpiUnits.find(
                (u) => String(u.id) === String(kpi.kpi_unit_id) || u.name === kpi.unit || u.symbol === kpi.unit
            );
            const resolvedUnitName = resolveKpiUnitLabel(kpi, kpiUnits) || defaultUnitName;
            setData({
                _method: 'PUT',
                title: kpi.title || '',
                category: kpi.category || defaultCategory,
                target_value: kpi.target_value ?? 0,
                realization_value: kpi.realization_value ?? 0,
                kpi_unit_id: kpi.kpi_unit_id || matchedUnit?.id || defaultUnitId,
                unit: resolvedUnitName,
                kpi_period_id: kpi.kpi_period_id || defaultPeriodId,
                status: resolveAutoStatus(kpi.target_value ?? 0, kpi.realization_value ?? 0),
                notes: kpi.notes || '',
                order_index: kpi.order_index ?? 0,
                attachments: [],
                remove_attachment_ids: [],
            });
        } else {
            reset();
            setData({
                _method: 'POST',
                title: '',
                category: defaultCategory,
                target_value: 0,
                realization_value: 0,
                kpi_unit_id: defaultUnitId,
                unit: defaultUnitName,
                kpi_period_id: defaultPeriodId,
                status: 'Belum Tercapai',
                notes: '',
                order_index: 0,
                attachments: [],
                remove_attachment_ids: [],
            });
        }
    }, [kpi, isOpen, kpiUnits.length, kpiPeriods.length, kpiCategories.length]);

    if (!isOpen) return null;

    const autoPct = calculateKpiPercentage(data.target_value, data.realization_value);
    const autoPolarity = resolveAutoPolarity(data.target_value, data.realization_value);
    const autoStatus = resolveAutoStatus(data.target_value, data.realization_value);

    const handleNumericChange = (field, rawValue) => {
        const nextTarget = field === 'target_value' ? rawValue : data.target_value;
        const nextRealization = field === 'realization_value' ? rawValue : data.realization_value;
        setData({
            ...data,
            [field]: rawValue,
            status: resolveAutoStatus(nextTarget, nextRealization),
        });
    };

    const handleUnitChange = (unitId) => {
        const u = kpiUnits.find((item) => String(item.id) === String(unitId));
        setData({ ...data, kpi_unit_id: unitId, unit: u ? u.name : '' });
    };

    const toggleRemoveExisting = (attId) => {
        const current = data.remove_attachment_ids || [];
        setData('remove_attachment_ids', current.includes(attId) ? current.filter((id) => id !== attId) : [...current, attId]);
    };

    const handleFormSubmit = (e) => {
        e.preventDefault();
        const url = isEdit ? route('kpis.update', kpi.id) : route('kpis.store');
        post(url, {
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
            <div className="relative w-full max-w-xl rounded-2xl bg-white shadow-2xl my-8 overflow-hidden">
                <div className="flex items-center justify-between border-b border-gray-100 bg-[#194f2b] px-6 py-4 text-white">
                    <div className="flex items-center space-x-2">
                        <Target className="h-5 w-5 text-emerald-300" />
                        <h3 className="text-base font-bold">{isEdit ? 'Sesuaikan Indikator Kinerja (KPI)' : 'Tambah Target KPI Baru'}</h3>
                    </div>
                    <button type="button" onClick={onClose} className="rounded-lg p-1 text-emerald-200 hover:bg-white/10"><X className="h-5 w-5" /></button>
                </div>

                <form onSubmit={handleFormSubmit} className="p-6 space-y-4 max-h-[85vh] overflow-y-auto">
                    <div>
                        <InputLabel htmlFor="title" value="Nama Indikator Kinerja (KPI)" />
                        <TextInput id="title" value={data.title} placeholder="Contoh: Penyelesaian Pengawasan Berkala Komisaris" className="mt-1 block w-full" onChange={(e) => setData('title', e.target.value)} required />
                        <InputError message={errors.title} className="mt-1" />
                    </div>

                    <div className="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <InputLabel htmlFor="category" value="Kategori KPI" />
                            <select id="category" value={data.category} onChange={(e) => setData('category', e.target.value)} className="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-emerald-600 focus:ring-emerald-600 sm:text-sm">
                                {kpiCategories.map((c) => <option key={c.id || c.name} value={c.name}>{c.name}</option>)}
                            </select>
                            <InputError message={errors.category} className="mt-1" />
                        </div>
                        <div>
                            <InputLabel htmlFor="kpi_period_id" value="Tahun Periode KPI" />
                            <select id="kpi_period_id" value={data.kpi_period_id} onChange={(e) => setData('kpi_period_id', e.target.value)} className="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-emerald-600 focus:ring-emerald-600 sm:text-sm" required>
                                <option value="">Pilih Tahun Periode</option>
                                {kpiPeriods.map((p) => (
                                    <option key={p.id} value={p.id}>Tahun {p.year} {p.is_active ? '(Aktif Berjalan)' : ''}</option>
                                ))}
                            </select>
                            <InputError message={errors.kpi_period_id} className="mt-1" />
                        </div>
                    </div>

                    <div className="grid grid-cols-1 sm:grid-cols-3 gap-3">
                        <div>
                            <InputLabel htmlFor="target_value" value="Nilai Target" />
                            <TextInput id="target_value" type="number" step="any" min="0" value={data.target_value} className="mt-1 block w-full" onChange={(e) => handleNumericChange('target_value', e.target.value)} required />
                            <InputError message={errors.target_value} className="mt-1" />
                        </div>
                        <div>
                            <InputLabel htmlFor="realization_value" value="Realisasi Saat Ini" />
                            <TextInput id="realization_value" type="number" step="any" min="0" value={data.realization_value} className="mt-1 block w-full" onChange={(e) => handleNumericChange('realization_value', e.target.value)} required />
                            <InputError message={errors.realization_value} className="mt-1" />
                        </div>
                        <div>
                            <InputLabel htmlFor="kpi_unit_id" value="Satuan Ukur (Master)" />
                            <select id="kpi_unit_id" value={data.kpi_unit_id} onChange={(e) => handleUnitChange(e.target.value)} className="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-emerald-600 focus:ring-emerald-600 sm:text-sm" required>
                                <option value="">Pilih Satuan</option>
                                {kpiUnits.map((u) => (
                                    <option key={u.id} value={u.id}>{u.name}</option>
                                ))}
                            </select>
                            <InputError message={errors.kpi_unit_id || errors.unit} className="mt-1" />
                        </div>
                    </div>

                    <div className="grid grid-cols-1 sm:grid-cols-3 gap-3 rounded-xl border border-emerald-200 bg-emerald-50/70 p-3 text-xs">
                        <div>
                            <span className="text-[10px] font-bold uppercase text-emerald-800 block">Capaian Target (Otomatis)</span>
                            <span className="text-xl font-black text-emerald-950">{formatKpiNumber(autoPct)}%</span>
                        </div>
                        <div>
                            <span className="text-[10px] font-bold uppercase text-emerald-800 block">Polaritas (Otomatis)</span>
                            <span className={`inline-flex mt-1 px-2.5 py-0.5 rounded-full text-xs font-bold ${
                                autoPolarity === 'positive' ? 'bg-emerald-200 text-emerald-950' : 'bg-rose-100 text-rose-800'
                            }`}>
                                {autoPolarity === 'positive' ? 'Positif (≥ 50%)' : 'Negatif (< 50%)'}
                            </span>
                        </div>
                        <div>
                            <span className="text-[10px] font-bold uppercase text-emerald-800 block">Status Ketercapaian</span>
                            <span className={`inline-flex mt-1 px-2.5 py-0.5 rounded-full text-xs font-bold ${statusBadgeClass}`}>
                                {autoStatus}
                            </span>
                        </div>
                    </div>

                    <div>
                        <InputLabel htmlFor="notes" value="Catatan Evaluasi (Manual)" />
                        <textarea id="notes" rows={2} value={data.notes} placeholder="Catatan analisis tindak lanjut, kendala, atau rincian capaian..." className="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-emerald-600 focus:ring-emerald-600 sm:text-sm" onChange={(e) => setData('notes', e.target.value)} />
                        <InputError message={errors.notes} className="mt-1" />
                    </div>

                    <MultiFileUpload
                        label="Unggah Berkas Bukti Kinerja (Opsional — Dapat Beberapa File)"
                        files={data.attachments}
                        onChange={(files) => setData('attachments', files)}
                        existingAttachments={isEdit ? (kpi?.attachments || []) : []}
                        removedIds={data.remove_attachment_ids}
                        onToggleRemoveExisting={toggleRemoveExisting}
                        error={getAttachmentError(errors, 'attachments', 'evidence')}
                    />

                    <div className="flex items-center justify-end space-x-3 pt-3 border-t border-gray-100">
                        <button type="button" onClick={onClose} className="rounded-lg border border-gray-300 bg-white px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50">Batal</button>
                        <button type="submit" disabled={processing} className="rounded-lg bg-[#194f2b] px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-[#123b20] disabled:opacity-75">
                            {processing ? 'Menyimpan...' : (isEdit ? 'Perbarui KPI' : 'Simpan KPI')}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    );
}
