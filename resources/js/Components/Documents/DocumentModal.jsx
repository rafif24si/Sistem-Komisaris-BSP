import { useEffect } from 'react';
import { useForm } from '@inertiajs/react';
import InputError from '@/Components/InputError';
import InputLabel from '@/Components/InputLabel';
import TextInput from '@/Components/TextInput';
import MultiFileUpload, { getAttachmentError } from '@/Components/Common/MultiFileUpload';
import { getTodayLocalDate } from '@/Utils/dateHelper';
import { X, Sparkles } from 'lucide-react';

export default function DocumentModal({ isOpen, onClose, document = null, departments = [], documentTypes = [], classifications = [], documentStatuses = [] }) {
    const isEdit = !!document;
    const classificationOptions = classifications.length > 0
        ? classifications
        : [{ id: '', code: 'BIASA', name: 'Biasa' }, { id: '', code: 'RAHASIA', name: 'Rahasia' }];
    const statusOptions = documentStatuses.length > 0
        ? documentStatuses
        : [
            { id: '', code: 'TERKENDALI', name: 'Berlaku' },
            { id: '', code: 'KADALUARSA', name: 'Tidak Berlaku' },
        ];
    const defaultClass = classificationOptions[0];
    const defaultStatus = statusOptions.find((s) => s.code === 'TERKENDALI') || statusOptions[0];

    const { data, setData, post, processing, errors, reset, clearErrors } = useForm({
        _method: isEdit ? 'PUT' : 'POST',
        document_number: '',
        title: '',
        department_id: departments[0]?.id || '',
        document_type_id: documentTypes[0]?.id || '',
        effective_date: getTodayLocalDate(),
        expired_date: '',
        control_status: defaultStatus?.code || 'TERKENDALI',
        document_status_id: defaultStatus?.id || '',
        classification_id: defaultClass?.id || '',
        confidentiality: defaultClass?.name || 'Biasa',
        attachments: [],
        remove_attachment_ids: [],
    });

    useEffect(() => {
        clearErrors();
        if (document) {
            setData({
                _method: 'PUT',
                document_number: document.document_number || '',
                title: document.title || '',
                department_id: document.department_id || departments[0]?.id || '',
                document_type_id: document.document_type_id || documentTypes[0]?.id || '',
                effective_date: document.effective_date ? document.effective_date.substring(0, 10) : '',
                expired_date: document.expired_date ? document.expired_date.substring(0, 10) : '',
                control_status: document.control_status || defaultStatus?.code || 'TERKENDALI',
                document_status_id: document.document_status_id || statusOptions.find((s) => s.code === document.control_status)?.id || '',
                classification_id: document.classification_id || defaultClass?.id || '',
                confidentiality: document.confidentiality || defaultClass?.name || 'Biasa',
                attachments: [],
                remove_attachment_ids: [],
            });
        } else {
            reset();
            setData({
                _method: 'POST',
                document_number: '',
                title: '',
                department_id: departments[0]?.id || '',
                document_type_id: documentTypes[0]?.id || '',
                effective_date: getTodayLocalDate(),
                expired_date: '',
                control_status: defaultStatus?.code || 'TERKENDALI',
                document_status_id: defaultStatus?.id || '',
                classification_id: defaultClass?.id || '',
                confidentiality: defaultClass?.name || 'Biasa',
                attachments: [],
                remove_attachment_ids: [],
            });
        }
    }, [document, isOpen, documentTypes]);

    if (!isOpen) return null;

    const handleAutoGenerateNumber = async () => {
        if (!data.department_id || !data.document_type_id) return;
        try {
            const res = await fetch(route('documents.generate-number', {
                department_id: data.department_id,
                document_type_id: data.document_type_id,
            }));
            const result = await res.json();
            if (result.document_number) setData('document_number', result.document_number);
        } catch (err) {
            console.error(err);
        }
    };

    const toggleRemoveExisting = (attId) => {
        const current = data.remove_attachment_ids || [];
        setData('remove_attachment_ids', current.includes(attId) ? current.filter((id) => id !== attId) : [...current, attId]);
    };

    const submit = (e) => {
        e.preventDefault();
        const url = isEdit ? route('documents.update', document.id) : route('documents.store');
        post(url, { forceFormData: true, onSuccess: () => { reset(); onClose(); } });
    };

    return (
        <div className="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-sm overflow-y-auto">
            <div className="relative w-full max-w-2xl rounded-2xl bg-white shadow-2xl my-8 overflow-hidden">
                <div className="flex items-center justify-between border-b border-gray-100 bg-[#194f2b] px-6 py-4 text-white">
                    <h3 className="text-base font-bold">{isEdit ? 'Ubah Dokumen Master' : 'Tambah Dokumen Master SOP / Pedoman'}</h3>
                    <button onClick={onClose} className="rounded-lg p-1 text-emerald-200 hover:bg-white/10"><X className="h-5 w-5" /></button>
                </div>

                <form onSubmit={submit} className="p-6 space-y-4 max-h-[80vh] overflow-y-auto">
                    <div className="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <InputLabel htmlFor="department_id" value="Departemen Pemilik" />
                            <select id="department_id" value={data.department_id} onChange={(e) => setData('department_id', e.target.value)} className="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-emerald-600 focus:ring-emerald-600 sm:text-sm">
                                {departments.map((d) => <option key={d.id} value={d.id}>{d.name} ({d.code})</option>)}
                            </select>
                            <InputError message={errors.department_id} className="mt-1" />
                        </div>
                        <div>
                            <InputLabel htmlFor="document_type_id" value="Tipe Dokumen" />
                            <select id="document_type_id" value={data.document_type_id} onChange={(e) => setData('document_type_id', e.target.value)} className="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-emerald-600 focus:ring-emerald-600 sm:text-sm" required>
                                {document?.document_type_id && !documentTypes.some((t) => Number(t.id) === Number(document.document_type_id)) && (
                                    <option value={document.document_type_id}>
                                        {document.document_type?.code ? `${document.document_type.code} - ${document.document_type.name}` : `Tipe #${document.document_type_id}`} (Nonaktif)
                                    </option>
                                )}
                                {documentTypes.map((t) => <option key={t.id} value={t.id}>{t.code} - {t.name}</option>)}
                            </select>
                            <InputError message={errors.document_type_id} className="mt-1" />
                        </div>
                    </div>

                    <div>
                        <div className="flex items-center justify-between">
                            <InputLabel htmlFor="document_number" value="Nomor Dokumen" />
                            {!isEdit && (
                                <button type="button" onClick={handleAutoGenerateNumber} className="inline-flex items-center text-xs font-semibold text-emerald-700 hover:text-emerald-900">
                                    <Sparkles className="w-3.5 h-3.5 me-1 text-emerald-600" />
                                    Generate Nomor Otomatis
                                </button>
                            )}
                        </div>
                        <TextInput id="document_number" value={data.document_number} placeholder="Contoh: KOM-BSP/SOP/001" className="mt-1 block w-full font-mono text-sm" onChange={(e) => setData('document_number', e.target.value)} required />
                        <InputError message={errors.document_number} className="mt-1" />
                    </div>

                    <div>
                        <InputLabel htmlFor="title" value="Judul Dokumen" />
                        <TextInput id="title" value={data.title} placeholder="Contoh: SOP Tata Naskah Dinas & Persuratan Komisaris" className="mt-1 block w-full" onChange={(e) => setData('title', e.target.value)} required />
                        <InputError message={errors.title} className="mt-1" />
                    </div>

                    <div className="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <InputLabel htmlFor="control_status" value="Status Kelayakan Dokumen (Data Master)" />
                            <select
                                id="control_status"
                                value={data.control_status}
                                onChange={(e) => {
                                    const st = statusOptions.find((s) => s.code === e.target.value);
                                    setData({ ...data, control_status: e.target.value, document_status_id: st?.id || '' });
                                }}
                                className="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-emerald-600 focus:ring-emerald-600 sm:text-sm"
                            >
                                {document?.control_status && !statusOptions.some((s) => s.code === document.control_status) && (
                                    <option value={document.control_status}>
                                        {document.document_status?.name || document.control_status} (Nonaktif)
                                    </option>
                                )}
                                {statusOptions.map((s) => <option key={s.code} value={s.code}>{s.name}</option>)}
                            </select>
                            <InputError message={errors.control_status || errors.document_status_id} className="mt-1" />
                        </div>
                        <div>
                            <InputLabel htmlFor="confidentiality" value="Status Kerahasiaan (Data Master)" />
                            <select
                                id="confidentiality"
                                value={data.confidentiality}
                                onChange={(e) => {
                                    const cls = classificationOptions.find((c) => c.name === e.target.value);
                                    setData({ ...data, confidentiality: e.target.value, classification_id: cls?.id || '' });
                                }}
                                className="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-emerald-600 focus:ring-emerald-600 sm:text-sm"
                            >
                                {classificationOptions.map((c) => <option key={c.code || c.name} value={c.name}>{c.name}</option>)}
                            </select>
                            <InputError message={errors.confidentiality} className="mt-1" />
                        </div>
                    </div>

                    <div className="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <InputLabel htmlFor="effective_date" value="Tanggal Berlaku" />
                            <TextInput id="effective_date" type="date" value={data.effective_date} className="mt-1 block w-full" onChange={(e) => setData('effective_date', e.target.value)} required />
                            <InputError message={errors.effective_date} className="mt-1" />
                        </div>
                        <div>
                            <InputLabel htmlFor="expired_date" value="Batas Kadaluarsa (Opsional — Otomatis 3 Tahun)" />
                            <TextInput id="expired_date" type="date" value={data.expired_date} className="mt-1 block w-full" onChange={(e) => setData('expired_date', e.target.value)} />
                            <InputError message={errors.expired_date} className="mt-1" />
                        </div>
                    </div>

                    <MultiFileUpload
                        label={isEdit ? 'Tambah / Kelola Berkas Dokumen (Dapat Beberapa File)' : 'Unggah Berkas Dokumen Master (Dapat Beberapa File)'}
                        files={data.attachments}
                        onChange={(files) => setData('attachments', files)}
                        existingAttachments={isEdit ? (document?.attachments || []) : []}
                        removedIds={data.remove_attachment_ids}
                        onToggleRemoveExisting={toggleRemoveExisting}
                        required={!isEdit}
                        error={getAttachmentError(errors, 'attachments', 'file')}
                    />

                    <div className="flex items-center justify-end space-x-3 pt-4 border-t border-gray-100">
                        <button type="button" onClick={onClose} className="rounded-lg border border-gray-300 bg-white px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50">Batal</button>
                        <button type="submit" disabled={processing} className="rounded-lg bg-[#194f2b] px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-[#123b20] disabled:opacity-75">
                            {processing ? 'Memproses...' : (isEdit ? 'Simpan Perubahan' : 'Tambah Dokumen')}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    );
}
