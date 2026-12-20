import { useState } from 'react';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Head, router } from '@inertiajs/react';
import Pagination from '@/Components/Pagination';
import MasterTabNav from '@/Components/MasterData/MasterTabNav';
import DispositionInstructionModal from '@/Components/MasterData/DispositionInstructionModal';
import { Plus, Search, Edit, Trash2, CheckSquare, CheckCircle2, XCircle } from 'lucide-react';

export default function Index({ instructions = { data: [], links: [] }, filters = {} }) {
    const [isModalOpen, setIsModalOpen] = useState(false);
    const [selectedInstruction, setSelectedInstruction] = useState(null);
    const [search, setSearch] = useState(filters.search || '');

    const handleSearch = (e) => {
        if (e.key === 'Enter') {
            router.get(
                route('disposition-instructions.index'),
                { search },
                { preserveState: true, replace: true }
            );
        }
    };

    const handleDelete = (inst) => {
        if (confirm(`Yakin ingin menghapus master instruksi disposisi '${inst.name}'?`)) {
            router.delete(route('disposition-instructions.destroy', inst.id));
        }
    };

    return (
        <AuthenticatedLayout
            header={
                <div className="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                    <div>
                        <h2 className="text-xl font-bold text-gray-900 leading-tight">Master Instruksi Disposisi</h2>
                        <p className="text-xs text-gray-500 mt-0.5">Kelola pilihan instruksi pimpinan Komisaris pada lembar disposisi PT Bumi Siak Pusako</p>
                    </div>
                    <button
                        onClick={() => { setSelectedInstruction(null); setIsModalOpen(true); }}
                        className="inline-flex items-center rounded-lg bg-[#194f2b] px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-[#123b20]"
                    >
                        <Plus className="me-1.5 h-4 w-4" />
                        Tambah Instruksi
                    </button>
                </div>
            }
        >
            <Head title="Master Instruksi Disposisi - SIAK PT BSP" />
            <MasterTabNav group="persuratan" />

            <div className="bg-white p-4 rounded-xl shadow-sm border border-gray-100 mb-6">
                <div className="relative max-w-md">
                    <Search className="absolute left-3 top-2.5 h-4 w-4 text-gray-400" />
                    <input
                        type="text"
                        value={search}
                        onChange={(e) => setSearch(e.target.value)}
                        onKeyDown={handleSearch}
                        placeholder="Cari nama instruksi atau keterangan..."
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
                                <th className="px-6 py-3.5">Nama Instruksi</th>
                                <th className="px-6 py-3.5">Keterangan / Maksud Arahan</th>
                                <th className="px-6 py-3.5 text-center w-24">Urutan</th>
                                <th className="px-6 py-3.5 text-center w-36">Status</th>
                            </tr>
                        </thead>
                        <tbody className="divide-y divide-gray-100 bg-white">
                            {instructions.data.length === 0 ? (
                                <tr>
                                    <td colSpan="5" className="py-12 text-center text-gray-400">
                                        <CheckSquare className="mx-auto h-8 w-8 text-gray-300 mb-2" />
                                        Belum ada instruksi disposisi tercatat
                                    </td>
                                </tr>
                            ) : (
                                instructions.data.map((inst) => (
                                    <tr key={inst.id} className="hover:bg-slate-50/80 transition-colors">
                                        <td className="px-6 py-4 whitespace-nowrap text-center">
                                            <div className="inline-flex items-center space-x-1.5">
                                                <button
                                                    onClick={() => { setSelectedInstruction(inst); setIsModalOpen(true); }}
                                                    className="p-1.5 text-blue-600 hover:bg-blue-50 rounded-lg"
                                                    title="Ubah Instruksi"
                                                >
                                                    <Edit className="h-4 w-4" />
                                                </button>
                                                <button
                                                    onClick={() => handleDelete(inst)}
                                                    className="p-1.5 text-red-600 hover:bg-red-50 rounded-lg"
                                                    title="Hapus Instruksi"
                                                >
                                                    <Trash2 className="h-4 w-4" />
                                                </button>
                                            </div>
                                        </td>
                                        <td className="px-6 py-4 whitespace-nowrap">
                                            <span className="font-semibold text-gray-900">{inst.name}</span>
                                        </td>
                                        <td className="px-6 py-4 text-xs text-gray-600">
                                            {inst.description || <span className="italic text-gray-400">-</span>}
                                        </td>
                                        <td className="px-6 py-4 whitespace-nowrap text-center text-xs font-mono text-gray-500">
                                            {inst.order_index}
                                        </td>
                                        <td className="px-6 py-4 whitespace-nowrap text-center">
                                            {inst.is_active ? (
                                                <span className="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium bg-emerald-50 text-emerald-700">
                                                    <CheckCircle2 className="h-3.5 w-3.5 me-1 text-emerald-600" />
                                                    Aktif
                                                </span>
                                            ) : (
                                                <span className="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium bg-red-50 text-red-700">
                                                    <XCircle className="h-3.5 w-3.5 me-1 text-red-600" />
                                                    Nonaktif
                                                </span>
                                            )}
                                        </td>
                                    </tr>
                                ))
                            )}
                        </tbody>
                    </table>
                </div>
                <Pagination links={instructions.links} />
            </div>

            <DispositionInstructionModal
                isOpen={isModalOpen}
                onClose={() => setIsModalOpen(false)}
                instruction={selectedInstruction}
            />
        </AuthenticatedLayout>
    );
}

