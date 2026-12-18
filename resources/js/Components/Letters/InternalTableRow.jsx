import { usePage } from '@inertiajs/react';
import StatusBadge from '@/Components/StatusBadge';
import ActionButtons from '@/Components/Common/ActionButtons';
import { formatDate } from '@/Utils/dateHelper';
import { CheckSquare, ArrowDownLeft, ArrowUpRight, Copy, Paperclip } from 'lucide-react';

export default function InternalTableRow({
    letter,
    canManage = false,
    canEdit,
    canDelete,
    canApprove,
    onDetail,
    onApproval,
    onEdit,
    onDelete,
}) {
    const authUser = usePage().props.auth?.user;
    const isLockedOutgoing = letter.direction === 'outgoing' && letter.approval_status === 'approved' && authUser?.role !== 'super_admin';
    const allowEdit = (canEdit ?? canManage) && !isLockedOutgoing;
    const allowDelete = (canDelete ?? canManage) && !isLockedOutgoing;

    const targetDepts = Array.isArray(letter.target_departments) ? letter.target_departments : [];
    const deptLabel = letter.direction === 'incoming'
        ? (letter.sender_department?.code ? `Asal: ${letter.sender_department.code}` : 'Asal: Internal')
        : letter.direction === 'outgoing' && targetDepts.length > 0
            ? `Tujuan: ${targetDepts.map((d) => d.code).join(', ')}`
            : `Tujuan: ${letter.recipient_department?.code || '-'}`;

    const attachmentCount = Array.isArray(letter.attachments) ? letter.attachments.length : (letter.file_path ? 1 : 0);

    return (
        <tr className="hover:bg-slate-50/80 transition-colors">
            <td className="px-6 py-4 whitespace-nowrap text-center">
                <ActionButtons
                    onView={() => onDetail(letter)}
                    viewTitle="Lihat Detail Lengkap"
                    onEdit={allowEdit ? () => onEdit(letter) : undefined}
                    editTitle="Ubah Surat"
                    onDelete={allowDelete ? () => onDelete(letter) : undefined}
                    deleteTitle="Hapus Surat"
                >
                    {canApprove && letter.direction === 'outgoing' && letter.approval_status === 'pending_approval' && (
                        <button
                            type="button"
                            onClick={() => onApproval(letter)}
                            className="inline-flex items-center px-2 py-1 text-xs font-semibold text-amber-800 bg-amber-50 rounded-lg hover:bg-amber-100"
                            title="Review Persetujuan Surat"
                        >
                            <CheckSquare className="h-3.5 w-3.5 me-1" />
                            Approval
                        </button>
                    )}
                </ActionButtons>
            </td>
            <td className="px-6 py-4 whitespace-nowrap">
                <div className="font-mono font-medium text-emerald-950 text-xs">{letter.letter_number}</div>
                <div className="flex items-center mt-1 text-[11px] text-gray-500">
                    {letter.direction === 'incoming' ? (
                        <span className="inline-flex items-center text-blue-600"><ArrowDownLeft className="h-3 w-3 me-0.5" /> Masuk</span>
                    ) : letter.direction === 'cc' ? (
                        <span className="inline-flex items-center px-1.5 py-0.5 rounded bg-indigo-100 text-indigo-800 font-semibold text-[10px]"><Copy className="h-2.5 w-2.5 me-0.5" /> Tembusan</span>
                    ) : (
                        <span className="inline-flex items-center text-emerald-600"><ArrowUpRight className="h-3 w-3 me-0.5" /> Keluar</span>
                    )}
                    <span className="ms-2 text-gray-400">{formatDate(letter.letter_date)}</span>
                </div>
            </td>
            <td className="px-6 py-4">
                <div className="font-semibold text-gray-900 text-xs line-clamp-1">{letter.subject}</div>
                <div className="flex flex-wrap items-center gap-1.5 mt-1">
                    {(letter.letter_type?.code || letter.letter_type_code) && (
                        <span className="text-[10px] font-mono text-gray-500 uppercase bg-gray-100 px-1.5 py-0.5 rounded">
                            {letter.letter_type?.code || letter.letter_type_code}
                        </span>
                    )}
                    <span className="text-xs text-emerald-800 font-medium">{deptLabel}</span>
                    {attachmentCount > 0 && (
                        <span className="inline-flex items-center text-[10px] text-slate-500">
                            <Paperclip className="h-3 w-3 me-0.5" />{attachmentCount}
                        </span>
                    )}
                </div>
            </td>
            <td className="px-6 py-4 whitespace-nowrap text-xs">
                {letter.direction === 'incoming' ? (
                    <>
                        <div>
                            <span className="text-gray-400">Asal:</span>{' '}
                            <span className="font-medium text-gray-800">
                                {letter.sender_department ? `${letter.sender_department.code} - ${letter.sender_department.name}` : letter.sender}
                            </span>
                        </div>
                        {letter.sender_pic && (
                            <div className="mt-0.5 text-[11px] text-gray-600">
                                <span className="text-gray-400">PIC Pengirim:</span> <span className="font-medium">{letter.sender_pic}</span>
                            </div>
                        )}
                    </>
                ) : letter.direction === 'outgoing' ? (
                    <>
                        <div>
                            <span className="text-gray-400">Tujuan:</span>{' '}
                            <span className="font-medium text-gray-800">{letter.recipient}</span>
                        </div>
                        {letter.recipient_pic && (
                            <div className="mt-0.5 text-[11px] text-gray-600">
                                <span className="text-gray-400">PIC Penerima:</span> <span className="font-medium">{letter.recipient_pic}</span>
                            </div>
                        )}
                    </>
                ) : (
                    <>
                        <div>
                            <span className="text-gray-400">Asal:</span>{' '}
                            <span className="font-medium text-gray-800">
                                {letter.sender_department ? `${letter.sender_department.code} - ${letter.sender_department.name}` : letter.sender}
                            </span>
                        </div>
                        {letter.sender_pic && (
                            <div className="mt-0.5 text-[11px] text-gray-600">
                                <span className="text-gray-400">PIC Pengirim:</span> <span className="font-medium">{letter.sender_pic}</span>
                            </div>
                        )}
                        <div className="mt-0.5 text-[11px] text-gray-600">
                            <span className="text-gray-400">Tujuan Asli:</span>{' '}
                            <span className="font-medium text-gray-800">
                                {letter.recipient_department ? letter.recipient_department.code : '-'}
                                {letter.recipient ? ` — ${letter.recipient}` : ''}
                            </span>
                        </div>
                    </>
                )}
            </td>
            <td className="px-6 py-4 whitespace-nowrap">
                <StatusBadge status={letter.confidentiality} type="confidentiality" />
            </td>
            <td className="px-6 py-4 whitespace-nowrap">
                <StatusBadge status={letter.approval_status} type="approval_status" />
            </td>
        </tr>
    );
}
