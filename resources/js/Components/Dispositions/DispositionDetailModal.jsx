import { usePage } from '@inertiajs/react';
import { X, FileText, Calendar, User, Clock, AlertCircle, CheckCircle2, FileDown } from 'lucide-react';
import StatusBadge from '@/Components/StatusBadge';
import DispositionRecipientsList from '@/Components/Dispositions/DispositionRecipientsList';
import AttachmentList from '@/Components/Common/AttachmentList';
import { formatDate } from '@/Utils/dateHelper';

export default function DispositionDetailModal({ isOpen, onClose, disposition = null }) {
    const auth = usePage().props.auth || {};
    if (!isOpen || !disposition) return null;

    const letter = disposition.letter;
    const authUser = auth.user;
    const perms = auth.permissions || [];
    const readPerm = letter?.scope === 'external' ? 'read_letters_external' : 'read_letters_internal';
    const hasLetterRead = authUser?.role === 'super_admin' || perms.includes(readPerm);
    const isDeptScoped = Boolean(authUser?.is_department_scoped && !authUser?.is_pjs_active);
    const userDeptId = authUser?.department_id != null ? Number(authUser.department_id) : null;
    const matchesTargetDept = userDeptId !== null && (
        Number(letter?.recipient_department_id) === userDeptId
        || Number(letter?.sender_department_id) === userDeptId
        || (Array.isArray(letter?.target_departments) && letter.target_departments.some((d) => Number(d.id) === userDeptId))
    );
    const isVisibleDeptLetter = !isDeptScoped || (
        matchesTargetDept &&
        (['incoming', 'cc'].includes(letter?.direction) || letter?.approval_status === 'approved')
    );
    const canDownloadLetter = Boolean(hasLetterRead && isVisibleDeptLetter);

    return (
        <div className="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-sm overflow-y-auto">
            <div className="relative w-full max-w-2xl rounded-2xl bg-white shadow-2xl my-8 overflow-hidden">
                <div className="flex items-center justify-between border-b border-gray-100 bg-[#194f2b] px-6 py-4 text-white">
                    <div className="flex items-center space-x-2.5">
                        <FileText className="h-5 w-5 text-emerald-300" />
                        <div>
                            <h3 className="text-base font-bold">Detail Lengkap Lembar Disposisi</h3>
                            <p className="text-xs text-emerald-200">
                                {letter?.letter_number || 'Tanpa Nomor Surat'} • Sifat Perintah: {disposition.urgency}
                            </p>
                        </div>
                    </div>
                    <button onClick={onClose} className="rounded-lg p-1.5 text-emerald-200 hover:bg-white/10 hover:text-white" title="Tutup">
                        <X className="h-5 w-5" />
                    </button>
                </div>

                <div className="p-6 space-y-5 max-h-[75vh] overflow-y-auto">
                    <div className="grid grid-cols-2 sm:grid-cols-4 gap-2.5 p-3.5 bg-slate-50/90 rounded-xl border border-slate-200">
                        <div className="space-y-1">
                            <span className="text-[10px] font-bold text-gray-400 uppercase tracking-wider block">Cakupan Surat</span>
                            <span className={`inline-flex items-center px-2 py-0.5 rounded text-xs font-semibold ${letter?.scope === 'internal' ? 'bg-emerald-100 text-emerald-800' : (letter?.scope ? 'bg-purple-100 text-purple-800' : 'bg-slate-100 text-slate-600')}`}>
                                {letter?.scope === 'internal' ? 'Internal Komisaris' : (letter?.scope ? 'Surat Eksternal' : '-')}
                            </span>
                        </div>
                        <div className="space-y-1">
                            <span className="text-[10px] font-bold text-gray-400 uppercase tracking-wider block">Arah Dokumen</span>
                            <StatusBadge status={letter?.direction || 'incoming'} type="direction" />
                        </div>
                        <div className="space-y-1">
                            <span className="text-[10px] font-bold text-gray-400 uppercase tracking-wider block">Sifat Perintah</span>
                            <StatusBadge status={disposition.urgency} type="urgency" />
                        </div>
                        <div className="space-y-1">
                            <span className="text-[10px] font-bold text-gray-400 uppercase tracking-wider block">Status Disposisi</span>
                            <StatusBadge status={disposition.status} type="disposition_status" />
                        </div>
                    </div>

                    {/* Section 1: Informasi Surat Terkait */}
                    <div className="space-y-3">
                        <h4 className="text-xs font-bold uppercase tracking-wider text-emerald-900 flex items-center pb-1.5 border-b border-gray-200">
                            <FileText className="h-4 w-4 me-1.5 text-emerald-700" />
                            Informasi Surat Terkait
                        </h4>

                        <div className="grid grid-cols-1 sm:grid-cols-2 gap-3 text-xs">
                            <div className="bg-slate-50 p-3 rounded-lg border border-slate-200">
                                <span className="text-gray-500 font-medium">Nomor Surat Resmi:</span>
                                <p className="font-mono font-bold text-gray-900 mt-0.5 text-sm">{letter?.letter_number || '-'}</p>
                            </div>
                            <div className="bg-slate-50 p-3 rounded-lg border border-slate-200">
                                <span className="text-gray-500 font-medium">Tanggal Surat:</span>
                                <p className="font-semibold text-gray-900 mt-0.5 flex items-center">
                                    <Calendar className="h-3.5 w-3.5 me-1 text-gray-500" />
                                    {formatDate(letter?.letter_date)}
                                </p>
                            </div>
                            <div className="bg-slate-50 p-3 rounded-lg border border-slate-200">
                                <span className="text-gray-500 font-medium">Dari / Pengirim:</span>
                                <p className="font-semibold text-gray-900 mt-0.5">{letter?.sender || '-'}</p>
                            </div>
                            <div className="bg-slate-50 p-3 rounded-lg border border-slate-200">
                                <span className="text-gray-500 font-medium">Kepada Yth. / Penerima:</span>
                                <p className="font-semibold text-gray-900 mt-0.5">{letter?.recipient || '-'}</p>
                            </div>
                        </div>

                        <div>
                            <span className="text-xs font-semibold text-gray-700">Perihal Lengkap Surat:</span>
                            <div className="mt-1 p-3 bg-emerald-50/50 rounded-xl border border-emerald-200/80 text-gray-900 text-xs sm:text-sm font-medium whitespace-pre-wrap">
                                {letter?.subject || 'Tanpa perihal.'}
                            </div>
                        </div>

                        {canDownloadLetter && (letter?.attachments?.length > 0 || letter?.file_path) && (
                            <div>
                                <span className="text-xs font-semibold text-gray-700 block mb-1">Lampiran Dokumen Surat:</span>
                                <AttachmentList
                                    attachments={letter?.attachments || []}
                                    legacyHref={letter?.file_path ? route('letters.download', letter.id) : null}
                                    legacyLabel="Lampiran Surat Terkait"
                                />
                            </div>
                        )}
                    </div>

                    {/* Section 2: Instruksi & Berkas Fisik Lembar Disposisi */}
                    <div className="space-y-3 pt-1">
                        <h4 className="text-xs font-bold uppercase tracking-wider text-emerald-900 flex items-center pb-1.5 border-b border-gray-200">
                            <AlertCircle className="h-4 w-4 me-1.5 text-emerald-700" />
                            Pendelegasian &amp; Instruksi Disposisi
                        </h4>

                        <div className="grid grid-cols-1 sm:grid-cols-2 gap-3 text-xs">
                            <div className="bg-slate-50 p-3 rounded-lg border border-slate-200">
                                <span className="text-gray-500 font-medium">Pemberi Instruksi:</span>
                                <p className="font-semibold text-gray-900 mt-0.5 flex items-center">
                                    <User className="h-3.5 w-3.5 me-1 text-gray-400" />
                                    {disposition.sender?.name || '-'}
                                </p>
                            </div>
                            <div className="bg-slate-50 p-3 rounded-lg border border-slate-200">
                                <span className="text-gray-500 font-medium">Batas Waktu / Tenggat:</span>
                                <p className="font-semibold text-rose-700 mt-0.5 flex items-center">
                                    <Clock className="h-3.5 w-3.5 me-1 text-rose-500" />
                                    {formatDate(disposition.due_date)}
                                </p>
                            </div>
                            <DispositionRecipientsList disposition={disposition} />
                        </div>

                        <div>
                            <span className="text-xs font-semibold text-gray-700">Instruksi Komisaris PT Bumi Siak Pusako:</span>
                            <div className="mt-1 p-3 bg-emerald-800 text-white rounded-lg font-bold text-xs sm:text-sm">
                                {disposition.instruction}
                            </div>
                        </div>

                        <div>
                            <span className="text-xs font-semibold text-gray-700">Catatan Tambahan:</span>
                            <div className="mt-1 p-3 bg-slate-50 rounded-lg border border-slate-200 text-gray-800 text-xs leading-relaxed whitespace-pre-wrap">
                                {disposition.notes || 'Tidak ada catatan tambahan dari pimpinan.'}
                            </div>
                        </div>

                        <div>
                            <span className="text-xs font-semibold text-gray-700 block mb-1">Berkas Lembar Disposisi Fisik (Bertanda Tangan):</span>
                            <AttachmentList
                                attachments={disposition.attachments || []}
                                emptyText="Belum ada berkas fisik lembar disposisi yang diunggah."
                            />
                        </div>

                        {disposition.completion_notes && (
                            <div className="p-3.5 rounded-xl bg-emerald-50 border border-emerald-300 text-xs">
                                <div className="flex items-center text-emerald-900 font-bold mb-1">
                                    <CheckCircle2 className="h-4 w-4 me-1.5 text-emerald-700" />
                                    Laporan Penyelesaian Terakhir:
                                </div>
                                <p className="text-gray-900 whitespace-pre-wrap leading-relaxed">{disposition.completion_notes}</p>
                                {disposition.completed_at && (
                                    <div className="text-[11px] text-emerald-700 font-semibold mt-1.5">
                                        Diselesaikan pada: {formatDate(disposition.completed_at)}
                                    </div>
                                )}
                            </div>
                        )}
                    </div>
                </div>

                <div className="flex items-center justify-between px-6 py-3.5 bg-gray-50 border-t border-gray-100">
                    <a
                        href={route('dispositions.pdf', disposition.id)}
                        className="inline-flex items-center px-3.5 py-2 text-xs font-semibold text-white bg-[#c5221f] rounded-lg hover:bg-[#a51b18] transition shadow-2xs"
                        title="Unduh Lembar Disposisi Resmi (PDF)"
                    >
                        <FileDown className="h-4 w-4 me-1.5" />
                        Unduh PDF Lembar Disposisi
                    </a>
                    <button
                        type="button"
                        onClick={onClose}
                        className="px-4 py-2 text-xs font-semibold text-gray-700 bg-white border border-gray-300 rounded-lg shadow-2xs hover:bg-gray-50"
                    >
                        Tutup
                    </button>
                </div>
            </div>
        </div>
    );
}
