import { useEffect } from 'react';
import { useForm } from '@inertiajs/react';
import InputError from '@/Components/InputError';
import InputLabel from '@/Components/InputLabel';
import TextInput from '@/Components/TextInput';
import { X, Ruler } from 'lucide-react';

export default function KpiUnitModal({ isOpen, onClose, kpiUnit = null }) {
    const isEdit = !!kpiUnit;
    const { data, setData, post, put, processing, errors, reset, clearErrors } = useForm({
        name: '',
        symbol: '',
        is_active: true,
    });

    useEffect(() => {
        clearErrors();
        if (kpiUnit) {
            setData({
                name: kpiUnit.name || '',
                symbol: kpiUnit.symbol || '',
                is_active: kpiUnit.is_active ?? true,
            });
        } else {
            reset();
            setData({ name: '', symbol: '', is_active: true });
        }
    }, [kpiUnit, isOpen]);

    if (!isOpen) return null;

    const submit = (e) => {
        e.preventDefault();
        const opts = { onSuccess: () => { reset(); onClose(); } };
        if (isEdit) put(route('kpi-units.update', kpiUnit.id), opts);
        else post(route('kpi-units.store'), opts);
    };

    return (
        <div className="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-sm">
            <div className="relative w-full max-w-md rounded-2xl bg-white shadow-2xl overflow-hidden">
                <div className="flex items-center justify-between border-b border-gray-100 bg-[#194f2b] px-6 py-4 text-white">
                    <div className="flex items-center space-x-2">
                        <Ruler className="h-5 w-5 text-emerald-300" />
                        <h3 className="text-base font-bold">{isEdit ? 'Ubah Satuan Ukur KPI' : 'Tambah Satuan Ukur KPI'}</h3>
                    </div>
                    <button onClick={onClose} className="rounded-lg p-1 text-emerald-200 hover:bg-white/10">
                        <X className="h-5 w-5" />
                    </button>
                </div>

                <form onSubmit={submit} className="p-6 space-y-4">
                    <div>
                        <InputLabel htmlFor="ku_name" value="Nama Satuan Ukur" />
                        <TextInput
                            id="ku_name"
                            value={data.name}
                            placeholder="Contoh: Dokumen, Kegiatan, Hari, Persen, Laporan"
                            className="mt-1 block w-full"
                            onChange={(e) => setData('name', e.target.value)}
                            required
                        />
                        <InputError message={errors.name} className="mt-1" />
                    </div>

                    <div>
                        <InputLabel htmlFor="ku_symbol" value="Simbol / Singkatan (Opsional)" />
                        <TextInput
                            id="ku_symbol"
                            value={data.symbol}
                            placeholder="Contoh: %, Hari, Dokumen"
                            className="mt-1 block w-full"
                            onChange={(e) => setData('symbol', e.target.value)}
                        />
                        <InputError message={errors.symbol} className="mt-1" />
                    </div>

                    <label className="flex items-center space-x-2 text-sm text-gray-700 cursor-pointer">
                        <input
                            type="checkbox"
                            checked={data.is_active}
                            onChange={(e) => setData('is_active', e.target.checked)}
                            className="rounded border-gray-300 text-[#194f2b] focus:ring-[#194f2b]"
                        />
                        <span>Aktif (Tampilkan pada pilihan form KPI)</span>
                    </label>

                    <div className="flex justify-end space-x-2 pt-3 border-t border-gray-100">
                        <button type="button" onClick={onClose} className="px-4 py-2 text-sm font-medium text-gray-700 bg-white border border-gray-300 rounded-lg hover:bg-gray-50">
                            Batal
                        </button>
                        <button type="submit" disabled={processing} className="px-4 py-2 text-sm font-semibold text-white bg-[#194f2b] rounded-lg hover:bg-[#123b20] disabled:opacity-70">
                            {processing ? 'Menyimpan...' : 'Simpan'}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    );
}
