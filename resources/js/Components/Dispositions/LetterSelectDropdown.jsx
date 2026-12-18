import { useEffect, useMemo, useRef, useState } from 'react';
import { ChevronDown, Check, Search, FileText } from 'lucide-react';

const getDirectionLabel = (dir) => {
    if (dir === 'incoming') return 'Masuk';
    if (dir === 'cc') return 'Tembusan';
    return 'Keluar';
};

const getBadgeStyle = (dir) => {
    if (dir === 'incoming') return 'bg-blue-50 text-blue-700 border-blue-200';
    if (dir === 'cc') return 'bg-indigo-50 text-indigo-700 border-indigo-200';
    return 'bg-emerald-50 text-emerald-800 border-emerald-200';
};

const getPartyLabel = (letter) => {
    if (!letter) return '';
    return letter.direction === 'outgoing'
        ? (letter.recipient_institution || letter.recipient || letter.sender || '')
        : (letter.sender || '');
};

export default function LetterSelectDropdown({
    letters = [],
    currentLetter = null,
    value = '',
    onChange,
    disabled = false,
}) {
    const [open, setOpen] = useState(false);
    const [query, setQuery] = useState('');
    const containerRef = useRef(null);

    const options = useMemo(() => {
        if (currentLetter && !letters.some((l) => Number(l.id) === Number(currentLetter.id))) {
            return [currentLetter, ...letters];
        }
        return letters;
    }, [letters, currentLetter]);

    const selected = useMemo(
        () => options.find((l) => String(l.id) === String(value)) || null,
        [options, value]
    );

    const filtered = useMemo(() => {
        const q = query.trim().toLowerCase();
        if (!q) return options;
        return options.filter((l) => {
            const scope = l.scope === 'internal' ? 'internal' : 'eksternal';
            const dir = getDirectionLabel(l.direction).toLowerCase();
            const party = getPartyLabel(l).toLowerCase();
            return (
                String(l.letter_number || '').toLowerCase().includes(q)
                || String(l.subject || '').toLowerCase().includes(q)
                || party.includes(q)
                || scope.includes(q)
                || dir.includes(q)
            );
        });
    }, [options, query]);

    useEffect(() => {
        const handleOutside = (e) => {
            if (containerRef.current && !containerRef.current.contains(e.target)) {
                setOpen(false);
            }
        };
        const handleEsc = (e) => {
            if (e.key === 'Escape') setOpen(false);
        };
        document.addEventListener('mousedown', handleOutside);
        document.addEventListener('keydown', handleEsc);
        return () => {
            document.removeEventListener('mousedown', handleOutside);
            document.removeEventListener('keydown', handleEsc);
        };
    }, []);

    useEffect(() => {
        if (!open) setQuery('');
    }, [open]);

    const isEmpty = options.length === 0;

    return (
        <div ref={containerRef} className="relative mt-1 w-full">
            <button
                type="button"
                disabled={disabled || isEmpty}
                onClick={() => setOpen((prev) => !prev)}
                className={`w-full flex items-center justify-between gap-2 rounded-lg border px-3 py-2.5 text-left text-sm shadow-2xs transition-colors ${
                    disabled || isEmpty
                        ? 'bg-gray-100 border-gray-200 text-gray-500 cursor-not-allowed'
                        : open
                            ? 'bg-white border-emerald-600 ring-2 ring-emerald-600/20'
                            : 'bg-white border-gray-300 hover:border-gray-400'
                }`}
            >
                <div className="min-w-0 flex-1">
                    {selected ? (
                        <div className="min-w-0">
                            <div className="flex items-center gap-1.5 flex-wrap">
                                <span className={`inline-flex items-center px-1.5 py-0.5 rounded text-[10px] font-semibold border shrink-0 ${getBadgeStyle(selected.direction)}`}>
                                    {selected.scope === 'internal' ? 'Internal' : 'Eksternal'} • {getDirectionLabel(selected.direction)}
                                </span>
                                <span className="font-mono text-xs font-bold text-gray-900 truncate">
                                    {selected.letter_number}
                                </span>
                            </div>
                            <p className="mt-0.5 text-xs text-gray-600 truncate">
                                {selected.subject}
                            </p>
                        </div>
                    ) : (
                        <span className="text-xs text-gray-500">
                            {isEmpty ? 'Semua surat tercatat sudah memiliki disposisi' : '-- Pilih Surat yang Belum Didisposisikan --'}
                        </span>
                    )}
                </div>
                <ChevronDown className={`h-4 w-4 shrink-0 text-gray-400 transition-transform ${open ? 'rotate-180 text-emerald-700' : ''}`} />
            </button>

            {open && !disabled && !isEmpty && (
                <div className="absolute left-0 right-0 z-30 mt-1.5 rounded-xl border border-gray-200 bg-white shadow-xl overflow-hidden">
                    <div className="p-2 border-b border-gray-100 bg-slate-50">
                        <div className="relative">
                            <Search className="h-3.5 w-3.5 text-gray-400 absolute left-2.5 top-2.5" />
                            <input
                                type="text"
                                value={query}
                                onChange={(e) => setQuery(e.target.value)}
                                placeholder="Cari nomor surat, perihal, atau pengirim..."
                                className="w-full pl-8 pr-3 py-1.5 text-xs rounded-lg border-gray-300 focus:border-emerald-600 focus:ring-emerald-600"
                                autoFocus
                            />
                        </div>
                    </div>

                    <div className="max-h-60 overflow-y-auto divide-y divide-gray-100">
                        {filtered.length === 0 ? (
                            <div className="px-4 py-6 text-center text-xs text-gray-400">
                                <FileText className="h-5 w-5 mx-auto mb-1 text-gray-300" />
                                Surat tidak ditemukan
                            </div>
                        ) : (
                            filtered.map((letter) => {
                                const isSelected = String(letter.id) === String(value);
                                const party = getPartyLabel(letter);
                                return (
                                    <button
                                        key={letter.id}
                                        type="button"
                                        onClick={() => {
                                            onChange(letter.id);
                                            setOpen(false);
                                        }}
                                        className={`w-full px-3 py-2.5 text-left transition-colors flex items-start justify-between gap-2 ${
                                            isSelected ? 'bg-emerald-50/80' : 'hover:bg-slate-50'
                                        }`}
                                    >
                                        <div className="min-w-0 flex-1 space-y-0.5">
                                            <div className="flex items-center gap-1.5 flex-wrap">
                                                <span className={`inline-flex items-center px-1.5 py-0.5 rounded text-[10px] font-semibold border ${getBadgeStyle(letter.direction)}`}>
                                                    {letter.scope === 'internal' ? 'Internal' : 'Eksternal'} • {getDirectionLabel(letter.direction)}
                                                </span>
                                                <span className="font-mono text-xs font-bold text-gray-900 break-all">
                                                    {letter.letter_number}
                                                </span>
                                            </div>
                                            <p className="text-xs font-medium text-gray-800 leading-snug break-words">
                                                {letter.subject}
                                            </p>
                                            {party && (
                                                <p className="text-[11px] text-gray-500 break-words">
                                                    {letter.direction === 'outgoing' ? 'Tujuan: ' : 'Dari: '}
                                                    {party}
                                                </p>
                                            )}
                                        </div>
                                        {isSelected && <Check className="h-4 w-4 shrink-0 text-[#194f2b] mt-0.5" />}
                                    </button>
                                );
                            })
                        )}
                    </div>
                </div>
            )}
        </div>
    );
}
