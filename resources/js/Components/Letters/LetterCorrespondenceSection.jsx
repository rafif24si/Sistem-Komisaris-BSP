import InputError from '@/Components/InputError';
import InputLabel from '@/Components/InputLabel';
import TextInput from '@/Components/TextInput';
import DepartmentMultiSelect from '@/Components/Letters/DepartmentMultiSelect';
import { Users } from 'lucide-react';

export default function LetterCorrespondenceSection({
    data,
    setData,
    errors,
    departments = [],
    employees = [],
}) {
    const isIncoming = data.direction === 'incoming';
    const isOutgoing = data.direction === 'outgoing';
    const isCc = data.direction === 'cc';
    const isInternal = data.scope === 'internal';

    const handleSelectSenderDepartment = (deptId) => {
        const dept = departments.find((d) => String(d.id) === String(deptId));
        setData({
            ...data,
            sender_department_id: deptId,
            sender: dept ? `${dept.code} - ${dept.name}` : '',
        });
    };

    const handleSelectEmployee = (employeeId) => {
        const emp = employees.find((e) => String(e.id) === String(employeeId));
        if (!emp) return;
        const recipientText = emp.position && !emp.name.includes(emp.position) && !emp.name.includes('(')
            ? `${emp.name} (${emp.position})`
            : emp.name;
        const currentIds = (data.department_ids || []).map(Number);
        const nextIds = emp.department_id && !currentIds.includes(Number(emp.department_id))
            ? [...currentIds, Number(emp.department_id)]
            : currentIds;
        setData({
            ...data,
            recipient: recipientText,
            department_ids: nextIds,
            recipient_department_id: emp.department_id || data.recipient_department_id,
        });
    };

    return (
        <div className="bg-slate-50/80 p-4 rounded-xl border border-slate-200 space-y-3.5">
            <div className="flex flex-wrap items-center justify-between gap-2 border-b border-slate-200/80 pb-2">
                <div className="flex items-center space-x-1.5 text-xs font-bold text-slate-800">
                    <Users className="w-3.5 h-3.5 text-emerald-700" />
                    <span>
                        {isIncoming
                            ? 'Asal Pengirim & PIC Surat Masuk'
                            : isCc
                                ? 'Pengirim & Tujuan Asli Surat Tembusan'
                                : isInternal
                                    ? 'Tujuan Surat Keluar Internal'
                                    : 'Tujuan Surat Keluar Eksternal'}
                    </span>
                </div>
                {isOutgoing && (
                    <span className="text-[11px] font-medium text-emerald-800 bg-emerald-50 border border-emerald-200 px-2 py-0.5 rounded">
                        Pengirim: Komisaris PT Bumi Siak Pusako
                    </span>
                )}
            </div>

            {(isIncoming || isCc) && isInternal && (
                <div className="grid grid-cols-1 md:grid-cols-2 gap-3">
                    <div>
                        <InputLabel htmlFor="sender_department_id" value="Asal Pengirim (Departemen Asal)" />
                        <select
                            id="sender_department_id"
                            value={data.sender_department_id}
                            onChange={(e) => handleSelectSenderDepartment(e.target.value)}
                            className="mt-1 block w-full rounded-lg border-gray-300 bg-white text-xs sm:text-sm focus:border-emerald-600 focus:ring-emerald-600"
                            required
                        >
                            <option value="">-- Pilih Departemen Asal --</option>
                            {departments.map((dept) => (
                                <option key={dept.id} value={dept.id}>{dept.code} - {dept.name}</option>
                            ))}
                        </select>
                        <InputError message={errors.sender_department_id || errors.sender} className="mt-1" />
                    </div>
                    <div>
                        <InputLabel htmlFor="sender_pic" value="PIC Pengirim" />
                        <TextInput
                            id="sender_pic"
                            value={data.sender_pic}
                            placeholder="Contoh: Manajer EA / TM / TL"
                            className="mt-1 block w-full bg-white text-xs sm:text-sm"
                            onChange={(e) => setData('sender_pic', e.target.value)}
                        />
                        <InputError message={errors.sender_pic} className="mt-1" />
                    </div>
                </div>
            )}

            {(isIncoming || isCc) && !isInternal && (
                <div className="grid grid-cols-1 md:grid-cols-2 gap-3">
                    <div>
                        <InputLabel htmlFor="sender" value="Instansi Pengirim" />
                        <TextInput
                            id="sender"
                            value={data.sender}
                            placeholder="Contoh: Pemerintah Kabupaten Siak / SKK Migas"
                            className="mt-1 block w-full bg-white text-xs sm:text-sm"
                            onChange={(e) => setData('sender', e.target.value)}
                            required
                        />
                        <InputError message={errors.sender} className="mt-1" />
                    </div>
                    <div>
                        <InputLabel htmlFor="sender_pic" value="PIC Pengirim" />
                        <TextInput
                            id="sender_pic"
                            value={data.sender_pic}
                            placeholder="Contoh: Kepala Dinas / Sekretaris Daerah"
                            className="mt-1 block w-full bg-white text-xs sm:text-sm"
                            onChange={(e) => setData('sender_pic', e.target.value)}
                        />
                        <InputError message={errors.sender_pic} className="mt-1" />
                    </div>
                </div>
            )}

            {isCc && (
                <div className="pt-2 border-t border-slate-200/80">
                    <span className="block text-[11px] font-bold uppercase tracking-wider text-slate-600 mb-2">
                        Tujuan Asli Surat (Arsip Tembusan untuk Komisaris)
                    </span>
                    <div className="grid grid-cols-1 md:grid-cols-2 gap-3">
                        <div>
                            <InputLabel htmlFor="recipient_department_id" value="Departemen Tujuan" />
                            <select
                                id="recipient_department_id"
                                value={data.recipient_department_id}
                                onChange={(e) => setData('recipient_department_id', e.target.value)}
                                className="mt-1 block w-full rounded-lg border-gray-300 bg-white text-xs sm:text-sm focus:border-emerald-600 focus:ring-emerald-600"
                                required
                            >
                                <option value="">-- Pilih Departemen Tujuan --</option>
                                {departments.map((dept) => (
                                    <option key={dept.id} value={dept.id}>{dept.code} - {dept.name}</option>
                                ))}
                            </select>
                            <InputError message={errors.recipient_department_id} className="mt-1" />
                        </div>
                        <div>
                            <InputLabel htmlFor="recipient" value="Pejabat Tujuan" />
                            <TextInput
                                id="recipient"
                                value={data.recipient}
                                placeholder="Contoh: Pak Robi / Robi Junipa, S.T."
                                className="mt-1 block w-full bg-white text-xs sm:text-sm"
                                onChange={(e) => setData('recipient', e.target.value)}
                            />
                            <InputError message={errors.recipient} className="mt-1" />
                        </div>
                    </div>
                </div>
            )}

            {isOutgoing && isInternal && (
                <>
                    <div>
                        <InputLabel value="Departemen Tujuan (Pilihan Ganda — Bisa Lebih Dari Satu)" />
                        <div className="mt-1">
                            <DepartmentMultiSelect
                                departments={departments}
                                selectedIds={data.department_ids}
                                onChange={(ids) => setData({ ...data, department_ids: ids, recipient_department_id: ids[0] || '' })}
                            />
                        </div>
                        <InputError message={errors.department_ids || errors['department_ids.0']} className="mt-1" />
                    </div>
                    <div>
                        <div className="flex flex-wrap items-center justify-between gap-1 mb-1">
                            <InputLabel htmlFor="recipient" value="Tujuan Surat (Kepada Yth.)" />
                            {employees.length > 0 && (
                                <select
                                    onChange={(e) => { handleSelectEmployee(e.target.value); e.target.value = ''; }}
                                    defaultValue=""
                                    className="text-[11px] text-emerald-800 bg-white border border-emerald-200 rounded px-2 py-0.5"
                                >
                                    <option value="" disabled>Pilih dari Master Pegawai...</option>
                                    {employees.map((emp) => (
                                        <option key={emp.id} value={emp.id}>{emp.name}</option>
                                    ))}
                                </select>
                            )}
                        </div>
                        <TextInput id="recipient" value={data.recipient} placeholder="Contoh: Robi Junipa, S.T. (Direktur)" className="mt-1 block w-full bg-white text-xs sm:text-sm" onChange={(e) => setData('recipient', e.target.value)} required />
                        <InputError message={errors.recipient} className="mt-1" />
                    </div>
                    <div>
                        <InputLabel htmlFor="recipient_pic" value="PIC Penerima (Penerima Fisik Surat di Lapangan)" />
                        <TextInput id="recipient_pic" value={data.recipient_pic} placeholder="Contoh: Ega (Sekretaris Direktur) — isi sama jika diterima langsung" className="mt-1 block w-full bg-white text-xs sm:text-sm" onChange={(e) => setData('recipient_pic', e.target.value)} />
                        <InputError message={errors.recipient_pic} className="mt-1" />
                    </div>
                </>
            )}

            {isOutgoing && !isInternal && (
                <>
                    <div>
                        <InputLabel htmlFor="recipient_institution" value="Instansi Tujuan" />
                        <TextInput id="recipient_institution" value={data.recipient_institution} placeholder="Contoh: Pemerintah Kabupaten Siak" className="mt-1 block w-full bg-white text-xs sm:text-sm" onChange={(e) => setData('recipient_institution', e.target.value)} required />
                        <InputError message={errors.recipient_institution} className="mt-1" />
                    </div>
                    <div>
                        <InputLabel htmlFor="recipient" value="Tujuan Surat (Kepada Yth.)" />
                        <TextInput id="recipient" value={data.recipient} placeholder="Contoh: Bupati Siak" className="mt-1 block w-full bg-white text-xs sm:text-sm" onChange={(e) => setData('recipient', e.target.value)} required />
                        <InputError message={errors.recipient} className="mt-1" />
                    </div>
                    <div>
                        <InputLabel htmlFor="recipient_pic" value="PIC Penerima (Penerima Fisik Surat di Lapangan)" />
                        <TextInput id="recipient_pic" value={data.recipient_pic} placeholder="Contoh: Staf Protokol / Sekretaris — isi sama jika diterima langsung" className="mt-1 block w-full bg-white text-xs sm:text-sm" onChange={(e) => setData('recipient_pic', e.target.value)} />
                        <InputError message={errors.recipient_pic} className="mt-1" />
                    </div>
                </>
            )}
        </div>
    );
}
