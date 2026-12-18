import { useEffect, useRef, useState } from 'react';
import InputError from '@/Components/InputError';
import InputLabel from '@/Components/InputLabel';
import { Search, X, Users, Check, ChevronDown } from 'lucide-react';

export default function RecipientMultiSelect({
    staffUsers = [],
    existingRecipients = [],
    selectedIds = [],
    onChange,
    error,
}) {
    const [isOpen, setIsOpen] = useState(false);
    const [search, setSearch] = useState('');
    const dropdownRef = useRef(null);

    useEffect(() => {
        const handleClickOutside = (event) => {
            if (dropdownRef.current && !dropdownRef.current.contains(event.target)) {
                setIsOpen(false);
            }
        };
        document.addEventListener('mousedown', handleClickOutside);
        return () => document.removeEventListener('mousedown', handleClickOutside);
    }, []);

    const normalizedIds = selectedIds.map((id) => Number(id));

    const toggleUser = (userId) => {
        const numId = Number(userId);
        if (normalizedIds.includes(numId)) {
            onChange(normalizedIds.filter((id) => id !== numId));
        } else {
            onChange([...normalizedIds, numId]);
        }
    };

    const roleDisplay = {
        super_admin: 'Super Admin',
        manager_spi: 'Manager',
        auditor: 'Sekretariat',
        auditee: 'PIC Dept',
    };

    const userLookup = new Map();
    staffUsers.forEach((u) => userLookup.set(Number(u.id), u));
    existingRecipients.forEach((r) => {
        const uid = Number(r.user_id || r.user?.id);
        if (uid && !userLookup.has(uid) && r.user) {
            userLookup.set(uid, r.user);
        }
    });

    const selectedUsers = normalizedIds
        .map((id) => userLookup.get(id))
        .filter(Boolean);

    const filteredUsers = staffUsers.filter((u) => {
        const q = search.toLowerCase().trim();
        if (!q) return true;
        return (
            (u.name || '').toLowerCase().includes(q) ||
            (u.position || '').toLowerCase().includes(q) ||
            (u.role_label || '').toLowerCase().includes(q) ||
            (u.role || '').toLowerCase().includes(q) ||
            (u.department?.name || '').toLowerCase().includes(q) ||
            (u.department?.code || '').toLowerCase().includes(q)
        );
    });

    const triggerSummary =
        selectedUsers.length === 0
            ? 'Pilih penerima disposisi (bisa pilih lebih dari 1)...'
            : selectedUsers.length === 1
              ? selectedUsers[0].name
              : `${selectedUsers.length} penerima dipilih — klik untuk tambah / ubah`;

    return (
        <div ref={dropdownRef}>
            <div className="flex items-center justify-between mb-1">
                <InputLabel value="Diteruskan Kepada Yth. (Mendukung 10+ Penerima)" />
                <div className="flex items-center gap-2">
                    <span className="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-800">
                        <Users className="w-3 h-3 me-1" />
                        {normalizedIds.length} dipilih
                    </span>
                    {normalizedIds.length > 0 && (
                        <button
                            type="button"
                            onClick={() => onChange([])}
                            className="text-[11px] font-medium text-rose-600 hover:text-rose-800"
                        >
                            Kosongkan
                        </button>
                    )}
                </div>
            </div>

            <button
                type="button"
                onClick={() => setIsOpen((prev) => !prev)}
                className={`w-full flex items-center justify-between px-3 py-2.5 text-left text-sm rounded-lg border bg-white transition-colors ${
                    isOpen
                        ? 'border-[#194f2b] ring-2 ring-emerald-500/20'
                        : 'border-gray-300 hover:border-gray-400'
                }`}
            >
                <span className={`truncate ${selectedUsers.length === 0 ? 'text-gray-400' : 'text-gray-900 font-medium'}`}>
                    {triggerSummary}
                </span>
                <ChevronDown
                    className={`w-4 h-4 text-gray-500 shrink-0 ms-2 transition-transform duration-150 ${
                        isOpen ? 'rotate-180 text-[#194f2b]' : ''
                    }`}
                />
            </button>

            {isOpen && (
                <div className="mt-1.5 rounded-xl border border-gray-200 bg-white shadow-lg overflow-hidden">
                    <div className="flex items-center border-b border-gray-200 bg-slate-50/90 px-2.5 py-1.5 gap-2">
                        <div className="relative flex-1">
                            <Search className="w-3.5 h-3.5 text-gray-400 absolute left-2 top-2" />
                            <input
                                type="text"
                                autoFocus
                                value={search}
                                onChange={(e) => setSearch(e.target.value)}
                                placeholder="Cari nama, peran RBAC, atau departemen..."
                                className="w-full pl-7 pr-2 py-1 text-xs bg-white border border-gray-200 rounded-md focus:border-emerald-600 focus:ring-0"
                            />
                        </div>
                        <button
                            type="button"
                            onClick={() => setIsOpen(false)}
                            className="px-2.5 py-1 text-[11px] font-semibold text-white bg-[#194f2b] rounded-md hover:bg-[#123b20] shrink-0"
                        >
                            Selesai
                        </button>
                    </div>
                    <div className="max-h-48 overflow-y-auto divide-y divide-gray-100">
                        {filteredUsers.length === 0 ? (
                            <p className="py-4 text-center text-xs text-gray-400 italic">
                                Tidak ada akun penerima berhak akses disposisi yang cocok.
                            </p>
                        ) : (
                            filteredUsers.map((u) => {
                                const checked = normalizedIds.includes(Number(u.id));
                                return (
                                    <button
                                        key={u.id}
                                        type="button"
                                        onClick={() => toggleUser(u.id)}
                                        className={`w-full flex items-center justify-between px-3 py-2 text-left text-xs transition-colors ${
                                            checked
                                                ? 'bg-emerald-50/90 text-emerald-950 font-semibold'
                                                : 'hover:bg-slate-50 text-gray-700'
                                        }`}
                                    >
                                        <div className="flex items-center space-x-2.5 min-w-0">
                                            <span
                                                className={`flex h-4 w-4 shrink-0 items-center justify-center rounded border ${
                                                    checked
                                                        ? 'bg-[#194f2b] border-[#194f2b] text-white'
                                                        : 'border-gray-300 bg-white'
                                                }`}
                                            >
                                                {checked && <Check className="w-3 h-3" />}
                                            </span>
                                            <div className="min-w-0">
                                                <div className="truncate">{u.name}</div>
                                                {u.position && (
                                                    <div className="text-[10px] text-gray-400 font-normal truncate">
                                                        {u.position}
                                                    </div>
                                                )}
                                            </div>
                                        </div>
                                        <span className="text-[10px] text-gray-500 shrink-0 ms-2">
                                            {u.role_label || roleDisplay[u.role] || u.role}
                                            {u.department?.code ? ` • ${u.department.code}` : ''}
                                        </span>
                                    </button>
                                );
                            })
                        )}
                    </div>
                </div>
            )}

            {selectedUsers.length > 0 && (
                <div className="flex flex-wrap gap-1.5 mt-2 p-2 max-h-32 overflow-y-auto bg-emerald-50/70 rounded-lg border border-emerald-200">
                    {selectedUsers.map((u) => (
                        <span
                            key={u.id}
                            className="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-[11px] font-semibold bg-white text-emerald-900 border border-emerald-300 shadow-2xs"
                        >
                            {u.name}
                            {u.department?.code ? ` (${u.department.code})` : ''}
                            <button
                                type="button"
                                onClick={() => toggleUser(u.id)}
                                className="text-emerald-600 hover:text-rose-600"
                                title="Hapus penerima"
                            >
                                <X className="w-3 h-3" />
                            </button>
                        </span>
                    ))}
                </div>
            )}

            <InputError message={error} className="mt-1" />
        </div>
    );
}
