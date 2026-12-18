import { usePage } from '@inertiajs/react';
import { FileDown, Download, FileText } from 'lucide-react';
import AttachmentList from '@/Components/Common/AttachmentList';
import { hasManualMinutesContent } from '@/Components/Meetings/MinutesTableRow';

export default function MeetingDetailFilesSection({ meeting }) {
    const { user, permissions = [] } = usePage().props.auth || {};
    const canReadMinutes = user?.role === 'super_admin' || permissions.includes('read_minutes');
    const hasManual = canReadMinutes && meeting.status === 'Selesai' && hasManualMinutesContent(meeting);
    const attachments = Array.isArray(meeting.attachments) ? meeting.attachments : [];
    const hasLegacyMinutes = canReadMinutes && meeting.status === 'Selesai' && Boolean(meeting.minutes_attachment_path) && attachments.length === 0;
    const hasLegacyMaterial = Boolean(meeting.attachment_path) && attachments.length === 0;

    return (
        <div className="space-y-3">
            <span className="text-xs font-semibold text-gray-700 block">Berkas Notulen &amp; Lampiran Rapat:</span>

            <AttachmentList
                attachments={attachments}
                legacyHref={hasLegacyMinutes ? route('meetings.minutes-attachment', meeting.id) : (hasLegacyMaterial ? route('meetings.download', meeting.id) : null)}
                legacyLabel={hasLegacyMinutes ? 'Dokumen File Notulen Fisik' : 'Dokumen Lampiran Undangan / Materi'}
                emptyText={hasManual ? '' : 'Belum ada berkas lampiran atau file notulen pada rapat ini.'}
            />

            {hasLegacyMinutes && hasLegacyMaterial && (
                <div className="flex items-center justify-between gap-3 p-2.5 bg-emerald-50/70 border border-emerald-200 rounded-lg text-xs">
                    <div className="flex items-center gap-2">
                        <FileText className="h-4 w-4 text-emerald-800 shrink-0" />
                        <span className="font-semibold text-gray-900">Lampiran Undangan / Materi Rapat</span>
                    </div>
                    <a
                        href={route('meetings.download', meeting.id)}
                        className="inline-flex items-center px-3 py-1 text-[11px] font-semibold text-white bg-emerald-700 rounded-md hover:bg-emerald-800"
                    >
                        <Download className="h-3 w-3 me-1" />
                        Unduh
                    </a>
                </div>
            )}

            {hasManual && (
                <div className="flex items-center justify-between gap-3 p-3 bg-red-50/70 border border-red-200 rounded-xl">
                    <div className="flex items-center space-x-2 text-xs">
                        <FileDown className="h-4 w-4 text-[#c5221f] shrink-0" />
                        <div>
                            <div className="font-semibold text-gray-900">Dokumen PDF e-Notulen (Catatan Teks)</div>
                            <div className="text-[11px] text-gray-500">Arsip catatan teks risalah rapat</div>
                        </div>
                    </div>
                    <a
                        href={route('meetings.pdf', meeting.id)}
                        className="inline-flex items-center px-3 py-1.5 text-xs font-semibold text-white bg-[#c5221f] rounded-lg hover:bg-[#a51b18] shrink-0"
                    >
                        <FileDown className="h-3.5 w-3.5 me-1.5" />
                        Unduh PDF
                    </a>
                </div>
            )}
        </div>
    );
}
