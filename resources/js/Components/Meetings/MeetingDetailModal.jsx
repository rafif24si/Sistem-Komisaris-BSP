import { X, Calendar, MapPin, Video, Users, FileText, ExternalLink } from 'lucide-react';
import StatusBadge from '@/Components/StatusBadge';
import MeetingAttendanceList from '@/Components/Meetings/MeetingAttendanceList';
import MeetingDetailFilesSection from '@/Components/Meetings/MeetingDetailFilesSection';
import { formatDate, formatTime } from '@/Utils/dateHelper';
import { Link, usePage } from '@inertiajs/react';

export default function MeetingDetailModal({ isOpen, onClose, meeting = null }) {
    const auth = usePage().props.auth || {};
    if (!isOpen || !meeting) return null;

    const isSuperAdmin = auth.user?.role === 'super_admin';
    const perms = auth.permissions || [];
    const canReadMeeting = isSuperAdmin || perms.includes('read_meeting');
    const canReadMinutes = isSuperAdmin || perms.includes('read_minutes');
    const canOpenDetail = canReadMeeting || canReadMinutes;
    const detailRouteName = meeting.is_past_archive || !canReadMeeting ? 'minutes.show' : 'meetings.show';

    const inviteesList = Array.isArray(meeting.invitees) ? meeting.invitees : [];
    const isOnline = meeting.meeting_mode === 'Online';

    return (
        <div className="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-sm overflow-y-auto">
            <div className="relative w-full max-w-2xl rounded-2xl bg-white shadow-2xl my-8 overflow-hidden">
                {/* Header Modal */}
                <div className="flex items-center justify-between border-b border-gray-100 bg-[#194f2b] px-6 py-4 text-white">
                    <div className="flex items-center space-x-2.5">
                        <Calendar className="h-5 w-5 text-emerald-300" />
                        <div>
                            <h3 className="text-base font-bold">Detail Jadwal Rapat &amp; e-Notulen</h3>
                            <p className="text-xs text-emerald-200">
                                {meeting.meeting_type} • Komisaris PT Bumi Siak Pusako
                            </p>
                        </div>
                    </div>
                    <button
                        onClick={onClose}
                        className="rounded-lg p-1.5 text-emerald-200 hover:bg-white/10 hover:text-white transition-colors"
                        title="Tutup"
                    >
                        <X className="h-5 w-5" />
                    </button>
                </div>

                {/* Body Content */}
                <div className="p-6 space-y-5 max-h-[75vh] overflow-y-auto">
                    {/* 4 Pilar Klasifikasi Rapat */}
                    <div className="grid grid-cols-2 sm:grid-cols-4 gap-2.5 p-3.5 bg-slate-50/90 rounded-xl border border-slate-200">
                        {/* 1. Jenis Rapat */}
                        <div className="space-y-1">
                            <span className="text-[10px] font-bold text-gray-400 uppercase tracking-wider block">Jenis Rapat</span>
                            <div>
                                <span className="inline-flex items-center px-2 py-0.5 rounded text-xs font-semibold bg-emerald-100 text-emerald-800">
                                    {meeting.meeting_type}
                                </span>
                            </div>
                            <p className="text-[10px] text-gray-500 leading-tight">Klasifikasi Agenda</p>
                        </div>

                        {/* 2. Mode Penyelenggaraan */}
                        <div className="space-y-1">
                            <span className="text-[10px] font-bold text-gray-400 uppercase tracking-wider block">Mode Rapat</span>
                            <div>
                                {isOnline ? (
                                    <span className="inline-flex items-center px-2 py-0.5 rounded text-xs font-semibold bg-blue-100 text-blue-800">
                                        <Video className="h-3 w-3 me-1" /> Online
                                    </span>
                                ) : (
                                    <span className="inline-flex items-center px-2 py-0.5 rounded text-xs font-semibold bg-gray-100 text-gray-800">
                                        <MapPin className="h-3 w-3 me-1" /> Tatap Muka
                                    </span>
                                )}
                            </div>
                            <p className="text-[10px] text-gray-500 leading-tight">
                                {isOnline ? (meeting.platform || 'Virtual Meeting') : 'Offline di Kantor'}
                            </p>
                        </div>

                        {/* 3. Sifat Rapat */}
                        <div className="space-y-1">
                            <span className="text-[10px] font-bold text-gray-400 uppercase tracking-wider block">Sifat Rapat</span>
                            <div>
                                <StatusBadge status={meeting.confidentiality} type="confidentiality" />
                            </div>
                            <p className="text-[10px] text-gray-500 leading-tight">Akses Rapat</p>
                        </div>

                        {/* 4. Status Rapat */}
                        <div className="space-y-1">
                            <span className="text-[10px] font-bold text-gray-400 uppercase tracking-wider block">Status</span>
                            <div>
                                <StatusBadge status={meeting.status} type="meeting_status" />
                            </div>
                            <p className="text-[10px] text-gray-500 leading-tight">Progres Agenda</p>
                        </div>
                    </div>

                    {/* Judul & Agenda Rapat */}
                    <div>
                        <span className="text-xs font-semibold text-gray-700">Agenda Utama Rapat:</span>
                        <div className="mt-1 p-3.5 bg-emerald-50/50 rounded-xl border border-emerald-200/80 text-gray-900 text-sm font-semibold leading-relaxed">
                            {meeting.letter_number && (
                                <div className="text-xs font-mono font-semibold text-emerald-800 mb-1">
                                    Nomor Surat: {meeting.letter_number}
                                </div>
                            )}
                            {meeting.title}
                        </div>
                    </div>

                    {/* Sub Agenda jika ada */}
                    {meeting.sub_agenda && (
                        <div>
                            <span className="text-xs font-semibold text-gray-700">Sub-Agenda & Pokok Bahasan Awal:</span>
                            <div className="mt-1 p-3 bg-slate-50 rounded-xl border border-slate-200 text-xs text-gray-700 leading-relaxed whitespace-pre-line">
                                {meeting.sub_agenda}
                            </div>
                        </div>
                    )}

                    {/* Waktu & Lokasi Rapat */}
                    <div className="grid grid-cols-1 sm:grid-cols-2 gap-3 text-xs">
                        <div className="bg-slate-50 p-3 rounded-lg border border-slate-200">
                            <span className="text-gray-500 font-medium">Jadwal & Waktu Pelaksanaan:</span>
                            <p className="font-semibold text-gray-900 mt-1 flex items-center">
                                <Calendar className="h-3.5 w-3.5 me-1.5 text-emerald-700" />
                                {formatDate(meeting.meeting_date_start)}
                                {meeting.meeting_date_end && meeting.meeting_date_end !== meeting.meeting_date_start ? ` s/d ${formatDate(meeting.meeting_date_end)}` : ''}
                            </p>
                            <p className="text-gray-600 mt-0.5 ms-5">
                                {meeting.start_time
                                    ? `${formatTime(meeting.start_time)} - ${meeting.end_time ? formatTime(meeting.end_time) : 'Selesai'} WIB`
                                    : 'Arsip Pelaksanaan (Tanpa Jam)'}
                            </p>
                        </div>

                        <div className="bg-slate-50 p-3 rounded-lg border border-slate-200">
                            <span className="text-gray-500 font-medium">Lokasi / Tautan Virtual:</span>
                            <p className="font-semibold text-gray-900 mt-1 flex items-start">
                                {isOnline ? (
                                    <Video className="h-3.5 w-3.5 me-1.5 text-blue-600 shrink-0 mt-0.5" />
                                ) : (
                                    <MapPin className="h-3.5 w-3.5 me-1.5 text-emerald-700 shrink-0 mt-0.5" />
                                )}
                                <span className="break-all">
                                    {isOnline && /^https?:\/\//i.test(meeting.location || '') ? (
                                        <a
                                            href={meeting.location}
                                            target="_blank"
                                            rel="noreferrer"
                                            className="text-blue-600 underline hover:text-blue-800 inline-flex items-center"
                                        >
                                            {meeting.location}
                                            <ExternalLink className="h-3 w-3 ms-1 shrink-0" />
                                        </a>
                                    ) : (
                                        meeting.location || '-'
                                    )}
                                </span>
                            </p>
                            <p className="text-[11px] text-gray-500 mt-1">
                                Penyelenggara: {meeting.creator?.name || 'Komisaris PT BSP'}
                            </p>
                        </div>
                    </div>

                    {/* Peserta Undangan & Status Konfirmasi Kehadiran (RSVP) */}
                    {!meeting.is_past_archive && (
                        <div>
                            <div className="flex items-center justify-between mb-1.5">
                                <span className="text-xs font-semibold text-gray-700 flex items-center">
                                    <Users className="h-3.5 w-3.5 me-1 text-emerald-700" />
                                    Daftar Peserta &amp; Status Kehadiran RSVP ({meeting.attendances?.length || inviteesList.length})
                                </span>
                            </div>
                            <div className="p-3 bg-slate-50 rounded-xl border border-slate-200">
                                <MeetingAttendanceList
                                    meetingId={meeting.id}
                                    meetingStatus={meeting.status}
                                    attendances={meeting.attendances || []}
                                    inviteesList={inviteesList}
                                    compact={true}
                                />
                            </div>
                        </div>
                    )}

                    <MeetingDetailFilesSection meeting={meeting} />
                </div>

                {/* Footer Modal */}
                <div className="flex items-center justify-between px-6 py-3.5 bg-gray-50 border-t border-gray-100">
                    {canOpenDetail ? (
                        <Link
                            href={route(detailRouteName, meeting.id)}
                            className="inline-flex items-center px-3.5 py-2 text-xs font-semibold text-white bg-[#194f2b] rounded-lg hover:bg-[#123b20] transition shadow-2xs"
                        >
                            <FileText className="h-3.5 w-3.5 me-1.5" />
                            Buka Halaman E-Notulen
                        </Link>
                    ) : <span />}

                    <button
                        type="button"
                        onClick={onClose}
                        className="px-4 py-2 text-xs font-semibold text-gray-700 bg-white border border-gray-300 rounded-lg shadow-2xs hover:bg-gray-50 transition-colors"
                    >
                        Tutup
                    </button>
                </div>
            </div>
        </div>
    );
}
