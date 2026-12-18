import { usePage } from '@inertiajs/react';
import { X, FileText, Calendar, Building } from 'lucide-react';
import StatusBadge from '@/Components/StatusBadge';
import AttachmentList from '@/Components/Common/AttachmentList';
import { formatDate } from '@/Utils/dateHelper';

export default function DocumentDetailModal({ isOpen, onClose, document = null }) {
    const authUser = usePage().props.auth?.user;

    if (!isOpen || !document) return null;

    const isRestrictedConfidential = ['Rahasia', 'Sangat Rahasia'].includes(document.confidentiality);
    const isDeptScopedNonPjs = Boolean(authUser?.is_department_scoped) && !Boolean(authUser?.is_pjs_active);
    const isOwnerDept = authUser?.department_id != null
        && document.department_id != null
        && Number(authUser.department_id) === Number(document.department_id);
    const canDownloadDoc = !isRestrictedConfidential || !isDeptScopedNonPjs || isOwnerDept;

    return (
        <div className="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-sm overflow-y-auto">
            <div className="relative w-full max-w-2xl rounded-2xl bg-white shadow-2xl my-8 overflow-hidden">
                <div className="flex items-center justify-between border-b border-gray-100 bg-[#194f2b] px-6 py-4 text-white">
                    <div className="flex items-center space-x-2.5">
                        <FileText className="h-5 w-5 text-emerald-300" />
                        <div>
                            <h3 className="text-base font-bold">Detail Dokumen Master SOP &amp; Pedoman</h3>
                            <p className="text-xs text-emerald-200">{document.document_number} • Versi {document.version}</p>
                        </div>
                    </div>
                    <button onClick={onClose} className="rounded-lg p-1.5 text-emerald-200 hover:bg-white/10 hover:text-white" title="Tutup">
                        <X className="h-5 w-5" />
                    </button>
                </div>

                <div className="p-6 space-y-5 max-h-[75vh] overflow-y-auto">
                    <div className="flex flex-wrap items-center justify-between gap-2 pb-3 border-b border-gray-100">
                        <div className="flex items-center gap-1.5">
                            <span className="inline-flex items-center px-2 py-0.5 rounded text-[11px] font-bold bg-slate-100 text-gray-800">
                                Versi {document.version}
                            </span>
                            <span className="inline-flex items-center px-2 py-0.5 rounded text-[11px] font-semibold bg-emerald-100 text-emerald-800">
                                {document.document_type?.name || document.document_type?.code || document.document_type || 'Dokumen'}
                            </span>
                        </div>
                        <div className="flex items-center gap-1.5">
                            <StatusBadge status={document.confidentiality} type="confidentiality" />
                            <StatusBadge status={document.control_status} customLabel={document.document_status?.name} type="control_status" />
                        </div>
                    </div>

                    <div className="grid grid-cols-1 sm:grid-cols-2 gap-3 text-xs">
                        <div className="bg-slate-50 p-3 rounded-lg border border-slate-200">
                            <span className="text-gray-500 font-medium">Nomor Dokumen:</span>
                            <p className="font-mono font-bold text-gray-900 mt-0.5 text-sm">{document.document_number}</p>
                        </div>
                        <div className="bg-slate-50 p-3 rounded-lg border border-slate-200">
                            <span className="text-gray-500 font-medium">Departemen Pemilik:</span>
                            <p className="font-semibold text-gray-900 mt-0.5 flex items-center">
                                <Building className="h-3.5 w-3.5 me-1 text-gray-400" />
                                {document.department?.name || document.department?.code || '-'}
                            </p>
                        </div>
                        <div className="bg-slate-50 p-3 rounded-lg border border-slate-200">
                            <span className="text-gray-500 font-medium">Tanggal Berlaku (TMT):</span>
                            <p className="font-semibold text-gray-900 mt-0.5 flex items-center">
                                <Calendar className="h-3.5 w-3.5 me-1 text-gray-500" />
                                {formatDate(document.effective_date)}
                            </p>
                        </div>
                        <div className="bg-slate-50 p-3 rounded-lg border border-slate-200">
                            <span className="text-gray-500 font-medium">Tanggal Kadaluarsa:</span>
                            <p className="font-semibold text-gray-900 mt-0.5 flex items-center">
                                <Calendar className="h-3.5 w-3.5 me-1 text-gray-500" />
                                {formatDate(document.expired_date)}
                            </p>
                        </div>
                    </div>

                    <div>
                        <span className="text-xs font-semibold text-gray-700">Judul Lengkap Dokumen:</span>
                        <div className="mt-1 p-3.5 bg-emerald-50/50 rounded-xl border border-emerald-200/80 text-gray-900 text-xs sm:text-sm font-medium leading-relaxed whitespace-pre-wrap">
                            {document.title}
                        </div>
                    </div>

                    <div>
                        <span className="text-xs font-semibold text-gray-700 block mb-1.5">Berkas Dokumen Master:</span>
                        <AttachmentList
                            attachments={document.attachments || []}
                            legacyHref={document.file_path ? route('documents.download', document.id) : null}
                            legacyLabel="Berkas Dokumen Master"
                            canDownload={canDownloadDoc}
                        />
                    </div>
                </div>

                <div className="flex items-center justify-end px-6 py-3.5 bg-gray-50 border-t border-gray-100">
                    <button type="button" onClick={onClose} className="px-4 py-2 text-xs font-semibold text-gray-700 bg-white border border-gray-300 rounded-lg shadow-2xs hover:bg-gray-50">
                        Tutup
                    </button>
                </div>
            </div>
        </div>
    );
}
