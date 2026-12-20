import { useState } from 'react';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Head, router, usePage } from '@inertiajs/react';
import FilterBar, { FilterSelect } from '@/Components/Common/FilterBar';
import DataTable from '@/Components/Common/DataTable';
import MeetingModal from '@/Components/Meetings/MeetingModal';
import MeetingDetailModal from '@/Components/Meetings/MeetingDetailModal';
import MeetingTableRow from '@/Components/Meetings/MeetingTableRow';
import { Plus, Calendar } from 'lucide-react';

export default function Index({ meetings = { data: [], links: [] }, allUsers = [], employees = [], meetingTypes = [], meetingRooms = [], meetingPlatforms = [], availableYears = [], canCreateMeeting, canUpdateMeeting, canDeleteMeeting, filters = {} }) {
    const { user, permissions = [] } = usePage().props.auth;
    const isSuperAdmin = user?.role === 'super_admin';
    const allowCreate = canCreateMeeting ?? (isSuperAdmin || permissions.includes('create_meeting'));
    const allowUpdate = canUpdateMeeting ?? (isSuperAdmin || permissions.includes('update_meeting'));
    const allowDelete = canDeleteMeeting ?? (isSuperAdmin || permissions.includes('delete_meeting'));
    const [isModalOpen, setIsModalOpen] = useState(false);
    const [selectedMeeting, setSelectedMeeting] = useState(null);
    const [selectedDetailMeetingId, setSelectedDetailMeetingId] = useState(null);
    const selectedDetailMeeting = selectedDetailMeetingId
        ? meetings.data.find((m) => m.id === selectedDetailMeetingId) || null
        : null;
    const [search, setSearch] = useState(filters.search || '');
    const [statusFilter, setStatusFilter] = useState(filters.status || '');
    const [typeFilter, setTypeFilter] = useState(filters.meeting_type || '');
    const [yearFilter, setYearFilter] = useState(filters.year || '');

    const hasActiveFilters = Boolean(search || yearFilter || statusFilter || typeFilter);

    const handleFilterChange = (newFilters = {}) => {
        router.get(route('meetings.index'), {
            search: newFilters.search !== undefined ? newFilters.search : search,
            status: newFilters.status !== undefined ? newFilters.status : statusFilter,
            meeting_type: newFilters.meeting_type !== undefined ? newFilters.meeting_type : typeFilter,
            year: newFilters.year !== undefined ? newFilters.year : yearFilter,
        }, { preserveState: true, replace: true });
    };

    const handleReset = () => {
        setSearch('');
        setYearFilter('');
        setStatusFilter('');
        setTypeFilter('');
        router.get(route('meetings.index'), {}, { preserveState: true, replace: true });
    };

    const handleDelete = (meeting) => {
        if (confirm(`Yakin ingin membatalkan dan menghapus rapat '${meeting.title}'?`)) {
            router.delete(route('meetings.destroy', meeting.id));
        }
    };

    const columns = [
        { key: 'actions', label: 'Aksi & Notulen', className: 'text-center w-36' },
        { key: 'agenda', label: 'Agenda & Jenis Rapat' },
        { key: 'datetime', label: 'Tanggal & Waktu' },
        { key: 'location', label: 'Lokasi & Undangan' },
        { key: 'confidentiality', label: 'Sifat Rapat' },
        { key: 'status', label: 'Status' },
    ];

    return (
        <AuthenticatedLayout
            header={
                <div className="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                    <div>
                        <h2 className="text-xl font-bold text-gray-900 leading-tight">Manajemen Rapat</h2>
                        <p className="text-xs text-gray-500 mt-0.5">Penjadwalan rapat Komisaris &amp; Komite Audit, pengiriman undangan email, dan konfirmasi kehadiran RSVP</p>
                    </div>
                    {allowCreate && (
                        <button
                            onClick={() => { setSelectedMeeting(null); setIsModalOpen(true); }}
                            className="inline-flex items-center rounded-lg bg-[#194f2b] px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-[#123b20]"
                        >
                            <Plus className="me-1.5 h-4 w-4" />
                            Jadwalkan Rapat
                        </button>
                    )}
                </div>
            }
        >
            <Head title="Manajemen Rapat - SIAK PT BSP" />

            <FilterBar
                search={search}
                onSearchChange={setSearch}
                onSearchSubmit={(val) => handleFilterChange({ search: val })}
                searchPlaceholder="Cari agenda rapat, lokasi, atau notulen..."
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
                    value={statusFilter}
                    onChange={(e) => { setStatusFilter(e.target.value); handleFilterChange({ status: e.target.value }); }}
                >
                    <option value="">Semua Status</option>
                    <option value="Terjadwal">Terjadwal</option>
                    <option value="Selesai">Selesai</option>
                    <option value="Dibatalkan">Dibatalkan</option>
                </FilterSelect>

                <FilterSelect
                    value={typeFilter}
                    onChange={(e) => { setTypeFilter(e.target.value); handleFilterChange({ meeting_type: e.target.value }); }}
                >
                    <option value="">Semua Jenis Rapat</option>
                    {meetingTypes?.map((mt) => (
                        <option key={mt.id || mt.name} value={mt.name}>{mt.name}</option>
                    ))}
                </FilterSelect>
            </FilterBar>

            <DataTable
                columns={columns}
                isEmpty={meetings.data.length === 0}
                emptyIcon={Calendar}
                emptyTitle="Belum ada jadwal rapat tercatat"
                paginationLinks={meetings.links}
            >
                {meetings.data.map((m) => (
                    <MeetingTableRow
                        key={m.id}
                        meeting={m}
                        canEdit={allowUpdate}
                        canDelete={allowDelete}
                        onDetail={(item) => setSelectedDetailMeetingId(item.id)}
                        onEdit={(item) => { setSelectedMeeting(item); setIsModalOpen(true); }}
                        onDelete={handleDelete}
                    />
                ))}
            </DataTable>

            <MeetingModal
                isOpen={isModalOpen}
                onClose={() => setIsModalOpen(false)}
                meeting={selectedMeeting}
                allUsers={allUsers}
                meetingTypes={meetingTypes}
                meetingRooms={meetingRooms}
                meetingPlatforms={meetingPlatforms}
                employees={employees}
            />

            <MeetingDetailModal
                isOpen={!!selectedDetailMeeting}
                onClose={() => setSelectedDetailMeetingId(null)}
                meeting={selectedDetailMeeting}
            />
        </AuthenticatedLayout>
    );
}
