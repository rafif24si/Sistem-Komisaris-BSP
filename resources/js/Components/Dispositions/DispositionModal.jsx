import { useEffect } from 'react';
import { useForm } from '@inertiajs/react';
import InputError from '@/Components/InputError';
import InputLabel from '@/Components/InputLabel';
import TextInput from '@/Components/TextInput';
import RecipientMultiSelect from '@/Components/Dispositions/RecipientMultiSelect';
import LetterSelectDropdown from '@/Components/Dispositions/LetterSelectDropdown';
import MultiFileUpload, { getAttachmentError } from '@/Components/Common/MultiFileUpload';
import { getTodayLocalDate } from '@/Utils/dateHelper';
import { X, Send } from 'lucide-react';

export default function DispositionModal({
    isOpen,
    onClose,
    disposition = null,
    incomingLetters = [],
    staffUsers = [],
    dispositionInstructions = [],
}) {
    const isEdit = !!disposition;
    const defaultInstruction = dispositionInstructions[0]?.name || 'Untuk Ditindaklanjuti';

    const { data, setData, post, processing, errors, reset, clearErrors } = useForm({
        _method: isEdit ? 'PUT' : 'POST',
        letter_id: incomingLetters[0]?.id || '',
        recipient_ids: [],
        urgency: 'Biasa',
        instruction: defaultInstruction,
        due_date: getTodayLocalDate(7),
        notes: '',
        attachments: [],
        remove_attachment_ids: [],
    });

    useEffect(() => {
        clearErrors();
        const initialInstruction = dispositionInstructions[0]?.name || 'Untuk Ditindaklanjuti';
        if (disposition) {
            const existingRecipientIds =
                Array.isArray(disposition.recipients) && disposition.recipients.length > 0
                    ? disposition.recipients.map((r) => Number(r.user_id))
                    : disposition.to_user_id
                      ? [Number(disposition.to_user_id)]
                      : [];

            setData({
                _method: 'PUT',
                letter_id: disposition.letter_id || '',
                recipient_ids: existingRecipientIds,
                urgency: disposition.urgency === 'Segera' ? 'Segera' : 'Biasa',
                instruction: disposition.instruction || initialInstruction,
                due_date: disposition.due_date ? disposition.due_date.substring(0, 10) : '',
                notes: disposition.notes || '',
                attachments: [],
                remove_attachment_ids: [],
            });
        } else {
            reset();
            setData({
                _method: 'POST',
                letter_id: incomingLetters[0]?.id || '',
                recipient_ids: [],
                urgency: 'Biasa',
                instruction: initialInstruction,
                due_date: getTodayLocalDate(7),
                notes: '',
                attachments: [],
                remove_attachment_ids: [],
            });
        }
    }, [disposition, isOpen, dispositionInstructions]);

    if (!isOpen) return null;

    const toggleRemoveExisting = (attId) => {
        const current = data.remove_attachment_ids || [];
        setData('remove_attachment_ids', current.includes(attId) ? current.filter((id) => id !== attId) : [...current, attId]);
    };

    const submit = (e) => {
        e.preventDefault();
        const url = isEdit ? route('dispositions.update', disposition.id) : route('dispositions.store');
        post(url, {
            forceFormData: true,
            onSuccess: () => {
                reset();
                onClose();
            },
        });
    };

    return (
        <div className="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-sm overflow-y-auto">
            <div className="relative w-full max-w-xl rounded-2xl bg-white shadow-2xl my-8 overflow-hidden">
                <div className="flex items-center justify-between border-b border-gray-100 bg-[#194f2b] px-6 py-4 text-white">
                    <div className="flex items-center space-x-2">
                        <Send className="h-5 w-5 text-emerald-300" />
                        <h3 className="text-base font-bold">
                            {isEdit ? 'Ubah Lembar Disposisi' : 'Terbitkan Lembar Disposisi Digital'}
                        </h3>
                    </div>
                    <button onClick={onClose} className="rounded-lg p-1 text-emerald-200 hover:bg-white/10">
                        <X className="h-5 w-5" />
                    </button>
                </div>

                <form onSubmit={submit} className="p-6 space-y-4 max-h-[82vh] overflow-y-auto">
                    <div>
                        <InputLabel htmlFor="letter_id" value="Pilih Surat yang Belum Didisposisikan" />
                        <LetterSelectDropdown
                            letters={incomingLetters}
                            currentLetter={disposition?.letter || null}
                            value={data.letter_id}
                            disabled={isEdit}
                            onChange={(val) => setData('letter_id', val)}
                        />
                        <InputError message={errors.letter_id} className="mt-1" />
                    </div>

                    <RecipientMultiSelect
                        staffUsers={staffUsers}
                        existingRecipients={disposition?.recipients || []}
                        selectedIds={data.recipient_ids}
                        onChange={(ids) => setData('recipient_ids', ids)}
                        error={errors.recipient_ids || errors.to_user_id || Object.entries(errors).find(([k]) => k.startsWith('recipient_ids.'))?.[1]}
                    />

                    <div className="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <InputLabel htmlFor="urgency" value="Sifat Perintah" />
                            <select
                                id="urgency"
                                value={data.urgency}
                                onChange={(e) => setData('urgency', e.target.value)}
                                className="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-emerald-600 focus:ring-emerald-600 sm:text-sm"
                            >
                                <option value="Biasa">Biasa</option>
                                <option value="Segera">Segera</option>
                            </select>
                            <InputError message={errors.urgency} className="mt-1" />
                        </div>
                        <div>
                            <InputLabel htmlFor="instruction" value="Instruksi Pimpinan (Data Master)" />
                            <select
                                id="instruction"
                                value={data.instruction}
                                onChange={(e) => setData('instruction', e.target.value)}
                                className="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-emerald-600 focus:ring-emerald-600 sm:text-sm"
                            >
                                {disposition?.instruction && dispositionInstructions.length > 0 && !dispositionInstructions.some((i) => i.name === disposition.instruction) && (
                                    <option value={disposition.instruction}>{disposition.instruction} (Nonaktif)</option>
                                )}
                                {dispositionInstructions.map((inst) => (
                                    <option key={inst.id} value={inst.name}>{inst.name}</option>
                                ))}
                            </select>
                            <InputError message={errors.instruction} className="mt-1" />
                        </div>
                    </div>

                    <div>
                        <InputLabel htmlFor="due_date" value="Tenggat Waktu Penyelesaian" />
                        <TextInput id="due_date" type="date" value={data.due_date} className="mt-1 block w-full" onChange={(e) => setData('due_date', e.target.value)} required />
                        <InputError message={errors.due_date} className="mt-1" />
                    </div>

                    <div>
                        <InputLabel htmlFor="notes" value="Catatan Tambahan" />
                        <textarea
                            id="notes"
                            rows={3}
                            value={data.notes}
                            placeholder="Tuliskan catatan tambahan atau arahan spesifik Komisaris..."
                            className="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-emerald-600 focus:ring-emerald-600 sm:text-sm"
                            onChange={(e) => setData('notes', e.target.value)}
                        />
                        <InputError message={errors.notes} className="mt-1" />
                    </div>

                    <MultiFileUpload
                        label="Unggah Berkas Lembar Disposisi Fisik (Opsional — Dapat Beberapa File)"
                        files={data.attachments}
                        onChange={(files) => setData('attachments', files)}
                        existingAttachments={isEdit ? (disposition?.attachments || []) : []}
                        removedIds={data.remove_attachment_ids}
                        onToggleRemoveExisting={toggleRemoveExisting}
                        helperText="Unggah scan lembar disposisi bertanda tangan atau bukti pendukung (PDF/DOC/XLS/JPG/PNG, maks. 10MB)."
                        error={getAttachmentError(errors, 'attachments')}
                    />

                    <div className="flex items-center justify-end space-x-3 pt-3 border-t border-gray-100">
                        <button type="button" onClick={onClose} className="rounded-lg border border-gray-300 bg-white px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50">
                            Batal
                        </button>
                        <button
                            type="submit"
                            disabled={processing || data.recipient_ids.length === 0 || (!isEdit && !data.letter_id)}
                            className="rounded-lg bg-[#194f2b] px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-[#123b20] disabled:opacity-50"
                        >
                            {processing ? 'Memproses...' : (isEdit ? 'Simpan Perubahan' : 'Terbitkan Disposisi')}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    );
}
