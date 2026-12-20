import { useEffect } from 'react';
import { useForm } from '@inertiajs/react';
import InputLabel from '@/Components/InputLabel';
import InputError from '@/Components/InputError';
import TextInput from '@/Components/TextInput';
import ArchiveScheduleSection from '@/Components/Meetings/ArchiveScheduleSection';
import MultiFileUpload, { getAttachmentError } from '@/Components/Common/MultiFileUpload';
import { X, Archive, Info } from 'lucide-react';

const EXTENDED_ACCEPT = '.pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.txt,.rtf,.odt,.ods,.odp,.jpg,.jpeg,.png,.webp,.zip';

export default function PastMeetingArchiveModal({ isOpen, onClose, meetingTypes = [], meetingRooms = [], meetingPlatforms = [] }) {
    const defaultType = meetingTypes[0]?.name || 'Rapat Komite Audit';
    const defaultPlatform = meetingPlatforms[0]?.name || 'Zoom Meeting';

    const { data, setData, post, processing, errors, reset, clearErrors } = useForm({
        title: '',
        sub_agenda: '',
        letter_number: '',
        meeting_mode: 'Offline',
        platform: 'Tatap Muka',
        location: '',
        meeting_date_start: '',
        meeting_date_end: '',
        start_time: '',
        end_time: '',
        meeting_type: defaultType,
        confidentiality: 'Umum',
        input_mode: 'upload',
        minutes_attachments: [],
    });

    useEffect(() => {
        if (isOpen) {
            clearErrors();
            reset();
            setData((prev) => ({
                ...prev,
                meeting_type: meetingTypes[0]?.name || 'Rapat Komite Audit',
                meeting_mode: 'Offline',
                platform: 'Tatap Muka',
                confidentiality: 'Umum',
                input_mode: 'upload',
                minutes_attachments: [],
            }));
        }
    }, [isOpen]);

    if (!isOpen) return null;

    const submit = (e) => {
        e.preventDefault();
        post(route('minutes.archive.store'), {
            forceFormData: true,
            onSuccess: () => {
                reset();
                onClose();
            },
        });
    };

    return (
        <div className="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-sm overflow-y-auto">
            <div className="relative w-full max-w-2xl rounded-2xl bg-white shadow-2xl my-8 overflow-hidden">
                <div className="flex items-center justify-between border-b border-gray-100 bg-[#194f2b] px-6 py-4 text-white">
                    <div className="flex items-center space-x-2.5">
                        <Archive className="h-5 w-5 text-emerald-300" />
                        <div>
                            <h3 className="text-base font-bold">Unggah Arsip e-Notulen Rapat</h3>
                            <p className="text-xs text-emerald-200">Pengarsipan berkas notulen resmi tanpa perlu mengetik manual</p>
                        </div>
                    </div>
                    <button onClick={onClose} className="rounded-lg p-1 text-emerald-200 hover:bg-white/10" title="Tutup">
                        <X className="h-5 w-5" />
                    </button>
                </div>

                <form onSubmit={submit} className="p-6 space-y-4 max-h-[82vh] overflow-y-auto">
                    <div className="flex items-start space-x-2.5 rounded-xl border border-emerald-200 bg-emerald-50/70 p-3 text-xs text-emerald-900">
                        <Info className="h-4 w-4 text-emerald-700 shrink-0 mt-0.5" />
                        <span>
                            Arsip e-Notulen langsung berstatus <strong>Selesai</strong> dan tidak mengirim email undangan/RSVP. Cukup unggah berkas notulen yang telah ditandatangani (dapat lebih dari satu file).
                        </span>
                    </div>

                    <div>
                        <InputLabel htmlFor="archive_title" value="Judul / Agenda Rapat" />
                        <TextInput id="archive_title" value={data.title} onChange={(e) => setData('title', e.target.value)} placeholder="Contoh: Rapat Evaluasi Kinerja Keuangan Tahun Buku 2026" className="mt-1 block w-full" required />
                        <InputError message={errors.title} className="mt-1" />
                    </div>

                    <div>
                        <InputLabel htmlFor="archive_sub_agenda" value="Sub Agenda Rapat (Opsional)" />
                        <TextInput id="archive_sub_agenda" value={data.sub_agenda} onChange={(e) => setData('sub_agenda', e.target.value)} placeholder="Contoh: Pembahasan Evaluasi KPI Triwulan IV" className="mt-1 block w-full text-sm" />
                        <InputError message={errors.sub_agenda} className="mt-1" />
                    </div>

                    <div className="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <InputLabel htmlFor="archive_letter_number" value="Nomor Surat" />
                            <TextInput id="archive_letter_number" value={data.letter_number} onChange={(e) => setData('letter_number', e.target.value)} placeholder="Contoh: 012/KOM-BSP/UND/XI/2026" className="mt-1 block w-full font-mono text-sm" />
                            <InputError message={errors.letter_number} className="mt-1" />
                        </div>
                        <div>
                            <InputLabel htmlFor="archive_location" value="Tempat Pertemuan Rapat" />
                            <TextInput id="archive_location" list="archive-room-suggestions" value={data.location} onChange={(e) => setData('location', e.target.value)} placeholder="Contoh: Ruang Rapat Pedada LT.6" className="mt-1 block w-full" />
                            <datalist id="archive-room-suggestions">
                                {meetingRooms.map((room) => (
                                    <option key={room.id || room.name} value={room.name} />
                                ))}
                            </datalist>
                            <InputError message={errors.location} className="mt-1" />
                        </div>
                    </div>

                    <ArchiveScheduleSection data={data} setData={setData} errors={errors} meetingPlatforms={meetingPlatforms} defaultPlatform={defaultPlatform} />

                    <div className="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <InputLabel htmlFor="archive_meeting_type" value="Jenis Rapat" />
                            <select id="archive_meeting_type" value={data.meeting_type} onChange={(e) => setData('meeting_type', e.target.value)} className="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-emerald-600 focus:ring-emerald-600 sm:text-sm">
                                {meetingTypes.map((mt) => (
                                    <option key={mt.id || mt.name} value={mt.name}>{mt.name}</option>
                                ))}
                            </select>
                            <InputError message={errors.meeting_type} className="mt-1" />
                        </div>

                        <div>
                            <InputLabel htmlFor="archive_confidentiality" value="Sifat Rapat" />
                            <select id="archive_confidentiality" value={data.confidentiality} onChange={(e) => setData('confidentiality', e.target.value)} className="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-emerald-600 focus:ring-emerald-600 sm:text-sm">
                                <option value="Umum">Umum</option>
                                <option value="Terbatas">Terbatas</option>
                            </select>
                            <p className="mt-1 text-[11px] text-gray-500">
                                {data.confidentiality === 'Umum' ? 'Terbuka bagi seluruh pengguna berwenang.' : 'Khusus internal Komisaris, Sekretariat & peserta terdaftar.'}
                            </p>
                            <InputError message={errors.confidentiality} className="mt-1" />
                        </div>
                    </div>

                    <MultiFileUpload
                        label="Unggah Berkas e-Notulen Resmi"
                        files={data.minutes_attachments}
                        onChange={(files) => setData('minutes_attachments', files)}
                        accept={EXTENDED_ACCEPT}
                        helperText="Unggah dokumen notulen bertanda tangan, daftar hadir, atau lampiran terkait. Format didukung: PDF, Word, Excel, PowerPoint, gambar (JPG/PNG/WEBP), TXT/RTF, ODT/ODS/ODP, dan ZIP (maks. 10 MB per berkas)."
                        required
                        error={getAttachmentError(errors, 'minutes_attachments', 'minutes_attachment')}
                    />

                    <div className="flex items-center justify-end space-x-3 pt-4 border-t border-gray-100">
                        <button type="button" onClick={onClose} className="px-4 py-2 text-xs font-semibold text-gray-700 bg-white border border-gray-300 rounded-lg hover:bg-gray-50">
                            Batal
                        </button>
                        <button type="submit" disabled={processing} className="inline-flex items-center px-5 py-2 text-xs font-semibold text-white bg-[#194f2b] rounded-lg hover:bg-[#123b20] disabled:opacity-75">
                            {processing ? 'Mengunggah...' : 'Simpan Arsip e-Notulen'}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    );
}
