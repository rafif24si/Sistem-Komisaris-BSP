import { useState } from 'react';
import { Check, Search, X } from 'lucide-react';

export default function DepartmentMultiSelect({ departments = [], selectedIds = [], onChange }) {
    const [query, setQuery] = useState('');
    const normalizedSelected = (selectedIds || []).map((id) => Number(id));

    const toggleDept = (deptId) => {
        const numId = Number(deptId);
        if (normalizedSelected.includes(numId)) {
            onChange(normalizedSelected.filter((id) => id !== numId));
        } else {
            onChange([...normalizedSelected, numId]);
        }
    };

    const filtered = departments.filter((d) => {
        const q = query.trim().toLowerCase();
        if (!q) return true;
        return `${d.code} ${d.name}`.toLowerCase().includes(q);
    });

    const selectedObjects = departments.filter((d) => normalizedSelected.includes(Number(d.id)));

    return (
        <div className="space-y-2">
            {selectedObjects.length > 0 && (
                <div className="flex flex-wrap gap-1.5">
                    {selectedObjects.map((dept) => (
                        <span
                            key={dept.id}
                            className="inline-flex items-center gap-1 rounded-full bg-emerald-100 px-2.5 py-0.5 text-[11px] font-semibold text-emerald-900"
                        >
                            {dept.code} - {dept.name}
                            <button
                                type="button"
                                onClick={() => toggleDept(dept.id)}
                                className="text-emerald-700 hover:text-red-600"
                                title="Hapus pilihan"
                            >
                                <X className="h-3 w-3" />
                            </button>
                        </span>
                    ))}
                </div>
            )}

            <div className="rounded-lg border border-gray-300 bg-white overflow-hidden">
                <div className="relative border-b border-gray-200 px-2.5 py-1.5">
                    <Search className="h-3.5 w-3.5 text-gray-400 absolute left-2.5 top-2.5" />
                    <input
                        type="text"
                        value={query}
                        onChange={(e) => setQuery(e.target.value)}
                        placeholder="Cari departemen tujuan (bisa pilih lebih dari satu)..."
                        className="w-full border-0 ps-6 py-0.5 text-xs focus:ring-0"
                    />
                </div>
                <div className="max-h-36 overflow-y-auto divide-y divide-gray-100">
                    {filtered.map((dept) => {
                        const checked = normalizedSelected.includes(Number(dept.id));
                        return (
                            <button
                                key={dept.id}
                                type="button"
                                onClick={() => toggleDept(dept.id)}
                                className={`w-full flex items-center justify-between px-3 py-1.5 text-left text-xs transition-colors ${
                                    checked ? 'bg-emerald-50 text-emerald-900 font-semibold' : 'hover:bg-slate-50 text-gray-700'
                                }`}
                            >
                                <span>{dept.code} - {dept.name}</span>
                                <span className={`h-4 w-4 rounded flex items-center justify-center border ${
                                    checked ? 'bg-[#194f2b] border-[#194f2b] text-white' : 'border-gray-300'
                                }`}>
                                    {checked && <Check className="h-3 w-3" />}
                                </span>
                            </button>
                        );
                    })}
                    {filtered.length === 0 && (
                        <div className="px-3 py-2 text-xs text-gray-400 italic">Departemen tidak ditemukan.</div>
                    )}
                </div>
            </div>
            <p className="text-[11px] text-gray-500">
                Terpilih: <span className="font-semibold text-emerald-800">{selectedObjects.length}</span> departemen tujuan.
            </p>
        </div>
    );
}
