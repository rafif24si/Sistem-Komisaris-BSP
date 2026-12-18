import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import DashboardFilterBar from '@/Components/Dashboard/DashboardFilterBar';
import DashboardSummaryCards from '@/Components/Dashboard/DashboardSummaryCards';
import MonthlyMovementChart from '@/Components/Dashboard/MonthlyMovementChart';
import DepartmentDistributionChart from '@/Components/Dashboard/DepartmentDistributionChart';
import MeetingPreviewCard from '@/Components/Dashboard/MeetingPreviewCard';
import { Head, Link, usePage } from '@inertiajs/react';
import { ShieldCheck, History } from 'lucide-react';

export default function Dashboard({
    filters = {},
    availableYears = [],
    departments = [],
    stats = {},
    monthlyMovements = [],
    departmentDistribution = [],
    departmentDistributionByCategory = null,
    upcomingMeetings = [],
    recentActivities = [],
}) {
    const { user, permissions = [], role_label: roleLabel } = usePage().props.auth;
    const canReadActivityLog = user?.role === 'super_admin' || permissions.includes('read_activity_log');

    const roleDisplayMap = {
        super_admin: 'SUPER ADMIN KOMISARIS',
        manager_spi: 'MANAGER',
        auditor: 'STAF SEKRETARIAT',
        auditee: 'PIC DEPARTEMEN',
    };

    const rawDepartment = user?.department || user?.employee?.department;
    const dashboardDeptLabel = rawDepartment?.name || null;

    const greetingName = user?.name || 'Pengguna';

    const formatDate = (dateStr) => {
        if (!dateStr) return '-';
        return new Date(dateStr).toLocaleDateString('id-ID', {
            day: 'numeric',
            month: 'short',
            year: 'numeric',
            hour: '2-digit',
            minute: '2-digit',
        });
    };

    return (
        <AuthenticatedLayout
            header={
                <div>
                    <h2 className="text-xl font-bold text-gray-900 leading-tight">
                        Dashboard Utama
                    </h2>
                    <p className="text-xs text-gray-500 mt-0.5">
                        Ringkasan statistik persuratan, disposisi, dokumen pedoman, dan agenda rapat
                    </p>
                </div>
            }
        >
            <Head title="Dashboard - SIAK PT Bumi Siak Pusako" />

            <div className="space-y-6">
                {/* Hero Greeting Card */}
                <div className="relative overflow-hidden rounded-2xl bg-gradient-to-r from-[#194f2b] to-[#25733f] p-6 text-white shadow-md">
                    <div className="relative z-10 max-w-2xl">
                        <div className="inline-flex items-center space-x-2 rounded-full bg-white/10 px-3 py-1 text-xs font-medium text-emerald-200 backdrop-blur-sm mb-3">
                            <ShieldCheck className="w-3.5 h-3.5" />
                            <span>
                                Role: {(roleLabel || roleDisplayMap[user?.role] || user?.role?.replace(/_/g, ' ') || '').toUpperCase()}
                                {dashboardDeptLabel ? ` • ${dashboardDeptLabel}` : ''}
                            </span>
                        </div>
                        <h1 className="text-xl sm:text-2xl font-extrabold tracking-tight">
                            Selamat Datang di SIAK, {greetingName}
                        </h1>
                        <p className="mt-1.5 text-xs sm:text-sm text-emerald-100/90 leading-relaxed">
                            SIAK (Sistem Informasi Administrasi Komisaris) PT Bumi Siak Pusako — monitoring statistik persuratan, disposisi, dokumen pedoman, agenda rapat, dan e-Notulen.
                        </p>
                    </div>
                </div>

                {/* Interactive Filter Bar */}
                <DashboardFilterBar
                    filters={filters}
                    availableYears={availableYears}
                    departments={departments}
                />

                {/* 8 Metric Summary Cards */}
                <DashboardSummaryCards stats={stats} />

                {/* 2-Column Data Visualizations (Bar Chart & Donut Chart) */}
                <div className="grid grid-cols-1 lg:grid-cols-2 gap-6">
                    <MonthlyMovementChart
                        data={monthlyMovements}
                        year={filters.year}
                    />
                    <DepartmentDistributionChart
                        data={departmentDistribution}
                        dataByCategory={departmentDistributionByCategory}
                    />
                </div>

                {/* Two-Column Section: Upcoming Meetings & Activity Log Feed */}
                <div className={canReadActivityLog ? 'grid grid-cols-1 lg:grid-cols-2 gap-6' : 'grid grid-cols-1 gap-6'}>
                    <MeetingPreviewCard upcomingMeetings={upcomingMeetings} totalUpcoming={stats?.upcoming_meetings} />

                    {/* Audit Trail Activity Feed */}
                    {canReadActivityLog && (
                        <div className="bg-white rounded-2xl border border-gray-100 shadow-sm p-5 flex flex-col justify-between">
                            <div>
                                <div className="flex items-center justify-between pb-3 border-b border-gray-100">
                                    <div className="flex items-center space-x-2">
                                        <History className="w-4 h-4 text-[#194f2b]" />
                                        <h3 className="font-bold text-gray-900 text-sm">Jejak Audit Terkini</h3>
                                    </div>
                                    <Link
                                        href={route('activity-logs.index')}
                                        className="text-xs font-semibold text-emerald-700 hover:text-emerald-800"
                                    >
                                        Lihat Semua
                                    </Link>
                                </div>
                                <div className="mt-3 divide-y divide-gray-100 max-h-64 overflow-y-auto">
                                    {recentActivities.length > 0 ? (
                                        recentActivities.map((act) => (
                                            <div key={act.id} className="py-2.5 flex items-center justify-between text-xs gap-3">
                                                <div className="flex items-center space-x-2.5 min-w-0">
                                                    <span className="font-mono text-gray-400 whitespace-nowrap text-[11px]">
                                                        {formatDate(act.created_at)}
                                                    </span>
                                                    <span className="font-semibold text-gray-900 whitespace-nowrap">
                                                        {act.user?.name || 'Sistem'}
                                                    </span>
                                                    <span className="text-gray-600 truncate max-w-xs" title={act.description}>
                                                        {act.description}
                                                    </span>
                                                </div>
                                                <span className="font-mono text-[10px] text-gray-400 whitespace-nowrap">
                                                    {act.ip_address}
                                                </span>
                                            </div>
                                        ))
                                    ) : (
                                        <div className="py-8 text-center text-gray-400 text-xs italic">
                                            Belum ada catatan aktivitas sistem terkini.
                                        </div>
                                    )}
                                </div>
                            </div>

                            <div className="mt-3 pt-3 border-t border-gray-100 text-right">
                                <span className="text-[11px] text-gray-400">Pembaruan realtime sistem Komisaris</span>
                            </div>
                        </div>
                    )}
                </div>
            </div>
        </AuthenticatedLayout>
    );
}
