import MultiFileUpload, { getAttachmentError } from '@/Components/Common/MultiFileUpload';
import AttachmentList from '@/Components/Common/AttachmentList';
import { FileCheck2, Upload } from 'lucide-react';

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
    const existingAttachments = Array.isArray(meeting?.attachments) ? meeting.attachments : [];
    const hasLegacyFile = Boolean(meeting?.minutes_attachment_path) && existingAttachments.length === 0;

    const toggleRemoveExisting = (attId) => {
        const current = data.remove_attachment_ids || [];
        setData('remove_attachment_ids', current.includes(attId) ? current.filter((id) => id !== attId) : [...current, attId]);
    };

    const hasPendingChanges = (data.minutes_attachments || []).length > 0 || (data.remove_attachment_ids || []).length > 0;

    return (
        <div className="mb-6 rounded-xl border border-emerald-200 bg-emerald-50/40 p-4 sm:p-5 space-y-4">
            <div className="flex items-start space-x-3">
                <div className="p-2.5 rounded-xl bg-emerald-100 text-[#194f2b] shrink-0">
                    <FileCheck2 className="h-5 w-5" />
                </div>
                <div className="min-w-0">
                    <h4 className="text-sm font-bold text-gray-900">Berkas File Notulen Resmi (Alur Utama e-Notulen)</h4>
                    <p className="text-xs text-gray-600 mt-0.5">
                        Unggah satu atau beberapa file notulen rapat yang telah ditandatangani beserta daftar hadir atau lampiran pendukung. Berkas PDF dan gambar dapat langsung dipratinjau di browser.
                    </p>
                </div>
            </div>

            <AttachmentList
                attachments={existingAttachments}
                legacyHref={hasLegacyFile ? route('meetings.minutes-attachment', meeting.id) : null}
                legacyLabel="Berkas Notulen Tersimpan"
                emptyText="Belum ada file notulen yang diunggah untuk rapat ini."
            />

            {canEdit && (
                <div className="pt-3 border-t border-emerald-200/70 space-y-3">
                    <MultiFileUpload
                        label="Tambah / Kelola File Notulen (Bisa Banyak File)"
                        files={data.minutes_attachments || []}
                        onChange={(files) => setData('minutes_attachments', files)}
                        existingAttachments={existingAttachments}
                        removedIds={data.remove_attachment_ids || []}
                        onToggleRemoveExisting={toggleRemoveExisting}
                        accept={EXTENDED_ACCEPT}
                        helperText="Mendukung PDF, DOC/DOCX, XLS/XLSX, PPT/PPTX, TXT, RTF, ODT/ODS/ODP, JPG/PNG/WEBP, dan ZIP (maks. 10MB per file)."
                        error={getAttachmentError(errors, 'minutes_attachments', 'minutes_attachment')}
                    />

                    {onQuickUploadSubmit && hasPendingChanges && (
                        <div className="flex justify-end">
                            <button
                                type="button"
                                onClick={onQuickUploadSubmit}
                                disabled={processing}
                                className="inline-flex items-center rounded-lg bg-[#194f2b] px-4 py-2 text-xs font-semibold text-white hover:bg-[#123b20] disabled:opacity-75"
                            >
                                <Upload className="h-3.5 w-3.5 me-1.5" />
                                {processing ? 'Menyimpan...' : 'Simpan File e-Notulen'}
                            </button>
                        </div>
                    )}
                </div>
            )}
        </div>
    );
}
