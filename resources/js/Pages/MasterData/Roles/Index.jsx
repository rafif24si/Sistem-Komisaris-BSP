import { useState } from 'react';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Head, router } from '@inertiajs/react';
import Pagination from '@/Components/Pagination';
import MasterTabNav from '@/Components/MasterData/MasterTabNav';
import MasterRoleModal from '@/Components/MasterData/MasterRoleModal';
import { Plus, Search, Edit, Trash2, Shield, Users, Lock, CheckCircle, XCircle } from 'lucide-react';

export default function Index({ roles = { data: [] }, filters = {} }) {
    const [isModalOpen, setIsModalOpen] = useState(false);
    const [selectedRole, setSelectedRole] = useState(null);
    const [search, setSearch] = useState(filters?.search || '');
    const roleList = roles?.data || [];

    const handleSearch = (e) => {
        if (e.key === 'Enter') {
            router.get(
                route('master-roles.index'),
                { search },
                { preserveState: true, replace: true }
            );
        }
    };

    const handleDelete = (role) => {
        if (role.is_system) {
            alert(`Peran '${role.name}' merupakan peran bawaan sistem dan tidak dapat dihapus.`);
            return;
        }

        if (role.users_count > 0) {
            alert(`Peran '${role.name}' masih digunakan oleh ${role.users_count} pengguna aktif. Silakan alihkan peran pengguna tersebut terlebih dahulu.`);
            return;
        }

        if (confirm(`Yakin ingin menghapus master peran '${role.name}'?`)) {
            router.delete(route('master-roles.destroy', role.id));
        }
    };

    return (
        <AuthenticatedLayout
            header={
                <div className="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                    <div>
                        <h2 className="text-xl font-bold text-gray-900 leading-tight">Data Master Peran (Role)</h2>
                        <p className="text-xs text-gray-500 mt-0.5">Kelola jenis peran utama akun pengguna dalam SIAK (Sistem Informasi Administrasi Komisaris) PT BSP</p>
                    </div>
                    <button
                        onClick={() => { setSelectedRole(null); setIsModalOpen(true); }}
                        className="inline-flex items-center rounded-lg bg-[#194f2b] px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-[#123b20]"
                    >
                        <Plus className="me-1.5 h-4 w-4" />
                        Tambah Peran
                    </button>
                </div>
            }
        >
            <Head title="Data Master Peran - SIAK PT BSP" />
            <MasterTabNav group="organisasi" />

            {/* Search Bar */}
            <div className="bg-white p-4 rounded-xl shadow-sm border border-gray-100 mb-6">
                <div className="relative max-w-md">
                    <Search className="absolute left-3 top-2.5 h-4 w-4 text-gray-400" />
                    <input
                        type="text"
                        value={search}
                        onChange={(e) => setSearch(e.target.value)}
                        onKeyDown={handleSearch}
                        placeholder="Cari nama peran atau deskripsi..."
                        className="w-full pl-9 rounded-lg border-gray-300 text-sm focus:border-emerald-600 focus:ring-emerald-600"
                    />
                </div>
            </div>

            {/* Table */}
            <div className="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
                <div className="overflow-x-auto">
                    <table className="min-w-full divide-y divide-gray-200 text-left text-sm">
                        <thead className="bg-slate-50 text-xs uppercase font-semibold text-gray-600">
                            <tr>
                                <th className="px-6 py-3.5 text-center w-24">Aksi</th>
                                <th className="px-6 py-3.5">Nama Peran & Deskripsi</th>
                                <th className="px-6 py-3.5 text-center">Pengguna Terdaftar</th>
                                <th className="px-6 py-3.5 text-center">Status</th>
                            </tr>
                        </thead>
                        <tbody className="divide-y divide-gray-100 bg-white">
                            {roleList.length === 0 ? (
                                <tr>
                                    <td colSpan="4" className="py-12 text-center text-gray-400">
                                        <Shield className="mx-auto h-8 w-8 text-gray-300 mb-2" />
                                        Belum ada data master peran yang sesuai pencarian
                                    </td>
                                </tr>
                            ) : (
                                roleList.map((r) => (
                                    <tr key={r.id} className="hover:bg-slate-50/80 transition-colors">
                                        <td className="px-6 py-4 whitespace-nowrap text-center">
                                            <div className="inline-flex items-center space-x-1.5">
                                                <button
                                                    onClick={() => { setSelectedRole(r); setIsModalOpen(true); }}
                                                    className="p-1.5 text-blue-600 hover:bg-blue-50 rounded-lg transition-colors"
                                                    title="Ubah Peran"
                                                >
                                                    <Edit className="h-4 w-4" />
                                                </button>
                                                {r.is_system ? (
                                                    <span
                                                        className="p-1.5 text-gray-300 cursor-not-allowed"
                                                        title="Peran bawaan sistem dilindungi"
                                                    >
                                                        <Lock className="h-4 w-4" />
                                                    </span>
                                                ) : (
                                                    <button
                                                        onClick={() => handleDelete(r)}
                                                        className="p-1.5 text-red-600 hover:bg-red-50 rounded-lg transition-colors"
                                                        title="Hapus Peran"
                                                    >
                                                        <Trash2 className="h-4 w-4" />
                                                    </button>
                                                )}
                                            </div>
                                        </td>
                                        <td className="px-6 py-4">
                                            <div className="flex items-center gap-2">
                                                <span className="font-semibold text-gray-900 text-sm">{r.name}</span>
                                                {r.is_system && (
                                                    <span className="inline-flex items-center text-[10px] font-bold bg-amber-100 text-amber-800 px-2 py-0.5 rounded-full border border-amber-300">
                                                        <Lock className="w-2.5 h-2.5 me-1" /> Sistem
                                                    </span>
                                                )}
                                            </div>
                                            {r.description ? (
                                                <p className="text-xs text-gray-500 mt-0.5 max-w-md line-clamp-2">
                                                    {r.description}
                                                </p>
                                            ) : (
                                                <span className="text-[11px] text-gray-400 italic">Tanpa deskripsi tambahan</span>
                                            )}
                                        </td>
                                        <td className="px-6 py-4 whitespace-nowrap text-center">
                                            <span className="inline-flex items-center text-xs font-semibold px-2.5 py-0.5 rounded-full bg-blue-50 text-blue-700 border border-blue-200">
                                                <Users className="w-3 h-3 me-1 text-blue-500" />
                                                {r.users_count ?? 0} akun
                                            </span>
                                        </td>
                                        <td className="px-6 py-4 whitespace-nowrap text-center">
                                            {r.is_active ? (
                                                <span className="inline-flex items-center text-xs font-semibold px-2.5 py-0.5 rounded-full bg-emerald-50 text-emerald-700 border border-emerald-200">
                                                    <CheckCircle className="w-3 h-3 me-1 text-emerald-600" /> Aktif
                                                </span>
                                            ) : (
                                                <span className="inline-flex items-center text-xs font-semibold px-2.5 py-0.5 rounded-full bg-gray-100 text-gray-600 border border-gray-200">
                                                    <XCircle className="w-3 h-3 me-1 text-gray-400" /> Nonaktif
                                                </span>
                                            )}
                                        </td>
                                    </tr>
                                ))
                            )}
                        </tbody>
                    </table>
                </div>
                <Pagination links={roles?.links || []} />
            </div>

            <MasterRoleModal
                isOpen={isModalOpen}
                onClose={() => setIsModalOpen(false)}
                role={selectedRole}
            />
        </AuthenticatedLayout>
    );
}
