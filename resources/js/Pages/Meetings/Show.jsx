import { useState, useEffect } from 'react';
import { useForm, usePage, Link, Head, router } from '@inertiajs/react';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import StatusBadge from '@/Components/StatusBadge';
import MeetingInfoSidebar from '@/Components/Meetings/MeetingInfoSidebar';
import MinutesAttachmentPanel from '@/Components/Meetings/MinutesAttachmentPanel';
import ArchiveMetadataForm from '@/Components/Meetings/ArchiveMetadataForm';
import ExecutiveNotulenForm from '@/Components/Meetings/ExecutiveNotulenForm';
import ExecutiveNotulenView from '@/Components/Meetings/ExecutiveNotulenView';
import { DEFAULT_MINUTES_POINT_TITLES, hasManualMinutesContent } from '@/Components/Meetings/MinutesTableRow';
import { ArrowLeft, FileDown, CheckCircle2, Lock, ChevronDown, ChevronUp } from 'lucide-react';

export default function Show({
    meeting,
    canEditNotulen,
    canChangeStatus,
    komisarisName = 'H. Heriyanto, S.H',
    directorName = 'Direktur',
}) {
    const { url, props } = usePage();
    const authUser = props.auth?.user;
    const authPermissions = props.auth?.permissions || [];
    const canReadMinutes = authUser?.role === 'super_admin' || authPermissions.includes('read_minutes');
    const inviteesList = Array.isArray(meeting.invitees) ? meeting.invitees : [];
    const [isUpdatingStatus, setIsUpdatingStatus] = useState(false);
    const hasManualContent = hasManualMinutesContent(meeting);
    const [showOptionalManual, setShowOptionalManual] = useState(hasManualContent);

    const buildFormState = (m) => ({
        _method: 'PATCH',
        letter_number: m.letter_number || '',
        location: m.location || '',
        start_time: m.start_time ? String(m.start_time).substring(0, 5) : '',
        end_time: m.end_time ? String(m.end_time).substring(0, 5) : '',
        sub_agenda: m.sub_agenda || '',
        minutes_attendees: m.minutes_attendees || '',
        minutes_basis: m.minutes_basis || '',
        minutes_opening: m.minutes_opening || '',
        minutes_directions: m.minutes_directions || m.discussion_points || '',
        minutes_responses: m.minutes_responses || '',
        minutes_decisions: m.minutes_decisions || m.decisions || '',
        minutes_point_titles: { ...DEFAULT_MINUTES_POINT_TITLES, ...(m.minutes_point_titles || {}) },
        additional_minutes_points: Array.isArray(m.additional_minutes_points) ? m.additional_minutes_points : [],
        sync_additional_points: true,
        minutes_attachments: [],
        remove_attachment_ids: [],
        remove_minutes_attachment: false,
        status: m.status === 'Dibatalkan' ? 'Dibatalkan' : 'Selesai',
    });

    const { data, setData, post, processing, errors, clearErrors } = useForm(buildFormState(meeting));

    useEffect(() => {
        clearErrors();
        setData(buildFormState(meeting));
        setShowOptionalManual(hasManualMinutesContent(meeting));
    }, [meeting.id]);

    const submitMinutes = (e) => {
        if (e && e.preventDefault) e.preventDefault();
        post(route('meetings.update-minutes', meeting.id), {
            forceFormData: true,
            preserveScroll: true,
            onSuccess: () => {
                setData((prev) => ({
                    ...prev,
                    minutes_attachments: [],
                    remove_attachment_ids: [],
                    remove_minutes_attachment: false,
                }));
            },
        });
    };

    const handleMarkCompleted = () => {
        if (confirm(`Ubah status rapat '${meeting.title}' menjadi 'Selesai' untuk membuka e-Notulen?`)) {
            setIsUpdatingStatus(true);
            router.patch(route('meetings.update-status', meeting.id), { status: 'Selesai' }, {
                onSuccess: () => setData('status', 'Selesai'),
                onFinish: () => setIsUpdatingStatus(false),
            });
        }
    };

    const isSelesai = meeting.status === 'Selesai';
    const isDibatalkan = meeting.status === 'Dibatalkan';
    const isPastArchive = Boolean(meeting.is_past_archive);
    const canReadMeeting = authUser?.role === 'super_admin' || authPermissions.includes('read_meeting');
    const isMinutesContext = url.startsWith('/minutes') || isPastArchive;
    const backHref = isMinutesContext || !canReadMeeting ? route('minutes.index') : route('meetings.index');

    return (
        <AuthenticatedLayout
            header={
                <div className="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                    <div className="flex items-center space-x-3">
                        <Link href={backHref} className="p-2 text-gray-500 hover:text-gray-900 rounded-lg hover:bg-gray-100">
                            <ArrowLeft className="h-5 w-5" />
                        </Link>
                        <div>
                            <h2 className="text-xl font-bold text-gray-900 leading-tight">e-Notulen Rapat</h2>
                            <p className="text-xs text-gray-500 mt-0.5">{meeting.meeting_type} &bull; SIAK PT Bumi Siak Pusako</p>
                        </div>
                    </div>
                    <div className="flex flex-wrap items-center gap-2">
                        {isPastArchive && <StatusBadge status="past_archive" type="minutes_source" />}
                        <StatusBadge status={meeting.confidentiality} type="confidentiality" />
                        <StatusBadge status={meeting.status} type="meeting_status" />
                        {canReadMinutes && isSelesai && hasManualContent && (
                            <a
                                href={route('meetings.pdf', meeting.id)}
                                className="inline-flex items-center rounded-lg bg-[#c5221f] px-3.5 py-2 text-xs font-semibold text-white shadow-sm hover:bg-[#a51b18]"
                            >
                                <FileDown className="h-4 w-4 me-1.5" />
                                <span>Unduh PDF Catatan Teks</span>
                            </a>
                        )}
                    </div>
                </div>
            }
        >
            <Head title={`e-Notulen: ${meeting.title} - SIAK PT BSP`} />

            <div className="grid grid-cols-1 lg:grid-cols-3 gap-6">
                <MeetingInfoSidebar meeting={meeting} inviteesList={inviteesList} />

                <div className="lg:col-span-2">
                    <div className="bg-white rounded-2xl p-6 sm:p-8 shadow-sm border border-gray-100">
                        <div className="border-b border-gray-100 pb-4 mb-6">
                            <h3 className="text-lg font-bold text-gray-900">Arsip &amp; Berkas e-Notulen Rapat</h3>
                            <p className="text-xs text-gray-500 mt-0.5">
                                Unggah file notulen bertanda tangan (PDF, Word, Excel, PowerPoint, gambar, dll.) untuk dokumentasi resmi rapat selesai.
                            </p>
                        </div>

                        {!isSelesai ? (
                            <div className="rounded-xl border border-amber-200 bg-amber-50/70 p-6 text-center space-y-3">
                                <div className="mx-auto w-12 h-12 rounded-full bg-amber-100 flex items-center justify-center text-amber-700">
                                    <Lock className="w-6 h-6" />
                                </div>
                                <div>
                                    <h4 className="text-sm font-bold text-gray-900">Unggah e-Notulen Terkunci</h4>
                                    <p className="text-xs text-gray-600 mt-1 max-w-md mx-auto">
                                        Pengunggahan file e-Notulen rapat hanya dapat dilakukan setelah agenda rapat berstatus <strong>Selesai</strong>.
                                    </p>
                                </div>
                                {canChangeStatus && !isDibatalkan && (
                                    <div className="pt-2">
                                        <button
                                            type="button"
                                            onClick={handleMarkCompleted}
                                            disabled={isUpdatingStatus}
                                            className="inline-flex items-center rounded-lg bg-[#194f2b] px-4 py-2 text-xs font-semibold text-white shadow-sm hover:bg-[#123b20] disabled:opacity-75"
                                        >
                                            <CheckCircle2 className="w-4 h-4 me-1.5" />
                                            {isUpdatingStatus ? 'Memperbarui...' : 'Tandai Rapat Selesai & Buka e-Notulen'}
                                        </button>
                                    </div>
                                )}
                            </div>
                        ) : (
                            <>
                                <MinutesAttachmentPanel
                                    meeting={meeting}
                                    canEdit={canEditNotulen}
                                    data={data}
                                    setData={setData}
                                    errors={errors}
                                    onQuickUploadSubmit={submitMinutes}
                                    processing={processing}
                                />

                                {isPastArchive && canEditNotulen && (
                                    <div className="mb-5">
                                        <ArchiveMetadataForm
                                            data={data}
                                            setData={setData}
                                            errors={errors}
                                            processing={processing}
                                            onSubmit={submitMinutes}
                                        />
                                    </div>
                                )}

                                {(hasManualContent || canEditNotulen) && (
                                    <div className="border-t border-gray-200 pt-4">
                                        <button
                                            type="button"
                                            onClick={() => setShowOptionalManual((v) => !v)}
                                            className="flex w-full items-center justify-between rounded-lg bg-slate-50 px-3.5 py-2.5 text-xs font-semibold text-slate-700 hover:bg-slate-100"
                                        >
                                            <span>Catatan Teks Notulen Manual (Opsional — Tidak Wajib Diisi)</span>
                                            {showOptionalManual ? <ChevronUp className="h-4 w-4" /> : <ChevronDown className="h-4 w-4" />}
                                        </button>

                                        {showOptionalManual && (
                                            <div className="mt-4">
                                                {canEditNotulen ? (
                                                    <ExecutiveNotulenForm
                                                        data={data}
                                                        setData={setData}
                                                        errors={errors}
                                                        processing={processing}
                                                        onSubmit={submitMinutes}
                                                        isPastArchive={isPastArchive}
                                                    />
                                                ) : canReadMinutes ? (
                                                    <ExecutiveNotulenView
                                                        meeting={meeting}
                                                        komisarisName={komisarisName}
                                                        directorName={directorName}
                                                    />
                                                ) : null}
                                            </div>
                                        )}
                                    </div>
                                )}
                            </>
                        )}
                    </div>
                </div>
            </div>
        </AuthenticatedLayout>
    );
}
