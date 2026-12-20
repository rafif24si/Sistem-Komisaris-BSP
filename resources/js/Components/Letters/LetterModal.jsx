import { useEffect } from 'react';
import { useForm } from '@inertiajs/react';
import LetterMainFields from '@/Components/Letters/LetterMainFields';
import MultiFileUpload, { getAttachmentError } from '@/Components/Common/MultiFileUpload';
import { getTodayLocalDate } from '@/Utils/dateHelper';
import { X } from 'lucide-react';

export default function LetterModal({
    isOpen,
    onClose,
    letter = null,
    defaultScope = 'internal',
    departments = [],
    letterTypes = [],
    classifications = [],
    employees = [],
}) {
    const isEdit = !!letter;
    const defaultClassification = classifications[0]?.name || 'Biasa';
    const defaultClassificationId = classifications[0]?.id || '';
    const defaultLetterTypeId = letterTypes[0]?.id || '';
    const defaultLetterTypeCode = letterTypes[0]?.code || 'SD';

    const { data, setData, post, processing, errors, reset, clearErrors } = useForm({
        _method: isEdit ? 'PUT' : 'POST',
        scope: defaultScope,
        direction: 'incoming',
        agenda_number: '',
        letter_number: '',
        letter_type_id: defaultLetterTypeId,
        letter_type_code: defaultLetterTypeCode,
        subject: '',
        sender: '',
        sender_department_id: '',
        sender_pic: '',
        recipient_institution: '',
        recipient: '',
        recipient_pic: '',
        recipient_department_id: '',
        department_ids: [],
        letter_date: getTodayLocalDate(),
        received_date: '',
        classification_id: defaultClassificationId,
        confidentiality: defaultClassification,
        attachments: [],
        remove_attachment_ids: [],
    });

    useEffect(() => {
        clearErrors();
        if (letter) {
            const letterScope = letter.scope || defaultScope;
            const deptIds = letterScope === 'internal' && Array.isArray(letter.target_departments) && letter.target_departments.length > 0
                ? letter.target_departments.map((d) => Number(d.id))
                : (letterScope === 'internal' && letter.recipient_department_id ? [Number(letter.recipient_department_id)] : []);

            let matchedSenderDeptId = letter.sender_department_id || '';
            if (!matchedSenderDeptId && (letter.direction === 'incoming' || letter.direction === 'cc') && letterScope === 'internal' && letter.sender) {
                const lowerSender = String(letter.sender).toLowerCase();
                const foundDept = departments.find(
                    (d) => lowerSender.includes(String(d.code).toLowerCase()) || lowerSender.includes(String(d.name).toLowerCase())
                );
                if (foundDept) matchedSenderDeptId = foundDept.id;
            }

            setData({
                _method: 'PUT',
                scope: letterScope,
                direction: letter.direction || 'incoming',
                agenda_number: letter.agenda_number || '',
                letter_number: letter.letter_number || '',
                letter_type_id: letter.letter_type_id || '',
                letter_type_code: letter.letter_type_code || defaultLetterTypeCode,
                subject: letter.subject || '',
                sender: letter.sender || '',
                sender_department_id: matchedSenderDeptId,
                sender_pic: letter.sender_pic || '',
                recipient_institution: letter.recipient_institution || '',
                recipient: letter.recipient || '',
                recipient_pic: letter.recipient_pic || '',
                recipient_department_id: letter.recipient_department_id || '',
                department_ids: deptIds,
                letter_date: letter.letter_date ? letter.letter_date.substring(0, 10) : '',
                received_date: letter.received_date ? letter.received_date.substring(0, 10) : '',
                classification_id: letter.classification_id || defaultClassificationId,
                confidentiality: letter.confidentiality || defaultClassification,
                attachments: [],
                remove_attachment_ids: [],
            });
        } else {
            reset();
            setData({
                _method: 'POST',
                scope: defaultScope,
                direction: 'incoming',
                agenda_number: '',
                letter_number: '',
                letter_type_id: defaultLetterTypeId,
                letter_type_code: defaultLetterTypeCode,
                subject: '',
                sender: '',
                sender_department_id: '',
                sender_pic: '',
                recipient_institution: '',
                recipient: '',
                recipient_pic: '',
                recipient_department_id: '',
                department_ids: [],
                letter_date: getTodayLocalDate(),
                received_date: '',
                classification_id: defaultClassificationId,
                confidentiality: defaultClassification,
                attachments: [],
                remove_attachment_ids: [],
            });
        }
    }, [letter, isOpen, defaultScope]);

    if (!isOpen) return null;

    const handleAutoGenerateNumber = async () => {
        try {
            const res = await fetch(
                route('letters.generate-number', {
                    letter_type_id: data.letter_type_id || undefined,
                    letter_type_code: data.letter_type_code,
                    letter_date: data.letter_date,
                })
            );
            const result = await res.json();
            if (result.letter_number) setData('letter_number', result.letter_number);
        } catch (err) {
            console.error(err);
        }
    };

    const toggleRemoveExisting = (attId) => {
        const current = data.remove_attachment_ids || [];
        const next = current.includes(attId) ? current.filter((id) => id !== attId) : [...current, attId];
        setData('remove_attachment_ids', next);
    };

    const submit = (e) => {
        e.preventDefault();
        const url = isEdit ? route('letters.update', letter.id) : route('letters.store');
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
            <div className="relative w-full max-w-2xl rounded-2xl bg-white shadow-2xl my-8 overflow-hidden">
                <div className="flex items-center justify-between border-b border-gray-100 bg-[#194f2b] px-6 py-4 text-white">
                    <h3 className="text-base font-bold">
                        {isEdit ? 'Ubah Data Surat' : `Tambah Surat ${data.scope === 'external' ? 'Eksternal' : 'Internal Komisaris'}`}
                    </h3>
                    <button type="button" onClick={onClose} className="rounded-lg p-1 text-emerald-200 hover:bg-white/10">
                        <X className="h-5 w-5" />
                    </button>
                </div>

                <form onSubmit={submit} className="p-6 space-y-4 max-h-[82vh] overflow-y-auto">
                    <LetterMainFields
                        data={data}
                        setData={setData}
                        errors={errors}
                        clearErrors={clearErrors}
                        departments={departments}
                        letterTypes={letterTypes}
                        classifications={classifications}
                        employees={employees}
                        isEdit={isEdit}
                        onAutoGenerateNumber={handleAutoGenerateNumber}
                    />

                    <MultiFileUpload
                        label="Unggah Lampiran Surat (Bisa Lebih Dari Satu File, mis. Surat Asli + Tanda Terima)"
                        files={data.attachments}
                        onChange={(files) => setData('attachments', files)}
                        existingAttachments={isEdit ? (letter?.attachments || []) : []}
                        removedIds={data.remove_attachment_ids}
                        onToggleRemoveExisting={toggleRemoveExisting}
                        required={!isEdit}
                        error={getAttachmentError(errors, 'attachments', 'file')}
                    />

                    <div className="flex items-center justify-end space-x-3 pt-4 border-t border-gray-100">
                        <button
                            type="button"
                            onClick={onClose}
                            className="rounded-lg border border-gray-300 bg-white px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50"
                        >
                            Batal
                        </button>
                        <button
                            type="submit"
                            disabled={processing}
                            className="rounded-lg bg-[#194f2b] px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-[#123b20] disabled:opacity-75"
                        >
                            {processing ? 'Memproses...' : (isEdit ? 'Simpan Perubahan' : 'Simpan Surat')}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    );
}
