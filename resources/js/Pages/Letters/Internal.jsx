import { useState } from 'react';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Head, router, usePage } from '@inertiajs/react';
import FilterBar, { FilterSelect } from '@/Components/Common/FilterBar';
import DataTable from '@/Components/Common/DataTable';
import LetterModal from '@/Components/Letters/LetterModal';
import ApprovalModal from '@/Components/Letters/ApprovalModal';
import LetterDetailModal from '@/Components/Letters/LetterDetailModal';
import InternalTableRow from '@/Components/Letters/InternalTableRow';
import { Plus, Mail, Info } from 'lucide-react';

export default function Internal({
    letters,
    departments = [],
    letterTypes = [],
    classifications = [],
    employees = [],
    availableYears = [],
    filters = {},
}) {
    const { permissions = [] } = usePage().props.auth;
    const canCreate = permissions.includes('create_letters_internal');
    const canEdit = permissions.includes('update_letters_internal');
    const canDelete = permissions.includes('delete_letters_internal');
    const canApprove = permissions.includes('approve_letter');

    const [isModalOpen, setIsModalOpen] = useState(false);
    const [isApprovalOpen, setIsApprovalOpen] = useState(false);
    const [isDetailOpen, setIsDetailOpen] = useState(false);
    const [selectedLetter, setSelectedLetter] = useState(null);
    const [selectedDetailLetter, setSelectedDetailLetter] = useState(null);
    const [search, setSearch] = useState(filters.search || '');
    const [directionFilter, setDirectionFilter] = useState(filters.direction || '');
    const [confidentialityFilter, setConfidentialityFilter] = useState(filters.confidentiality || '');
    const [yearFilter, setYearFilter] = useState(filters.year || '');

    const hasActiveFilters = Boolean(search || yearFilter || directionFilter || confidentialityFilter);
    const classificationOptions = classifications.length > 0 ? classifications : [{ name: 'Biasa' }, { name: 'Rahasia' }];

    const handleFilterChange = (newFilters = {}) => {
        router.get(
            route('letters.internal'),
            {
                search: newFilters.search !== undefined ? newFilters.search : search,
                direction: newFilters.direction !== undefined ? newFilters.direction : directionFilter,
                confidentiality: newFilters.confidentiality !== undefined ? newFilters.confidentiality : confidentialityFilter,
                year: newFilters.year !== undefined ? newFilters.year : yearFilter,
            },
            { preserveState: true, replace: true }
        );
    };

    const handleReset = () => {
        setSearch('');
        setYearFilter('');
        setDirectionFilter('');
        setConfidentialityFilter('');
        router.get(route('letters.internal'), {}, { preserveState: true, replace: true });
    };

    const handleDelete = (letter) => {
        if (confirm(`Hapus surat nomor ${letter.letter_number}?`)) {
            router.delete(route('letters.destroy', letter.id));
        }
    };

    const columns = [
        { key: 'actions', label: 'Aksi', className: 'text-center w-28' },
        { key: 'number', label: 'Nomor & Arah' },
        { key: 'subject', label: 'Perihal & Departemen' },
        { key: 'parties', label: 'Pengirim & Tujuan' },
        { key: 'confidentiality', label: 'Kerahasiaan' },
        { key: 'approval', label: 'Status Approval' },
    ];

    return (
        <AuthenticatedLayout
            header={
                <div className="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                    <div>
                        <h2 className="text-xl font-bold text-gray-900 leading-tight">Surat Internal Komisaris</h2>
                        <p className="text-xs text-gray-500 mt-0.5">
                            Khusus korespondensi Surat Internal di lingkungan Komisaris PT Bumi Siak Pusako
                        </p>
                    </div>
                    {canCreate && (
                        <button
                            onClick={() => { setSelectedLetter(null); setIsModalOpen(true); }}
                            className="inline-flex items-center rounded-lg bg-[#194f2b] px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-[#123b20]"
                        >
                            <Plus className="me-1.5 h-4 w-4" />
                            Catat Surat Internal
                        </button>
                    )}
                </div>
            }
        >
            <Head title="Surat Internal Komisaris - SIAK PT BSP" />

            <div className="mb-4 rounded-xl border border-emerald-200 bg-emerald-50/70 px-4 py-2.5 flex items-start gap-2.5 text-xs text-emerald-900">
                <Info className="h-4 w-4 text-emerald-700 shrink-0 mt-0.5" />
                <p>
                    <strong>Cakupan Modul:</strong> Halaman ini khusus mencatat <strong>Surat Internal Komisaris</strong> (Surat Masuk dari departemen ke Komisaris, Surat Keluar dari Komisaris, dan Surat Tembusan) — <em>bukan</em> surat internal operasional korporat PT BSP secara umum yang dikelola Korsek.
                </p>
            </div>

            <FilterBar
                search={search}
                onSearchChange={setSearch}
                onSearchSubmit={(val) => handleFilterChange({ search: val })}
                searchPlaceholder="Cari perihal, nomor surat, pengirim, atau penerima..."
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
                    value={directionFilter}
                    onChange={(e) => { setDirectionFilter(e.target.value); handleFilterChange({ direction: e.target.value }); }}
                >
                    <option value="">Semua Arah</option>
                    <option value="incoming">Surat Masuk</option>
                    <option value="outgoing">Surat Keluar</option>
                    <option value="cc">Surat Tembusan (CC)</option>
                </FilterSelect>

                <FilterSelect
                    value={confidentialityFilter}
                    onChange={(e) => { setConfidentialityFilter(e.target.value); handleFilterChange({ confidentiality: e.target.value }); }}
                >
                    <option value="">Semua Kerahasiaan</option>
                    {classificationOptions.map((c) => (
                        <option key={c.name} value={c.name}>{c.name}</option>
                    ))}
                </FilterSelect>
            </FilterBar>

            <DataTable
                columns={columns}
                isEmpty={letters.data.length === 0}
                emptyIcon={Mail}
                emptyTitle="Belum ada surat internal Komisaris tercatat"
                paginationLinks={letters.links}
            >
                {letters.data.map((l) => (
                    <InternalTableRow
                        key={l.id}
                        letter={l}
                        canEdit={canEdit}
                        canDelete={canDelete}
                        canApprove={canApprove}
                        onDetail={(item) => { setSelectedDetailLetter(item); setIsDetailOpen(true); }}
                        onApproval={(item) => { setSelectedLetter(item); setIsApprovalOpen(true); }}
                        onEdit={(item) => { setSelectedLetter(item); setIsModalOpen(true); }}
                        onDelete={handleDelete}
                    />
                ))}
            </DataTable>

            <LetterModal
                isOpen={isModalOpen}
                onClose={() => setIsModalOpen(false)}
                letter={selectedLetter}
                defaultScope="internal"
                departments={departments}
                letterTypes={letterTypes}
                classifications={classifications}
                employees={employees}
            />

            <ApprovalModal isOpen={isApprovalOpen} onClose={() => setIsApprovalOpen(false)} letter={selectedLetter} />
            <LetterDetailModal isOpen={isDetailOpen} onClose={() => setIsDetailOpen(false)} letter={selectedDetailLetter} />
        </AuthenticatedLayout>
    );
}
