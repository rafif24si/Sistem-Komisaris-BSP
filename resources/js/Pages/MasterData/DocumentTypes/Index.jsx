import { useState } from 'react';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Head, router } from '@inertiajs/react';
import Pagination from '@/Components/Pagination';
import MasterTabNav from '@/Components/MasterData/MasterTabNav';
import DocumentTypeModal from '@/Components/MasterData/DocumentTypeModal';
import { Plus, Search, Edit, Trash2, Layers, CheckCircle2, XCircle } from 'lucide-react';

export default function Index({ documentTypes = { data: [], links: [] }, filters = {} }) {
    const [isModalOpen, setIsModalOpen] = useState(false);
    const [selectedType, setSelectedType] = useState(null);
    const [search, setSearch] = useState(filters.search || '');

    const handleSearch = (e) => {
        if (e.key === 'Enter') {
            router.get(
                route('document-types.index'),
                { search },
                { preserveState: true, replace: true }
            );
        }
    };

    const handleDelete = (docType) => {
        if (confirm(`Yakin ingin menghapus master tipe dokumen '${docType.code} - ${docType.name}'?`)) {
            router.delete(route('document-types.destroy', docType.id));
        }
    };

    return (
        <AuthenticatedLayout
            header={
                <div className="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                    <div>
                        <h2 className="text-xl font-bold text-gray-900 leading-tight">Master Tipe Dokumen</h2>
                        <p className="text-xs text-gray-500 mt-0.5">Kelola referensi tipe dokumen master (SOP, Manual, WI, Formulir) PT Bumi Siak Pusako</p>
                    </div>
                    <button
                        onClick={() => { setSelectedType(null); setIsModalOpen(true); }}
                        className="inline-flex items-center rounded-lg bg-[#194f2b] px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-[#123b20]"
                    >
                        <Plus className="me-1.5 h-4 w-4" />
                        Tambah Tipe Dokumen
                    </button>
                </div>
            }
        >
            <Head title="Master Tipe Dokumen - SIAK PT BSP" />
            <MasterTabNav group="persuratan" />

            <div className="bg-white p-4 rounded-xl shadow-sm border border-gray-100 mb-6">
                <div className="relative max-w-md">
                    <Search className="absolute left-3 top-2.5 h-4 w-4 text-gray-400" />
                    <input
                        type="text"
                        value={search}
                        onChange={(e) => setSearch(e.target.value)}
                        onKeyDown={handleSearch}
                        placeholder="Cari kode atau nama tipe dokumen..."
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
                                <th className="px-6 py-3.5 w-32">Kode Tipe</th>
                                <th className="px-6 py-3.5">Nama Lengkap Tipe Dokumen</th>
                                <th className="px-6 py-3.5 text-center w-36">Status</th>
                                <th className="px-6 py-3.5">Terdaftar</th>
                            </tr>
                        </thead>
                        <tbody className="divide-y divide-gray-100 bg-white">
                            {documentTypes.data.length === 0 ? (
                                <tr>
                                    <td colSpan="5" className="py-12 text-center text-gray-400">
                                        <Layers className="mx-auto h-8 w-8 text-gray-300 mb-2" />
                                        Belum ada tipe dokumen master tercatat
                                    </td>
                                </tr>
                            ) : (
                                documentTypes.data.map((type) => (
                                    <tr key={type.id} className="hover:bg-slate-50/80 transition-colors">
                                        <td className="px-6 py-4 whitespace-nowrap text-center">
                                            <div className="inline-flex items-center space-x-1.5">
                                                <button
                                                    onClick={() => { setSelectedType(type); setIsModalOpen(true); }}
                                                    className="p-1.5 text-blue-600 hover:bg-blue-50 rounded-lg"
                                                    title="Ubah Tipe Dokumen"
                                                >
                                                    <Edit className="h-4 w-4" />
                                                </button>
                                                <button
                                                    onClick={() => handleDelete(type)}
                                                    className="p-1.5 text-red-600 hover:bg-red-50 rounded-lg"
                                                    title="Hapus Tipe Dokumen"
                                                >
                                                    <Trash2 className="h-4 w-4" />
                                                </button>
                                            </div>
                                        </td>
                                        <td className="px-6 py-4 whitespace-nowrap">
                                            <span className="inline-flex items-center px-2.5 py-1 rounded-md text-xs font-mono font-bold bg-slate-100 text-emerald-950 border border-slate-200">
                                                {type.code}
                                            </span>
                                        </td>
                                        <td className="px-6 py-4 whitespace-nowrap">
                                            <div className="font-semibold text-gray-900 flex items-center space-x-2">
                                                <Layers className="h-4 w-4 text-emerald-600 shrink-0" />
                                                <span>{type.name}</span>
                                            </div>
                                        </td>
                                        <td className="px-6 py-4 whitespace-nowrap text-center">
                                            {type.is_active ? (
                                                <span className="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-semibold bg-emerald-100 text-emerald-800">
                                                    <CheckCircle2 className="h-3.5 w-3.5 me-1 text-emerald-600" />
                                                    Aktif
                                                </span>
                                            ) : (
                                                <span className="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-semibold bg-gray-100 text-gray-600">
                                                    <XCircle className="h-3.5 w-3.5 me-1 text-gray-500" />
                                                    Nonaktif
                                                </span>
                                            )}
                                        </td>
                                        <td className="px-6 py-4 whitespace-nowrap text-xs text-gray-500">
                                            {type.created_at ? new Date(type.created_at).toLocaleDateString('id-ID', { day: 'numeric', month: 'short', year: 'numeric' }) : '-'}
                                        </td>
                                    </tr>
                                ))
                            )}
                        </tbody>
                    </table>
                </div>
                <Pagination links={documentTypes.links} />
            </div>

            <DocumentTypeModal
                isOpen={isModalOpen}
                onClose={() => setIsModalOpen(false)}
                documentType={selectedType}
            />
        </AuthenticatedLayout>
    );
}

