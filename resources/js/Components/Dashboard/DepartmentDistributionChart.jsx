import { useState } from 'react';
import { PieChart } from 'lucide-react';

const CATEGORY_META = {
    all: {
        label: 'Semua Surat',
        title: 'Distribusi Semua Surat per Departemen',
        subtitle: 'Gabungan surat masuk (asal), keluar & tembusan (tujuan)',
    },
    incoming: {
        label: 'Surat Masuk',
        title: 'Distribusi Surat Masuk per Departemen Asal',
        subtitle: 'Asal departemen internal atau instansi eksternal pengirim',
    },
    outgoing: {
        label: 'Surat Keluar',
        title: 'Distribusi Surat Keluar per Departemen Tujuan',
        subtitle: 'Unit kerja tujuan surat keluar dari Komisaris',
    },
    cc: {
        label: 'Surat Tembusan',
        title: 'Distribusi Surat Tembusan per Departemen Tujuan',
        subtitle: 'Departemen tujuan asli pada surat tembusan (CC)',
    },
};

const COLORS = [
    '#10b981', '#3b82f6', '#8b5cf6', '#f59e0b', '#06b6d4',
    '#ec4899', '#6366f1', '#14b8a6', '#f97316', '#64748b',
    '#0ea5e9', '#84cc16', '#ef4444', '#a855f7',
];

export default function DepartmentDistributionChart({ data = [], dataByCategory = null }) {
    const [selectedCategory, setSelectedCategory] = useState('all');
    const [hoveredDept, setHoveredDept] = useState(null);

    const rawRows = dataByCategory && Array.isArray(dataByCategory[selectedCategory])
        ? dataByCategory[selectedCategory]
        : data;

    const activeRows = rawRows.filter((d) => Number(d.count) > 0);
    const totalCount = activeRows.reduce((acc, d) => acc + Number(d.count || 0), 0);

    let accumulatedAngle = 0;
    const size = 160;
    const radius = 60;
    const center = size / 2;
    const strokeWidth = 24;
    const circumference = 2 * Math.PI * radius;

    const segments = activeRows.map((d, idx) => {
        const pct = totalCount > 0 ? Number(d.count) / totalCount : 0;
        const strokeDasharray = `${pct * circumference} ${circumference}`;
        const strokeDashoffset = -accumulatedAngle * circumference;
        accumulatedAngle += pct;
        return {
            ...d,
            color: COLORS[idx % COLORS.length],
            strokeDasharray,
            strokeDashoffset,
        };
    });

    const meta = CATEGORY_META[selectedCategory] || CATEGORY_META.all;

    return (
        <div className="bg-white rounded-2xl p-5 shadow-sm border border-gray-100 flex flex-col justify-between">
            <div>
                <div className="flex flex-col sm:flex-row sm:items-center sm:justify-between pb-3.5 border-b border-gray-100 gap-2.5">
                    <div className="flex items-center space-x-2.5">
                        <div className="h-9 w-9 rounded-xl bg-blue-50 text-blue-700 flex items-center justify-center shrink-0">
                            <PieChart className="h-5 w-5" />
                        </div>
                        <div>
                            <h3 className="text-sm font-bold text-gray-900 leading-tight">{meta.title}</h3>
                            <p className="text-[11px] text-gray-500">{meta.subtitle}</p>
                        </div>
                    </div>

                    <select
                        value={selectedCategory}
                        onChange={(e) => { setSelectedCategory(e.target.value); setHoveredDept(null); }}
                        className="rounded-lg border-gray-300 py-1 pl-2.5 pr-7 text-xs font-semibold text-gray-700 focus:border-emerald-600 focus:ring-emerald-600"
                        title="Filter Kategori Surat Diagram Donat"
                    >
                        {Object.entries(CATEGORY_META).map(([key, item]) => (
                            <option key={key} value={key}>{item.label}</option>
                        ))}
                    </select>
                </div>

                <div className="grid grid-cols-1 sm:grid-cols-12 gap-4 items-center mt-4">
                    <div className="sm:col-span-5 flex flex-col items-center justify-center relative">
                        <svg width={size} height={size} viewBox={`0 0 ${size} ${size}`} className="rotate-[-90deg]">
                            <circle cx={center} cy={center} r={radius} fill="transparent" stroke="#f1f5f9" strokeWidth={strokeWidth} />
                            {segments.map((seg) => {
                                const isHovered = hoveredDept?.id === seg.id;
                                return (
                                    <circle
                                        key={seg.id}
                                        cx={center}
                                        cy={center}
                                        r={radius}
                                        fill="transparent"
                                        stroke={seg.color}
                                        strokeWidth={isHovered ? strokeWidth + 4 : strokeWidth}
                                        strokeDasharray={seg.strokeDasharray}
                                        strokeDashoffset={seg.strokeDashoffset}
                                        className="transition-all duration-200 cursor-pointer"
                                        onMouseEnter={() => setHoveredDept(seg)}
                                        onMouseLeave={() => setHoveredDept(null)}
                                    />
                                );
                            })}
                        </svg>

                        <div className="absolute inset-0 flex flex-col items-center justify-center pointer-events-none">
                            <span className="text-xl font-black text-gray-900 leading-none">
                                {hoveredDept ? hoveredDept.count : totalCount}
                            </span>
                            <span className="text-[10px] text-gray-500 uppercase font-semibold mt-0.5">
                                {hoveredDept ? hoveredDept.code : 'Surat'}
                            </span>
                        </div>
                    </div>

                    {/* Seluruh rincian departemen yang memiliki data ditampilkan lengkap (tanpa pemotongan slice) */}
                    <div className="sm:col-span-7 space-y-2 max-h-56 overflow-y-auto pr-1">
                        {segments.length === 0 || totalCount === 0 ? (
                            <div className="py-8 text-center text-gray-400 text-xs italic">
                                Belum ada data {meta.label.toLowerCase()} untuk filter yang dipilih.
                            </div>
                        ) : (
                            segments.map((dept) => {
                                const isHovered = hoveredDept?.id === dept.id;
                                return (
                                    <div
                                        key={dept.id}
                                        onMouseEnter={() => setHoveredDept(dept)}
                                        onMouseLeave={() => setHoveredDept(null)}
                                        className={`p-2 rounded-xl transition-all cursor-pointer ${isHovered ? 'bg-slate-100 shadow-2xs' : 'hover:bg-slate-50'}`}
                                    >
                                        <div className="flex items-center justify-between text-xs mb-1">
                                            <div className="flex items-center space-x-1.5 truncate pr-2">
                                                <span className="w-2.5 h-2.5 rounded-full shrink-0" style={{ backgroundColor: dept.color }} />
                                                <span className="font-semibold text-gray-800 truncate" title={dept.name}>
                                                    {dept.code} - <span className="text-gray-500 font-normal">{dept.name}</span>
                                                </span>
                                            </div>
                                            <div className="flex items-center space-x-1 shrink-0">
                                                <span className="font-bold text-gray-900">{dept.count}</span>
                                                <span className="text-[10px] text-gray-400">({dept.percentage}%)</span>
                                            </div>
                                        </div>
                                        <div className="w-full bg-slate-100 rounded-full h-1.5 overflow-hidden">
                                            <div className="h-1.5 rounded-full transition-all duration-300" style={{ width: `${Math.min(dept.percentage, 100)}%`, backgroundColor: dept.color }} />
                                        </div>
                                    </div>
                                );
                            })
                        )}
                    </div>
                </div>
            </div>

            <div className="mt-3 pt-3 border-t border-gray-100 flex items-center justify-between text-xs text-gray-500">
                <span className="truncate">
                    {hoveredDept ? (
                        <span className="text-emerald-800 font-medium">
                            {hoveredDept.code}: <strong>{hoveredDept.count} surat</strong> ({hoveredDept.percentage}%)
                        </span>
                    ) : (
                        <span>{segments.length} kelompok departemen/unit tercatat</span>
                    )}
                </span>
                <span className="shrink-0 font-semibold text-gray-800">Total: {totalCount} Surat</span>
            </div>
        </div>
    );
}
