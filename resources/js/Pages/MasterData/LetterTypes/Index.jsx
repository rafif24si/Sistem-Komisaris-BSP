import { useState } from 'react';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Head, router } from '@inertiajs/react';
import Pagination from '@/Components/Pagination';
import MasterTabNav from '@/Components/MasterData/MasterTabNav';
import LetterTypeModal from '@/Components/MasterData/LetterTypeModal';
import { Plus, Search, Edit, Trash2, Mail, CheckCircle2, XCircle } from 'lucide-react';

export default function Index({ letterTypes = { data: [], links: [] }, filters = {} }) {
    const [isModalOpen, setIsModalOpen] = useState(false);
    const [selected, setSelected] = useState(null);
    const [search, setSearch] = useState(filters.search || '');

    const handleSearch = (e) => {
        if (e.key === 'Enter') {
            router.get(route('letter-types.index'), { search }, { preserveState: true, replace: true });
        }
    };

    const handleDelete = (item) => {
        if (confirm(`Yakin ingin menghapus jenis surat '${item.name}'?`)) {
            router.delete(route('letter-types.destroy', item.id));
        }
    };

    return (
        <AuthenticatedLayout
            header={
                <div className="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                    <div>
                        <h2 className="text-xl font-bold text-gray-900 leading-tight">Master Persuratan &amp; Dokumen</h2>
                        <p className="text-xs text-gray-500 mt-0.5">Kelola referensi jenis surat resmi Komisaris pada SIAK PT Bumi Siak Pusako</p>
                    </div>
                    <button
                        onClick={() => { setSelected(null); setIsModalOpen(true); }}
                        className="inline-flex items-center rounded-lg bg-[#194f2b] px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-[#123b20]"
                    >
                        <Plus className="me-1.5 h-4 w-4" />
                        Tambah Jenis Surat
                    </button>
                </div>
            }
        >
            <Head title="Master Jenis Surat - SIAK PT BSP" />
            <MasterTabNav group="persuratan" />

            <div className="bg-white p-4 rounded-xl shadow-sm border border-gray-100 mb-5">
                <div className="relative max-w-md">
                    <Search className="absolute left-3 top-2.5 h-4 w-4 text-gray-400" />
                    <input
                        type="text"
                        value={search}
                        onChange={(e) => setSearch(e.target.value)}
                        onKeyDown={handleSearch}
                        placeholder="Cari kode atau nama jenis surat..."
                        className="w-full pl-9 rounded-lg border-gray-300 text-sm focus:border-emerald-600 focus:ring-emerald-600"
                    />
                </div>
            </div>

            <div className="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
                <div className="overflow-x-auto">
                    <table className="min-w-full divide-y divide-gray-200 text-left text-sm">
                        <thead className="bg-slate-50 text-xs uppercase font-semibold text-gray-600">
                            <tr>
                                <th className="px-6 py-3.5 text-center w-28">Aksi</th>
                                <th className="px-6 py-3.5 w-32">Kode</th>
                                <th className="px-6 py-3.5">Nama Jenis Surat</th>
                                <th className="px-6 py-3.5">Keterangan</th>
                                <th className="px-6 py-3.5 text-center w-32">Status</th>
                            </tr>
                        </thead>
                        <tbody className="divide-y divide-gray-100 bg-white">
                            {letterTypes.data.length === 0 ? (
                                <tr>
                                    <td colSpan="5" className="py-12 text-center text-gray-400">
                                        <Mail className="mx-auto h-8 w-8 text-gray-300 mb-2" />
                                        Belum ada data jenis surat tercatat
                                    </td>
                                </tr>
                            ) : (
                                letterTypes.data.map((item) => (
                                    <tr key={item.id} className="hover:bg-slate-50/80">
                                        <td className="px-6 py-4 text-center whitespace-nowrap">
                                            <div className="inline-flex items-center space-x-1.5">
                                                <button onClick={() => { setSelected(item); setIsModalOpen(true); }} className="p-1.5 text-blue-600 hover:bg-blue-50 rounded-lg" title="Ubah">
                                                    <Edit className="h-4 w-4" />
                                                </button>
                                                <button onClick={() => handleDelete(item)} className="p-1.5 text-red-600 hover:bg-red-50 rounded-lg" title="Hapus">
                                                    <Trash2 className="h-4 w-4" />
                                                </button>
                                            </div>
                                        </td>
                                        <td className="px-6 py-4 font-mono font-bold text-xs text-emerald-950">{item.code}</td>
                                        <td className="px-6 py-4 font-semibold text-gray-900">{item.name}</td>
                                        <td className="px-6 py-4 text-xs text-gray-500">{item.description || '-'}</td>
                                        <td className="px-6 py-4 text-center">
                                            {item.is_active ? (
                                                <span className="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-emerald-100 text-emerald-800">
                                                    <CheckCircle2 className="h-3.5 w-3.5 me-1" /> Aktif
                                                </span>
                                            ) : (
                                                <span className="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-gray-100 text-gray-600">
                                                    <XCircle className="h-3.5 w-3.5 me-1" /> Nonaktif
                                                </span>
                                            )}
                                        </td>
                                    </tr>
                                ))
                            )}
                        </tbody>
                    </table>
                </div>
                <Pagination links={letterTypes.links} />
            </div>

            <LetterTypeModal isOpen={isModalOpen} onClose={() => setIsModalOpen(false)} letterType={selected} />
        </AuthenticatedLayout>
    );
}
