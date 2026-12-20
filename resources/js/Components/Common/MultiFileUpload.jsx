import { useRef } from 'react';
import { Upload, X, FileText, Trash2 } from 'lucide-react';
import InputError from '@/Components/InputError';

export const getAttachmentError = (errors, field = 'attachments', legacyKey = null) => {
    if (!errors) return null;
    if (errors[field]) return errors[field];
    const nested = Object.entries(errors).find(([k]) => k.startsWith(`${field}.`));
    if (nested) return nested[1];
    return legacyKey ? errors[legacyKey] || null : null;
};

const formatBytes = (bytes) => {
    if (!bytes) return '';
    if (bytes < 1024) return `${bytes} B`;
    if (bytes < 1024 * 1024) return `${(bytes / 1024).toFixed(1)} KB`;
    return `${(bytes / (1024 * 1024)).toFixed(2)} MB`;
};

export default function MultiFileUpload({
    label = 'Unggah Berkas Lampiran (Dapat Memilih Beberapa File)',
    files = [],
    onChange,
    existingAttachments = [],
    removedIds = [],
    onToggleRemoveExisting,
    accept = '.pdf,.doc,.docx,.xls,.xlsx,.jpg,.jpeg,.png',
    helperText = 'Format aman (PDF, DOC/DOCX, XLS/XLSX, JPG, PNG). Maks. 10MB per file.',
    required = false,
    error = null,
}) {
    const inputRef = useRef(null);

    const handleFileSelect = (e) => {
        const picked = Array.from(e.target.files || []);
        if (picked.length > 0) {
            onChange([...(files || []), ...picked]);
        }
        if (inputRef.current) inputRef.current.value = '';
    };

    const removeNewFile = (index) => {
        onChange((files || []).filter((_, i) => i !== index));
    };

    return (
        <div>
            <label className="block text-sm font-medium text-gray-700 mb-1">
                {label} {required && <span className="text-red-500">*</span>}
            </label>

            <div className="rounded-xl border border-dashed border-emerald-300 bg-emerald-50/40 p-3">
                <div className="flex flex-wrap items-center justify-between gap-2">
                    <button
                        type="button"
                        onClick={() => inputRef.current?.click()}
                        className="inline-flex items-center px-3 py-1.5 rounded-lg bg-[#194f2b] text-white text-xs font-semibold hover:bg-[#123b20] transition-colors"
                    >
                        <Upload className="h-3.5 w-3.5 me-1.5" />
                        Pilih File (Bisa Banyak)
                    </button>
                    <span className="text-[11px] text-gray-500">
                        {(files || []).length > 0 ? `${files.length} berkas baru siap diunggah` : 'Belum ada file baru dipilih'}
                    </span>
                </div>
                <input
                    ref={inputRef}
                    type="file"
                    multiple
                    accept={accept}
                    onChange={handleFileSelect}
                    className="hidden"
                />
                <p className="text-[11px] text-gray-500 mt-1.5">{helperText}</p>
            </div>

            {existingAttachments.length > 0 && (
                <div className="mt-2 space-y-1.5">
                    <div className="text-[11px] font-semibold text-gray-600">Lampiran Tersimpan Saat Ini:</div>
                    {existingAttachments.map((att) => {
                        const isRemoved = removedIds.includes(att.id);
                        return (
                            <div
                                key={att.id}
                                className={`flex items-center justify-between gap-2 px-3 py-1.5 rounded-lg border text-xs ${
                                    isRemoved ? 'bg-red-50 border-red-200 line-through text-red-500' : 'bg-slate-50 border-slate-200 text-gray-700'
                                }`}
                            >
                                <div className="flex items-center gap-2 min-w-0">
                                    <FileText className="h-3.5 w-3.5 text-emerald-700 shrink-0" />
                                    <span className="truncate font-medium">{att.original_name}</span>
                                    {att.file_size > 0 && <span className="text-[10px] text-gray-400 shrink-0">({formatBytes(att.file_size)})</span>}
                                </div>
                                {onToggleRemoveExisting && (
                                    <button
                                        type="button"
                                        onClick={() => onToggleRemoveExisting(att.id)}
                                        className={`text-[11px] font-semibold px-2 py-0.5 rounded ${
                                            isRemoved ? 'bg-white text-gray-700 border border-gray-300' : 'text-red-600 hover:bg-red-100'
                                        }`}
                                    >
                                        {isRemoved ? 'Batalkan' : <Trash2 className="h-3.5 w-3.5" />}
                                    </button>
                                )}
                            </div>
                        );
                    })}
                </div>
            )}

            {(files || []).length > 0 && (
                <div className="mt-2 space-y-1.5">
                    {(files || []).map((file, idx) => (
                        <div
                            key={`${file.name}-${idx}`}
                            className="flex items-center justify-between gap-2 px-3 py-1.5 rounded-lg bg-emerald-50 border border-emerald-200 text-xs text-emerald-900"
                        >
                            <div className="flex items-center gap-2 min-w-0">
                                <FileText className="h-3.5 w-3.5 text-emerald-700 shrink-0" />
                                <span className="truncate font-medium">{file.name}</span>
                                <span className="text-[10px] text-emerald-700/80 shrink-0">({formatBytes(file.size)})</span>
                            </div>
                            <button
                                type="button"
                                onClick={() => removeNewFile(idx)}
                                className="p-0.5 text-emerald-700 hover:text-red-600 rounded"
                                title="Hapus dari daftar unggah"
                            >
                                <X className="h-3.5 w-3.5" />
                            </button>
                        </div>
                    ))}
                </div>
            )}

            <InputError message={error} className="mt-1" />
        </div>
    );
}
