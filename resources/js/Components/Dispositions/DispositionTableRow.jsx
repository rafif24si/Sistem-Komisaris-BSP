import StatusBadge from '@/Components/StatusBadge';
import ActionButtons from '@/Components/Common/ActionButtons';
import { formatDate } from '@/Utils/dateHelper';
import { CheckCircle2, ArrowDownLeft, ArrowUpRight, Copy, Paperclip } from 'lucide-react';

export default function DispositionTableRow({
    disp,
    user,
    canManage,
    canUpdate = true,
    canDelete,
    onDetail,
    onComplete,
    onEdit,
    onDelete,
}) {
    const recipientsList =
        Array.isArray(disp.recipients) && disp.recipients.length > 0
            ? disp.recipients
            : disp.recipient
                ? [{ user_id: disp.to_user_id, user: disp.recipient }]
                : [];

    const recipientNames = recipientsList.map((r) => r.user?.name).filter(Boolean);
    const isRecipient =
        user?.id === disp.to_user_id ||
        recipientsList.some((r) => Number(r.user_id) === Number(user?.id));
    const isSender = (user?.id === disp.from_user_id || user?.role === 'super_admin') && canManage;
    const allowEdit = isSender && canUpdate;
    const allowDelete = (canDelete ?? canManage) && (user?.id === disp.from_user_id || user?.role === 'super_admin');
    const allowComplete = canUpdate && (isRecipient || isSender);

    return (
        <tr className="hover:bg-slate-50/80 transition-colors">
            <td className="px-6 py-4 whitespace-nowrap text-center">
                <ActionButtons
                    onView={() => onDetail(disp)}
                    viewTitle="Lihat Detail Lengkap"
                    onEdit={allowEdit ? () => onEdit(disp) : undefined}
                    editTitle="Ubah Disposisi"
                    onDelete={allowDelete ? () => onDelete(disp) : undefined}
                    deleteTitle="Hapus Disposisi"
                >
                    {allowComplete && (
                        <button
                            type="button"
                            onClick={() => onComplete(disp)}
                            className="inline-flex items-center px-2 py-0.5 text-[11px] font-semibold text-emerald-700 bg-emerald-50 rounded-md border border-emerald-200 hover:bg-emerald-100 transition-colors shadow-2xs whitespace-nowrap"
                            title="Laporkan Tindak Lanjut"
                        >
                            <CheckCircle2 className="h-3.5 w-3.5 me-1 text-emerald-600" />
                            Tindak Lanjut
                        </button>
                    )}
                </ActionButtons>
            </td>
            <td className="px-6 py-4">
                <div className="font-mono font-bold text-xs text-emerald-950">
                    {disp.letter?.letter_number || '-'}
                </div>
                <div className="font-semibold text-gray-900 text-xs max-w-xs mt-0.5 line-clamp-2">
                    {disp.letter?.subject || '-'}
                </div>
                {disp.letter && (
                    <div className="mt-1.5 flex flex-wrap items-center gap-1.5 text-[11px]">
                        {disp.letter.scope === 'internal' ? (
                            <span className="inline-flex items-center px-1.5 py-0.5 rounded text-[10px] font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                Surat Internal
                            </span>
                        ) : (
                            <span className="inline-flex items-center px-1.5 py-0.5 rounded text-[10px] font-semibold bg-purple-50 text-purple-700 border border-purple-200">
                                Surat Eksternal
                            </span>
                        )}

                        {disp.letter.direction === 'incoming' ? (
                            <span className="inline-flex items-center px-1.5 py-0.5 rounded text-[10px] font-semibold bg-blue-50 text-blue-700 border border-blue-200">
                                <ArrowDownLeft className="h-3 w-3 me-0.5 text-blue-600" /> Surat Masuk
                            </span>
                        ) : disp.letter.direction === 'cc' ? (
                            <span className="inline-flex items-center px-1.5 py-0.5 rounded text-[10px] font-semibold bg-indigo-100 text-indigo-800 border border-indigo-200">
                                <Copy className="h-2.5 w-2.5 me-0.5 text-indigo-600" /> Tembusan
                            </span>
                        ) : (
                            <span className="inline-flex items-center px-1.5 py-0.5 rounded text-[10px] font-semibold bg-amber-50 text-amber-700 border border-amber-200">
                                <ArrowUpRight className="h-3 w-3 me-0.5 text-amber-600" /> Surat Keluar
                            </span>
                        )}
                    </div>
                )}
            </td>
            <td className="px-6 py-4">
                <div className="font-bold text-emerald-900 text-xs flex items-center gap-1.5">
                    <span>{disp.instruction}</span>
                    {Array.isArray(disp.attachments) && disp.attachments.length > 0 && (
                        <span className="inline-flex items-center text-[10px] font-semibold text-slate-500">
                            <Paperclip className="h-3 w-3 me-0.5" />{disp.attachments.length}
                        </span>
                    )}
                </div>
                <p className="text-xs text-gray-600 mt-1 max-w-xs line-clamp-2">{disp.notes || 'Tanpa catatan tambahan'}</p>
                {disp.completion_notes && (
                    <div className="mt-1.5 rounded bg-emerald-50 p-1.5 text-[11px] text-emerald-800 border border-emerald-200">
                        <span className="font-semibold">Laporan:</span> {disp.completion_notes}
                    </div>
                )}
            </td>
            <td className="px-6 py-4 text-xs">
                <div><span className="text-gray-400">Dari:</span> <span className="font-medium text-gray-800">{disp.sender?.name}</span></div>
                <div className="mt-1 flex flex-wrap items-center gap-1" title={recipientNames.join(', ')}>
                    <span className="text-gray-400">Kepada Yth.:</span>
                    {recipientNames.length === 0 ? (
                        <span className="text-gray-400">-</span>
                    ) : (
                        <>
                            <span className="font-medium text-emerald-800">
                                {recipientNames.slice(0, 2).join(', ')}
                            </span>
                            {recipientNames.length > 2 && (
                                <span className="inline-flex items-center px-1.5 py-0.5 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-800 border border-emerald-200">
                                    +{recipientNames.length - 2} lainnya
                                </span>
                            )}
                        </>
                    )}
                </div>
            </td>
            <td className="px-6 py-4 whitespace-nowrap">
                <StatusBadge status={disp.urgency} type="urgency" />
                <div className="text-xs text-gray-600 mt-1">Tenggat: <span className="font-semibold">{formatDate(disp.due_date)}</span></div>
            </td>
            <td className="px-6 py-4 whitespace-nowrap">
                <StatusBadge status={disp.status} type="disposition_status" />
            </td>
        </tr>
    );
}
