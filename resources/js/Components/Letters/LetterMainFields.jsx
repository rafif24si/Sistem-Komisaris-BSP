import InputError from '@/Components/InputError';
import InputLabel from '@/Components/InputLabel';
import TextInput from '@/Components/TextInput';
import LetterCorrespondenceSection from '@/Components/Letters/LetterCorrespondenceSection';
import { Sparkles } from 'lucide-react';

export default function LetterMainFields({
    data,
    setData,
    errors,
    clearErrors,
    departments = [],
    letterTypes = [],
    classifications = [],
    employees = [],
    isEdit,
    onAutoGenerateNumber,
}) {
    const isOutgoing = data.direction === 'outgoing';

    const classificationOptions = classifications.length > 0
        ? classifications
        : [
            { id: '', code: 'BIASA', name: 'Biasa' },
            { id: '', code: 'RAHASIA', name: 'Rahasia' },
        ];

    const handleDirectionChange = (nextDirection) => {
        if (typeof clearErrors === 'function') {
            clearErrors();
        }
        setData({
            ...data,
            direction: nextDirection,
            sender: nextDirection === 'outgoing' ? 'Komisaris PT Bumi Siak Pusako' : '',
            sender_department_id: '',
            sender_pic: '',
            recipient_institution: '',
            recipient: '',
            recipient_pic: '',
            recipient_department_id: '',
            department_ids: [],
            letter_number: nextDirection === 'outgoing' && !isEdit ? '' : data.letter_number,
        });
    };

    const handleSelectLetterType = (val) => {
        const selected = letterTypes.find((lt) => String(lt.id) === String(val));
        setData({
            ...data,
            letter_type_id: val,
            letter_type_code: selected ? selected.code : data.letter_type_code,
        });
    };

    return (
        <div className="space-y-4">
            <div className="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <InputLabel htmlFor="direction" value="Kategori / Arah Surat" />
                    <select
                        id="direction"
                        value={data.direction}
                        onChange={(e) => handleDirectionChange(e.target.value)}
                        className="mt-1 block w-full rounded-lg border-gray-300 shadow-2xs focus:border-emerald-600 focus:ring-emerald-600 sm:text-sm"
                    >
                        <option value="incoming">Surat Masuk</option>
                        <option value="outgoing">Surat Keluar</option>
                        <option value="cc">Surat Tembusan (CC)</option>
                    </select>
                    <InputError message={errors.direction} className="mt-1" />
                </div>
                <div>
                    <InputLabel htmlFor="letter_type_id" value="Jenis Surat (Data Master)" />
                    <select
                        id="letter_type_id"
                        value={data.letter_type_id}
                        onChange={(e) => handleSelectLetterType(e.target.value)}
                        className="mt-1 block w-full rounded-lg border-gray-300 shadow-2xs focus:border-emerald-600 focus:ring-emerald-600 sm:text-sm"
                    >
                        <option value="">-- Pilih Jenis Surat --</option>
                        {letterTypes.map((lt) => (
                            <option key={lt.id} value={lt.id}>{lt.code} - {lt.name}</option>
                        ))}
                    </select>
                    <InputError message={errors.letter_type_id || errors.letter_type_code} className="mt-1" />
                </div>
            </div>

            <div>
                <div className="flex items-center justify-between">
                    <InputLabel htmlFor="letter_number" value="Nomor Surat Resmi" />
                    {isOutgoing && !isEdit && (
                        <button
                            type="button"
                            onClick={onAutoGenerateNumber}
                            className="inline-flex items-center text-xs font-semibold text-emerald-700 hover:text-emerald-900"
                        >
                            <Sparkles className="w-3.5 h-3.5 me-1 text-emerald-600" />
                            Generate Nomor Otomatis
                        </button>
                    )}
                </div>
                <TextInput
                    id="letter_number"
                    value={data.letter_number}
                    placeholder={isOutgoing ? 'Kosongkan untuk nomor DRAFT otomatis, atau klik Generate' : 'Contoh: 001/KOM-BSP/SD/X/2026'}
                    className="mt-1 block w-full font-mono text-sm"
                    onChange={(e) => setData('letter_number', e.target.value)}
                    required={!isOutgoing}
                />
                <InputError message={errors.letter_number} className="mt-1" />
            </div>

            <div>
                <InputLabel htmlFor="subject" value="Perihal Surat" />
                <TextInput
                    id="subject"
                    value={data.subject}
                    placeholder="Ringkasan perihal atau pokok isi surat"
                    className="mt-1 block w-full"
                    onChange={(e) => setData('subject', e.target.value)}
                    required
                />
                <InputError message={errors.subject} className="mt-1" />
            </div>

            <LetterCorrespondenceSection
                data={data}
                setData={setData}
                errors={errors}
                departments={departments}
                employees={employees}
            />

            <div className="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div>
                    <InputLabel htmlFor="letter_date" value="Tanggal Surat" />
                    <TextInput id="letter_date" type="date" value={data.letter_date} className="mt-1 block w-full" onChange={(e) => setData('letter_date', e.target.value)} required />
                    <InputError message={errors.letter_date} className="mt-1" />
                </div>
                <div>
                    <InputLabel htmlFor="received_date" value="Tanggal Diterima" />
                    <TextInput id="received_date" type="date" value={data.received_date} className="mt-1 block w-full" onChange={(e) => setData('received_date', e.target.value)} />
                    <InputError message={errors.received_date} className="mt-1" />
                </div>
                <div>
                    <InputLabel htmlFor="confidentiality" value="Status / Kerahasiaan" />
                    <select
                        id="confidentiality"
                        value={data.confidentiality}
                        onChange={(e) => {
                            const cls = classificationOptions.find((c) => c.name === e.target.value);
                            setData({ ...data, confidentiality: e.target.value, classification_id: cls?.id || '' });
                        }}
                        className="mt-1 block w-full rounded-lg border-gray-300 shadow-2xs focus:border-emerald-600 focus:ring-emerald-600 sm:text-sm"
                    >
                        {classificationOptions.map((c) => (
                            <option key={c.code || c.name} value={c.name}>{c.name}</option>
                        ))}
                    </select>
                    <InputError message={errors.confidentiality} className="mt-1" />
                </div>
            </div>
        </div>
    );
}
