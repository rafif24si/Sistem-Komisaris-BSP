import { Link, usePage } from '@inertiajs/react';

const TAB_GROUPS = {
    organisasi: [
        { label: 'Departemen', routeName: 'departments.index', prefix: '/departments' },
        { label: 'Pegawai', routeName: 'employees.index', prefix: '/employees' },
        { label: 'Peran (Role)', routeName: 'master-roles.index', prefix: '/master-roles' },
    ],
    persuratan: [
        { label: 'Jenis Surat', routeName: 'letter-types.index', prefix: '/letter-types' },
        { label: 'Tipe Dokumen', routeName: 'document-types.index', prefix: '/document-types' },
        { label: 'Status Kelayakan', routeName: 'document-statuses.index', prefix: '/document-statuses' },
        { label: 'Status & Kerahasiaan', routeName: 'document-classifications.index', prefix: '/document-classifications' },
        { label: 'Instruksi Disposisi', routeName: 'disposition-instructions.index', prefix: '/disposition-instructions' },
    ],
    rapat: [
        { label: 'Jenis Rapat', routeName: 'meeting-types.index', prefix: '/meeting-types' },
        { label: 'Ruang Rapat', routeName: 'meeting-rooms.index', prefix: '/meeting-rooms' },
        { label: 'Platform Rapat', routeName: 'meeting-platforms.index', prefix: '/meeting-platforms' },
    ],
    kpi: [
        { label: 'Kategori KPI', routeName: 'kpi-categories.index', prefix: '/kpi-categories' },
        { label: 'Periode KPI', routeName: 'kpi-periods.index', prefix: '/kpi-periods' },
        { label: 'Satuan Ukur', routeName: 'kpi-units.index', prefix: '/kpi-units' },
    ],
};

export default function MasterTabNav({ group }) {
    const { url } = usePage();
    const tabs = TAB_GROUPS[group] || [];
    if (tabs.length === 0) return null;

    return (
        <div className="mb-5 bg-white rounded-xl border border-gray-200 px-3 pt-2 shadow-2xs overflow-x-auto">
            <nav className="flex space-x-5 min-w-max">
                {tabs.map((tab) => {
                    const isActive = url.startsWith(tab.prefix);
                    return (
                        <Link
                            key={tab.routeName}
                            href={route(tab.routeName)}
                            preserveScroll
                            className={`py-2.5 px-1 border-b-2 text-sm font-semibold transition-colors whitespace-nowrap ${
                                isActive
                                    ? 'border-[#194f2b] text-[#194f2b]'
                                    : 'border-transparent text-gray-500 hover:text-gray-800 hover:border-gray-300'
                            }`}
                        >
                            {tab.label}
                        </Link>
                    );
                })}
            </nav>
        </div>
    );
}
