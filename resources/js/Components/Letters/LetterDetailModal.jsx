import { Link, usePage } from '@inertiajs/react';
import { X, FileText, Calendar, User, CheckCircle2, ClipboardCheck } from 'lucide-react';
import StatusBadge from '@/Components/StatusBadge';
import AttachmentList from '@/Components/Common/AttachmentList';
import { formatDate } from '@/Utils/dateHelper';

export default function LetterDetailModal({ isOpen, onClose, letter = null }) {
    const permissions = usePage().props.auth?.permissions || [];
    const canReadDisposition = permissions.includes('read_disposition');

    if (!isOpen || !letter) return null;

    const isInternal = letter.scope === 'internal';
    const isIncoming = letter.direction === 'incoming';
    const isOutgoing = letter.direction === 'outgoing';
    const isCc = letter.direction === 'cc';
    const targetDepts = Array.isArray(letter.target_departments) ? letter.target_departments : [];
    const hasDisposition = Array.isArray(letter.dispositions) && letter.dispositions.length > 0;

    return (
        <div className="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-sm overflow-y-auto">
            <div className="relative w-full max-w-2xl rounded-2xl bg-white shadow-2xl my-8 overflow-hidden">
                <div className="flex items-center justify-between border-b border-gray-100 bg-[#194f2b] px-6 py-4 text-white">
                    <div className="flex items-center space-x-2.5">
                        <FileText className="h-5 w-5 text-emerald-300" />
                        <div>
                            <h3 className="text-base font-bold">Detail Lengkap {isInternal ? 'Surat Internal Komisaris' : 'Surat Eksternal'}</h3>
                            <p className="text-xs text-emerald-200">
                                {letter.letter_number} • {isIncoming ? 'Surat Masuk' : isCc ? 'Surat Tembusan' : 'Surat Keluar'}
                                {letter.letter_type ? ` • ${letter.letter_type.name}` : ''}
                            </p>
                        </div>
                    </div>
                    <button type="button" onClick={onClose} className="rounded-lg p-1.5 text-emerald-200 hover:bg-white/10 hover:text-white" title="Tutup">
                        <X className="h-5 w-5" />
                    </button>
                </div>

                <div className="p-6 space-y-5 max-h-[75vh] overflow-y-auto">
                    <div className="grid grid-cols-2 sm:grid-cols-4 gap-2.5 p-3.5 bg-slate-50/90 rounded-xl border border-slate-200">
                        <div className="space-y-1">
                            <span className="text-[10px] font-bold text-gray-400 uppercase tracking-wider block">Cakupan</span>
                            <span className={`inline-flex items-center px-2 py-0.5 rounded text-xs font-semibold ${isInternal ? 'bg-emerald-100 text-emerald-800' : 'bg-purple-100 text-purple-800'}`}>
                                {isInternal ? 'Internal Komisaris' : 'Surat Eksternal'}
                            </span>
                        </div>
                        <div className="space-y-1">
                            <span className="text-[10px] font-bold text-gray-400 uppercase tracking-wider block">Arah Dokumen</span>
                            <StatusBadge status={letter.direction} type="direction" />
                        </div>
                        <div className="space-y-1">
                            <span className="text-[10px] font-bold text-gray-400 uppercase tracking-wider block">Kerahasiaan</span>
                            <StatusBadge status={letter.confidentiality} type="confidentiality" />
                        </div>
                        <div className="space-y-1">
                            <span className="text-[10px] font-bold text-gray-400 uppercase tracking-wider block">Status Approval</span>
                            <StatusBadge status={letter.approval_status} type="approval_status" />
                        </div>
                    </div>

                    <div className="grid grid-cols-1 sm:grid-cols-2 gap-3 text-xs">
                        <div className="bg-slate-50 p-3 rounded-lg border border-slate-200">
                            <span className="text-gray-500 font-medium">Nomor Surat Resmi:</span>
                            <p className="font-mono font-bold text-gray-900 mt-0.5 text-sm">{letter.letter_number}</p>
                        </div>
                        <div className="bg-slate-50 p-3 rounded-lg border border-slate-200">
                            <span className="text-gray-500 font-medium">Tanggal Surat / Diterima:</span>
                            <p className="font-semibold text-gray-900 mt-0.5 flex items-center">
                                <Calendar className="h-3.5 w-3.5 me-1 text-gray-500" />
                                {formatDate(letter.letter_date)}
                                {letter.received_date ? ` (Diterima: ${formatDate(letter.received_date)})` : ''}
                            </p>
                        </div>

                        {isIncoming && (
                            <>
                                <div className="bg-slate-50 p-3 rounded-lg border border-slate-200">
                                    <span className="text-gray-500 font-medium">{isInternal ? 'Asal Pengirim (Departemen):' : 'Instansi Pengirim:'}</span>
                                    <p className="font-semibold text-gray-900 mt-0.5 flex items-center">
                                        <User className="h-3.5 w-3.5 me-1 text-gray-400" />
                                        {letter.sender_department ? `${letter.sender_department.code} - ${letter.sender_department.name}` : letter.sender}
                                    </p>
                                </div>
                                <div className="bg-slate-50 p-3 rounded-lg border border-slate-200">
                                    <span className="text-gray-500 font-medium">PIC Pengirim:</span>
                                    <p className="font-semibold text-gray-900 mt-0.5">{letter.sender_pic || '-'}</p>
                                </div>
                            </>
                        )}

                        {isOutgoing && (
                            <>
                                <div className="bg-slate-50 p-3 rounded-lg border border-slate-200 space-y-2">
                                    <div>
                                        <span className="text-gray-500 font-medium block">Asal Pengirim:</span>
                                        <p className="font-semibold text-gray-900 mt-0.5 flex items-center">
                                            <User className="h-3.5 w-3.5 me-1 text-gray-400" />
                                            {letter.sender || 'Komisaris PT Bumi Siak Pusako'}
                                        </p>
                                    </div>
                                    {isInternal && targetDepts.length > 0 && (
                                        <div className="pt-1.5 border-t border-slate-200">
                                            <span className="text-[11px] text-gray-500 block mb-1">Departemen Tujuan:</span>
                                            <div className="flex flex-wrap gap-1">
                                                {targetDepts.map((d) => (
                                                    <span key={d.id} className="inline-flex px-2 py-0.5 rounded bg-emerald-100 text-emerald-800 text-[10px] font-semibold">
                                                        {d.code} - {d.name}
                                                    </span>
                                                ))}
                                            </div>
                                        </div>
                                    )}
                                    {!isInternal && (
                                        <div className="pt-1.5 border-t border-slate-200">
                                            <span className="text-gray-500 font-medium block">Instansi Tujuan:</span>
                                            <p className="font-semibold text-gray-900 mt-0.5">{letter.recipient_institution || '-'}</p>
                                        </div>
                                    )}
                                </div>
                                <div className="bg-slate-50 p-3 rounded-lg border border-slate-200 space-y-2">
                                    <div>
                                        <span className="text-gray-500 font-medium block">Tujuan Surat (Kepada Yth.):</span>
                                        <p className="font-semibold text-gray-900 mt-0.5">{letter.recipient || '-'}</p>
                                    </div>
                                    <div className="pt-1.5 border-t border-slate-200">
                                        <span className="text-gray-500 font-medium block">PIC Penerima (Penerima Fisik):</span>
                                        <p className="font-semibold text-gray-900 mt-0.5">{letter.recipient_pic || '-'}</p>
                                    </div>
                                </div>
                            </>
                        )}

                        {isCc && (
                            <>
                                <div className="bg-slate-50 p-3 rounded-lg border border-slate-200 space-y-2">
                                    <div>
                                        <span className="text-gray-500 font-medium block">{isInternal ? 'Departemen Asal / Pengirim:' : 'Instansi Pengirim:'}</span>
                                        <p className="font-semibold text-gray-900 mt-0.5">
                                            {letter.sender_department ? `${letter.sender_department.code} - ${letter.sender_department.name}` : letter.sender}
                                        </p>
                                    </div>
                                    <div className="pt-1.5 border-t border-slate-200">
                                        <span className="text-gray-500 font-medium block">PIC Pengirim:</span>
                                        <p className="font-semibold text-gray-900 mt-0.5">{letter.sender_pic || '-'}</p>
                                    </div>
                                </div>
                                <div className="bg-slate-50 p-3 rounded-lg border border-slate-200 space-y-2">
                                    <div>
                                        <span className="text-gray-500 font-medium block">Departemen Tujuan (Tujuan Asli):</span>
                                        <p className="font-semibold text-gray-900 mt-0.5">
                                            {letter.recipient_department ? `${letter.recipient_department.code} - ${letter.recipient_department.name}` : '-'}
                                        </p>
                                    </div>
                                    <div className="pt-1.5 border-t border-slate-200">
                                        <span className="text-gray-500 font-medium block">Pejabat Tujuan:</span>
                                        <p className="font-semibold text-gray-900 mt-0.5">{letter.recipient || '-'}</p>
                                    </div>
                                </div>
                            </>
                        )}
                    </div>

                    <div>
                        <span className="text-xs font-semibold text-gray-700">Perihal Lengkap Surat:</span>
                        <div className="mt-1 p-3.5 bg-emerald-50/50 rounded-xl border border-emerald-200/80 text-gray-900 text-xs sm:text-sm font-medium leading-relaxed whitespace-pre-wrap">
                            {letter.subject}
                        </div>
                    </div>

                    <div>
                        <span className="text-xs font-semibold text-gray-700 block mb-1.5">Lampiran Berkas Surat:</span>
                        <AttachmentList
                            attachments={letter.attachments || []}
                            legacyHref={letter.file_path ? route('letters.download', letter.id) : null}
                            legacyLabel="Lampiran Dokumen Surat"
                        />
                    </div>

                    <div className="p-3.5 bg-slate-50 rounded-xl border border-slate-200 text-xs flex flex-wrap items-center justify-between gap-2">
                        <div className="flex items-center gap-2">
                            <ClipboardCheck className="h-4 w-4 text-emerald-700" />
                            <span className="font-bold text-gray-800">Status Tindak Lanjut Disposisi:</span>
                            <span className={`px-2 py-0.5 rounded-full text-[11px] font-semibold ${hasDisposition ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-200 text-slate-700'}`}>
                                {hasDisposition ? 'Sudah Didisposisi' : 'Belum Didisposisi'}
                            </span>
                        </div>
                        {canReadDisposition && (
                            <Link href={route('dispositions.index')} className="font-semibold text-emerald-700 hover:text-emerald-900 underline">
                                {hasDisposition ? 'Lihat di Lembar Disposisi →' : 'Terbitkan Disposisi →'}
                            </Link>
                        )}
                    </div>

                    {letter.approval_notes && (
                        <div className="p-3.5 bg-amber-50/60 rounded-xl border border-amber-200 text-xs">
                            <div className="flex items-center text-amber-900 font-bold mb-1">
                                <CheckCircle2 className="h-3.5 w-3.5 me-1 text-amber-700" />
                                Catatan Persetujuan (Approval):
                            </div>
                            <p className="text-amber-950 whitespace-pre-wrap">{letter.approval_notes}</p>
                            {letter.approver && <p className="text-[11px] text-amber-800 mt-1 font-medium">Oleh: {letter.approver.name}</p>}
                        </div>
                    )}
                </div>

                <div className="flex items-center justify-end px-6 py-3.5 bg-gray-50 border-t border-gray-100">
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
