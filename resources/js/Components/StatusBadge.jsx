export default function StatusBadge({ status, type = 'status', customLabel = null }) {
    if (!status) return null;

    let style = 'bg-slate-100 text-slate-800 border-slate-200';
    let label = customLabel || status;

    if (type === 'control_status') {
        const map = {
            TERKENDALI: {
                label: 'Berlaku',
                style: 'bg-emerald-100 text-emerald-800 border-emerald-200',
            },
            KADALUARSA: {
                label: 'Tidak Berlaku',
                style: 'bg-red-100 text-red-800 border-red-200',
            },
            TIDAK_TERKENDALI: {
                label: 'Tidak Berlaku',
                style: 'bg-slate-100 text-slate-800 border-slate-200',
            },
        };
        if (map[status]) {
            label = customLabel || map[status].label;
            style = map[status].style;
        } else {
            style = 'bg-sky-100 text-sky-800 border-sky-200';
        }
    } else if (type === 'confidentiality') {
        const map = {
            Biasa: 'bg-blue-100 text-blue-800 border-blue-200',
            Umum: 'bg-blue-100 text-blue-800 border-blue-200',
            Terbatas: 'bg-amber-100 text-amber-800 border-amber-200',
            Rahasia: 'bg-orange-100 text-orange-800 border-orange-200',
            'Sangat Rahasia': 'bg-rose-100 text-rose-900 border-rose-300 font-bold',
        };
        if (map[status]) style = map[status];
    } else if (type === 'followup' || type === 'followup_status') {
        const map = {
            not_required: {
                label: 'Tidak Perlu',
                style: 'bg-slate-100 text-slate-600 border-slate-200',
            },
            pending: {
                label: 'Belum Tindak Lanjut (Pending)',
                style: 'bg-amber-100 text-amber-800 border-amber-200',
            },
            in_progress: {
                label: 'Dalam Proses (In Progress)',
                style: 'bg-blue-100 text-blue-800 border-blue-200',
            },
            completed: {
                label: 'Selesai (Completed)',
                style: 'bg-emerald-100 text-emerald-800 border-emerald-200',
            },
        };
        if (map[status]) {
            label = customLabel || map[status].label;
            style = map[status].style;
        } else {
            style = 'bg-sky-100 text-sky-800 border-sky-200';
        }
    } else if (type === 'disposition_status') {
        const map = {
            not_required: {
                label: 'Tidak Perlu',
                style: 'bg-slate-100 text-slate-600 border-slate-200',
            },
            pending: {
                label: 'Belum Diproses',
                style: 'bg-red-100 text-red-800 border-red-200',
            },
            in_progress: {
                label: 'Dalam Proses',
                style: 'bg-blue-100 text-blue-800 border-blue-200',
            },
            completed: {
                label: 'Selesai',
                style: 'bg-emerald-100 text-emerald-800 border-emerald-200',
            },
        };
        if (map[status]) {
            label = customLabel || map[status].label;
            style = map[status].style;
        } else {
            style = 'bg-sky-100 text-sky-800 border-sky-200';
        }
    } else if (type === 'direction') {
        const map = {
            incoming: {
                label: 'Surat Masuk',
                style: 'bg-blue-100 text-blue-800 border-blue-200',
            },
            outgoing: {
                label: 'Surat Keluar',
                style: 'bg-emerald-100 text-emerald-800 border-emerald-200',
            },
            cc: {
                label: 'Tembusan',
                style: 'bg-indigo-100 text-indigo-800 border-indigo-200',
            },
        };
        if (map[status]) {
            label = customLabel || map[status].label;
            style = map[status].style;
        } else {
            style = 'bg-sky-100 text-sky-800 border-sky-200';
        }
    } else if (type === 'urgency') {
        const map = {
            Biasa: 'bg-emerald-100 text-emerald-800 border-emerald-200',
            Segera: 'bg-blue-100 text-blue-800 border-blue-200',
            Rahasia: 'bg-red-100 text-red-800 border-red-200 font-bold',
            Kilat: 'bg-red-100 text-red-800 border-red-200 font-bold',
        };
        if (map[status]) style = map[status];
    } else if (type === 'rsvp_status') {
        const map = {
            attending: {
                label: 'Hadir',
                style: 'bg-emerald-100 text-emerald-800 border-emerald-200',
            },
            declined: {
                label: 'Tidak Hadir',
                style: 'bg-red-100 text-red-800 border-red-200',
            },
            pending: {
                label: 'Menunggu Konfirmasi',
                style: 'bg-amber-100 text-amber-800 border-amber-200',
            },
        };
        if (map[status]) {
            label = customLabel || map[status].label;
            style = map[status].style;
        } else {
            style = 'bg-sky-100 text-sky-800 border-sky-200';
        }
    } else if (type === 'meeting_status') {
        const map = {
            Terjadwal: 'bg-blue-100 text-blue-800 border-blue-200',
            Berlangsung: 'bg-amber-100 text-amber-800 border-amber-200',
            Selesai: 'bg-emerald-100 text-emerald-800 border-emerald-200',
            Dibatalkan: 'bg-red-100 text-red-800 border-red-200',
        };
        if (map[status]) style = map[status];
    } else if (type === 'approval_status') {
        const map = {
            draft: {
                label: 'Draf',
                style: 'bg-slate-100 text-slate-700 border-slate-200',
            },
            pending_approval: {
                label: 'Menunggu Approval',
                style: 'bg-amber-100 text-amber-800 border-amber-200',
            },
            approved: {
                label: 'Disetujui',
                style: 'bg-emerald-100 text-emerald-800 border-emerald-200',
            },
            rejected: {
                label: 'Ditolak',
                style: 'bg-red-100 text-red-800 border-red-200',
            },
        };
        if (map[status]) {
            label = customLabel || map[status].label;
            style = map[status].style;
        } else {
            style = 'bg-sky-100 text-sky-800 border-sky-200';
        }
    } else if (type === 'minutes_source' || type === 'minutes_method') {
        const map = {
            past_archive: {
                label: 'Arsip Lampau',
                style: 'bg-slate-100 text-slate-700 border-slate-200',
            },
            scheduled: {
                label: 'Rapat Terjadwal',
                style: 'bg-indigo-50 text-indigo-700 border-indigo-200',
            },
            file_attachment: {
                label: 'File Lampiran',
                style: 'bg-sky-100 text-sky-800 border-sky-200',
            },
            manual_6_points: {
                label: '6 Poin Digital',
                style: 'bg-emerald-100 text-emerald-800 border-emerald-200',
            },
            available_minutes: {
                label: 'Tersedia',
                style: 'bg-emerald-100 text-emerald-800 border-emerald-200',
            },
            empty_minutes: {
                label: 'Belum Diisi',
                style: 'bg-amber-100 text-amber-800 border-amber-200',
            },
        };
        if (map[status]) {
            label = customLabel || map[status].label;
            style = map[status].style;
        } else {
            style = 'bg-sky-100 text-sky-800 border-sky-200';
        }
    }

    return (
        <span
            className={`inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium border ${style}`}
        >
            {label}
        </span>
    );
}
