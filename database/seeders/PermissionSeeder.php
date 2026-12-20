<?php

namespace Database\Seeders;

use App\Models\Permission;
use Illuminate\Database\Seeder;

class PermissionSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $permissions = [
            // 1. Dokumen Master SOP
            ['name' => 'read_sop', 'label' => 'Lihat / Unduh Dokumen SOP', 'module' => 'sop'],
            ['name' => 'create_sop', 'label' => 'Tambah Dokumen SOP Baru', 'module' => 'sop'],
            ['name' => 'update_sop', 'label' => 'Revisi / Ubah Dokumen SOP', 'module' => 'sop'],
            ['name' => 'delete_sop', 'label' => 'Hapus Dokumen SOP', 'module' => 'sop'],

            // 2. Surat Internal
            ['name' => 'read_letters_internal', 'label' => 'Lihat Arsip Surat Internal', 'module' => 'letters_internal'],
            ['name' => 'create_letters_internal', 'label' => 'Buat Surat Internal', 'module' => 'letters_internal'],
            ['name' => 'update_letters_internal', 'label' => 'Ubah Surat Internal', 'module' => 'letters_internal'],
            ['name' => 'delete_letters_internal', 'label' => 'Hapus Surat Internal', 'module' => 'letters_internal'],

            // 3. Surat Eksternal
            ['name' => 'read_letters_external', 'label' => 'Lihat Arsip Surat Eksternal', 'module' => 'letters_external'],
            ['name' => 'create_letters_external', 'label' => 'Buat Surat Eksternal', 'module' => 'letters_external'],
            ['name' => 'update_letters_external', 'label' => 'Ubah Surat Eksternal', 'module' => 'letters_external'],
            ['name' => 'delete_letters_external', 'label' => 'Hapus Surat Eksternal', 'module' => 'letters_external'],

            // 4. Persetujuan Surat Keluar
            ['name' => 'approve_letter', 'label' => 'Verifikasi & Setujui Surat Keluar', 'module' => 'letters_approval'],

            // 5. Lembar Disposisi
            ['name' => 'read_disposition', 'label' => 'Lihat Lembar Disposisi', 'module' => 'dispositions'],
            ['name' => 'create_disposition', 'label' => 'Terbitkan Disposisi Baru', 'module' => 'dispositions'],
            ['name' => 'update_disposition', 'label' => 'Tindak Lanjut / Ubah Status Disposisi', 'module' => 'dispositions'],
            ['name' => 'delete_disposition', 'label' => 'Hapus Lembar Disposisi', 'module' => 'dispositions'],

            // 6. Manajemen Rapat (Jadwal, Undangan & RSVP)
            ['name' => 'read_meeting', 'label' => 'Lihat Jadwal Manajemen Rapat', 'module' => 'meetings'],
            ['name' => 'create_meeting', 'label' => 'Jadwalkan Rapat Baru', 'module' => 'meetings'],
            ['name' => 'update_meeting', 'label' => 'Ubah Jadwal & Status Rapat', 'module' => 'meetings'],
            ['name' => 'delete_meeting', 'label' => 'Hapus Agenda Rapat', 'module' => 'meetings'],

            // 7. E-Notulen (Risalah & Arsip Notulen Lampau)
            ['name' => 'read_minutes', 'label' => 'Lihat & Unduh E-Notulen', 'module' => 'minutes'],
            ['name' => 'create_minutes', 'label' => 'Catat / Unggah Arsip Notulen Rapat Lalu', 'module' => 'minutes'],
            ['name' => 'update_minutes', 'label' => 'Isi & Perbarui Poin E-Notulen', 'module' => 'minutes'],
            ['name' => 'delete_minutes', 'label' => 'Hapus Arsip E-Notulen', 'module' => 'minutes'],

            // 8. Target & Capaian Kinerja (KPI)
            ['name' => 'read_kpi', 'label' => 'Lihat Target & Capaian Kinerja (KPI)', 'module' => 'kpis'],
            ['name' => 'create_kpi', 'label' => 'Tambah Target Indikator KPI', 'module' => 'kpis'],
            ['name' => 'update_kpi', 'label' => 'Update Progres & Realisasi KPI', 'module' => 'kpis'],
            ['name' => 'delete_kpi', 'label' => 'Hapus Indikator KPI', 'module' => 'kpis'],

            // 9. Log Aktivitas (Audit Trail)
            ['name' => 'read_activity_log', 'label' => 'Lihat Log Aktivitas (Audit Trail)', 'module' => 'activity_logs'],
        ];

        // Hapus izin data master & izin rahasia terpisah agar kerahasiaan murni mengikuti Role + PJS
        Permission::where('module', 'master_data')->delete();
        Permission::where('name', 'read_confidential_minutes')->delete();

        foreach ($permissions as $perm) {
            Permission::updateOrCreate(
                ['name' => $perm['name']],
                $perm
            );
        }
    }
}

