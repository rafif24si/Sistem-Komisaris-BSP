import { useEffect } from 'react';
import { useForm } from '@inertiajs/react';
import InputError from '@/Components/InputError';
import InputLabel from '@/Components/InputLabel';
import TextInput from '@/Components/TextInput';
import MeetingInviteesSection from '@/Components/Meetings/MeetingInviteesSection';
import MeetingModeLocationSection from '@/Components/Meetings/MeetingModeLocationSection';
import MeetingDateTimeSection from '@/Components/Meetings/MeetingDateTimeSection';
import MultiFileUpload, { getAttachmentError } from '@/Components/Common/MultiFileUpload';
import { getTodayLocalDate } from '@/Utils/dateHelper';
import { X, Calendar } from 'lucide-react';

const EXTENDED_ACCEPT = '.pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.txt,.rtf,.odt,.ods,.odp,.jpg,.jpeg,.png,.webp,.zip';

export default function MeetingModal({ isOpen, onClose, meeting = null, allUsers = [], employees = [], meetingTypes = [], meetingRooms = [], meetingPlatforms = [] }) {
    const isEdit = !!meeting;
    const defaultPlatform = meetingPlatforms[0]?.name || 'Zoom Meeting';
    const defaultMeetingType = meetingTypes[0]?.name || '';
    const defaultRoom = meetingRooms[0]?.name || 'Ruang Rapat Pedada LT.6';

    const { data, setData, post, processing, errors, reset, clearErrors } = useForm({
        _method: isEdit ? 'PUT' : 'POST',
        title: '',
        letter_number: '',
        sub_agenda: '',
        meeting_type: defaultMeetingType,
        meeting_mode: 'Offline',
        platform: 'Tatap Muka',
        meeting_date_start: getTodayLocalDate(),
        meeting_date_end: '',
        start_time: '09:00',
        end_time: '11:00',
        location: '',
        invitees: [],
        confidentiality: 'Umum',
        status: 'Terjadwal',
        attachments: [],
        remove_attachment_ids: [],
        is_resend_email: true,
    });

    useEffect(() => {
        clearErrors();
        if (meeting) {
            setData({
                _method: 'PUT',
                title: meeting.title || '',
                letter_number: meeting.letter_number || '',
                sub_agenda: meeting.sub_agenda || '',
                meeting_type: meeting.meeting_type || defaultMeetingType,
                meeting_mode: meeting.meeting_mode || 'Offline',
                platform: meeting.platform || (meeting.meeting_mode === 'Online' ? defaultPlatform : 'Tatap Muka'),
                meeting_date_start: meeting.meeting_date_start ? meeting.meeting_date_start.substring(0, 10) : '',
                meeting_date_end: meeting.meeting_date_end ? meeting.meeting_date_end.substring(0, 10) : '',
                start_time: meeting.start_time || '09:00',
                end_time: meeting.end_time || '',
                location: meeting.location || '',
                invitees: Array.isArray(meeting.invitees) ? meeting.invitees : [],
                confidentiality: meeting.confidentiality === 'Terbatas' ? 'Terbatas' : 'Umum',
                status: meeting.status || 'Terjadwal',
                attachments: [],
                remove_attachment_ids: [],
                is_resend_email: true,
            });
        } else {
            reset();
            setData({
                _method: 'POST',
                title: '',
                letter_number: '',
                sub_agenda: '',
                meeting_type: defaultMeetingType,
                meeting_mode: 'Offline',
                platform: 'Tatap Muka',
                meeting_date_start: getTodayLocalDate(),
                meeting_date_end: '',
                start_time: '09:00',
                end_time: '11:00',
                location: defaultRoom,
                invitees: [],
                confidentiality: 'Umum',
                status: 'Terjadwal',
                attachments: [],
                remove_attachment_ids: [],
                is_resend_email: true,
            });
        }
    }, [meeting, isOpen]);

    if (!isOpen) return null;

    const inviteeError = errors.invitees || Object.entries(errors).find(([k]) => k.startsWith('invitees.'))?.[1];

    const handleModeChange = (newMode) => {
        if (newMode === 'Offline') {
            setData((prev) => ({
                ...prev,
                meeting_mode: 'Offline',
                platform: 'Tatap Muka',
                location: prev.location.startsWith('http') ? defaultRoom : (prev.location || defaultRoom),
            }));
        } else {
            setData((prev) => ({
                ...prev,
                meeting_mode: 'Online',
                platform: prev.platform === 'Tatap Muka' ? defaultPlatform : prev.platform,
                location: prev.location.startsWith('http') ? prev.location : '',
            }));
        }
    };

    const toggleRemoveExisting = (attId) => {
        const current = data.remove_attachment_ids || [];
        setData('remove_attachment_ids', current.includes(attId) ? current.filter((id) => id !== attId) : [...current, attId]);
    };

    const addInvitee = (name) => { if (name && !data.invitees.includes(name)) setData('invitees', [...data.invitees, name]); };
    const removeInvitee = (index) => setData('invitees', data.invitees.filter((_, i) => i !== index));

    const submit = (e) => {
        e.preventDefault();
        const url = isEdit ? route('meetings.update', meeting.id) : route('meetings.store');
        post(url, {
            forceFormData: true,
            onSuccess: () => { reset(); onClose(); },
        });
    };

    return (
        <div className="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-sm overflow-y-auto">
            <div className="relative w-full max-w-2xl rounded-2xl bg-white shadow-2xl my-8 overflow-hidden">
                <div className="flex items-center justify-between border-b border-gray-100 bg-[#194f2b] px-6 py-4 text-white">
                    <div className="flex items-center space-x-2">
                        <Calendar className="h-5 w-5 text-emerald-300" />
                        <h3 className="text-base font-bold">{isEdit ? 'Ubah Agenda Rapat' : 'Jadwalkan Agenda Rapat Baru'}</h3>
                    </div>
                    <button type="button" onClick={onClose} className="rounded-lg p-1 text-emerald-200 hover:bg-white/10">
                        <X className="h-5 w-5" />
                    </button>
                </div>

                <form onSubmit={submit} className="p-6 space-y-4 max-h-[80vh] overflow-y-auto">
                    <div>
                        <InputLabel htmlFor="title" value="Perihal / Agenda Rapat" />
                        <TextInput id="title" value={data.title} placeholder="Contoh: Rapat Evaluasi Kinerja Triwulan Komisaris" className="mt-1 block w-full" onChange={(e) => setData('title', e.target.value)} required />
                        <InputError message={errors.title} className="mt-1" />
                    </div>

                    <div className="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <InputLabel htmlFor="letter_number" value="Nomor Surat Undangan (Opsional)" />
                            <TextInput id="letter_number" value={data.letter_number} placeholder="Contoh: 012/KOM-BSP/UND/XII/2026" className="mt-1 block w-full" onChange={(e) => setData('letter_number', e.target.value)} />
                            <InputError message={errors.letter_number} className="mt-1" />
                        </div>
                        <div>
                            <InputLabel htmlFor="meeting_type" value="Jenis Agenda Rapat" />
                            <select id="meeting_type" value={data.meeting_type} onChange={(e) => setData('meeting_type', e.target.value)} className="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-emerald-600 focus:ring-emerald-600 sm:text-sm" required>
                                {meetingTypes.length === 0 && <option value="">-- Pilih Jenis Rapat --</option>}
                                {meetingTypes.map((mt) => (
                                    <option key={mt.id || mt.name} value={mt.name}>{mt.name}</option>
                                ))}
                            </select>
                            <InputError message={errors.meeting_type} className="mt-1" />
                        </div>
                    </div>

                    <div>
                        <InputLabel htmlFor="sub_agenda" value="Sub Agenda / Pokok Pembahasan Singkat (Opsional)" />
                        <TextInput id="sub_agenda" value={data.sub_agenda} placeholder="Contoh: Paparan Capaian Operasional & Tindak Lanjut Komite Audit" className="mt-1 block w-full" onChange={(e) => setData('sub_agenda', e.target.value)} />
                        <InputError message={errors.sub_agenda} className="mt-1" />
                    </div>

                    <MeetingModeLocationSection
                        meetingMode={data.meeting_mode}
                        platform={data.platform}
                        location={data.location}
                        onModeChange={handleModeChange}
                        onPlatformChange={(val) => setData('platform', val)}
                        onLocationChange={(val) => setData('location', val)}
                        meetingRooms={meetingRooms}
                        meetingPlatforms={meetingPlatforms}
                        errors={errors}
                    />

                    <MeetingDateTimeSection data={data} setData={setData} errors={errors} isEdit={isEdit} />

                    <MeetingInviteesSection allUsers={allUsers} employees={employees} invitees={data.invitees} addInvitee={addInvitee} removeInvitee={removeInvitee} error={inviteeError} />

                    <MultiFileUpload
                        label="Lampiran Undangan / Materi Rapat (Opsional — Dapat Beberapa File)"
                        files={data.attachments}
                        onChange={(files) => setData('attachments', files)}
                        existingAttachments={isEdit ? (meeting?.attachments || []) : []}
                        removedIds={data.remove_attachment_ids}
                        onToggleRemoveExisting={toggleRemoveExisting}
                        accept={EXTENDED_ACCEPT}
                        helperText="Format aman: PDF, Word, Excel, PowerPoint, TXT, Gambar, ZIP. Maks. 10MB per file."
                        error={getAttachmentError(errors, 'attachments', 'attachment')}
                    />

                    {isEdit && (
                        <div className="rounded-xl border border-amber-200 bg-amber-50/70 p-3.5 flex items-center justify-between">
                            <label className="flex items-center space-x-2.5 cursor-pointer select-none">
                                <input type="checkbox" checked={data.is_resend_email} onChange={(e) => setData('is_resend_email', e.target.checked)} className="rounded border-amber-300 text-emerald-700 h-4 w-4" />
                                <span className="text-xs font-semibold text-amber-950">Kirim ulang notifikasi email revisi ke peserta</span>
                            </label>
                            <span className="text-[11px] text-amber-800/80 hidden sm:inline">{data.invitees.length} Peserta</span>
                        </div>
                    )}

                    <div className="flex items-center justify-end space-x-3 pt-3 border-t border-gray-100">
                        <button type="button" onClick={onClose} className="rounded-lg border border-gray-300 bg-white px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50">Batal</button>
                        <button type="submit" disabled={processing} className="rounded-lg bg-[#194f2b] px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-[#123b20] disabled:opacity-75">
                            {processing ? 'Memproses...' : isEdit ? (data.is_resend_email ? 'Simpan Perubahan & Kirim Ulang' : 'Simpan Perubahan') : 'Jadwalkan Rapat'}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    );
}
