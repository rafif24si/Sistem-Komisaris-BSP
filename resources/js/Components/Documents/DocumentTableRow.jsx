import StatusBadge from '@/Components/StatusBadge';
import ActionButtons from '@/Components/Common/ActionButtons';
import { formatDate } from '@/Utils/dateHelper';

export default function DocumentTableRow({
    doc,
    isSuperAdmin = false,
    canEdit,
    canDelete,
    onDetail,
    onEdit,
    onDelete,
}) {
    const allowEdit = canEdit ?? isSuperAdmin;
    const allowDelete = canDelete ?? isSuperAdmin;

    return (
        <tr className="hover:bg-slate-50/80 transition-colors">
            <td className="px-6 py-4 whitespace-nowrap text-center">
                <ActionButtons
                    onView={() => onDetail(doc)}
                    viewTitle="Lihat Detail Lengkap"
                    onEdit={allowEdit ? () => onEdit(doc) : undefined}
                    editTitle="Ubah Dokumen"
                    onDelete={allowDelete ? () => onDelete(doc) : undefined}
                    deleteTitle="Hapus Dokumen"
                />
            </td>
            <td className="px-6 py-4 whitespace-nowrap font-mono font-medium text-emerald-950">
                {doc.document_number}
                <span className="ms-2 inline-block rounded bg-slate-100 px-1.5 py-0.5 text-[11px] font-sans text-gray-600">
                    v{doc.version}
                </span>
            </td>
            <td className="px-6 py-4">
                <div className="font-semibold text-gray-900">{doc.title}</div>
                <div className="text-xs text-gray-500 mt-0.5">TMT: {formatDate(doc.effective_date)}</div>
            </td>
            <td className="px-6 py-4 whitespace-nowrap">
                <span className="font-semibold text-gray-700">{doc.department?.code}</span>
                <span className="ms-1.5 text-xs text-gray-500">
                    ({doc.document_type?.code || doc.document_type || '-'})
                </span>
            </td>
            <td className="px-6 py-4 whitespace-nowrap">
                <StatusBadge status={doc.confidentiality} type="confidentiality" />
            </td>
            <td className="px-6 py-4 whitespace-nowrap">
                <StatusBadge status={doc.control_status} customLabel={doc.document_status?.name} type="control_status" />
            </td>
        </tr>
    );
}
