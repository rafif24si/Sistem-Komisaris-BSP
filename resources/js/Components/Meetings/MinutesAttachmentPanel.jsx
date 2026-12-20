import { useRef, useState } from 'react';
import { getAttachmentError } from '@/Components/Common/MultiFileUpload';
import MinutesAttachmentRow, { formatFileBytes } from '@/Components/Meetings/MinutesAttachmentRow';
import InputError from '@/Components/InputError';
import { Download, Upload, X, FileText, FolderOpen } from 'lucide-react';

const EXTENDED_ACCEPT = '.pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.txt,.rtf,.odt,.ods,.odp,.jpg,.jpeg,.png,.webp,.zip';

export default function MinutesAttachmentPanel({
    meeting,
    canEdit = false,
    data,
    setData,
    errors,
    onQuickUploadSubmit,
    processing = false,
}) {
    const inputRef = useRef(null);
    const [isDragging, setIsDragging] = useState(false);

    const existingAttachments = Array.isArray(meeting?.attachments) ? meeting.attachments : [];
    const hasLegacyFile = Boolean(meeting?.minutes_attachment_path) && existingAttachments.length === 0;
    const queuedFiles = data.minutes_attachments || [];
    const removedIds = data.remove_attachment_ids || [];
    const uploadError = getAttachmentError(errors, 'minutes_attachments', 'minutes_attachment');

    const appendFiles = (fileList) => {
        const picked = Array.from(fileList || []);
        if (picked.length > 0) {
            setData('minutes_attachments', [...queuedFiles, ...picked]);
        }
    };

    const handleFileSelect = (e) => {
        appendFiles(e.target.files);
        if (inputRef.current) inputRef.current.value = '';
    };

    const handleDrop = (e) => {
        e.preventDefault();
        setIsDragging(false);
        if (canEdit) appendFiles(e.dataTransfer?.files);
    };

    const toggleRemoveExisting = (attId) => {
        setData(
            'remove_attachment_ids',
            removedIds.includes(attId) ? removedIds.filter((id) => id !== attId) : [...removedIds, attId]
        );
    };

    const removeQueuedFile = (index) => {
        setData('minutes_attachments', queuedFiles.filter((_, i) => i !== index));
    };

    const resetPendingChanges = () => {
        setData((prev) => ({
            ...prev,
            minutes_attachments: [],
            remove_attachment_ids: [],
        }));
    };

    const hasPendingChanges = queuedFiles.length > 0 || removedIds.length > 0;
    const pendingParts = [
        queuedFiles.length > 0 ? `${queuedFiles.length} berkas baru` : null,
        removedIds.length > 0 ? `${removedIds.length} ditandai hapus` : null,
    ].filter(Boolean);

    return (
        <div className="space-y-5">
            {existingAttachments.length > 0 ? (
                <div className="rounded-xl border border-gray-200 bg-white divide-y divide-gray-100 overflow-hidden">
                    {existingAttachments.map((att) => (
                        <MinutesAttachmentRow
                            key={att.id}
                            attachment={att}
                            isRemoved={removedIds.includes(att.id)}
                            canEdit={canEdit}
                            onToggleRemove={toggleRemoveExisting}
                        />
                    ))}
                </div>
            ) : hasLegacyFile ? (
                <div className="flex items-center justify-between gap-3 px-4 py-3 rounded-xl border border-gray-200 bg-white">
                    <div className="flex items-center gap-3 min-w-0">
                        <FileText className="h-4 w-4 text-emerald-700 shrink-0" />
                        <span className="text-sm font-medium text-gray-900 truncate">Berkas Notulen Tersimpan</span>
                    </div>
                    <a
                        href={route('meetings.minutes-attachment', meeting.id)}
                        className="inline-flex items-center px-3 py-1.5 text-xs font-semibold text-white bg-[#194f2b] rounded-lg hover:bg-[#123b20]"
                    >
                        <Download className="h-3.5 w-3.5 me-1.5" />
                        Unduh
                    </a>
                </div>
            ) : (
                <div className="flex items-center gap-3 px-4 py-5 rounded-xl border border-gray-200 bg-slate-50/60 text-sm text-gray-500">
                    <FolderOpen className="h-5 w-5 text-gray-400 shrink-0" />
                    <span>Belum ada berkas notulen yang diunggah untuk rapat ini.</span>
                </div>
            )}

            {canEdit && (
                <div className="space-y-3">
                    <div
                        onDragOver={(e) => { e.preventDefault(); setIsDragging(true); }}
                        onDragLeave={() => setIsDragging(false)}
                        onDrop={handleDrop}
                        className={`flex flex-col sm:flex-row sm:items-center justify-between gap-3 rounded-xl border border-dashed px-4 py-3.5 transition-colors ${
                            isDragging
                                ? 'border-[#194f2b] bg-emerald-50/40'
                                : 'border-slate-300 bg-slate-50/70 hover:border-emerald-600/50 hover:bg-emerald-50/20'
                        }`}
                    >
                        <div className="min-w-0">
                            <p className="text-xs font-semibold text-gray-800">
                                Seret berkas ke area ini atau pilih dari perangkat Anda
                            </p>
                            <p className="text-[11px] text-gray-500 mt-0.5">
                                PDF, Word, Excel, PowerPoint, gambar (JPG/PNG/WEBP), TXT/RTF, ZIP &bull; Maks. 10 MB per berkas
                            </p>
                        </div>
                        <button
                            type="button"
                            onClick={() => inputRef.current?.click()}
                            className="inline-flex items-center justify-center px-3.5 py-2 rounded-lg border border-[#194f2b] bg-white text-xs font-semibold text-[#194f2b] hover:bg-[#194f2b] hover:text-white transition-colors shrink-0 shadow-2xs"
                        >
                            <Upload className="h-3.5 w-3.5 me-1.5" />
                            Pilih Berkas
                        </button>
                        <input
                            ref={inputRef}
                            type="file"
                            multiple
                            accept={EXTENDED_ACCEPT}
                            onChange={handleFileSelect}
                            className="hidden"
                        />
                    </div>

                    {queuedFiles.length > 0 && (
                        <div className="rounded-xl border border-emerald-200/80 bg-white divide-y divide-gray-100 overflow-hidden">
                            {queuedFiles.map((file, idx) => (
                                <div key={`${file.name}-${idx}`} className="flex items-center justify-between gap-3 px-4 py-2.5 text-xs">
                                    <div className="flex items-center gap-2.5 min-w-0">
                                        <span className="inline-flex items-center px-1.5 py-0.5 rounded bg-emerald-50 text-[#194f2b] text-[10px] font-semibold border border-emerald-200 shrink-0">
                                            Baru
                                        </span>
                                        <span className="font-medium text-gray-900 truncate">{file.name}</span>
                                        <span className="text-gray-400 shrink-0">{formatFileBytes(file.size)}</span>
                                    </div>
                                    <button
                                        type="button"
                                        onClick={() => removeQueuedFile(idx)}
                                        className="p-1 text-gray-400 hover:text-red-600 rounded-md"
                                        title="Batalkan berkas ini"
                                    >
                                        <X className="h-3.5 w-3.5" />
                                    </button>
                                </div>
                            ))}
                        </div>
                    )}

                    <InputError message={uploadError} />

                    {onQuickUploadSubmit && hasPendingChanges && (
                        <div className="flex flex-wrap items-center justify-between gap-3 pt-3 border-t border-gray-100">
                            <span className="text-xs text-gray-600">
                                Perubahan tertunda: <strong className="text-gray-900">{pendingParts.join(', ')}</strong>
                            </span>
                            <div className="flex items-center gap-2">
                                <button
                                    type="button"
                                    onClick={resetPendingChanges}
                                    disabled={processing}
                                    className="px-3 py-1.5 rounded-lg border border-gray-300 bg-white text-xs font-medium text-gray-700 hover:bg-gray-50 disabled:opacity-60"
                                >
                                    Batalkan
                                </button>
                                <button
                                    type="button"
                                    onClick={onQuickUploadSubmit}
                                    disabled={processing}
                                    className="inline-flex items-center px-4 py-1.5 rounded-lg bg-[#194f2b] text-xs font-semibold text-white hover:bg-[#123b20] disabled:opacity-75 shadow-2xs"
                                >
                                    {processing ? 'Menyimpan...' : 'Simpan Perubahan'}
                                </button>
                            </div>
                        </div>
                    )}
                </div>
            )}
        </div>
    );
}
