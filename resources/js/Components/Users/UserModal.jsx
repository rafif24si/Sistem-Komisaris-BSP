import { useEffect, useState } from 'react';
import { useForm } from '@inertiajs/react';
import InputError from '@/Components/InputError';
import InputLabel from '@/Components/InputLabel';
import TextInput from '@/Components/TextInput';
import EmployeeLinkSelector from '@/Components/Users/EmployeeLinkSelector';
import UserAccessPanel from '@/Components/Users/UserAccessPanel';
import { X, UserPlus, ShieldCheck, CheckCircle2 } from 'lucide-react';

export default function UserModal({
    isOpen,
    onClose,
    user = null,
    initialView = 'form',
    departments = [],
    employees = [],
    roles = [],
    allRolesMap = {},
    allPermissions = [],
    rolePresets = {},
    activePjsRoles = {},
    departmentScopedRoleCodes = [],
}) {
    const isEdit = !!user;
    const [viewMode, setViewMode] = useState('form');
    const [accessConfigured, setAccessConfigured] = useState(false);

    const { data, setData, post, put, processing, errors, reset, clearErrors } = useForm({
        employee_id: '',
        name: '',
        email: '',
        password: '',
        role: 'auditor',
        department_id: '',
        sync_permissions: false,
        permission_ids: [],
        pjs_enabled: false,
        pjs_role: '',
        pjs_start_date: '',
        pjs_end_date: '',
    });

    const resolvePresetIds = (roleCode) => {
        const permMap = allPermissions.reduce((acc, p) => ({ ...acc, [p.name]: p.id }), {});
        const names = rolePresets[roleCode] || (departmentScopedRoleCodes.includes(roleCode) ? (rolePresets.auditee || []) : []);
        return names.map((n) => permMap[n]).filter(Boolean);
    };

    useEffect(() => {
        clearErrors();
        setViewMode(initialView || 'form');
        setAccessConfigured(false);

        if (user) {
            const resolvedDeptId = user.department?.id ?? user.department_id ?? user.employee?.department_id ?? '';
            const currentPermIds = user.role === 'super_admin'
                ? allPermissions.map((p) => p.id)
                : (user.has_custom_permissions
                    ? (user.permissions || []).map((p) => p.id)
                    : Array.from(new Set([...resolvePresetIds(user.role), ...(user.permissions || []).map((p) => p.id)])));

            setData({
                employee_id: user.employee_id ? String(user.employee_id) : '',
                name: user.name || '',
                email: user.email || '',
                password: '',
                role: user.role || 'auditor',
                department_id: resolvedDeptId ? String(resolvedDeptId) : '',
                sync_permissions: true,
                permission_ids: currentPermIds,
                pjs_enabled: Boolean(user.is_pjs && user.pjs_role),
                pjs_role: user.pjs_role || '',
                pjs_start_date: user.pjs_start_date ? String(user.pjs_start_date).substring(0, 10) : '',
                pjs_end_date: user.pjs_end_date ? String(user.pjs_end_date).substring(0, 10) : '',
            });
        } else {
            reset();
            const defaultRole = roles.find((r) => r.code === 'auditor')?.code || roles.find((r) => r.code !== 'super_admin')?.code || 'auditor';
            setData({
                employee_id: '',
                name: '',
                email: '',
                password: '',
                role: defaultRole,
                department_id: departments[0]?.id ? String(departments[0].id) : '',
                sync_permissions: true,
                permission_ids: resolvePresetIds(defaultRole),
                pjs_enabled: false,
                pjs_role: '',
                pjs_start_date: '',
                pjs_end_date: '',
            });
        }
    }, [user, isOpen, initialView]);

    const handleEmployeeSelect = (empId) => {
        const selected = employees.find((e) => String(e.id) === String(empId));
        if (selected) {
            setData((prev) => ({
                ...prev,
                employee_id: String(selected.id),
                name: selected.name,
                email: selected.email,
                department_id: selected.department_id ? String(selected.department_id) : prev.department_id,
            }));
        } else {
            setData((prev) => ({ ...prev, employee_id: '' }));
        }
    };

    const handleRoleChange = (nextRole) => {
        const isDeptScopedNext = departmentScopedRoleCodes.includes(nextRole);
        setData((prev) => ({
            ...prev,
            role: nextRole,
            employee_id: nextRole === 'super_admin' ? '' : prev.employee_id,
            permission_ids: nextRole === 'super_admin' ? allPermissions.map((p) => p.id) : resolvePresetIds(nextRole),
            pjs_enabled: (nextRole === 'super_admin' || isDeptScopedNext) ? false : prev.pjs_enabled,
        }));
    };

    if (!isOpen) return null;

    const submit = (e) => {
        e.preventDefault();
        const opts = { onSuccess: () => { reset(); onClose(); } };
        if (isEdit) put(route('users.update', user.id), opts);
        else post(route('users.store'), opts);
    };

    const isDeptScoped = departmentScopedRoleCodes.includes(data.role);

    return (
        <div className="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-sm overflow-y-auto">
            <div className={`relative w-full ${viewMode === 'access' ? 'max-w-3xl' : 'max-w-lg'} rounded-2xl bg-white shadow-2xl my-8 overflow-hidden transition-all`}>
                <div className="flex items-center justify-between border-b border-gray-100 bg-[#194f2b] px-6 py-4 text-white">
                    <div className="flex items-center space-x-2">
                        <UserPlus className="h-5 w-5 text-emerald-300" />
                        <h3 className="text-base font-bold">
                            {viewMode === 'access' ? 'Atur Hak Akses & PJS Pengguna' : (isEdit ? 'Ubah Akun Pengguna & Akses' : 'Tambah Pengguna Baru')}
                        </h3>
                    </div>
                    <button onClick={onClose} className="rounded-lg p-1 text-emerald-200 hover:bg-white/10">
                        <X className="h-5 w-5" />
                    </button>
                </div>

                {viewMode === 'access' ? (
                    <UserAccessPanel
                        userName={data.name}
                        role={data.role}
                        allPermissions={allPermissions}
                        selectedIds={data.permission_ids}
                        onChangeIds={(ids) => setData((prev) => ({ ...prev, sync_permissions: true, permission_ids: ids }))}
                        pjsState={{ pjs_enabled: data.pjs_enabled, pjs_role: data.pjs_role, pjs_start_date: data.pjs_start_date, pjs_end_date: data.pjs_end_date }}
                        onChangePjs={(pjs) => setData((prev) => ({ ...prev, ...pjs }))}
                        activePjsRoles={activePjsRoles}
                        isDeptScoped={isDeptScoped}
                        onConfirmBack={() => { setAccessConfigured(true); setViewMode('form'); }}
                    />
                ) : (
                    <form onSubmit={submit} className="p-6 space-y-4">
                        {data.role !== 'super_admin' && (
                            <EmployeeLinkSelector employees={employees} value={data.employee_id} onChange={handleEmployeeSelect} error={errors.employee_id} />
                        )}

                        <div>
                            <InputLabel htmlFor="name" value="Nama Lengkap" />
                            <TextInput id="name" value={data.name} placeholder="Contoh: Nama Lengkap Pegawai" className="mt-1 block w-full" onChange={(e) => setData('name', e.target.value)} required />
                            <InputError message={errors.name} className="mt-1" />
                        </div>

                        <div>
                            <InputLabel htmlFor="email" value="Alamat Email PT BSP" />
                            <TextInput id="email" type="email" value={data.email} placeholder="nama@bsp.co.id" className="mt-1 block w-full" onChange={(e) => setData('email', e.target.value)} required />
                            <InputError message={errors.email} className="mt-1" />
                        </div>

                        {isEdit ? (
                            <div>
                                <InputLabel htmlFor="password" value="Kata Sandi Baru (Kosongkan jika tidak diganti)" />
                                <TextInput id="password" type="password" autoComplete="new-password" value={data.password} placeholder="••••••••" className="mt-1 block w-full" onChange={(e) => setData('password', e.target.value)} />
                                <InputError message={errors.password} className="mt-1" />
                            </div>
                        ) : (
                            <div>
                                <InputLabel htmlFor="initial_password_preview" value="Kata Sandi Awal (Otomatis Sesuai Email)" />
                                <TextInput id="initial_password_preview" type="text" readOnly value={data.email || ''} placeholder="Otomatis mengikuti alamat email di atas" className="mt-1 block w-full bg-slate-50 text-gray-600 font-mono text-sm cursor-not-allowed" />
                            </div>
                        )}

                        <div className="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <InputLabel htmlFor="role" value="Peran Utama (Role)" />
                                <select id="role" value={data.role} onChange={(e) => handleRoleChange(e.target.value)} className="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-emerald-600 focus:ring-emerald-600 sm:text-sm">
                                    {isEdit && user?.role && !roles.some((r) => r.code === user.role) && (
                                        <option value={user.role}>{allRolesMap[user.role] || user.role} (Nonaktif)</option>
                                    )}
                                    {roles.map((r) => <option key={r.id || r.code} value={r.code}>{r.name}</option>)}
                                </select>
                                <InputError message={errors.role} className="mt-1" />
                            </div>
                            <div>
                                <InputLabel htmlFor="department_id" value="Unit Kerja / Departemen" />
                                <select id="department_id" value={data.department_id} onChange={(e) => setData('department_id', e.target.value)} className="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-emerald-600 focus:ring-emerald-600 sm:text-sm">
                                    <option value="">Tanpa Departemen Khusus</option>
                                    {departments.map((d) => <option key={d.id} value={d.id}>{d.code} - {d.name}</option>)}
                                </select>
                                <InputError message={errors.department_id} className="mt-1" />
                            </div>
                        </div>

                        {/* Panel Satu Pintu Pengaturan Hak Akses & PJS */}
                        <div className="rounded-xl bg-emerald-50/70 p-3.5 border border-emerald-200 flex flex-wrap items-center justify-between gap-2">
                            <div className="text-xs text-emerald-950">
                                <div className="font-bold flex items-center gap-1.5">
                                    <ShieldCheck className="h-4 w-4 text-[#194f2b]" />
                                    Konfigurasi Hak Akses &amp; PJS
                                    {accessConfigured && <CheckCircle2 className="h-3.5 w-3.5 text-emerald-600" />}
                                </div>
                                <div className="text-[11px] text-emerald-800 mt-0.5">
                                    {data.role === 'super_admin'
                                        ? 'Akses Penuh (Super Admin)'
                                        : `${data.permission_ids.length} dari ${allPermissions.length} izin aktif${data.pjs_enabled ? ' • PJS Aktif' : ''}`}
                                </div>
                            </div>
                            <button
                                type="button"
                                onClick={() => setViewMode('access')}
                                className="inline-flex items-center px-3 py-1.5 rounded-lg bg-white text-[#194f2b] border border-emerald-300 text-xs font-semibold hover:bg-emerald-100 transition-colors"
                            >
                                Atur Hak Akses &amp; PJS
                            </button>
                        </div>
                        <InputError message={errors.pjs_role || errors.pjs_start_date || errors.pjs_end_date} />

                        <div className="flex items-center justify-end space-x-3 pt-3 border-t border-gray-100">
                            <button type="button" onClick={onClose} className="rounded-lg border border-gray-300 bg-white px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50">
                                Batal
                            </button>
                            <button type="submit" disabled={processing} className="rounded-lg bg-[#194f2b] px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-[#123b20] disabled:opacity-75">
                                {processing ? 'Menyimpan...' : (isEdit ? 'Simpan Pengguna' : 'Daftarkan Pengguna')}
                            </button>
                        </div>
                    </form>
                )}
            </div>
        </div>
    );
}
