import { useEffect } from 'react';
import { useForm } from '@inertiajs/react';
import InputError from '@/Components/InputError';
import InputLabel from '@/Components/InputLabel';
import TextInput from '@/Components/TextInput';
import { X, FileCheck2 } from 'lucide-react';

export default function DocumentStatusModal({ isOpen, onClose, documentStatus = null }) {
    const isEdit = !!documentStatus;
    const isSystem = Boolean(documentStatus?.is_system);

    const { data, setData, post, put, processing, errors, reset, clearErrors } = useForm({
        code: '',
        name: '',
        is_active: true,
    });

    useEffect(() => {
        clearErrors();
        if (documentStatus) {
            setData({
                code: documentStatus.code || '',
                name: documentStatus.name || '',
                is_active: documentStatus.is_active ?? true,
            });
        } else {
            reset();
            setData({ code: '', name: '', is_active: true });
        }
    }, [documentStatus, isOpen]);

    if (!isOpen) return null;

    const submit = (e) => {
        e.preventDefault();
        const opts = { onSuccess: () => { reset(); onClose(); } };
        if (isEdit) put(route('document-statuses.update', documentStatus.id), opts);
        else post(route('document-statuses.store'), opts);
    };

    return (
        <div className="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-sm">
            <div className="relative w-full max-w-md rounded-2xl bg-white shadow-2xl overflow-hidden">
                <div className="flex items-center justify-between border-b border-gray-100 bg-[#194f2b] px-6 py-4 text-white">
                    <div className="flex items-center space-x-2">
                        <FileCheck2 className="h-5 w-5 text-emerald-300" />
                        <h3 className="text-base font-bold">
                            {isEdit ? 'Ubah Status Kelayakan Dokumen' : 'Tambah Status Kelayakan Dokumen'}
                        </h3>
                    </div>
                    <button onClick={onClose} className="rounded-lg p-1 text-emerald-200 hover:bg-white/10">
                        <X className="h-5 w-5" />
                    </button>
                </div>

                <form onSubmit={submit} className="p-6 space-y-4">
                    <div>
                        <InputLabel htmlFor="ds_code" value="Kode Status Kelayakan" />
                        <TextInput
                            id="ds_code"
                            value={data.code}
                            disabled={isSystem}
                            placeholder="Contoh: REVISI, DRAFT_PENYUSUNAN"
                            className={`mt-1 block w-full uppercase font-mono ${isSystem ? 'bg-slate-100 text-gray-500 cursor-not-allowed' : ''}`}
                            onChange={(e) => setData('code', e.target.value.toUpperCase().replace(/[^A-Z0-9_]/g, '_'))}
                            required
                        />
                        {isSystem && (
                            <p className="mt-1 text-[11px] text-amber-700">
                                Kode status inti sistem dikunci untuk menjaga mekanisme retensi 3 tahun dan versi otomatis, namun nama tampilannya dapat diubah.
                            </p>
                        )}
                        <InputError message={errors.code} className="mt-1" />
                    </div>

                    <div>
                        <InputLabel htmlFor="ds_name" value="Nama Status Kelayakan" />
                        <TextInput
                            id="ds_name"
                            value={data.name}
                            placeholder="Contoh: Berlaku, Tidak Berlaku"
                            className="mt-1 block w-full"
                            onChange={(e) => setData('name', e.target.value)}
                            required
                        />
                        <InputError message={errors.name} className="mt-1" />
                    </div>

                    <label className={`flex items-center space-x-2 text-sm text-gray-700 ${isSystem ? 'opacity-60 cursor-not-allowed' : 'cursor-pointer'}`}>
                        <input
                            type="checkbox"
                            checked={isSystem ? true : data.is_active}
                            disabled={isSystem}
                            onChange={(e) => setData('is_active', e.target.checked)}
                            className="rounded border-gray-300 text-[#194f2b] focus:ring-[#194f2b]"
                        />
                        <span>Aktif (Tampilkan pada pilihan Dokumen Master SOP)</span>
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
