import { useState } from 'react';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Head, router, usePage } from '@inertiajs/react';
import FilterBar, { FilterSelect } from '@/Components/Common/FilterBar';
import DataTable from '@/Components/Common/DataTable';
import DispositionModal from '@/Components/Dispositions/DispositionModal';
import CompleteDispositionModal from '@/Components/Dispositions/CompleteDispositionModal';
import DispositionDetailModal from '@/Components/Dispositions/DispositionDetailModal';
import DispositionTableRow from '@/Components/Dispositions/DispositionTableRow';
import { Plus, CheckSquare } from 'lucide-react';

export default function Index({ dispositions = { data: [], links: [] }, incomingLetters = [], staffUsers = [], dispositionInstructions = [], availableYears = [], filters = {} }) {
    const { user, permissions = [] } = usePage().props.auth;
    const canCreate = permissions.includes('create_disposition');
    const canUpdate = permissions.includes('update_disposition');
    const canDelete = permissions.includes('delete_disposition');
    const canManage = canCreate;
    const [isCreateModalOpen, setIsCreateModalOpen] = useState(false);
    const [isCompleteModalOpen, setIsCompleteModalOpen] = useState(false);
    const [isDetailModalOpen, setIsDetailModalOpen] = useState(false);
    const [selectedDisposition, setSelectedDisposition] = useState(null);
    const [selectedDetailDisposition, setSelectedDetailDisposition] = useState(null);

    const [search, setSearch] = useState(filters.search || '');
    const [urgencyFilter, setUrgencyFilter] = useState(filters.urgency || '');
    const [statusFilter, setStatusFilter] = useState(filters.status || '');
    const [yearFilter, setYearFilter] = useState(filters.year || '');
    const activeTab = filters.tab || (canManage ? 'all' : 'received');

    const hasActiveFilters = Boolean(search || yearFilter || urgencyFilter || statusFilter);

    const handleFilterChange = (newFilters = {}) => {
        router.get(route('dispositions.index'), {
            tab: activeTab,
            search: newFilters.search !== undefined ? newFilters.search : search,
            urgency: newFilters.urgency !== undefined ? newFilters.urgency : urgencyFilter,
            status: newFilters.status !== undefined ? newFilters.status : statusFilter,
            year: newFilters.year !== undefined ? newFilters.year : yearFilter,
        }, { preserveState: true, replace: true });
    };

    const handleReset = () => {
        setSearch('');
        setYearFilter('');
        setUrgencyFilter('');
        setStatusFilter('');
        router.get(route('dispositions.index'), {}, { preserveState: true, replace: true });
    };

    const handleDelete = (disp) => {
        if (confirm('Apakah Anda yakin ingin menghapus lembar disposisi ini?')) router.delete(route('dispositions.destroy', disp.id));
    };

    const columns = [
        { key: 'actions', label: 'Aksi', className: 'text-center whitespace-nowrap' },
        { key: 'letter', label: 'Surat Terkait' },
        { key: 'instruction', label: 'Instruksi & Catatan' },
        { key: 'parties', label: 'Pemberi & Penerima' },
        { key: 'urgency', label: 'Sifat Perintah' },
        { key: 'status', label: 'Status' },
    ];

    return (
        <AuthenticatedLayout
            header={
                <div className="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                    <div>
                        <h2 className="text-xl font-bold text-gray-900 leading-tight">Lembar Disposisi Digital</h2>
                        <p className="text-xs text-gray-500 mt-0.5">Pendelegasian instruksi dan tindak lanjut pimpinan Komisaris PT Bumi Siak Pusako</p>
                    </div>
                    {canManage && (
                        <button
                            onClick={() => { setSelectedDisposition(null); setIsCreateModalOpen(true); }}
                            className="inline-flex items-center rounded-lg bg-[#194f2b] px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-[#123b20]"
                        >
                            <Plus className="me-1.5 h-4 w-4" />
                            Terbitkan Disposisi
                        </button>
                    )}
                </div>
            }
        >
            <Head title="Lembar Disposisi - SIAK PT BSP" />

            {canManage && (
                <div className="border-b border-gray-200 mb-6 bg-white rounded-t-xl px-4 pt-2 shadow-sm">
                    <nav className="flex space-x-6">
                        {[
                            { id: 'all', label: 'Semua Disposisi', color: 'border-emerald-700 text-emerald-800' },
                            { id: 'received', label: 'Tugas Saya (Disposisi Masuk)', color: 'border-blue-600 text-blue-700' },
                            { id: 'given', label: 'Instruksi Saya (Disposisi Keluar)', color: 'border-purple-600 text-purple-700' },
                        ].map((t) => (
                            <button
                                key={t.id}
                                onClick={() => router.get(route('dispositions.index'), { ...filters, tab: t.id }, { preserveState: true })}
                                className={`py-3 px-1 border-b-2 text-sm font-semibold transition-colors ${activeTab === t.id ? t.color : 'border-transparent text-gray-500 hover:text-gray-700'}`}
                            >
                                {t.label}
                            </button>
                        ))}
                    </nav>
                </div>
            )}

            <FilterBar
                search={search}
                onSearchChange={setSearch}
                onSearchSubmit={(val) => handleFilterChange({ search: val })}
                searchPlaceholder="Cari perihal, nomor surat, penerima, atau arahan..."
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
                    value={urgencyFilter}
                    onChange={(e) => { setUrgencyFilter(e.target.value); handleFilterChange({ urgency: e.target.value }); }}
                >
                    <option value="">Semua Sifat Perintah</option>
                    <option value="Biasa">Biasa</option>
                    <option value="Segera">Segera</option>
                </FilterSelect>

                <FilterSelect
                    value={statusFilter}
                    onChange={(e) => { setStatusFilter(e.target.value); handleFilterChange({ status: e.target.value }); }}
                >
                    <option value="">Semua Status</option>
                    <option value="pending">Belum Diproses</option>
                    <option value="in_progress">Dalam Proses</option>
                    <option value="completed">Selesai</option>
                </FilterSelect>
            </FilterBar>

            <DataTable
                columns={columns}
                isEmpty={dispositions.data.length === 0}
                emptyIcon={CheckSquare}
                emptyTitle="Belum ada lembar disposisi tercatat"
                paginationLinks={dispositions.links}
            >
                {dispositions.data.map((disp) => (
                    <DispositionTableRow
                        key={disp.id}
                        disp={disp}
                        user={user}
                        canManage={canCreate}
                        canUpdate={canUpdate}
                        canDelete={canDelete}
                        onDetail={(d) => { setSelectedDetailDisposition(d); setIsDetailModalOpen(true); }}
                        onComplete={(d) => { setSelectedDisposition(d); setIsCompleteModalOpen(true); }}
                        onEdit={(d) => { setSelectedDisposition(d); setIsCreateModalOpen(true); }}
                        onDelete={handleDelete}
                    />
                ))}
            </DataTable>

            <DispositionModal
                isOpen={isCreateModalOpen}
                onClose={() => setIsCreateModalOpen(false)}
                disposition={selectedDisposition}
                incomingLetters={incomingLetters}
                staffUsers={staffUsers}
                dispositionInstructions={dispositionInstructions}
            />

            <CompleteDispositionModal
                isOpen={isCompleteModalOpen}
                onClose={() => setIsCompleteModalOpen(false)}
                disposition={selectedDisposition}
            />

            <DispositionDetailModal
                isOpen={isDetailModalOpen}
                onClose={() => setIsDetailModalOpen(false)}
                disposition={selectedDetailDisposition}
            />
        </AuthenticatedLayout>
    );
}
