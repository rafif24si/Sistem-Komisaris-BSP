import { useState } from 'react';
import { BarChart3, TrendingUp } from 'lucide-react';

const CATEGORY_OPTIONS = [
    { value: 'all', label: 'Semua Surat' },
    { value: 'incoming', label: 'Surat Masuk' },
    { value: 'outgoing', label: 'Surat Keluar' },
    { value: 'cc', label: 'Surat Tembusan' },
];

export default function MonthlyMovementChart({ data = [], year = '' }) {
    const [hoveredIndex, setHoveredIndex] = useState(null);
    const [selectedCategory, setSelectedCategory] = useState('all');

    const getVal = (d) => {
        if (selectedCategory === 'incoming') return d.incoming || 0;
        if (selectedCategory === 'outgoing') return d.outgoing || 0;
        if (selectedCategory === 'cc') return d.cc || 0;
        return Math.max(d.incoming || 0, d.outgoing || 0, d.cc || 0);
    };

    const maxVal = Math.max(...data.map((d) => getVal(d)), 5);
    const totalIncoming = data.reduce((acc, d) => acc + (d.incoming || 0), 0);
    const totalOutgoing = data.reduce((acc, d) => acc + (d.outgoing || 0), 0);
    const totalCc = data.reduce((acc, d) => acc + (d.cc || 0), 0);
    const totalShown = selectedCategory === 'incoming'
        ? totalIncoming
        : selectedCategory === 'outgoing'
            ? totalOutgoing
            : selectedCategory === 'cc'
                ? totalCc
                : totalIncoming + totalOutgoing + totalCc;

    const chartHeight = 175;
    const chartWidth = 600;
    const paddingX = 36;
    const availableWidth = chartWidth - paddingX * 2;
    const barGroupWidth = data.length > 0 ? availableWidth / data.length : availableWidth;

    const singleBarColor = selectedCategory === 'incoming'
        ? { base: '#10b981', hover: '#059669' }
        : selectedCategory === 'outgoing'
            ? { base: '#3b82f6', hover: '#2563eb' }
            : { base: '#6366f1', hover: '#4f46e5' };

    return (
        <div className="bg-white rounded-2xl p-5 shadow-sm border border-gray-100 flex flex-col justify-between">
            <div>
                <div className="flex flex-col sm:flex-row sm:items-center sm:justify-between pb-3.5 border-b border-gray-100 gap-2.5">
                    <div className="flex items-center space-x-2.5">
                        <div className="h-9 w-9 rounded-xl bg-emerald-50 text-[#194f2b] flex items-center justify-center shrink-0">
                            <BarChart3 className="h-5 w-5" />
                        </div>
                        <div>
                            <h3 className="text-sm font-bold text-gray-900 leading-tight">
                                Statistik Persuratan Bulanan {year ? `(${year})` : '(Semua Tahun)'}
                            </h3>
                            <p className="text-[11px] text-gray-500">Volume surat masuk, keluar &amp; tembusan per bulan</p>
                        </div>
                    </div>

                    <select
                        value={selectedCategory}
                        onChange={(e) => setSelectedCategory(e.target.value)}
                        className="rounded-lg border-gray-300 py-1 pl-2.5 pr-7 text-xs font-semibold text-gray-700 focus:border-emerald-600 focus:ring-emerald-600"
                        title="Filter Kategori Surat Diagram Batang"
                    >
                        {CATEGORY_OPTIONS.map((opt) => (
                            <option key={opt.value} value={opt.value}>{opt.label}</option>
                        ))}
                    </select>
                </div>

                {/* Legend */}
                <div className="flex flex-wrap items-center gap-3 text-[11px] mt-3">
                    {(selectedCategory === 'all' || selectedCategory === 'incoming') && (
                        <div className="flex items-center space-x-1.5">
                            <span className="h-2.5 w-2.5 rounded-sm bg-emerald-600 inline-block" />
                            <span className="text-gray-600 font-medium">Surat Masuk ({totalIncoming})</span>
                        </div>
                    )}
                    {(selectedCategory === 'all' || selectedCategory === 'outgoing') && (
                        <div className="flex items-center space-x-1.5">
                            <span className="h-2.5 w-2.5 rounded-sm bg-blue-600 inline-block" />
                            <span className="text-gray-600 font-medium">Surat Keluar ({totalOutgoing})</span>
                        </div>
                    )}
                    {(selectedCategory === 'all' || selectedCategory === 'cc') && (
                        <div className="flex items-center space-x-1.5">
                            <span className="h-2.5 w-2.5 rounded-sm bg-indigo-500 inline-block" />
                            <span className="text-gray-600 font-medium">Surat Tembusan ({totalCc})</span>
                        </div>
                    )}
                </div>

                {/* SVG Bar Chart with Full Month Labels */}
                <div className="relative mt-3">
                    <svg viewBox={`0 0 ${chartWidth} ${chartHeight + 56}`} className="w-full h-60 overflow-visible">
                        {[0, 0.25, 0.5, 0.75, 1].map((ratio) => {
                            const y = chartHeight - ratio * (chartHeight - 20) + 10;
                            const val = Math.round(ratio * maxVal);
                            return (
                                <g key={ratio}>
                                    <line x1={paddingX} y1={y} x2={chartWidth - 10} y2={y} stroke="#f1f5f9" strokeWidth="1" strokeDasharray="4 4" />
                                    <text x={paddingX - 6} y={y + 3} textAnchor="end" fontSize="9" fill="#94a3b8" fontWeight="500">{val}</text>
                                </g>
                            );
                        })}

                        {data.map((d, idx) => {
                            const groupX = paddingX + idx * barGroupWidth;
                            const isHovered = hoveredIndex === idx;
                            const labelX = groupX + barGroupWidth / 2;
                            const labelY = chartHeight + 22;

                            if (selectedCategory !== 'all') {
                                const val = getVal(d);
                                const h = maxVal > 0 ? (val / maxVal) * (chartHeight - 30) : 0;
                                const y = chartHeight - h + 10;
                                const singleW = Math.min(barGroupWidth - 14, 22);
                                const singleX = groupX + (barGroupWidth - singleW) / 2;

                                return (
                                    <g key={d.month} onMouseEnter={() => setHoveredIndex(idx)} onMouseLeave={() => setHoveredIndex(null)} className="cursor-pointer">
                                        {isHovered && <rect x={groupX + 2} y={10} width={barGroupWidth - 4} height={chartHeight} fill="#f8fafc" rx="4" />}
                                        <rect x={singleX} y={y} width={singleW} height={Math.max(h, 2)} fill={isHovered ? singleBarColor.hover : singleBarColor.base} rx="3" />
                                        <text x={labelX} y={labelY} textAnchor="end" transform={`rotate(-32 ${labelX} ${labelY})`} fontSize="9" fill={isHovered ? '#0f172a' : '#64748b'} fontWeight={isHovered ? 'bold' : 'normal'}>
                                            {d.month_name}
                                        </text>
                                    </g>
                                );
                            }

                            const barWidth = Math.max((barGroupWidth - 14) / 3, 6);
                            const hIn = maxVal > 0 ? ((d.incoming || 0) / maxVal) * (chartHeight - 30) : 0;
                            const hOut = maxVal > 0 ? ((d.outgoing || 0) / maxVal) * (chartHeight - 30) : 0;
                            const hCc = maxVal > 0 ? ((d.cc || 0) / maxVal) * (chartHeight - 30) : 0;

                            return (
                                <g key={d.month} onMouseEnter={() => setHoveredIndex(idx)} onMouseLeave={() => setHoveredIndex(null)} className="cursor-pointer">
                                    {isHovered && <rect x={groupX + 2} y={10} width={barGroupWidth - 4} height={chartHeight} fill="#f8fafc" rx="4" />}
                                    <rect x={groupX + 3} y={chartHeight - hIn + 10} width={barWidth} height={Math.max(hIn, 2)} fill={isHovered ? '#059669' : '#10b981'} rx="2" />
                                    <rect x={groupX + 5 + barWidth} y={chartHeight - hOut + 10} width={barWidth} height={Math.max(hOut, 2)} fill={isHovered ? '#2563eb' : '#3b82f6'} rx="2" />
                                    <rect x={groupX + 7 + barWidth * 2} y={chartHeight - hCc + 10} width={barWidth} height={Math.max(hCc, 2)} fill={isHovered ? '#4f46e5' : '#6366f1'} rx="2" />
                                    <text x={labelX} y={labelY} textAnchor="end" transform={`rotate(-32 ${labelX} ${labelY})`} fontSize="9" fill={isHovered ? '#0f172a' : '#64748b'} fontWeight={isHovered ? 'bold' : 'normal'}>
                                        {d.month_name}
                                    </text>
                                </g>
                            );
                        })}
                    </svg>

                    {hoveredIndex !== null && data[hoveredIndex] && (
                        <div className="absolute top-1 left-1/2 -translate-x-1/2 pointer-events-none z-10 bg-slate-900/95 text-white px-3 py-1.5 rounded-xl text-xs shadow-xl border border-slate-700 flex items-center space-x-3 whitespace-nowrap">
                            <span className="font-bold text-emerald-300">{data[hoveredIndex].month_name}:</span>
                            <span>Masuk: <strong>{data[hoveredIndex].incoming}</strong></span>
                            <span>Keluar: <strong>{data[hoveredIndex].outgoing}</strong></span>
                            <span>Tembusan: <strong>{data[hoveredIndex].cc ?? 0}</strong></span>
                            <span className="pl-2 border-l border-gray-700">Total: <strong>{data[hoveredIndex].total}</strong></span>
                        </div>
                    )}
                </div>
            </div>

            <div className="mt-2 pt-3 border-t border-gray-100 flex items-center justify-between text-xs text-gray-500">
                <div className="flex items-center space-x-1">
                    <TrendingUp className="h-3.5 w-3.5 text-emerald-600" />
                    <span>Akumulasi ({CATEGORY_OPTIONS.find((o) => o.value === selectedCategory)?.label}): <strong>{totalShown} surat</strong></span>
                </div>
                <span>Rata-rata: <strong>{Math.round((totalShown / 12) * 10) / 10} / bulan</strong></span>
            </div>
        </div>
    );
}
