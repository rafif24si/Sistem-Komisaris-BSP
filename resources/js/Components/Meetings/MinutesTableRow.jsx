import { Link } from '@inertiajs/react';
import StatusBadge from '@/Components/StatusBadge';
import ActionButtons from '@/Components/Common/ActionButtons';
import { formatDate, formatTime } from '@/Utils/dateHelper';
import { FileText } from 'lucide-react';

export default function MinutesTableRow({
    meeting,
    canManage,
    onDetail,
    onDelete,
}) {
    return (
        <tr className="hover:bg-slate-50/80 transition-colors">
            <td className="px-6 py-4 whitespace-nowrap text-center">
                <ActionButtons
                    onView={() => onDetail(meeting)}
                    viewTitle="Lihat Detail Rapat & Risalah"
                    onDelete={canManage ? () => onDelete(meeting) : undefined}
                    deleteTitle="Hapus Arsip Rapat"
                >
                    <Link
                        href={route('minutes.show', meeting.id)}
                        className="inline-flex items-center px-2.5 py-1 text-xs font-semibold text-white bg-[#194f2b] rounded-lg hover:bg-[#123b20] shadow-2xs"
                        title="Buka Halaman E-Notulen"
                    >
                        <FileText className="h-3.5 w-3.5 me-1" />
                        Buka
                    </Link>
                </ActionButtons>
            </td>

            <td className="px-6 py-4">
                {meeting.letter_number && (
                    <div className="text-[11px] font-mono font-semibold text-emerald-800 mb-0.5">
                        {meeting.letter_number}
                    </div>
                )}
                <div className="font-bold text-gray-900 text-sm max-w-sm">{meeting.title}</div>
                {meeting.sub_agenda && (
                    <div className="text-xs text-gray-500 mt-0.5 max-w-sm line-clamp-1" title={meeting.sub_agenda}>
                        Sub: {meeting.sub_agenda}
                    </div>
                )}
                <div className="flex flex-wrap items-center gap-1.5 mt-1.5">
                    <span className="inline-block text-[11px] font-semibold text-emerald-800 bg-emerald-50 px-2 py-0.5 rounded border border-emerald-200">
                        {meeting.meeting_type}
                    </span>
                    <StatusBadge
                        status={meeting.is_past_archive ? 'past_archive' : 'scheduled'}
                        type="minutes_source"
                    />
                </div>
            </td>

            <td className="px-6 py-4 whitespace-nowrap text-xs text-gray-600">
                <div className="font-semibold text-gray-800">
                    {formatDate(meeting.meeting_date_start)}
                    {meeting.meeting_date_end && meeting.meeting_date_end !== meeting.meeting_date_start
                        ? ` s/d ${formatDate(meeting.meeting_date_end)}`
                        : ''}
                </div>
                <div className="mt-0.5 text-gray-500">
                    {meeting.start_time
                        ? `${formatTime(meeting.start_time)} - ${meeting.end_time ? formatTime(meeting.end_time) : 'Selesai'} WIB`
                        : 'Arsip Tanpa Jam Khusus'}
                </div>
                {meeting.location && (
                    <div className="mt-0.5 text-[11px] text-gray-500 truncate max-w-[200px]" title={meeting.location}>
                        {meeting.location}
                    </div>
                )}
            </td>

            <td className="px-6 py-4 whitespace-nowrap">
                <StatusBadge status={meeting.confidentiality} type="confidentiality" />
            </td>
        </tr>
    );
}
