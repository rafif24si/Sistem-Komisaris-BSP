import { useEffect } from 'react';
import { useForm } from '@inertiajs/react';
import InputError from '@/Components/InputError';
import InputLabel from '@/Components/InputLabel';
import TextInput from '@/Components/TextInput';
import { X, ShieldAlert } from 'lucide-react';

export default function DocumentClassificationModal({ isOpen, onClose, classification = null }) {
    const isEdit = !!classification;
    const { data, setData, post, put, processing, errors, reset, clearErrors } = useForm({
        code: '',
        name: '',
        is_active: true,
    });

    useEffect(() => {
        clearErrors();
        if (classification) {
            setData({
                code: classification.code || '',
                name: classification.name || '',
                is_active: classification.is_active ?? true,
            });
        } else {
            reset();
            setData({ code: '', name: '', is_active: true });
        }
    }, [classification, isOpen]);

    if (!isOpen) return null;

    const submit = (e) => {
        e.preventDefault();
        const opts = { onSuccess: () => { reset(); onClose(); } };
        if (isEdit) put(route('document-classifications.update', classification.id), opts);
        else post(route('document-classifications.store'), opts);
    };

    return (
        <div className="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-sm">
            <div className="relative w-full max-w-md rounded-2xl bg-white shadow-2xl overflow-hidden">
                <div className="flex items-center justify-between border-b border-gray-100 bg-[#194f2b] px-6 py-4 text-white">
                    <div className="flex items-center space-x-2">
                        <ShieldAlert className="h-5 w-5 text-emerald-300" />
                        <h3 className="text-base font-bold">{isEdit ? 'Ubah Status & Kerahasiaan' : 'Tambah Status & Kerahasiaan'}</h3>
                    </div>
                    <button onClick={onClose} className="rounded-lg p-1 text-emerald-200 hover:bg-white/10">
                        <X className="h-5 w-5" />
                    </button>
                </div>

                <form onSubmit={submit} className="p-6 space-y-4">
                    <div>
                        <InputLabel htmlFor="dc_code" value="Kode Klasifikasi" />
                        <TextInput
                            id="dc_code"
                            value={data.code}
                            placeholder="Contoh: BIASA, RAHASIA"
                            className="mt-1 block w-full uppercase font-mono"
                            onChange={(e) => setData('code', e.target.value.toUpperCase())}
                            required
                        />
                        <InputError message={errors.code} className="mt-1" />
                    </div>

                    <div>
                        <InputLabel htmlFor="dc_name" value="Nama Status / Kerahasiaan" />
                        <TextInput
                            id="dc_name"
                            value={data.name}
                            placeholder="Contoh: Biasa, Rahasia"
                            className="mt-1 block w-full"
                            onChange={(e) => setData('name', e.target.value)}
                            required
                        />
                        <InputError message={errors.name} className="mt-1" />
                    </div>

                    <label className="flex items-center space-x-2 text-sm text-gray-700 cursor-pointer">
                        <input
                            type="checkbox"
                            checked={data.is_active}
                            onChange={(e) => setData('is_active', e.target.checked)}
                            className="rounded border-gray-300 text-[#194f2b] focus:ring-[#194f2b]"
                        />
                        <span>Aktif (Tampilkan pada pilihan Dokumen &amp; Surat)</span>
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
