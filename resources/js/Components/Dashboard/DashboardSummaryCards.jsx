import { Mail, Send, CheckSquare, FileText, Calendar, Inbox, Copy, FileCheck2 } from 'lucide-react';

export default function DashboardSummaryCards({ stats = {} }) {
    const cards = [
        {
            title: 'Total Persuratan',
            value: stats.total_letters ?? 0,
            subtitle: 'Masuk, Keluar & Tembusan',
            icon: Inbox,
            iconBg: 'bg-emerald-600 text-white',
        },
        {
            title: 'Surat Masuk',
            value: stats.incoming_letters ?? 0,
            subtitle: 'Internal & Eksternal',
            icon: Mail,
            iconBg: 'bg-blue-600 text-white',
        },
        {
            title: 'Surat Keluar',
            value: stats.outgoing_letters ?? 0,
            subtitle: 'Internal & Eksternal',
            icon: Send,
            iconBg: 'bg-indigo-600 text-white',
        },
        {
            title: 'Surat Tembusan',
            value: stats.cc_letters ?? 0,
            subtitle: 'Internal & Eksternal',
            icon: Copy,
            iconBg: 'bg-violet-600 text-white',
        },
        {
            title: 'Disposisi Aktif',
            value: stats.active_dispositions ?? 0,
            subtitle: 'Pending & Dalam Proses',
            icon: CheckSquare,
            iconBg: 'bg-amber-600 text-white',
        },
        {
            title: 'Dokumen Master SOP',
            value: stats.controlled_documents ?? 0,
            subtitle: 'SOP & Pedoman Layak Digunakan',
            icon: FileText,
            iconBg: 'bg-teal-700 text-white',
        },
        {
            title: 'Jadwal Rapat Terdekat',
            value: stats.upcoming_meetings ?? 0,
            subtitle: 'Rapat Terjadwal',
            icon: Calendar,
            iconBg: 'bg-purple-600 text-white',
        },
        {
            title: 'e-Notulen / Rapat Selesai',
            value: stats.completed_minutes ?? 0,
            subtitle: 'Notulen & Arsip Selesai',
            icon: FileCheck2,
            iconBg: 'bg-cyan-600 text-white',
        },
    ];

    return (
        <div className="grid grid-cols-2 sm:grid-cols-4 gap-3 mb-6">
            {cards.map((c) => {
                const Icon = c.icon;
                return (
                    <div
                        key={c.title}
                        className="rounded-2xl p-4 bg-white border border-gray-200/90 shadow-2xs transition-all hover:shadow-sm hover:border-gray-300"
                    >
                        <div className="flex items-start justify-between gap-1.5 mb-2">
                            <span className="text-[11px] font-bold text-gray-500 uppercase tracking-wider leading-tight">
                                {c.title}
                            </span>
                            <div className={`p-1.5 rounded-lg shrink-0 ${c.iconBg}`}>
                                <Icon className="h-3.5 w-3.5" />
                            </div>
                        </div>
                        <div className="text-2xl font-black text-gray-900 tracking-tight">{c.value}</div>
                        <div className="text-[10px] text-gray-500 mt-0.5 truncate">{c.subtitle}</div>
                    </div>
                );
            })}
        </div>
    );
}

