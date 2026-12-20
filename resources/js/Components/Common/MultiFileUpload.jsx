import { useRef, useState } from 'react';
import { Upload, X, FileText, Trash2, RotateCcw } from 'lucide-react';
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
    label = 'Unggah Berkas Lampiran',
    files = [],
    onChange,
    existingAttachments = [],
    removedIds = [],
    onToggleRemoveExisting,
    accept = '.pdf,.doc,.docx,.xls,.xlsx,.jpg,.jpeg,.png',
    helperText = 'Format didukung: PDF, Word, Excel, dan gambar (JPG/PNG) — maks. 10 MB per berkas.',
    required = false,
    error = null,
}) {
    const inputRef = useRef(null);
    const [isDragging, setIsDragging] = useState(false);

    const appendFiles = (fileList) => {
        const picked = Array.from(fileList || []);
        if (picked.length > 0) {
            onChange([...(files || []), ...picked]);
        }
    };

    const handleFileSelect = (e) => {
        appendFiles(e.target.files);
        if (inputRef.current) inputRef.current.value = '';
    };

    const handleDrop = (e) => {
        e.preventDefault();
        setIsDragging(false);
        appendFiles(e.dataTransfer?.files);
    };

    const removeNewFile = (index) => {
        onChange((files || []).filter((_, i) => i !== index));
    };

    return (
        <div>
            <label className="block text-sm font-medium text-gray-700 mb-1.5">
                {label} {required && <span className="text-red-500">*</span>}
            </label>

            <div
                onDragOver={(e) => { e.preventDefault(); setIsDragging(true); }}
                onDragLeave={() => setIsDragging(false)}
                onDrop={handleDrop}
                className={`rounded-xl border border-dashed p-3.5 transition-colors ${
                    isDragging
                        ? 'border-[#194f2b] bg-emerald-50/40'
                        : 'border-slate-300 bg-slate-50/70 hover:border-emerald-600/50 hover:bg-emerald-50/20'
                }`}
            >
                <div className="flex flex-wrap items-center justify-between gap-2">
                    <button
                        type="button"
                        onClick={() => inputRef.current?.click()}
                        className="inline-flex items-center px-3 py-1.5 rounded-lg border border-[#194f2b] bg-white text-[#194f2b] text-xs font-semibold hover:bg-[#194f2b] hover:text-white transition-colors shadow-2xs"
                    >
                        <Upload className="h-3.5 w-3.5 me-1.5" />
                        Pilih Berkas
                    </button>
                    <span className="text-[11px] text-gray-500">
                        {(files || []).length > 0
                            ? `${files.length} berkas siap diunggah`
                            : 'Seret berkas ke sini atau klik Pilih Berkas'}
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
                <p className="text-[11px] text-gray-500 mt-2">{helperText}</p>
            </div>

            {existingAttachments.length > 0 && (
                <div className="mt-2.5 rounded-xl border border-gray-200 bg-white divide-y divide-gray-100 overflow-hidden">
                    {existingAttachments.map((att) => {
                        const isRemoved = removedIds.includes(att.id);
                        return (
                            <div
                                key={att.id}
                                className={`flex items-center justify-between gap-2 px-3 py-2 text-xs ${
                                    isRemoved ? 'bg-red-50/50 text-red-500 line-through' : 'text-gray-700'
                                }`}
                            >
                                <div className="flex items-center gap-2 min-w-0">
                                    <FileText className="h-3.5 w-3.5 text-emerald-700 shrink-0" />
                                    <span className="truncate font-medium">{att.original_name}</span>
                                    {att.file_size > 0 && <span className="text-[11px] text-gray-400 shrink-0">{formatBytes(att.file_size)}</span>}
                                </div>
                                {onToggleRemoveExisting && (
                                    <button
                                        type="button"
                                        onClick={() => onToggleRemoveExisting(att.id)}
                                        className={
                                            isRemoved
                                                ? 'inline-flex items-center text-[11px] font-medium px-2 py-0.5 rounded-md bg-white text-gray-700 border border-gray-300'
                                                : 'p-1 text-red-500 hover:text-red-700 hover:bg-red-50 rounded-md'
                                        }
                                        title={isRemoved ? 'Batalkan penghapusan' : 'Hapus berkas'}
                                    >
                                        {isRemoved ? <RotateCcw className="h-3 w-3" /> : <Trash2 className="h-3.5 w-3.5" />}
                                    </button>
                                )}
                            </div>
                        );
                    })}
                </div>
            )}

            {(files || []).length > 0 && (
                <div className="mt-2.5 rounded-xl border border-emerald-200/80 bg-white divide-y divide-gray-100 overflow-hidden">
                    {(files || []).map((file, idx) => (
                        <div
                            key={`${file.name}-${idx}`}
                            className="flex items-center justify-between gap-2 px-3 py-2 text-xs text-gray-800"
                        >
                            <div className="flex items-center gap-2 min-w-0">
                                <span className="inline-flex items-center px-1.5 py-0.5 rounded bg-emerald-50 text-[#194f2b] text-[10px] font-semibold border border-emerald-200 shrink-0">
                                    Baru
                                </span>
                                <span className="truncate font-medium">{file.name}</span>
                                <span className="text-[11px] text-gray-400 shrink-0">{formatBytes(file.size)}</span>
                            </div>
                            <button
                                type="button"
                                onClick={() => removeNewFile(idx)}
                                className="p-0.5 text-gray-400 hover:text-red-600 rounded"
                                title="Batalkan berkas ini"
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
