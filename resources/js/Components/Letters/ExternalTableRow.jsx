import { Link, usePage } from '@inertiajs/react';
import StatusBadge from '@/Components/StatusBadge';
import ActionButtons from '@/Components/Common/ActionButtons';
import { formatDate } from '@/Utils/dateHelper';
import { CheckSquare, ArrowDownLeft, ArrowUpRight, Copy, Paperclip, CheckCircle2 } from 'lucide-react';

export default function ExternalTableRow({
    letter,
    canManage = false,
    canEdit,
    canDelete,
    canApprove,
    canReadDisposition = false,
    onDetail,
    onApproval,
    onEdit,
    onDelete,
}) {
    const authUser = usePage().props.auth?.user;
    const isLockedOutgoing = letter.direction === 'outgoing' && letter.approval_status === 'approved' && authUser?.role !== 'super_admin';
    const allowEdit = (canEdit ?? canManage) && !isLockedOutgoing;
    const allowDelete = (canDelete ?? canManage) && !isLockedOutgoing;

    const attachmentCount = Array.isArray(letter.attachments) ? letter.attachments.length : (letter.file_path ? 1 : 0);
    const hasDisposition = Array.isArray(letter.dispositions) && letter.dispositions.length > 0;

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
                        <span className="inline-flex items-center font-semibold text-blue-700">
                            <ArrowDownLeft className="h-3 w-3 me-0.5 text-blue-500" /> Masuk
                        </span>
                    ) : letter.direction === 'cc' ? (
                        <span className="inline-flex items-center px-1.5 py-0.5 rounded bg-indigo-100 text-indigo-800 font-semibold text-[10px]">
                            <Copy className="h-2.5 w-2.5 me-0.5" /> Tembusan
                        </span>
                    ) : (
                        <span className="inline-flex items-center font-semibold text-emerald-700">
                            <ArrowUpRight className="h-3 w-3 me-0.5 text-emerald-500" /> Keluar
                        </span>
                    )}
                    <span className="mx-1.5 text-gray-300">•</span>
                    <span>{formatDate(letter.letter_date)}</span>
                </div>
            </td>
            <td className="px-6 py-4">
                <div className="font-semibold text-gray-900 text-xs line-clamp-2 max-w-sm">{letter.subject}</div>
                <div className="flex flex-wrap items-center gap-1.5 mt-1">
                    {(letter.letter_type?.code || letter.letter_type_code) && (
                        <span className="text-[10px] font-mono text-gray-500 uppercase bg-gray-100 px-1.5 py-0.5 rounded">
                            {letter.letter_type?.code || letter.letter_type_code}
                        </span>
                    )}
                    {letter.direction === 'cc' && letter.recipient_department && (
                        <span className="text-[11px] text-emerald-800 font-medium">
                            Tujuan: {letter.recipient_department.code}
                        </span>
                    )}
                    {attachmentCount > 0 && (
                        <span className="inline-flex items-center text-[10px] text-slate-500">
                            <Paperclip className="h-3 w-3 me-0.5" />{attachmentCount}
                        </span>
                    )}
                </div>
            </td>
            <td className="px-6 py-4 text-xs whitespace-nowrap">
                {letter.direction === 'incoming' ? (
                    <>
                        <div><span className="text-gray-400">Instansi:</span> <span className="font-medium text-gray-800">{letter.sender}</span></div>
                        {letter.sender_pic && (
                            <div className="mt-0.5 text-[11px] text-gray-600"><span className="text-gray-400">PIC Pengirim:</span> <span className="font-medium">{letter.sender_pic}</span></div>
                        )}
                    </>
                ) : letter.direction === 'outgoing' ? (
                    <>
                        {letter.recipient_institution && (
                            <div><span className="text-gray-400">Instansi:</span> <span className="font-medium text-gray-800">{letter.recipient_institution}</span></div>
                        )}
                        <div className={letter.recipient_institution ? 'mt-0.5' : ''}>
                            <span className="text-gray-400">Tujuan:</span> <span className="font-medium text-gray-800">{letter.recipient}</span>
                        </div>
                        {letter.recipient_pic && (
                            <div className="mt-0.5 text-[11px] text-gray-600"><span className="text-gray-400">PIC Penerima:</span> <span className="font-medium">{letter.recipient_pic}</span></div>
                        )}
                    </>
                ) : (
                    <>
                        <div><span className="text-gray-400">Instansi:</span> <span className="font-medium text-gray-800">{letter.sender}</span></div>
                        {letter.sender_pic && (
                            <div className="mt-0.5 text-[11px] text-gray-600"><span className="text-gray-400">PIC:</span> <span className="font-medium">{letter.sender_pic}</span></div>
                        )}
                        <div className="mt-0.5 text-[11px] text-gray-600">
                            <span className="text-gray-400">Tujuan Asli:</span>{' '}
                            <span className="font-medium text-gray-800">
                                {letter.recipient_department ? `${letter.recipient_department.code}` : ''}{letter.recipient ? ` — ${letter.recipient}` : ''}
                            </span>
                        </div>
                    </>
                )}
            </td>
            <td className="px-6 py-4 whitespace-nowrap text-xs">
                {hasDisposition ? (
                    canReadDisposition ? (
                        <Link
                            href={route('dispositions.index')}
                            className="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-emerald-50 text-emerald-800 border border-emerald-200 hover:bg-emerald-100"
                        >
                            <CheckCircle2 className="h-3 w-3 me-1" />
                            Sudah Didisposisi
                        </Link>
                    ) : (
                        <span className="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-emerald-50 text-emerald-800 border border-emerald-200">
                            <CheckCircle2 className="h-3 w-3 me-1" />
                            Sudah Didisposisi
                        </span>
                    )
                ) : (
                    <span className="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-medium bg-slate-100 text-slate-600 border border-slate-200">
                        Belum Didisposisi
                    </span>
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
