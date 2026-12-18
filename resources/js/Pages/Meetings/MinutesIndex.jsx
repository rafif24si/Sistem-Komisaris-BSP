import { useState } from 'react';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Head, router, usePage } from '@inertiajs/react';
import FilterBar, { FilterSelect } from '@/Components/Common/FilterBar';
import DataTable from '@/Components/Common/DataTable';
import MinutesTableRow from '@/Components/Meetings/MinutesTableRow';
import PastMeetingArchiveModal from '@/Components/Meetings/PastMeetingArchiveModal';
import MeetingDetailModal from '@/Components/Meetings/MeetingDetailModal';
import { Plus, FileCheck2 } from 'lucide-react';

export default function MinutesIndex({
    meetings,
    meetingTypes = [],
    meetingRooms = [],
    meetingPlatforms = [],
    availableYears = [],
    canCreateArchive = false,
    canDeleteArchive,
    canDeleteScheduled,
    filters = {},
}) {
    const { user, permissions = [] } = usePage().props.auth;
    const canDelete = canDeleteArchive ?? (user?.role === 'super_admin' || permissions.includes('delete_minutes'));
    const allowDeleteScheduled = canDeleteScheduled ?? (user?.role === 'super_admin' || permissions.includes('delete_meeting'));

    const [isArchiveModalOpen, setIsArchiveModalOpen] = useState(false);
    const [selectedDetailId, setSelectedDetailId] = useState(null);
    const selectedDetailMeeting = selectedDetailId
        ? meetings.data.find((m) => m.id === selectedDetailId) || null
        : null;

    const [search, setSearch] = useState(filters.search || '');
    const [yearFilter, setYearFilter] = useState(filters.year || '');
    const [typeFilter, setTypeFilter] = useState(filters.meeting_type || '');
    const [sourceFilter, setSourceFilter] = useState(filters.source || 'all');

    const hasActiveFilters = Boolean(search || yearFilter || typeFilter || (sourceFilter && sourceFilter !== 'all'));

    const handleFilterChange = (newFilters = {}) => {
        router.get(route('minutes.index'), {
            search: newFilters.search !== undefined ? newFilters.search : search,
            year: newFilters.year !== undefined ? newFilters.year : yearFilter,
            meeting_type: newFilters.meeting_type !== undefined ? newFilters.meeting_type : typeFilter,
            source: newFilters.source !== undefined ? newFilters.source : sourceFilter,
        }, { preserveState: true, replace: true });
    };

    const handleReset = () => {
        setSearch('');
        setYearFilter('');
        setTypeFilter('');
        setSourceFilter('all');
        router.get(route('minutes.index'), {}, { preserveState: true, replace: true });
    };

    const handleDelete = (meeting) => {
        if (confirm(`Yakin ingin menghapus arsip notulen '${meeting.title}'?`)) {
            router.delete(route('meetings.destroy', meeting.id));
        }
    };

    const columns = [
        { key: 'actions', label: 'Aksi', className: 'text-center w-36' },
        { key: 'agenda', label: 'Agenda Rapat & Sumber' },
        { key: 'datetime', label: 'Tanggal Pelaksanaan' },
        { key: 'confidentiality', label: 'Sifat Rapat' },
    ];

    return (
        <AuthenticatedLayout
            header={
                <div className="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                    <div>
                        <h2 className="text-xl font-bold text-gray-900 leading-tight">e-Notulen</h2>
                        <p className="text-xs text-gray-500 mt-0.5">
                            Repositori terpadu unggahan berkas notulen rapat selesai &amp; pengarsipan notulen rapat Komisaris
                        </p>
                    </div>
                    {canCreateArchive && (
                        <button
                            type="button"
                            onClick={() => setIsArchiveModalOpen(true)}
                            className="inline-flex items-center rounded-lg bg-[#194f2b] px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-[#123b20] transition"
                        >
                            <Plus className="me-1.5 h-4 w-4" />
                            Catat / Unggah Notulen Rapat Lalu
                        </button>
                    )}
                </div>
            }
        >
            <Head title="e-Notulen - SIAK PT BSP" />

            <FilterBar
                search={search}
                onSearchChange={setSearch}
                onSearchSubmit={(val) => handleFilterChange({ search: val })}
                searchPlaceholder="Cari judul rapat, sub agenda, atau keputusan..."
                hasActiveFilters={hasActiveFilters}
                onReset={handleReset}
            >
                <FilterSelect
                    value={yearFilter}
                    onChange={(e) => { setYearFilter(e.target.value); handleFilterChange({ year: e.target.value }); }}
                >
                    <option value="">Semua Tahun</option>
                    {availableYears.map((yr) => (
                        <option key={yr} value={yr}>Tahun {yr}</option>
                    ))}
                </FilterSelect>

                <FilterSelect
                    value={typeFilter}
                    onChange={(e) => { setTypeFilter(e.target.value); handleFilterChange({ meeting_type: e.target.value }); }}
                >
                    <option value="">Semua Jenis Rapat</option>
                    {meetingTypes.map((mt) => (
                        <option key={mt.id || mt.name} value={mt.name}>{mt.name}</option>
                    ))}
                </FilterSelect>

                <FilterSelect
                    value={sourceFilter}
                    onChange={(e) => { setSourceFilter(e.target.value); handleFilterChange({ source: e.target.value }); }}
                >
                    <option value="all">Semua Sumber</option>
                    <option value="scheduled">Rapat Terjadwal</option>
                    <option value="archive">Arsip Rapat Lampau</option>
                </FilterSelect>
            </FilterBar>

            <DataTable
                columns={columns}
                isEmpty={meetings.data.length === 0}
                emptyIcon={FileCheck2}
                emptyTitle="Belum ada arsip E-Notulen yang tersedia"
                emptySubtitle="Rapat yang berstatus Selesai atau arsip rapat lampau akan tampil di halaman ini."
                paginationLinks={meetings.links}
            >
                {meetings.data.map((m) => (
                    <MinutesTableRow
                        key={m.id}
                        meeting={m}
                        canManage={m.is_past_archive ? canDelete : allowDeleteScheduled}
                        onDetail={(item) => setSelectedDetailId(item.id)}
                        onDelete={handleDelete}
                    />
                ))}
            </DataTable>

            <PastMeetingArchiveModal
                isOpen={isArchiveModalOpen}
                onClose={() => setIsArchiveModalOpen(false)}
                meetingTypes={meetingTypes}
                meetingRooms={meetingRooms}
                meetingPlatforms={meetingPlatforms}
            />

            <MeetingDetailModal
                isOpen={Boolean(selectedDetailMeeting)}
                onClose={() => setSelectedDetailId(null)}
                meeting={selectedDetailMeeting}
            />
        </AuthenticatedLayout>
    );
}
