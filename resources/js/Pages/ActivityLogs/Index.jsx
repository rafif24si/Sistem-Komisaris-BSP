import { useState } from 'react';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import FilterBar, { FilterSelect } from '@/Components/Common/FilterBar';
import DataTable from '@/Components/Common/DataTable';
import ActionButtons from '@/Components/Common/ActionButtons';
import ActivityLogDetailModal from '@/Components/ActivityLogs/ActivityLogDetailModal';
import { Head, router } from '@inertiajs/react';
import { History, Shield } from 'lucide-react';

export default function Index({ logs = { data: [], links: [] }, actionTypes = [], filters = {} }) {
    const [search, setSearch] = useState(filters.search || '');
    const [action, setAction] = useState(filters.action || '');
    const [selectedLog, setSelectedLog] = useState(null);

    const hasActiveFilters = Boolean(search || action);

    const handleFilterChange = (newFilters = {}) => {
        const nextSearch = newFilters.search !== undefined ? newFilters.search : search;
        const nextAction = newFilters.action !== undefined ? newFilters.action : action;

        router.get(
            route('activity-logs.index'),
            {
                search: nextSearch || undefined,
                action: nextAction || undefined,
            },
            { preserveState: true, replace: true }
        );
    };

    const handleReset = () => {
        setSearch('');
        setAction('');
        router.get(route('activity-logs.index'), {}, { preserveState: true, replace: true });
    };

    const getActionBadge = (act) => {
        const u = act?.toUpperCase() || '';
        if (u.includes('CREATE') || u.includes('STORE')) return 'bg-emerald-100 text-emerald-800 border-emerald-200';
        if (u.includes('UPDATE') || u.includes('EDIT')) return 'bg-amber-100 text-amber-800 border-amber-200';
        if (u.includes('DELETE') || u.includes('DESTROY')) return 'bg-red-100 text-red-800 border-red-200';
        if (u.includes('LOGIN')) return 'bg-blue-100 text-blue-800 border-blue-200';
        if (u.includes('LOGOUT')) return 'bg-slate-100 text-slate-700 border-slate-200';
        return 'bg-purple-100 text-purple-800 border-purple-200';
    };

    const formatDate = (isoString) => {
        if (!isoString) return '-';
        return new Date(isoString).toLocaleDateString('id-ID', {
            day: '2-digit',
            month: 'short',
            year: 'numeric',
            hour: '2-digit',
            minute: '2-digit',
        });
    };

    const columns = [
        { key: 'actions', label: 'Aksi', className: 'text-center w-20' },
        { key: 'time', label: 'Waktu' },
        { key: 'user', label: 'Pengguna' },
        { key: 'event', label: 'Aksi / Event' },
        { key: 'description', label: 'Deskripsi' },
        { key: 'ip', label: 'IP Address' },
    ];

    return (
        <AuthenticatedLayout
            header={
                <div className="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
                    <div>
                        <h2 className="text-xl font-bold text-gray-900 leading-tight">
                            Log Jejak Audit (Activity Trail)
                        </h2>
                        <p className="text-xs text-gray-500 mt-0.5">
                            Rekam seluruh aktivitas mutasi data dan sesi otentikasi sistem Komisaris
                        </p>
                    </div>
                    <div className="inline-flex items-center space-x-1.5 rounded-lg bg-emerald-50 px-3 py-1.5 text-xs font-semibold text-emerald-800 border border-emerald-200">
                        <Shield className="w-4 h-4 text-emerald-600" />
                        <span>Akses Terbatas Audit Trail</span>
                    </div>
                </div>
            }
        >
            <Head title="Log Aktivitas (Audit Trail) - SIAK PT BSP" />

            <FilterBar
                search={search}
                onSearchChange={setSearch}
                onSearchSubmit={(val) => handleFilterChange({ search: val })}
                searchPlaceholder="Cari user, aksi, deskripsi, atau IP..."
                hasActiveFilters={hasActiveFilters}
                onReset={handleReset}
            >
                <FilterSelect
                    value={action}
                    onChange={(e) => {
                        setAction(e.target.value);
                        handleFilterChange({ action: e.target.value });
                    }}
                    className="sm:w-64"
                >
                    <option value="">Semua Tipe Aksi</option>
                    {actionTypes?.map((act) => {
                        const val = typeof act === 'object' ? act.value : act;
                        const lbl = typeof act === 'object' ? act.label : act;
                        return (
                            <option key={val} value={val}>
                                {lbl}
                            </option>
                        );
                    })}
                </FilterSelect>
            </FilterBar>

            <DataTable
                columns={columns}
                isEmpty={!logs.data || logs.data.length === 0}
                emptyIcon={History}
                emptyTitle="Belum ada data tercatat"
                emptySubtitle="Aktivitas pengguna akan terekam otomatis di tabel ini."
                paginationLinks={logs.links}
            >
                {logs.data?.map((log) => (
                    <tr key={log.id} className="hover:bg-slate-50/80 transition-colors">
                        <td className="px-6 py-3.5 whitespace-nowrap text-center">
                            <ActionButtons
                                onView={(log.old_values || log.new_values) ? () => setSelectedLog(log) : undefined}
                                viewTitle="Lihat Komparasi Perubahan Data"
                                emptyFallback={<span className="text-gray-300 text-xs">-</span>}
                            />
                        </td>
                        <td className="px-6 py-3.5 whitespace-nowrap text-xs text-gray-500 font-mono">
                            {formatDate(log.created_at)}
                        </td>
                        <td className="px-6 py-3.5 whitespace-nowrap">
                            {log.user ? (
                                <div>
                                    <div className="font-semibold text-gray-900 text-xs">{log.user.name}</div>
                                    <div className="text-[11px] text-gray-400 capitalize">
                                        {log.user.role?.replace(/_/g, ' ')}
                                    </div>
                                </div>
                            ) : (
                                <span className="text-xs text-gray-400 italic">Sistem</span>
                            )}
                        </td>
                        <td className="px-6 py-3.5 whitespace-nowrap">
                            <span
                                className={`inline-flex items-center px-2 py-0.5 rounded text-[11px] font-semibold border ${getActionBadge(log.action)}`}
                                title={log.action}
                            >
                                {log.action_label || log.action}
                            </span>
                        </td>
                        <td className="px-6 py-3.5 text-xs text-gray-700 max-w-md truncate" title={log.description}>
                            {log.description}
                        </td>
                        <td className="px-6 py-3.5 whitespace-nowrap text-xs font-mono text-gray-500">
                            {log.ip_address || '-'}
                        </td>
                    </tr>
                ))}
            </DataTable>

            <ActivityLogDetailModal
                isOpen={!!selectedLog}
                onClose={() => setSelectedLog(null)}
                log={selectedLog}
            />
        </AuthenticatedLayout>
    );
}
