import ActionButtons from '@/Components/Common/ActionButtons';
import { getTodayLocalDate } from '@/Utils/dateHelper';
import { ShieldCheck } from 'lucide-react';

export default function UserTableRow({ user, currentUser, roles = [], allRolesMap = {}, totalPermissions = 30, onEdit, onEditAccess, onDelete, onRestore }) {
    const isTrashed = !!user.deleted_at;
    const roleObj = roles.find((r) => r.code === user.role);
    const roleName = roleObj?.name || allRolesMap[user.role] || (user.role === 'manager_spi' ? 'Manager' : user.role);
    const pjsFallbackLabels = { komisaris: 'Komisaris', komite_audit: 'Komite Audit', manager: 'Manager', manager_spi: 'Manager' };
    const pjsRoleLabel = user.pjs_role
        ? (user.pjs_role === 'manager_spi'
            ? 'Manager'
            : (roles.find((r) => r.code === user.pjs_role)?.name || pjsFallbackLabels[user.pjs_role] || user.pjs_role.replace(/_/g, ' ').replace(/\b\w/g, (c) => c.toUpperCase())))
        : 'Pimpinan';
    const userDept = user.department || user.employee?.department;
    const userPosition = user.employee?.position || user.position;

    const getRoleBadge = (roleCode, name) => {
        switch (roleCode) {
            case 'super_admin':
                return <span className="inline-flex items-center px-2 py-0.5 rounded text-xs font-semibold bg-purple-100 text-purple-800">{name}</span>;
            case 'manager_spi':
                return <span className="inline-flex items-center px-2 py-0.5 rounded text-xs font-semibold bg-blue-100 text-blue-800">{name}</span>;
            case 'auditor':
                return <span className="inline-flex items-center px-2 py-0.5 rounded text-xs font-semibold bg-emerald-100 text-emerald-800">{name}</span>;
            case 'auditee':
                return <span className="inline-flex items-center px-2 py-0.5 rounded text-xs font-semibold bg-amber-100 text-amber-800">{name}</span>;
            default:
                return <span className="inline-flex items-center px-2 py-0.5 rounded text-xs font-semibold bg-slate-100 text-slate-800">{name}</span>;
        }
    };

    return (
        <tr className={isTrashed ? 'bg-red-50/60 hover:bg-red-100/60 transition-colors' : 'hover:bg-slate-50/80 transition-colors'}>
            <td className="px-6 py-4 whitespace-nowrap text-center">
                {isTrashed ? (
                    <ActionButtons
                        onRestore={() => onRestore(user)}
                        restoreTitle="Aktifkan Kembali Pengguna"
                    />
                ) : (
                    <ActionButtons
                        onEdit={() => onEdit(user)}
                        editTitle="Ubah Pengguna"
                        onDelete={user.id !== currentUser.id ? () => onDelete(user) : undefined}
                        deleteTitle="Hapus / Nonaktifkan Pengguna"
                    >
                        {onEditAccess && (
                            <button
                                type="button"
                                onClick={() => onEditAccess(user)}
                                className="p-1.5 text-emerald-700 hover:bg-emerald-50 rounded-lg transition-colors"
                                title="Atur Hak Akses & PJS"
                            >
                                <ShieldCheck className="h-4 w-4" />
                            </button>
                        )}
                    </ActionButtons>
                )}
            </td>
            <td className="px-6 py-4 whitespace-nowrap">
                <div className="flex items-center space-x-2">
                    <span className={`font-semibold ${isTrashed ? 'text-red-700' : 'text-gray-900'}`}>
                        {user.name}
                    </span>
                    {isTrashed && (
                        <span className="inline-flex items-center px-1.5 py-0.5 rounded text-[10px] font-bold bg-red-100 text-red-800 border border-red-300">
                            Nonaktif
                        </span>
                    )}
                </div>
                <div className={`text-xs font-mono mt-0.5 ${isTrashed ? 'text-red-400' : 'text-gray-500'}`}>{user.email}</div>
            </td>
            <td className="px-6 py-4 whitespace-nowrap">
                <div className="flex flex-col items-start gap-1">
                    {getRoleBadge(user.role, roleName)}
                    {userPosition && (
                        <span className="text-[11px] text-gray-600 font-medium">
                            {userPosition}
                        </span>
                    )}
                    {user.is_pjs_active ? (
                        <span className="inline-flex items-center px-1.5 py-0.5 rounded text-[10px] font-bold bg-emerald-100 text-emerald-800 border border-emerald-300">
                            PJS {pjsRoleLabel}
                        </span>
                    ) : (user.is_pjs && user.pjs_role) ? (
                        <span className="inline-flex items-center px-1.5 py-0.5 rounded text-[10px] font-bold bg-slate-100 text-slate-600 border border-slate-300">
                            {user.pjs_start_date && getTodayLocalDate() < user.pjs_start_date.substring(0, 10)
                                ? `PJS Terjadwal (${pjsRoleLabel})`
                                : `PJS Kedaluwarsa (${pjsRoleLabel})`}
                        </span>
                    ) : null}
                </div>
            </td>
            <td className="px-6 py-4 whitespace-nowrap">
                {userDept ? (
                    <span className="font-medium text-gray-700">
                        {userDept.code} - <span className="text-xs text-gray-500">{userDept.name}</span>
                    </span>
                ) : (
                    <span className="text-xs text-gray-400 italic">Tanpa Departemen Khusus</span>
                )}
            </td>
            <td className="px-6 py-4 whitespace-nowrap">
                <span className="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-semibold bg-emerald-50 text-emerald-800 border border-emerald-200">
                    {user.role === 'super_admin' ? 'Akses Penuh' : `${user.permissions?.length ?? 0} / ${totalPermissions} Izin`}
                </span>
            </td>
            <td className="px-6 py-4 whitespace-nowrap text-xs text-gray-500">
                {new Date(user.created_at).toLocaleDateString('id-ID', { year: 'numeric', month: 'short', day: 'numeric' })}
            </td>
        </tr>
    );
}
