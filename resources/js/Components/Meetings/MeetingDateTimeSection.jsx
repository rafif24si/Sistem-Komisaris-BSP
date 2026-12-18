import InputLabel from '@/Components/InputLabel';
import TextInput from '@/Components/TextInput';
import InputError from '@/Components/InputError';

export default function MeetingDateTimeSection({ data, setData, errors, isEdit = false }) {
    return (
        <div className="space-y-4">
            <div className="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <InputLabel htmlFor="meeting_date_start" value="Tanggal Rapat" />
                    <TextInput
                        id="meeting_date_start"
                        type="date"
                        value={data.meeting_date_start}
                        className="mt-1 block w-full"
                        onChange={(e) => setData('meeting_date_start', e.target.value)}
                        required
                    />
                    <InputError message={errors.meeting_date_start} className="mt-1" />
                </div>
                <div>
                    <InputLabel htmlFor="meeting_date_end" value="Tanggal Selesai (Opsional untuk Multi-Hari)" />
                    <TextInput
                        id="meeting_date_end"
                        type="date"
                        value={data.meeting_date_end}
                        className="mt-1 block w-full"
                        onChange={(e) => setData('meeting_date_end', e.target.value)}
                    />
                    <InputError message={errors.meeting_date_end} className="mt-1" />
                </div>
            </div>

            <div className="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <InputLabel htmlFor="start_time" value="Waktu Mulai" />
                    <TextInput
                        id="start_time"
                        type="time"
                        value={data.start_time}
                        className="mt-1 block w-full"
                        onChange={(e) => setData('start_time', e.target.value)}
                        required
                    />
                    <InputError message={errors.start_time} className="mt-1" />
                </div>
                <div>
                    <InputLabel htmlFor="end_time" value="Waktu Selesai (Est)" />
                    <TextInput
                        id="end_time"
                        type="time"
                        value={data.end_time}
                        className="mt-1 block w-full"
                        onChange={(e) => setData('end_time', e.target.value)}
                    />
                    <InputError message={errors.end_time} className="mt-1" />
                </div>
            </div>

            <div className={isEdit ? 'grid grid-cols-1 sm:grid-cols-2 gap-4' : ''}>
                <div>
                    <InputLabel htmlFor="confidentiality" value="Sifat Rapat" />
                    <select
                        id="confidentiality"
                        value={data.confidentiality}
                        onChange={(e) => setData('confidentiality', e.target.value)}
                        className="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-emerald-600 focus:ring-emerald-600 sm:text-sm"
                    >
                        <option value="Umum">Umum</option>
                        <option value="Terbatas">Terbatas</option>
                    </select>
                    <InputError message={errors.confidentiality} className="mt-1" />
                    <p className="mt-1.5 text-xs text-gray-500 leading-relaxed">
                        {data.confidentiality === 'Umum'
                            ? 'Terbuka untuk seluruh unit kerja dan pengguna berwenang.'
                            : 'Hanya dapat diakses oleh internal Komisaris, Komite Audit, Sekretariat, dan peserta terdaftar.'}
                    </p>
                </div>
                {isEdit && (
                    <div>
                        <InputLabel htmlFor="status" value="Status Rapat" />
                        <select
                            id="status"
                            value={data.status}
                            onChange={(e) => setData('status', e.target.value)}
                            className="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-emerald-600 focus:ring-emerald-600 sm:text-sm"
                        >
                            <option value="Terjadwal">Terjadwal</option>
                            <option value="Selesai">Selesai</option>
                            <option value="Dibatalkan">Dibatalkan</option>
                        </select>
                        <InputError message={errors.status} className="mt-1" />
                    </div>
                )}
            </div>
        </div>
    );
}
