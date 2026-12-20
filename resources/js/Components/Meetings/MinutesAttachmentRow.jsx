import { Eye, Download, Trash2, RotateCcw } from 'lucide-react';

const isPreviewable = (name = '') => /\.(pdf|jpe?g|png|webp)$/i.test(String(name));

const getExtLabel = (name = '') => {
    const ext = String(name).split('.').pop()?.toUpperCase();
    return ext && ext.length <= 5 ? ext : 'FILE';
};

const getExtBadgeStyle = (ext) => {
    if (ext === 'PDF') return 'bg-red-50 text-red-700 border-red-200/80';
    if (['DOC', 'DOCX', 'ODT', 'RTF'].includes(ext)) return 'bg-blue-50 text-blue-700 border-blue-200/80';
    if (['XLS', 'XLSX', 'ODS'].includes(ext)) return 'bg-emerald-50 text-emerald-700 border-emerald-200/80';
    if (['PPT', 'PPTX', 'ODP'].includes(ext)) return 'bg-amber-50 text-amber-700 border-amber-200/80';
    if (['JPG', 'JPEG', 'PNG', 'WEBP'].includes(ext)) return 'bg-violet-50 text-violet-700 border-violet-200/80';
    return 'bg-slate-100 text-slate-600 border-slate-200';
};

export const formatFileBytes = (bytes) => {
    if (!bytes) return '';
    if (bytes < 1024) return `${bytes} B`;
    if (bytes < 1024 * 1024) return `${(bytes / 1024).toFixed(1)} KB`;
    return `${(bytes / (1024 * 1024)).toFixed(2)} MB`;
};

export default function MinutesAttachmentRow({ attachment, isRemoved, canEdit, onToggleRemove }) {
    const ext = getExtLabel(attachment.original_name);

    return (
        <div
            className={`flex flex-col sm:flex-row sm:items-center justify-between gap-3 px-4 py-3 transition-colors ${
                isRemoved ? 'bg-red-50/50' : 'hover:bg-slate-50/80'
            }`}
        >
            <div className="flex items-center gap-3 min-w-0">
                <span
                    className={`inline-flex items-center justify-center w-11 h-8 rounded-md text-[10px] font-bold tracking-wide shrink-0 border ${
                        isRemoved
                            ? 'bg-red-50 text-red-500 border-red-200'
                            : getExtBadgeStyle(ext)
                    }`}
                >
                    {ext}
                </span>
                <div className="min-w-0">
                    <p
                        className={`text-sm font-medium truncate ${
                            isRemoved ? 'line-through text-red-600' : 'text-gray-900'
                        }`}
                        title={attachment.original_name}
                    >
                        {attachment.original_name}
                    </p>
                    <p className="text-xs text-gray-500">
                        {attachment.file_size > 0 ? formatFileBytes(attachment.file_size) : 'Berkas tersimpan'}
                        {isRemoved && <span className="text-red-600 font-medium"> &bull; Akan dihapus saat disimpan</span>}
                    </p>
                </div>
            </div>

            <div className="flex items-center gap-1.5 shrink-0 self-end sm:self-center">
                {!isRemoved && isPreviewable(attachment.original_name) && (
                    <a
                        href={route('attachments.preview', attachment.id)}
                        target="_blank"
                        rel="noopener noreferrer"
                        className="inline-flex items-center px-2.5 py-1.5 text-xs font-semibold text-emerald-800 bg-white border border-emerald-200 rounded-lg hover:bg-emerald-50 transition-colors"
                    >
                        <Eye className="h-3.5 w-3.5 me-1.5 text-emerald-700" />
                        Pratinjau
                    </a>
                )}
                {!isRemoved && (
                    <a
                        href={route('attachments.download', attachment.id)}
                        className="inline-flex items-center px-2.5 py-1.5 text-xs font-semibold text-white bg-[#194f2b] rounded-lg hover:bg-[#123b20] transition-colors shadow-2xs"
                    >
                        <Download className="h-3.5 w-3.5 me-1.5" />
                        Unduh
                    </a>
                )}
                {canEdit && (
                    <button
                        type="button"
                        onClick={() => onToggleRemove(attachment.id)}
                        title={isRemoved ? 'Batalkan penghapusan' : 'Hapus berkas'}
                        className={
                            isRemoved
                                ? 'inline-flex items-center px-2.5 py-1.5 text-xs font-medium text-gray-700 bg-white border border-gray-300 rounded-lg hover:bg-gray-50'
                                : 'inline-flex items-center justify-center p-1.5 text-red-500 hover:text-red-700 hover:bg-red-50 rounded-lg transition-colors'
                        }
                    >
                        {isRemoved ? (
                            <>
                                <RotateCcw className="h-3.5 w-3.5 me-1" />
                                Batalkan
                            </>
                        ) : (
                            <Trash2 className="h-4 w-4" />
                        )}
                    </button>
                )}
            </div>
        </div>
    );
}

