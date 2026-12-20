import { Search, RotateCcw, Download, ChevronsUpDown } from 'lucide-react';

export default function GuideBannerHeader({
    search,
    onSearchChange,
    visibleCount,
    totalCount,
    allExpanded,
    onToggleExpandAll,
}) {
    return (
        <>
            {/* Clean Print Header (visible only when printing / Save as PDF) */}
            <div className="hidden print:block border-b-2 border-[#194f2b] pb-4 mb-6">
                <p className="text-xs font-bold uppercase tracking-widest text-[#194f2b]">
                    Komisaris PT Bumi Siak Pusako
                </p>
                <h1 className="text-2xl font-extrabold text-gray-900 mt-1">
                    E-Book Panduan Penggunaan SIAK
                </h1>
                <p className="text-xs text-gray-600 mt-1">
                    Dokumentasi Operasional Modul, Alur Kerja, Kamus Istilah Form &amp; Output Sistem ({visibleCount} Bab)
                </p>
            </div>

            {/* Natural White Header & Search Container (hidden in print) */}
            <div className="rounded-2xl bg-white border border-gray-200 p-5 sm:p-6 shadow-sm mb-6 print:hidden">
                <div className="flex flex-col lg:flex-row lg:items-start lg:justify-between gap-4">
                    <div>
                        <h1 className="text-xl sm:text-2xl font-bold text-gray-900 tracking-tight">
                            E-Book Panduan Penggunaan Sistem
                        </h1>
                        <p className="text-xs sm:text-sm text-gray-500 mt-1 max-w-2xl leading-relaxed">
                            Panduan lengkap fungsi modul, alur kerja harian, arti istilah formulir, serta output sistem untuk seluruh pengguna Komisaris PT Bumi Siak Pusako.
                        </p>
                    </div>

                    <div className="flex flex-wrap items-center gap-2 shrink-0">
                        <button
                            type="button"
                            onClick={onToggleExpandAll}
                            className="inline-flex items-center rounded-lg border border-gray-300 bg-white hover:bg-gray-50 px-3.5 py-2 text-xs font-medium text-gray-700 transition"
                        >
                            <ChevronsUpDown className="h-4 w-4 me-1.5 text-gray-500" />
                            {allExpanded ? 'Tutup Semua' : 'Buka Semua'}
                        </button>
                        <a
                            href={route('guide.pdf')}
                            className="inline-flex items-center rounded-lg bg-[#194f2b] hover:bg-[#123b20] px-4 py-2 text-xs font-semibold text-white shadow-sm transition"
                        >
                            <Download className="h-4 w-4 me-1.5" />
                            Unduh PDF
                        </a>
                    </div>
                </div>

                {/* Clean Search Input Row */}
                <div className="mt-4 pt-4 border-t border-gray-100 flex flex-col sm:flex-row sm:items-center gap-3">
                    <div className="relative flex-1">
                        <Search className="h-4 w-4 text-gray-400 absolute left-3.5 top-2.5 pointer-events-none" />
                        <input
                            type="text"
                            value={search}
                            onChange={(e) => onSearchChange(e.target.value)}
                            placeholder='Cari modul atau istilah (misal: "Polaritas", "PJS", "Tembusan", "RSVP", "Retensi")...'
                            className="w-full pl-10 pr-4 py-2 rounded-lg border border-gray-300 bg-gray-50/50 text-sm text-gray-900 placeholder-gray-400 focus:bg-white focus:border-[#194f2b] focus:ring-[#194f2b]"
                        />
                    </div>
                    <div className="flex items-center justify-between sm:justify-end gap-3 shrink-0">
                        <span className="text-xs text-gray-500 whitespace-nowrap">
                            {visibleCount} dari {totalCount} bab ditampilkan
                        </span>
                        {search && (
                            <button
                                type="button"
                                onClick={() => onSearchChange('')}
                                className="inline-flex items-center justify-center rounded-lg border border-gray-200 bg-slate-50 hover:bg-slate-100 px-3 py-2 text-xs font-medium text-gray-600 transition whitespace-nowrap"
                            >
                                <RotateCcw className="h-3.5 w-3.5 me-1.5 text-gray-500" />
                                Reset
                            </button>
                        )}
                    </div>
                </div>
            </div>
        </>
    );
}
