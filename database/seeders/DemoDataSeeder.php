<?php

namespace Database\Seeders;

use App\Models\ActivityLog;
use App\Models\Department;
use App\Models\Disposition;
use App\Models\DispositionRecipient;
use App\Models\DocumentType;
use App\Models\Kpi;
use App\Models\KpiPeriod;
use App\Models\Letter;
use App\Models\MasterDocument;
use App\Models\Meeting;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Seeder;

class DemoDataSeeder extends Seeder
{
    /**
     * Run the database seeds for presentation demo.
     */
    public function run(): void
    {
        $komisarisDept = Department::where('code', 'KOMISARIS')->first()
            ?? Department::where('code', 'SPI')->first();
        $qhseDept = Department::where('code', 'QHSE')->first();
        $opsDept = Department::where('code', 'OPS')->first();

        $admin = User::where('email', 'superadmin@bsp.com')->first();
        $manager = User::where('email', 'manager@bsp.com')->first();
        $leadAuditor = User::where('email', 'compliance.auditor@bsp.co.id')->first();
        $auditorKeu = $leadAuditor;

        $docTypes = [
            'SOP' => DocumentType::firstOrCreate(['code' => 'SOP'], ['name' => 'Standar Operasional Prosedur', 'is_active' => true])->id,
            'MAN' => DocumentType::firstOrCreate(['code' => 'MAN'], ['name' => 'Manual Sistem Manajemen', 'is_active' => true])->id,
            'WI' => DocumentType::firstOrCreate(['code' => 'WI'], ['name' => 'Work Instruction / Instruksi Kerja', 'is_active' => true])->id,
            'FORM' => DocumentType::firstOrCreate(['code' => 'FORM'], ['name' => 'Formulir / Format Standar', 'is_active' => true])->id,
        ];

        $period2026 = KpiPeriod::firstOrCreate(
            ['year' => '2026'],
            ['is_active' => true]
        );

        $persenUnitId = \App\Models\KpiUnit::where('name', 'Persen')->value('id');
        $hariUnitId = \App\Models\KpiUnit::where('name', 'Hari')->value('id');
        $biasaClassId = \App\Models\DocumentClassification::where('code', 'BIASA')->value('id');
        $rahasiaClassId = \App\Models\DocumentClassification::where('code', 'RAHASIA')->value('id');

        // 1. Dokumen Master SOP Realistis
        $docs = [
            [
                'department_id' => $komisarisDept->id,
                'created_by' => $manager->id,
                'document_number' => 'KOM-BSP/SOP/001',
                'title' => 'SOP Pelaksanaan Pengawasan Operasional Lapangan WK CPP',
                'document_type_id' => $docTypes['SOP'],
                'version' => '02',
                'effective_date' => Carbon::now()->subMonths(3)->format('Y-m-d'),
                'expired_date' => Carbon::now()->addYears(3)->format('Y-m-d'),
                'control_status' => 'TERKENDALI',
                'confidentiality' => 'Biasa',
                'classification_id' => $biasaClassId,
                'file_path' => 'private/documents/sop-audit-wk-cpp.pdf',
            ],
            [
                'department_id' => $komisarisDept->id,
                'created_by' => $manager->id,
                'document_number' => 'KOM-BSP/MAN/001',
                'title' => 'Pedoman Pengawasan Mutu dan Kepatuhan Anti Penyuapan (SMAP)',
                'document_type_id' => $docTypes['MAN'],
                'version' => '01',
                'effective_date' => Carbon::now()->subMonths(6)->format('Y-m-d'),
                'expired_date' => Carbon::now()->addYears(3)->format('Y-m-d'),
                'control_status' => 'TERKENDALI',
                'confidentiality' => 'Rahasia',
                'classification_id' => $rahasiaClassId,
                'file_path' => 'private/documents/manual-smap-bsp.pdf',
            ],
            [
                'department_id' => $qhseDept->id,
                'created_by' => $manager->id,
                'document_number' => 'QHSE-BSP/WI/004',
                'title' => 'Instruksi Kerja Investigasi Insiden K3LL Fasilitas Gathering Station',
                'document_type_id' => $docTypes['WI'],
                'version' => '03',
                'effective_date' => Carbon::now()->subMonth()->format('Y-m-d'),
                'expired_date' => Carbon::now()->addYears(3)->format('Y-m-d'),
                'control_status' => 'TERKENDALI',
                'confidentiality' => 'Biasa',
                'classification_id' => $biasaClassId,
                'file_path' => 'private/documents/wi-k3ll-gathering-station.pdf',
            ],
            [
                'department_id' => $komisarisDept->id,
                'created_by' => $leadAuditor->id,
                'document_number' => 'KOM-BSP/FORM/012',
                'title' => 'Formulir Kertas Kerja Evaluasi Pengadaan Barang dan Jasa',
                'document_type_id' => $docTypes['FORM'],
                'version' => '01',
                'effective_date' => Carbon::now()->subMonths(2)->format('Y-m-d'),
                'expired_date' => Carbon::now()->addYears(3)->format('Y-m-d'),
                'control_status' => 'TERKENDALI',
                'confidentiality' => 'Biasa',
                'classification_id' => $biasaClassId,
                'file_path' => 'private/documents/form-kka-scm.xlsx',
            ],
        ];

        foreach ($docs as $d) {
            MasterDocument::updateOrCreate(
                ['document_number' => $d['document_number']],
                $d
            );
        }

        // 2. Persuratan Internal & Eksternal
        $letters = [
            // Surat Masuk Eksternal dari SKK Migas
            [
                'agenda_number' => 'AG-2026-001',
                'letter_number' => '042/SKKMIGAS/AUDIT/X/2026',
                'scope' => 'external',
                'direction' => 'incoming',
                'letter_type_code' => 'KF',
                'subject' => 'Permintaan Klarifikasi Tindak Lanjut Temuan Audit Lifting Migas Triwulan III',
                'sender' => 'SKK Migas Perwakilan Sumbagut',
                'recipient' => 'Komisaris PT Bumi Siak Pusako',
                'recipient_department_id' => $komisarisDept->id,
                'letter_date' => Carbon::today()->subDays(3)->format('Y-m-d'),
                'received_date' => Carbon::today()->subDays(2)->format('Y-m-d'),
                'confidentiality' => 'Rahasia',
                'approval_status' => 'approved',
                'approved_by' => $manager->id,
                'followup_status' => 'in_progress',
                'followup_due_date' => Carbon::today()->addDays(4)->format('Y-m-d'),
                'followup_notes' => 'Auditor Rendra sedang menyusun rekap data verifikasi lifting lapangan Zamrud.',
                'created_by' => $manager->id,
            ],
            // Surat Eksternal yang ditujukan ke QHSE (Auditee Follow-up)
            [
                'agenda_number' => 'AG-2026-002',
                'letter_number' => '077/DLH-SIAK/AUDIT/X/2026',
                'scope' => 'external',
                'direction' => 'incoming',
                'letter_type_code' => 'UM',
                'subject' => 'Hasil Evaluasi Pengelolaan Lingkungan & Limbah B3 Fasilitas Migas Zamrud',
                'sender' => 'Dinas Lingkungan Hidup Kabupaten Siak',
                'recipient' => 'Kepala Departemen QHSE PT BSP',
                'recipient_department_id' => $qhseDept->id,
                'letter_date' => Carbon::today()->subDays(4)->format('Y-m-d'),
                'received_date' => Carbon::today()->subDays(3)->format('Y-m-d'),
                'confidentiality' => 'Biasa',
                'classification_id' => $biasaClassId,
                'approval_status' => 'approved',
                'approved_by' => $manager->id,
                'followup_status' => 'in_progress',
                'followup_due_date' => Carbon::today()->addDays(5)->format('Y-m-d'),
                'followup_notes' => 'PIC QHSE sedang menyiapkan tanggapan teknis pemilahan limbah di TPS Zamrud.',
                'created_by' => $manager->id,
            ],
            // Surat Internal Ditujukan ke Departemen QHSE (Auditee View)
            [
                'agenda_number' => 'AG-2026-003',
                'letter_number' => '022/KOM-BSP/PA/X/2026',
                'scope' => 'internal',
                'direction' => 'outgoing',
                'letter_type_code' => 'SD',
                'subject' => 'Pemberitahuan Pelaksanaan Evaluasi Kepatuhan Lingkungan dan K3LL Semester II',
                'sender' => 'Komisaris PT Bumi Siak Pusako',
                'recipient' => 'Kepala Departemen QHSE',
                'recipient_department_id' => $qhseDept->id,
                'letter_date' => Carbon::today()->subDays(2)->format('Y-m-d'),
                'received_date' => Carbon::today()->subDay()->format('Y-m-d'),
                'confidentiality' => 'Biasa',
                'classification_id' => $biasaClassId,
                'approval_status' => 'approved',
                'approved_by' => $manager->id,
                'followup_status' => 'not_required',
                'created_by' => $leadAuditor->id,
            ],
            // Surat Keluar Konsep Staf - MENUNGGU PERSETUJUAN (Pending Approval)
            [
                'agenda_number' => null,
                'letter_number' => '046/KOM-BSP/ST/X/2026',
                'scope' => 'internal',
                'direction' => 'outgoing',
                'letter_type_code' => 'ST',
                'subject' => 'Konsep Surat Tugas Verifikasi Lapangan Fasilitas Produksi Pedada WK CPP',
                'sender' => 'Komisaris PT Bumi Siak Pusako',
                'recipient' => 'General Manager Operations WK CPP',
                'recipient_department_id' => $opsDept->id,
                'letter_date' => Carbon::today()->format('Y-m-d'),
                'received_date' => null,
                'confidentiality' => 'Biasa',
                'classification_id' => $biasaClassId,
                'approval_status' => 'pending_approval',
                'approved_by' => null,
                'approval_notes' => null,
                'followup_status' => 'not_required',
                'created_by' => $leadAuditor->id,
            ],
            // Surat Keluar Internal Komisaris (LHA ke Direksi)
            [
                'agenda_number' => 'AG-2026-004',
                'letter_number' => '014/LHA-KOM/X/2026',
                'scope' => 'internal',
                'direction' => 'outgoing',
                'letter_type_code' => 'LHA',
                'subject' => 'Laporan Hasil Evaluasi Kepatuhan Pengadaan Logistik Rig Lapangan',
                'sender' => 'Komisaris PT Bumi Siak Pusako',
                'recipient' => 'Direksi PT Bumi Siak Pusako',
                'recipient_department_id' => $komisarisDept->id,
                'letter_date' => Carbon::today()->subDay()->format('Y-m-d'),
                'received_date' => Carbon::today()->format('Y-m-d'),
                'confidentiality' => 'Rahasia',
                'classification_id' => $rahasiaClassId,
                'approval_status' => 'approved',
                'approved_by' => $manager->id,
                'followup_status' => 'completed',
                'followup_due_date' => null,
                'followup_notes' => 'LHA final telah diserahkan dan dijadwalkan rapat exit meeting.',
                'created_by' => $leadAuditor->id,
            ],
        ];

        $createdLetters = [];
        foreach ($letters as $l) {
            $createdLetters[] = Letter::updateOrCreate(
                ['letter_number' => $l['letter_number']],
                $l
            );
        }

        // 3. Lembar Disposisi Digital
        // Disposisi dari Pimpinan ke Staf Sekretariat untuk Surat SKK Migas
        if (!empty($createdLetters[0])) {
            $disp1 = Disposition::updateOrCreate(
                ['letter_id' => $createdLetters[0]->id, 'to_user_id' => $leadAuditor->id],
                [
                    'from_user_id' => $manager->id,
                    'instruction' => 'Untuk Ditindaklanjuti',
                    'urgency' => 'Segera',
                    'notes' => 'Harap segera lakukan rekonsiliasi data lifting dengan Tim Operasi dan Keuangan. Siapkan draf tanggapan resmi sebelum batas waktu.',
                    'due_date' => Carbon::today()->addDays(3)->format('Y-m-d'),
                    'status' => 'in_progress',
                    'completion_notes' => 'Draf rekonsiliasi telah selesai 80%, menunggu konfirmasi akhir tim keuangan.',
                ]
            );
            DispositionRecipient::updateOrCreate(
                ['disposition_id' => $disp1->id, 'user_id' => $leadAuditor->id],
                [
                    'status' => 'in_progress',
                    'completion_notes' => 'Draf rekonsiliasi telah selesai 80%, menunggu konfirmasi akhir tim keuangan.',
                ]
            );
        }

        // Disposisi dari Pimpinan ke Staf Sekretariat untuk Permohonan Evaluasi Operasi
        if (!empty($createdLetters[2])) {
            $disp2 = Disposition::updateOrCreate(
                ['letter_id' => $createdLetters[2]->id, 'to_user_id' => $auditorKeu->id],
                [
                    'from_user_id' => $manager->id,
                    'instruction' => 'Dipelajari',
                    'urgency' => 'Segera',
                    'notes' => 'Teliti rincian RAB penggantian pipa transmisi gas dan jadwalkan uji fisik ke lokasi gathering station.',
                    'due_date' => Carbon::today()->addDays(5)->format('Y-m-d'),
                    'status' => 'pending',
                ]
            );
            DispositionRecipient::updateOrCreate(
                ['disposition_id' => $disp2->id, 'user_id' => $auditorKeu->id],
                [
                    'status' => 'pending',
                ]
            );
        }

        // 4. Jadwal Rapat & E-Notulen
        $meetings = [
            [
                'created_by' => $manager->id,
                'title' => 'Entry Meeting Audit Kepatuhan Lingkungan & K3LL WK CPP Semester II',
                'meeting_type' => 'Entry Meeting',
                'meeting_mode' => 'Online',
                'platform' => 'Zoom',
                'meeting_date_start' => Carbon::today()->addDays(2)->format('Y-m-d'),
                'meeting_date_end' => null,
                'start_time' => '09:00:00',
                'end_time' => '11:30:00',
                'location' => 'https://zoom.us/j/9284719284?pwd=BSP2026Meeting',
                'invitees' => ['compliance.auditor@bsp.co.id', 'auditee.qhse@bsp.com'],
                'discussion_points' => 'Pembahasan ruang lingkup audit, ketersediaan dokumen AMDAL, izin pembuangan limbah air terproduksi, dan jadwal peninjauan lapangan Zamrud.',
                'decisions' => "1. Tim QHSE menyiapkan seluruh dokumen sertifikasi K3 sebelum hari Kamis.\n2. Peninjauan lapangan dijadwalkan pada tanggal 30 Oktober 2026.\n3. PIC lapangan wajib mendampingi tim auditor selama pengujian emisi cerobong.",
                'status' => 'Terjadwal',
                'confidentiality' => 'Terbatas',
            ],
            [
                'created_by' => $leadAuditor->id,
                'title' => 'Exit Meeting Hasil Audit Pengadaan Logistik Rig Lapangan',
                'meeting_type' => 'Exit Meeting',
                'meeting_mode' => 'Offline',
                'platform' => 'Tatap Muka',
                'meeting_date_start' => Carbon::today()->addDays(4)->format('Y-m-d'),
                'meeting_date_end' => null,
                'start_time' => '14:00:00',
                'end_time' => '16:00:00',
                'location' => 'Ruang Rapat Komisaris PT BSP, Gd. Surya Dumai Lt. 6',
                'invitees' => ['manager@bsp.com', 'compliance.auditor@bsp.co.id', 'auditee.qhse@bsp.com'],
                'discussion_points' => 'Pemaparan draf evaluasi terkait waktu tunggu suku cadang rig pengeboran dan kepatuhan pembayaran termin vendor kontraktor.',
                'decisions' => "1. Manajemen Operasi menerima draf rekomendasi Komisaris.\n2. Departemen Operasi akan menyerahkan matriks tanggapan manajemen dalam tempo 14 hari kalender.\n3. Sekretariat Komisaris akan memantau pelaksanaan perbaikan berkala.",
                'status' => 'Terjadwal',
                'confidentiality' => 'Terbatas',
            ],
            [
                'created_by' => $manager->id,
                'title' => 'Rapat Internal Komisaris Evaluasi Progres Pengawasan Triwulan IV',
                'meeting_type' => 'Rapat Koordinasi',
                'meeting_mode' => 'Offline',
                'platform' => 'Tatap Muka',
                'meeting_date_start' => Carbon::today()->addDays(6)->format('Y-m-d'),
                'meeting_date_end' => null,
                'start_time' => '08:30:00',
                'end_time' => '10:00:00',
                'location' => 'Ruang Rapat Komisaris Lantai 6',
                'invitees' => ['manager@bsp.com', 'compliance.auditor@bsp.co.id'],
                'discussion_points' => 'Monitoring penyelesaian program pengawasan tahunan dan penutupan rekomendasi sebelumnya.',
                'decisions' => 'Fokus penuntasan program pengawasan tahunan mencapai 95% sebelum akhir November 2026.',
                'status' => 'Terjadwal',
                'confidentiality' => 'Umum',
            ],
        ];

        foreach ($meetings as $m) {
            Meeting::updateOrCreate(
                ['title' => $m['title']],
                $m
            );
        }

        // 5. Activity Logs (Audit Trail)
        $activities = [
            [
                'user_id' => $manager->id,
                'action' => 'CREATE_DISPOSITION',
                'description' => 'Menerbitkan disposisi tindak lanjut klarifikasi lifting SKK Migas kepada TM System, Info & Compliance Auditor',
                'ip_address' => '192.168.1.10',
            ],
            [
                'user_id' => $leadAuditor->id,
                'action' => 'UPDATE_LETTER_FOLLOWUP',
                'description' => 'Memperbarui status tindak lanjut surat eksternal SKK Migas menjadi dalam proses',
                'ip_address' => '192.168.1.15',
            ],
            [
                'user_id' => $manager->id,
                'action' => 'CREATE_MASTER_DOCUMENT',
                'description' => 'Menerbitkan dokumen master terkendali KOM-BSP/SOP/001 revisi 02',
                'ip_address' => '192.168.1.10',
            ],
            [
                'user_id' => $leadAuditor->id,
                'action' => 'CREATE_MEETING',
                'description' => 'Menjadwalkan Entry Meeting Audit Kepatuhan Lingkungan & K3LL WK CPP',
                'ip_address' => '192.168.1.15',
            ],
            [
                'user_id' => $admin->id,
                'action' => 'LOGIN',
                'description' => 'Super Administrator berhasil login dengan verifikasi Cloudflare Turnstile',
                'ip_address' => '127.0.0.1',
            ],
        ];

        foreach ($activities as $act) {
            ActivityLog::firstOrCreate(
                [
                    'user_id' => $act['user_id'],
                    'action' => $act['action'],
                    'description' => $act['description'],
                ],
                ['ip_address' => $act['ip_address']]
            );
        }

        // 6. Indikator Kinerja Kunci (KPI) Fleksibel Komisaris PT BSP
        $kpiItems = [
            [
                'title' => 'Penyelesaian Program Kerja Pengawasan Tahunan',
                'category' => 'Operasional Pengawasan',
                'target_value' => 100.0,
                'realization_value' => 85.0,
                'unit' => '%',
                'kpi_unit_id' => $persenUnitId,
                'kpi_period_id' => $period2026->id,
                'polarity' => 'negative',
                'status' => 'Dalam Proses',
                'notes' => 'Dari 20 agenda pengawasan reguler tahun 2026, sebanyak 17 agenda telah selesai dilaksanakan.',
                'order_index' => 1,
                'created_by' => $manager->id,
                'updated_by' => $manager->id,
            ],
            [
                'title' => 'Tingkat Tindak Lanjut Rekomendasi Pengawasan',
                'category' => 'Kepatuhan & Tata Kelola',
                'target_value' => 90.0,
                'realization_value' => 82.5,
                'unit' => '%',
                'kpi_unit_id' => $persenUnitId,
                'kpi_period_id' => $period2026->id,
                'polarity' => 'negative',
                'status' => 'Dalam Proses',
                'notes' => 'Departemen Operasi dan QHSE telah menindaklanjuti 33 dari total 40 rekomendasi pengawasan.',
                'order_index' => 2,
                'created_by' => $manager->id,
                'updated_by' => $manager->id,
            ],
            [
                'title' => 'Kecepatan Penerbitan Laporan Hasil Evaluasi',
                'category' => 'Administrasi & Pelaporan',
                'target_value' => 14.0,
                'realization_value' => 14.0,
                'unit' => 'Hari',
                'kpi_unit_id' => $hariUnitId,
                'kpi_period_id' => $period2026->id,
                'polarity' => 'positive',
                'status' => 'Tercapai',
                'notes' => 'Rata-rata waktu penyelesaian laporan final setelah exit meeting tercapai sesuai target 14 hari kalender.',
                'order_index' => 3,
                'created_by' => $manager->id,
                'updated_by' => $manager->id,
            ],
            [
                'title' => 'Kepatuhan Review Dokumen SOP & Dokumen Terkendali',
                'category' => 'Kepatuhan & Tata Kelola',
                'target_value' => 100.0,
                'realization_value' => 100.0,
                'unit' => '%',
                'kpi_unit_id' => $persenUnitId,
                'kpi_period_id' => $period2026->id,
                'polarity' => 'positive',
                'status' => 'Tercapai',
                'notes' => 'Seluruh pedoman SOP dan petunjuk teknis Komisaris telah diperbarui ke versi mutakhir 2026.',
                'order_index' => 4,
                'created_by' => $manager->id,
                'updated_by' => $manager->id,
            ],
        ];

        foreach ($kpiItems as $kpi) {
            Kpi::updateOrCreate(
                ['title' => $kpi['title'], 'kpi_period_id' => $kpi['kpi_period_id']],
                $kpi
            );
        }
    }
}
