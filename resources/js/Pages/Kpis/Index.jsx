import { useState } from 'react';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Head, router, usePage } from '@inertiajs/react';
import FilterBar, { FilterSelect } from '@/Components/Common/FilterBar';
import KpiSection from '@/Components/Dashboard/KpiSection';

export default function Index({
    kpis = [],
    kpiCategories = [],
    kpiPeriods = [],
    kpiUnits = [],
    selectedPeriodId = null,
    defaultPeriodId = null,
    filters = {},
}) {
    const { permissions = [] } = usePage().props.auth;
    const canCreate = permissions.includes('create_kpi');
    const canEdit = permissions.includes('update_kpi');
    const canDelete = permissions.includes('delete_kpi');

    const [search, setSearch] = useState(filters.search || '');
    const [periodFilter, setPeriodFilter] = useState(
        selectedPeriodId ? String(selectedPeriodId) : (filters.kpi_period_id || '')
    );
    const [categoryFilter, setCategoryFilter] = useState(filters.category || '');
    const [statusFilter, setStatusFilter] = useState(filters.status || '');

    const isPeriodChanged = Boolean(
        defaultPeriodId && periodFilter && String(periodFilter) !== String(defaultPeriodId)
    );
    const hasActiveFilters = Boolean(search || categoryFilter || statusFilter || isPeriodChanged);

    const handleFilterChange = (newFilters = {}) => {
        const nextPeriod = newFilters.kpi_period_id !== undefined ? newFilters.kpi_period_id : periodFilter;
        const periodObj = kpiPeriods.find((p) => String(p.id) === String(nextPeriod));

        router.get(
            route('kpis.index'),
            {
                search: newFilters.search !== undefined ? newFilters.search : search,
                kpi_period_id: nextPeriod || undefined,
                year: periodObj?.year || undefined,
                category: newFilters.category !== undefined ? newFilters.category : categoryFilter,
                status: newFilters.status !== undefined ? newFilters.status : statusFilter,
            },
            { preserveState: true, replace: true }
        );
    };

    const handleReset = () => {
        setSearch('');
        setCategoryFilter('');
        setStatusFilter('');
        setPeriodFilter(defaultPeriodId ? String(defaultPeriodId) : '');
        router.get(route('kpis.index'), {}, { preserveState: true, replace: true });
    };

    return (
        <AuthenticatedLayout
            header={
                <div>
                    <h2 className="text-xl font-bold text-gray-900 leading-tight">
                        Target &amp; Capaian Kinerja
                    </h2>
                    <p className="text-xs text-gray-500 mt-0.5">
                        Pengelolaan indikator kinerja KPI Komisaris &amp; Komite Audit serta monitoring realisasi capaian tahunan
                    </p>
                </div>
            }
        >
            <Head title="Target & Capaian Kinerja (KPI) - SIAK PT BSP" />

            <FilterBar
                search={search}
                onSearchChange={setSearch}
                onSearchSubmit={(val) => handleFilterChange({ search: val })}
                searchPlaceholder="Cari judul indikator, kategori, atau catatan KPI..."
                hasActiveFilters={hasActiveFilters}
                onReset={handleReset}
            >
                {kpiPeriods.length > 0 && (
                    <FilterSelect
                        value={periodFilter}
                        onChange={(e) => {
                            setPeriodFilter(e.target.value);
                            handleFilterChange({ kpi_period_id: e.target.value });
                        }}
                        title="Filter Tahun Periode KPI"
                    >
                        {kpiPeriods.map((p) => (
                            <option key={p.id} value={p.id}>
                                Tahun {p.year} {p.is_active ? '(Aktif)' : ''}
                            </option>
                        ))}
                    </FilterSelect>
                )}

                <FilterSelect
                    value={categoryFilter}
                    onChange={(e) => {
                        setCategoryFilter(e.target.value);
                        handleFilterChange({ category: e.target.value });
                    }}
                >
                    <option value="">Semua Kategori</option>
                    {kpiCategories.map((cat) => (
                        <option key={cat.id} value={cat.name}>{cat.name}</option>
                    ))}
                </FilterSelect>

                <FilterSelect
                    value={statusFilter}
                    onChange={(e) => {
                        setStatusFilter(e.target.value);
                        handleFilterChange({ status: e.target.value });
                    }}
                >
                    <option value="">Semua Status</option>
                    <option value="Tercapai">Tercapai</option>
                    <option value="Dalam Proses">Dalam Proses</option>
                    <option value="Perlu Perhatian">Perlu Perhatian</option>
                    <option value="Belum Tercapai">Belum Tercapai</option>
                </FilterSelect>
            </FilterBar>

            <div className="space-y-6">
                <KpiSection
                    kpis={kpis}
                    canCreate={canCreate}
                    canEdit={canEdit}
                    canDelete={canDelete}
                    kpiCategories={kpiCategories}
                    kpiPeriods={kpiPeriods}
                    kpiUnits={kpiUnits}
                    selectedPeriodId={selectedPeriodId}
                />
            </div>
        </AuthenticatedLayout>
    );
}
