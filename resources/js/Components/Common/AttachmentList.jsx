import { FileText, Download, Eye } from 'lucide-react';

const isPreviewable = (name = '') => /\.(pdf|jpe?g|png|webp)$/i.test(String(name));

const formatBytes = (bytes) => {
    if (!bytes) return '';
    if (bytes < 1024) return `${bytes} B`;
    if (bytes < 1024 * 1024) return `${(bytes / 1024).toFixed(1)} KB`;
    return `${(bytes / (1024 * 1024)).toFixed(2)} MB`;
};

export default function AttachmentList({
    attachments = [],
    legacyHref = null,
    legacyLabel = 'Dokumen Lampiran Utama',
    emptyText = 'Belum ada berkas lampiran.',
    canDownload = true,
}) {
    const hasMulti = Array.isArray(attachments) && attachments.length > 0;

    if (!hasMulti && !legacyHref) {
        return <p className="text-xs text-gray-400 italic">{emptyText}</p>;
    }

    if (!canDownload) {
        return (
            <div className="rounded-lg bg-amber-50 border border-amber-200 px-3 py-2 text-xs text-amber-800">
                Akses unduh berkas dibatasi sesuai klasifikasi kerahasiaan &amp; hak akses akun Anda.
            </div>
        );
    }

    return (
        <div className="space-y-2">
            {hasMulti &&
                attachments.map((att) => (
                    <div
                        key={att.id}
                        className="flex flex-wrap items-center justify-between gap-2 p-2.5 bg-slate-50 border border-slate-200 rounded-lg text-xs"
                    >
                        <div className="flex items-center gap-2 min-w-0">
                            <FileText className="h-4 w-4 text-emerald-700 shrink-0" />
                            <span className="font-medium text-gray-800 truncate">{att.original_name}</span>
                            {att.file_size > 0 && (
                                <span className="text-[10px] text-gray-400 shrink-0">({formatBytes(att.file_size)})</span>
                            )}
                        </div>
                        <div className="flex items-center gap-1.5 shrink-0">
                            {isPreviewable(att.original_name) && (
                                <a
                                    href={route('attachments.preview', att.id)}
                                    target="_blank"
                                    rel="noopener noreferrer"
                                    className="inline-flex items-center px-2.5 py-1 text-[11px] font-semibold text-emerald-800 bg-emerald-50 border border-emerald-200 rounded-md hover:bg-emerald-100"
                                >
                                    <Eye className="h-3 w-3 me-1" />
                                    Pratinjau
                                </a>
                            )}
                            <a
                                href={route('attachments.download', att.id)}
                                className="inline-flex items-center px-2.5 py-1 text-[11px] font-semibold text-white bg-[#194f2b] rounded-md hover:bg-[#123b20]"
                            >
                                <Download className="h-3 w-3 me-1" />
                                Unduh
                            </a>
                        </div>
                    </div>
                ))}

            {!hasMulti && legacyHref && (
                <div className="flex items-center justify-between gap-2 p-2.5 bg-slate-50 border border-slate-200 rounded-lg text-xs">
                    <div className="flex items-center gap-2 min-w-0">
                        <FileText className="h-4 w-4 text-emerald-700 shrink-0" />
                        <span className="font-medium text-gray-800 truncate">{legacyLabel}</span>
                    </div>
                    <a
                        href={legacyHref}
                        className="inline-flex items-center px-3 py-1 text-[11px] font-semibold text-white bg-[#194f2b] rounded-md hover:bg-[#123b20]"
                    >
                        <Download className="h-3 w-3 me-1" />
                        Unduh
                    </a>
                </div>
            )}
        </div>
    );
}
