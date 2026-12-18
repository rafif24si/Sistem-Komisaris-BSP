import InputLabel from '@/Components/InputLabel';
import InputError from '@/Components/InputError';
import TextInput from '@/Components/TextInput';

export default function ArchiveScheduleSection({ data, setData, errors, meetingPlatforms = [], defaultPlatform = 'Zoom Meeting' }) {
    return (
        <>
            <div className="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <InputLabel htmlFor="archive_meeting_mode" value="Mode Pelaksanaan (Opsional)" />
                    <select
                        id="archive_meeting_mode"
                        value={data.meeting_mode || 'Offline'}
                        onChange={(e) => {
                            const nextMode = e.target.value;
                            setData((prev) => ({
                                ...prev,
                                meeting_mode: nextMode,
                                platform: nextMode === 'Online'
                                    ? (prev.platform && prev.platform !== 'Tatap Muka' ? prev.platform : defaultPlatform)
                                    : 'Tatap Muka',
                            }));
                        }}
                        className="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-emerald-600 focus:ring-emerald-600 sm:text-sm"
                    >
                        <option value="Offline">Offline (Tatap Muka)</option>
                        <option value="Online">Online (Daring / Virtual)</option>
                    </select>
                    <InputError message={errors.meeting_mode} className="mt-1" />
                </div>

                {data.meeting_mode === 'Online' && (
                    <div>
                        <InputLabel htmlFor="archive_platform" value="Platform Rapat Online" />
                        <select
                            id="archive_platform"
                            value={data.platform || defaultPlatform}
                            onChange={(e) => setData('platform', e.target.value)}
                            className="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-emerald-600 focus:ring-emerald-600 sm:text-sm"
                        >
                            {meetingPlatforms.length > 0 ? (
                                meetingPlatforms.map((p) => (
                                    <option key={p.id || p.name} value={p.name}>{p.name}</option>
                                ))
                            ) : (
                                <>
                                    <option value="Zoom Meeting">Zoom Meeting</option>
                                    <option value="Microsoft Teams">Microsoft Teams</option>
                                    <option value="Google Meet">Google Meet</option>
                                </>
                            )}
                        </select>
                        <InputError message={errors.platform} className="mt-1" />
                    </div>
                )}
            </div>

            <div className="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <InputLabel htmlFor="archive_date_start" value="Tanggal Rapat" />
                    <TextInput
                        id="archive_date_start"
                        type="date"
                        value={data.meeting_date_start}
                        onChange={(e) => setData('meeting_date_start', e.target.value)}
                        className="mt-1 block w-full"
                        required
                    />
                    <InputError message={errors.meeting_date_start} className="mt-1" />
                </div>
                <div>
                    <InputLabel htmlFor="archive_date_end" value="Tanggal Selesai (Opsional)" />
                    <TextInput
                        id="archive_date_end"
                        type="date"
                        value={data.meeting_date_end}
                        min={data.meeting_date_start || undefined}
                        onChange={(e) => setData('meeting_date_end', e.target.value)}
                        className="mt-1 block w-full"
                    />
                    <InputError message={errors.meeting_date_end} className="mt-1" />
                </div>
            </div>

            <div className="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <InputLabel htmlFor="archive_start_time" value="Waktu Mulai (Opsional)" />
                    <TextInput
                        id="archive_start_time"
                        type="time"
                        value={data.start_time}
                        onChange={(e) => setData('start_time', e.target.value)}
                        className="mt-1 block w-full"
                    />
                    <InputError message={errors.start_time} className="mt-1" />
                </div>
                <div>
                    <InputLabel htmlFor="archive_end_time" value="Waktu Selesai (Opsional)" />
                    <TextInput
                        id="archive_end_time"
                        type="time"
                        value={data.end_time}
                        onChange={(e) => setData('end_time', e.target.value)}
                        className="mt-1 block w-full"
                    />
                    <InputError message={errors.end_time} className="mt-1" />
                </div>
            </div>
        </>
    );
}
