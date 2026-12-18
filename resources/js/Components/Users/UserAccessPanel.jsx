import { ArrowLeft, Shield, Check, UserCog } from 'lucide-react';
import { getTodayLocalDate } from '@/Utils/dateHelper';

const MODULE_CONFIG = [
    { id: 'kpis', title: 'Target & Capaian Kinerja (KPI)', read: 'read_kpi', create: 'create_kpi', update: 'update_kpi', delete: 'delete_kpi' },
    { id: 'sop', title: 'Dokumen Master SOP', read: 'read_sop', create: 'create_sop', update: 'update_sop', delete: 'delete_sop' },
    { id: 'letters_internal', title: 'Surat Internal Komisaris', read: 'read_letters_internal', create: 'create_letters_internal', update: 'update_letters_internal', delete: 'delete_letters_internal' },
    { id: 'letters_external', title: 'Surat Eksternal', read: 'read_letters_external', create: 'create_letters_external', update: 'update_letters_external', delete: 'delete_letters_external' },
    { id: 'letters_approval', title: 'Persetujuan Surat Keluar (Approval)', badge: 'Hak Approval', approve: 'approve_letter' },
    { id: 'dispositions', title: 'Lembar Disposisi', read: 'read_disposition', create: 'create_disposition', update: 'update_disposition', delete: 'delete_disposition' },
    { id: 'meetings', title: 'Manajemen Rapat', read: 'read_meeting', create: 'create_meeting', update: 'update_meeting', delete: 'delete_meeting' },
    { id: 'minutes', title: 'e-Notulen', read: 'read_minutes', create: 'create_minutes', update: 'update_minutes', delete: 'delete_minutes' },
    { id: 'activity_logs', title: 'Log Aktivitas (Audit Trail)', badge: 'Read-Only', read: 'read_activity_log' },
];

export default function UserAccessPanel({
    userName = '',
    role = '',
    allPermissions = [],
    selectedIds = [],
    onChangeIds,
    pjsState = {},
    onChangePjs,
    activePjsRoles = {},
    isDeptScoped = false,
    onConfirmBack,
}) {
    const isSuperAdmin = role === 'super_admin';
    const permMap = allPermissions.reduce((acc, p) => ({ ...acc, [p.name]: p.id }), {});
    const isChecked = (name) => Boolean(permMap[name] && selectedIds.includes(permMap[name]));

    const toggle = (name) => {
        const id = permMap[name];
        if (!id || isSuperAdmin) return;
        onChangeIds(selectedIds.includes(id) ? selectedIds.filter((i) => i !== id) : [...selectedIds, id]);
    };

    const toggleRow = (mod) => {
        if (isSuperAdmin) return;
        const ids = [mod.read, mod.create, mod.update, mod.delete, mod.approve].map((k) => permMap[k]).filter(Boolean);
        const allOn = ids.every((id) => selectedIds.includes(id));
        onChangeIds(allOn ? selectedIds.filter((i) => !ids.includes(i)) : Array.from(new Set([...selectedIds, ...ids])));
    };

    const pjsEntries = Object.entries(activePjsRoles || {});
    const canAssignPjs = !isSuperAdmin && !isDeptScoped && pjsEntries.length > 0;

    return (
        <div className="p-5 space-y-4 max-h-[78vh] overflow-y-auto">
            <div className="flex flex-wrap items-center justify-between gap-2 pb-3 border-b border-gray-100">
                <div>
                    <h4 className="text-sm font-bold text-gray-900 flex items-center gap-1.5">
                        <Shield className="h-4 w-4 text-[#194f2b]" />
                        Checklist Hak Akses &amp; PJS — {userName || 'Pengguna Baru'}
                    </h4>
                    <p className="text-[11px] text-gray-500">Centang izin modul lalu klik Simpan Akses untuk kembali ke form akun.</p>
                </div>
                {!isSuperAdmin && (
                    <div className="flex items-center gap-2">
                        <button type="button" onClick={() => onChangeIds(allPermissions.map((p) => p.id))} className="text-xs font-semibold text-emerald-700 px-2.5 py-1 rounded-md border border-emerald-200 hover:bg-emerald-50">
                            Pilih Semua
                        </button>
                        <button type="button" onClick={() => onChangeIds([])} className="text-xs font-medium text-gray-600 px-2.5 py-1 rounded-md border border-gray-200 hover:bg-gray-50">
                            Kosongkan
                        </button>
                    </div>
                )}
            </div>

            {isSuperAdmin && (
                <div className="p-3 rounded-lg bg-purple-50 border border-purple-200 text-xs text-purple-900">
                    Peran <strong>Super Admin</strong> otomatis memiliki seluruh hak akses sistem tanpa batasan.
                </div>
            )}

            <div className="overflow-x-auto rounded-xl border border-gray-200">
                <table className="min-w-full divide-y divide-gray-200 text-xs">
                    <thead className="bg-slate-50 text-gray-700 font-bold uppercase">
                        <tr>
                            <th className="px-3 py-2.5 text-left">Modul Fitur</th>
                            <th className="px-2 py-2.5 text-center w-14">Lihat</th>
                            <th className="px-2 py-2.5 text-center w-14">Tambah</th>
                            <th className="px-2 py-2.5 text-center w-14">Ubah</th>
                            <th className="px-2 py-2.5 text-center w-14">Hapus</th>
                            <th className="px-2 py-2.5 text-center w-16">Baris</th>
                        </tr>
                    </thead>
                    <tbody className="divide-y divide-gray-100 bg-white">
                        {MODULE_CONFIG.map((mod) => (
                            <tr key={mod.id} className="hover:bg-slate-50">
                                <td className="px-3 py-2 font-medium text-gray-900">
                                    {mod.title}
                                    {mod.badge && <span className="ms-1.5 text-[10px] px-1.5 py-0.5 rounded bg-amber-50 text-amber-700 border border-amber-200">{mod.badge}</span>}
                                </td>
                                {[mod.read, mod.create, mod.update || mod.approve, mod.delete].map((perm, idx) => (
                                    <td key={idx} className="px-2 py-2 text-center">
                                        {perm ? (
                                            <input
                                                type="checkbox"
                                                checked={isSuperAdmin || isChecked(perm)}
                                                disabled={isSuperAdmin}
                                                onChange={() => toggle(perm)}
                                                className="rounded border-gray-300 text-[#194f2b] focus:ring-[#194f2b] h-4 w-4 disabled:opacity-50"
                                            />
                                        ) : <span className="text-gray-300">&mdash;</span>}
                                    </td>
                                ))}
                                <td className="px-2 py-2 text-center">
                                    {!isSuperAdmin && (
                                        <button type="button" onClick={() => toggleRow(mod)} className="text-[11px] font-medium text-emerald-700 hover:underline">
                                            Toggle
                                        </button>
                                    )}
                                </td>
                            </tr>
                        ))}
                    </tbody>
                </table>
            </div>

            {canAssignPjs && (
                <div className="rounded-xl border border-emerald-200 bg-emerald-50/40 p-3.5 space-y-3">
                    <label className="flex items-center space-x-2 text-xs font-bold text-emerald-950 cursor-pointer">
                        <input
                            type="checkbox"
                            checked={Boolean(pjsState.pjs_enabled)}
                            onChange={(e) => onChangePjs({
                                ...pjsState,
                                pjs_enabled: e.target.checked,
                                pjs_role: pjsState.pjs_role || pjsEntries[0]?.[0] || '',
                                pjs_start_date: pjsState.pjs_start_date || getTodayLocalDate(),
                            })}
                            className="rounded border-emerald-400 text-[#194f2b] focus:ring-[#194f2b]"
                        />
                        <UserCog className="h-4 w-4 text-[#194f2b]" />
                        <span>Aktifkan Penugasan PJS (Penanggung Jawab Sementara)</span>
                    </label>
                    {pjsState.pjs_enabled && (
                        <div className="grid grid-cols-1 sm:grid-cols-3 gap-2.5 text-xs">
                            <div>
                                <label className="block text-[11px] font-semibold text-gray-700 mb-1">Jabatan PJS</label>
                                <select
                                    value={pjsState.pjs_role || ''}
                                    onChange={(e) => onChangePjs({ ...pjsState, pjs_role: e.target.value })}
                                    className="w-full rounded-md border-gray-300 text-xs"
                                >
                                    {pjsEntries.map(([code, label]) => (
                                        <option key={code} value={code}>{label}</option>
                                    ))}
                                </select>
                            </div>
                            <div>
                                <label className="block text-[11px] font-semibold text-gray-700 mb-1">Tanggal Mulai</label>
                                <input
                                    type="date"
                                    value={pjsState.pjs_start_date || ''}
                                    onChange={(e) => onChangePjs({ ...pjsState, pjs_start_date: e.target.value })}
                                    className="w-full rounded-md border-gray-300 text-xs"
                                />
                            </div>
                            <div>
                                <label className="block text-[11px] font-semibold text-gray-700 mb-1">Tanggal Selesai</label>
                                <input
                                    type="date"
                                    value={pjsState.pjs_end_date || ''}
                                    onChange={(e) => onChangePjs({ ...pjsState, pjs_end_date: e.target.value })}
                                    className="w-full rounded-md border-gray-300 text-xs"
                                />
                            </div>
                        </div>
                    )}
                </div>
            )}

            <div className="flex items-center justify-between pt-3 border-t border-gray-100">
                <button type="button" onClick={onConfirmBack} className="inline-flex items-center text-xs font-medium text-gray-600 hover:text-gray-900">
                    <ArrowLeft className="h-3.5 w-3.5 me-1" />
                    Kembali ke Form Pengguna
                </button>
                <button
                    type="button"
                    onClick={onConfirmBack}
                    className="inline-flex items-center rounded-lg bg-[#194f2b] px-4 py-2 text-xs font-semibold text-white shadow-sm hover:bg-[#123b20]"
                >
                    <Check className="h-4 w-4 me-1.5" />
                    Simpan Akses ({isSuperAdmin ? allPermissions.length : selectedIds.length} Izin)
                </button>
            </div>
        </div>
    );
}
