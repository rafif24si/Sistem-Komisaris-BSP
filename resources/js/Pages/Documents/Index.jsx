import { useState } from 'react';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Head, router, usePage } from '@inertiajs/react';
import FilterBar, { FilterSelect } from '@/Components/Common/FilterBar';
import DataTable from '@/Components/Common/DataTable';
import DocumentModal from '@/Components/Documents/DocumentModal';
import DocumentDetailModal from '@/Components/Documents/DocumentDetailModal';
import DocumentTableRow from '@/Components/Documents/DocumentTableRow';
import { Plus, FileText, Info } from 'lucide-react';

export default function Index({ documents = { data: [], links: [] }, departments = [], documentTypes = [], classifications = [], documentStatuses = [], availableYears = [], filters = {} }) {
    const { permissions = [] } = usePage().props.auth;
    const canCreate = permissions.includes('create_sop');
    const canEdit = permissions.includes('update_sop');
    const canDelete = permissions.includes('delete_sop');
    const [isModalOpen, setIsModalOpen] = useState(false);
    const [isDetailModalOpen, setIsDetailModalOpen] = useState(false);
    const [selectedDoc, setSelectedDoc] = useState(null);
    const [selectedDetailDoc, setSelectedDetailDoc] = useState(null);
    const [search, setSearch] = useState(filters.search || '');
    const [yearFilter, setYearFilter] = useState(filters.year || '');
    const [deptFilter, setDeptFilter] = useState(filters.department_id || '');
    const [typeFilter, setTypeFilter] = useState(filters.document_type_id || filters.document_type || '');
    const [confFilter, setConfFilter] = useState(filters.confidentiality || '');

    const activeTab = filters.tab || 'active';
    const hasActiveFilters = Boolean(search || yearFilter || deptFilter || typeFilter || confFilter);
    const classificationOptions = classifications.length > 0 ? classifications : [{ name: 'Biasa' }, { name: 'Rahasia' }];

    const buildCleanParams = (overrides = {}) => {
        const raw = {
            tab: activeTab,
            search,
            year: yearFilter,
            department_id: deptFilter,
            document_type_id: typeFilter,
            confidentiality: confFilter,
            ...overrides,
        };
        return Object.fromEntries(
            Object.entries(raw).filter(([, val]) => val !== '' && val !== null && val !== undefined)
        );
    };

    const handleFilterChange = (newFilters = {}) => {
        router.get(route('documents.index'), buildCleanParams(newFilters), { preserveState: true, replace: true });
    };

    const handleReset = () => {
        setSearch('');
        setYearFilter('');
        setDeptFilter('');
        setTypeFilter('');
        setConfFilter('');
        router.get(route('documents.index'), { tab: activeTab }, { preserveState: true, replace: true });
    };

    const handleTabChange = (tabName) => {
        setYearFilter('');
        router.get(route('documents.index'), buildCleanParams({ tab: tabName, year: '' }), { preserveState: true, replace: true });
    };

    const handleDelete = (doc) => {
        if (confirm(`Yakin ingin menghapus dokumen ${doc.document_number} ke arsip sampah?`)) {
            router.delete(route('documents.destroy', doc.id));
        }
    };

    const columns = [
        { key: 'actions', label: 'Aksi', className: 'text-center w-28' },
        { key: 'number', label: 'Nomor & Versi' },
        { key: 'title', label: 'Judul Dokumen' },
        { key: 'dept_type', label: 'Departemen & Tipe' },
        { key: 'confidentiality', label: 'Kerahasiaan' },
        { key: 'status', label: 'Kelayakan / Status' },
    ];

    return (
        <AuthenticatedLayout
            header={
                <div className="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                    <div>
                        <h2 className="text-xl font-bold text-gray-900 leading-tight">Dokumen Master SOP &amp; Pedoman</h2>
                        <p className="text-xs text-gray-500 mt-0.5">
                            Penyimpanan khusus SOP Komisaris, format surat resmi, dan aturan/pedoman kerja PT Bumi Siak Pusako
                        </p>
                    </div>
                    {canCreate && (
                        <button
                            onClick={() => { setSelectedDoc(null); setIsModalOpen(true); }}
                            className="inline-flex items-center rounded-lg bg-[#194f2b] px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-[#123b20]"
                        >
                            <Plus className="me-1.5 h-4 w-4" />
                            Tambah Dokumen
                        </button>
                    )}
                </div>
            }
        >
            <Head title="Dokumen Master SOP - SIAK PT BSP" />

            <div className="mb-4 rounded-xl border border-emerald-200 bg-emerald-50/70 px-4 py-2.5 flex items-start gap-2.5 text-xs text-emerald-900">
                <Info className="h-4 w-4 text-emerald-700 shrink-0 mt-0.5" />
                <p>
                    <strong>Cakupan Modul:</strong> Halaman ini khusus menyimpan <strong>SOP Komisaris, format/template surat resmi, serta aturan &amp; pedoman kerja</strong> — <em>bukan</em> tempat pengarsipan surat-menyurat harian.
                </p>
            </div>

            <div className="border-b border-gray-200 mb-6 bg-white rounded-t-xl px-4 pt-2 shadow-sm">
                <nav className="flex space-x-6 overflow-x-auto">
                    <button
                        type="button"
                        onClick={() => handleTabChange('active')}
                        className={`py-3 px-1 border-b-2 text-sm font-semibold whitespace-nowrap ${
                            activeTab === 'active' ? 'border-emerald-700 text-emerald-800' : 'border-transparent text-gray-500 hover:text-gray-700'
                        }`}
                    >
                        Berlaku (Aktif)
                    </button>
                    <button
                        type="button"
                        onClick={() => handleTabChange('expired')}
                        className={`py-3 px-1 border-b-2 text-sm font-semibold whitespace-nowrap ${
                            activeTab === 'expired' ? 'border-red-600 text-red-700' : 'border-transparent text-gray-500 hover:text-gray-700'
                        }`}
                    >
                        Tidak Berlaku / Arsip (Retensi 3 Thn)
                    </button>
                    <button
                        type="button"
                        onClick={() => handleTabChange('all')}
                        className={`py-3 px-1 border-b-2 text-sm font-semibold whitespace-nowrap ${
                            activeTab === 'all' ? 'border-gray-800 text-gray-900' : 'border-transparent text-gray-500 hover:text-gray-700'
                        }`}
                    >
                        Seluruh Dokumen
                    </button>
                </nav>
            </div>

            <FilterBar
                search={search}
                onSearchChange={setSearch}
                onSearchSubmit={(val) => handleFilterChange({ search: val })}
                searchPlaceholder="Cari nomor dokumen atau judul..."
                hasActiveFilters={hasActiveFilters}
                onReset={handleReset}
            >
                <FilterSelect value={yearFilter} onChange={(e) => { setYearFilter(e.target.value); handleFilterChange({ year: e.target.value }); }}>
                    <option value="">Semua Tahun</option>
                    {availableYears.map((yr) => <option key={yr} value={yr}>Tahun {yr}</option>)}
                </FilterSelect>

                <FilterSelect value={deptFilter} onChange={(e) => { setDeptFilter(e.target.value); handleFilterChange({ department_id: e.target.value }); }}>
                    <option value="">Semua Departemen</option>
                    {departments.map((d) => <option key={d.id} value={d.id}>{d.code} - {d.name}</option>)}
                </FilterSelect>

                <FilterSelect value={typeFilter} onChange={(e) => { setTypeFilter(e.target.value); handleFilterChange({ document_type_id: e.target.value }); }}>
                    <option value="">Semua Tipe Dokumen</option>
                    {documentTypes.map((t) => <option key={t.id} value={t.id}>{t.code} - {t.name}</option>)}
                </FilterSelect>

                <FilterSelect value={confFilter} onChange={(e) => { setConfFilter(e.target.value); handleFilterChange({ confidentiality: e.target.value }); }}>
                    <option value="">Semua Kerahasiaan</option>
                    {classificationOptions.map((c) => <option key={c.name} value={c.name}>{c.name}</option>)}
                </FilterSelect>
            </FilterBar>

            <DataTable
                columns={columns}
                isEmpty={documents.data.length === 0}
                emptyIcon={FileText}
                emptyTitle="Belum ada dokumen master tercatat"
                paginationLinks={documents.links}
            >
                {documents.data.map((doc) => (
                    <DocumentTableRow
                        key={doc.id}
                        doc={doc}
                        canEdit={canEdit}
                        canDelete={canDelete}
                        onDetail={(item) => { setSelectedDetailDoc(item); setIsDetailModalOpen(true); }}
                        onEdit={(item) => { setSelectedDoc(item); setIsModalOpen(true); }}
                        onDelete={handleDelete}
                    />
                ))}
            </DataTable>

            <DocumentModal
                isOpen={isModalOpen}
                onClose={() => setIsModalOpen(false)}
                document={selectedDoc}
                departments={departments}
                documentTypes={documentTypes}
                classifications={classifications}
                documentStatuses={documentStatuses}
            />

            <DocumentDetailModal
                isOpen={isDetailModalOpen}
                onClose={() => setIsDetailModalOpen(false)}
                document={selectedDetailDoc}
            />
        </AuthenticatedLayout>
    );
}
