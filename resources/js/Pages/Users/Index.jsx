import { useState } from 'react';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Head, router, usePage } from '@inertiajs/react';
import FilterBar, { FilterSelect } from '@/Components/Common/FilterBar';
import DataTable from '@/Components/Common/DataTable';
import UserModal from '@/Components/Users/UserModal';
import UserTableRow from '@/Components/Users/UserTableRow';
import { Plus, Users as UsersIcon } from 'lucide-react';

export default function Index({
    users = { data: [] },
    tabCounts = { active: 0, inactive: 0, all: 0 },
    departments = [],
    employees = [],
    roles = [],
    allRolesMap = {},
    allPermissions = [],
    rolePresets = {},
    activePjsRoles = {},
    departmentScopedRoleCodes = [],
    filters = {},
}) {
    const currentUser = usePage().props.auth?.user || {};
    const [isModalOpen, setIsModalOpen] = useState(false);
    const [modalInitialView, setModalInitialView] = useState('form');
    const [selectedUser, setSelectedUser] = useState(null);
    const [search, setSearch] = useState(filters?.search || '');
    const [roleFilter, setRoleFilter] = useState(filters?.role || '');
    const [deptFilter, setDeptFilter] = useState(filters?.department_id || '');
    const userList = users?.data || [];

    const activeTab = filters?.tab || 'active';
    const hasActiveFilters = Boolean(search || roleFilter || deptFilter);

    const handleFilterChange = (newFilters = {}) => {
        router.get(
            route('users.index'),
            {
                tab: newFilters.tab !== undefined ? newFilters.tab : activeTab,
                search: newFilters.search !== undefined ? newFilters.search : search,
                role: newFilters.role !== undefined ? newFilters.role : roleFilter,
                department_id: newFilters.department_id !== undefined ? newFilters.department_id : deptFilter,
            },
            { preserveState: true, replace: true }
        );
    };

    const handleReset = () => {
        setSearch('');
        setRoleFilter('');
        setDeptFilter('');
        router.get(route('users.index'), { tab: activeTab }, { preserveState: true, replace: true });
    };

    const handleDelete = (targetUser) => {
        if (targetUser.id === currentUser.id) {
            alert('Anda tidak dapat menghapus akun Anda sendiri.');
            return;
        }
        if (confirm(`Yakin ingin menonaktifkan pengguna ${targetUser.name}?`)) {
            router.delete(route('users.destroy', targetUser.id));
        }
    };

    const handleRestore = (targetUser) => {
        if (confirm(`Aktifkan kembali akun pengguna ${targetUser.name}?`)) {
            router.patch(route('users.restore', targetUser.id));
        }
    };

    const columns = [
        { key: 'actions', label: 'Aksi', className: 'text-center w-28' },
        { key: 'identity', label: 'Nama & Email' },
        { key: 'role', label: 'Peran (Role)' },
        { key: 'department', label: 'Unit Kerja / Departemen' },
        { key: 'access', label: 'Akses' },
        { key: 'registered', label: 'Terdaftar' },
    ];

    return (
        <AuthenticatedLayout
            header={
                <div className="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                    <div>
                        <h2 className="text-xl font-bold text-gray-900 leading-tight">Kelola Pengguna dan Akses</h2>
                        <p className="text-xs text-gray-500 mt-0.5">Manajemen satu pintu akun pengguna, matriks hak akses (RBAC), dan penugasan PJS pada SIAK PT BSP</p>
                    </div>
                    <button
                        onClick={() => { setSelectedUser(null); setModalInitialView('form'); setIsModalOpen(true); }}
                        className="inline-flex items-center rounded-lg bg-[#194f2b] px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-[#123b20]"
                    >
                        <Plus className="me-1.5 h-4 w-4" />
                        Tambah Pengguna
                    </button>
                </div>
            }
        >
            <Head title="Kelola Pengguna dan Akses - SIAK PT BSP" />

            <div className="border-b border-gray-200 mb-5 bg-white rounded-t-xl px-4 pt-2 shadow-sm">
                <nav className="flex space-x-6 overflow-x-auto">
                    <button
                        type="button"
                        onClick={() => handleFilterChange({ tab: 'active' })}
                        className={`py-3 px-1 border-b-2 text-sm font-semibold whitespace-nowrap inline-flex items-center gap-2 ${
                            activeTab === 'active' ? 'border-[#194f2b] text-[#194f2b]' : 'border-transparent text-gray-500 hover:text-gray-700'
                        }`}
                    >
                        <span>Pengguna Aktif</span>
                        <span className={`px-2 py-0.5 rounded-full text-[11px] font-bold ${activeTab === 'active' ? 'bg-emerald-100 text-emerald-800' : 'bg-gray-100 text-gray-600'}`}>
                            {tabCounts.active ?? 0}
                        </span>
                    </button>
                    <button
                        type="button"
                        onClick={() => handleFilterChange({ tab: 'inactive' })}
                        className={`py-3 px-1 border-b-2 text-sm font-semibold whitespace-nowrap inline-flex items-center gap-2 ${
                            activeTab === 'inactive' ? 'border-red-600 text-red-700' : 'border-transparent text-gray-500 hover:text-gray-700'
                        }`}
                    >
                        <span>Pengguna Nonaktif (Arsip)</span>
                        <span className={`px-2 py-0.5 rounded-full text-[11px] font-bold ${activeTab === 'inactive' ? 'bg-red-100 text-red-700' : 'bg-gray-100 text-gray-600'}`}>
                            {tabCounts.inactive ?? 0}
                        </span>
                    </button>
                    <button
                        type="button"
                        onClick={() => handleFilterChange({ tab: 'all' })}
                        className={`py-3 px-1 border-b-2 text-sm font-semibold whitespace-nowrap inline-flex items-center gap-2 ${
                            activeTab === 'all' ? 'border-gray-800 text-gray-900' : 'border-transparent text-gray-500 hover:text-gray-700'
                        }`}
                    >
                        <span>Semua Pengguna</span>
                        <span className={`px-2 py-0.5 rounded-full text-[11px] font-bold ${activeTab === 'all' ? 'bg-slate-200 text-slate-800' : 'bg-gray-100 text-gray-600'}`}>
                            {tabCounts.all ?? 0}
                        </span>
                    </button>
                </nav>
            </div>

            <FilterBar
                search={search}
                onSearchChange={setSearch}
                onSearchSubmit={(val) => handleFilterChange({ search: val })}
                searchPlaceholder="Cari nama atau email pengguna..."
                hasActiveFilters={hasActiveFilters}
                onReset={handleReset}
            >
                <FilterSelect
                    value={roleFilter}
                    onChange={(e) => { setRoleFilter(e.target.value); handleFilterChange({ role: e.target.value }); }}
                >
                    <option value="">Semua Peran (Role)</option>
                    {roles && roles.length > 0 ? (
                        roles.map((r) => (
                            <option key={r.code} value={r.code}>{r.name}</option>
                        ))
                    ) : (
                        <>
                            <option value="super_admin">Super Admin Komisaris</option>
                            <option value="manager_spi">Manager</option>
                            <option value="auditor">Staf Sekretariat</option>
                            <option value="auditee">PIC Departemen</option>
                        </>
                    )}
                </FilterSelect>

                <FilterSelect
                    value={deptFilter}
                    onChange={(e) => { setDeptFilter(e.target.value); handleFilterChange({ department_id: e.target.value }); }}
                >
                    <option value="">Semua Departemen</option>
                    {departments.map((d) => (
                        <option key={d.id} value={d.id}>{d.code} - {d.name}</option>
                    ))}
                </FilterSelect>
            </FilterBar>

            <DataTable
                columns={columns}
                isEmpty={userList.length === 0}
                emptyIcon={UsersIcon}
                emptyTitle="Belum ada pengguna yang sesuai pencarian"
                paginationLinks={users?.links || []}
            >
                {userList.map((u) => (
                    <UserTableRow
                        key={u.id}
                        user={u}
                        currentUser={currentUser}
                        roles={roles}
                        allRolesMap={allRolesMap}
                        totalPermissions={allPermissions.length || 30}
                        onEdit={(user) => { setSelectedUser(user); setModalInitialView('form'); setIsModalOpen(true); }}
                        onEditAccess={(user) => { setSelectedUser(user); setModalInitialView('access'); setIsModalOpen(true); }}
                        onDelete={handleDelete}
                        onRestore={handleRestore}
                    />
                ))}
            </DataTable>

            <UserModal
                isOpen={isModalOpen}
                onClose={() => setIsModalOpen(false)}
                user={selectedUser}
                initialView={modalInitialView}
                departments={departments}
                employees={employees}
                roles={roles}
                allRolesMap={allRolesMap}
                allPermissions={allPermissions}
                rolePresets={rolePresets}
                activePjsRoles={activePjsRoles}
                departmentScopedRoleCodes={departmentScopedRoleCodes}
            />
        </AuthenticatedLayout>
    );
}
