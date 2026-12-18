<?php

namespace Tests\Feature\E2E;

use App\Models\Department;
use App\Models\Disposition;
use App\Models\DispositionRecipient;
use App\Models\DocumentType;
use App\Models\Kpi;
use App\Models\KpiPeriod;
use App\Models\Letter;
use App\Models\MasterDocument;
use App\Models\MasterRole;
use App\Models\Meeting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class AuditorSekretariatWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_incoming_and_cc_letters_require_attachment_and_filter_dynamically_by_letter_date(): void
    {
        Storage::fake('local');

        $auditor = User::factory()->create(['role' => 'auditor']);
        $dept = Department::create(['code' => 'OPS', 'name' => 'Operations WK CPP']);
        $this->actingAs($auditor);

        // 1. Kewajiban lampiran file saat mencatat surat baru
        $this->post(route('letters.store'), [
            'letter_number' => '001/IN/TANPA-FILE',
            'scope' => 'internal',
            'direction' => 'incoming',
            'subject' => 'Surat Tanpa Lampiran',
            'sender' => 'Divisi Operasi',
            'recipient' => 'Komisaris',
            'letter_date' => '2023-05-10',
            'confidentiality' => 'Biasa',
        ])->assertSessionHasErrors('file');

        // 2. Input Surat Internal (incoming tahun 2023) & Surat Internal (cc / Tembusan tahun 2025)
        $this->post(route('letters.store'), [
            'letter_number' => 'B-101/OPS-BSP/V',
            'scope' => 'internal',
            'direction' => 'incoming',
            'subject' => 'Laporan Produksi Minyak Semester I 2023',
            'sender' => 'Departemen Operations',
            'recipient' => 'Komisaris PT BSP',
            'recipient_department_id' => $dept->id,
            'letter_date' => '2023-05-14',
            'confidentiality' => 'Biasa',
            'file' => UploadedFile::fake()->create('laporan_2023.pdf', 300, 'application/pdf'),
        ])->assertRedirect(route('letters.internal'));

        $this->post(route('letters.store'), [
            'letter_number' => 'CC-202/DIR-BSP/IX',
            'scope' => 'internal',
            'direction' => 'cc',
            'subject' => 'Tembusan Evaluasi KPI Perubahan 2025',
            'sender' => 'Direksi PT BSP',
            'recipient' => 'Komisaris PT BSP',
            'recipient_department_id' => $dept->id,
            'letter_date' => '2025-09-18',
            'confidentiality' => 'Rahasia',
            'file' => UploadedFile::fake()->create('tembusan_2025.pdf', 280, 'application/pdf'),
        ])->assertRedirect(route('letters.internal'));

        // Input juga Surat Eksternal (cc tahun 2023 & incoming tahun 2025)
        $this->post(route('letters.store'), [
            'letter_number' => 'EXT-09/SKKMIGAS',
            'scope' => 'external',
            'direction' => 'cc',
            'subject' => 'Tembusan Evaluasi WP&B 2023',
            'sender' => 'SKK Migas Sumbagut',
            'recipient' => 'Komisaris PT BSP',
            'recipient_department_id' => $dept->id,
            'letter_date' => '2023-11-02',
            'confidentiality' => 'Biasa',
            'file' => UploadedFile::fake()->create('skkmigas_2023.pdf', 240, 'application/pdf'),
        ])->assertRedirect(route('letters.external'));

        // 3. Verifikasi dropdown availableYears memuat 2023 & 2025 berdasarkan letter_date (BUKAN created_at)
        $this->get(route('letters.internal'))
            ->assertStatus(200)
            ->assertInertia(fn (Assert $page) => $page
                ->component('Letters/Internal')
                ->where('availableYears', [2025, 2023])
                ->has('letters.data', 2)
            );

        // 4. Filter tahun 2023 hanya mengembalikan surat bertanggal letter_date 2023
        $this->get(route('letters.internal', ['year' => 2023]))
            ->assertStatus(200)
            ->assertInertia(fn (Assert $page) => $page
                ->has('letters.data', 1)
                ->where('letters.data.0.letter_number', 'B-101/OPS-BSP/V')
            );
    }

    public function test_outgoing_letter_rejection_and_revision_resubmission_cycle(): void
    {
        Storage::fake('local');

        $manager = User::factory()->create(['role' => 'manager_spi', 'name' => 'Ketua Komite Audit']);
        $auditor = User::factory()->create(['role' => 'auditor', 'name' => 'Staf Sekretariat']);
        $dept = Department::create(['code' => 'SCM', 'name' => 'Supply Chain Management']);

        // 1. Staf Sekretariat mencatat konsep Surat Keluar -> status pending_approval & notifikasi masuk ke Manager
        $this->actingAs($auditor)->post(route('letters.store'), [
            'scope' => 'internal',
            'direction' => 'outgoing',
            'letter_type_code' => 'DT',
            'subject' => 'Permintaan Dokumen Pengadaan Rig 2026',
            'sender' => 'Komisaris PT BSP',
            'recipient' => 'Kepala Departemen SCM',
            'recipient_department_id' => $dept->id,
            'letter_date' => '2026-03-12',
            'confidentiality' => 'Rahasia',
            'file' => UploadedFile::fake()->create('konsep_awal.pdf', 180, 'application/pdf'),
        ])->assertRedirect(route('letters.internal'));

        $letter = Letter::where('subject', 'Permintaan Dokumen Pengadaan Rig 2026')->firstOrFail();
        $this->assertSame('pending_approval', $letter->approval_status);
        $this->assertTrue(
            $manager->fresh()->unreadNotifications()
                ->where('data', 'like', '%"reference_type":"letter_approval"%')
                ->exists(),
            'Pimpinan wajib menerima notifikasi pengajuan surat keluar baru.'
        );

        // 2. Pimpinan menolak konsep surat dengan catatan revisi
        $this->actingAs($manager)->patch(route('letters.approve', $letter->id), [
            'approval_status' => 'rejected',
            'approval_notes' => 'Lengkapi rincian nomor kontrak pengadaan pada lampiran.',
        ])->assertRedirect();

        $this->assertSame('rejected', $letter->fresh()->approval_status);

        // 3. Staf Sekretariat merevisi surat & mengganti lampiran PDF -> kembali pending_approval & notifikasi ulang ke Pimpinan
        $this->actingAs($auditor)->put(route('letters.update', $letter->id), [
            'letter_number' => $letter->letter_number,
            'scope' => 'internal',
            'direction' => 'outgoing',
            'letter_type_code' => 'DT',
            'subject' => 'Permintaan Dokumen Pengadaan Rig 2026 (Revisi Lengkap)',
            'sender' => 'Komisaris PT BSP',
            'recipient' => 'Kepala Departemen SCM',
            'recipient_department_id' => $dept->id,
            'letter_date' => '2026-03-12',
            'confidentiality' => 'Rahasia',
            'file' => UploadedFile::fake()->create('konsep_revisi.pdf', 220, 'application/pdf'),
        ])->assertRedirect();

        $letter->refresh();
        $this->assertSame('pending_approval', $letter->approval_status);
        Storage::disk('local')->assertExists($letter->file_path);

        $resubmitNotif = $manager->fresh()->unreadNotifications()
            ->where('data', 'like', '%Revisi Surat Keluar Diajukan Kembali%')
            ->exists();
        $this->assertTrue($resubmitNotif, 'Notifikasi pengajuan ulang revisi wajib masuk ke Pimpinan.');
    }

    public function test_auditor_disposition_followup_from_in_progress_to_completed(): void
    {
        $manager = User::factory()->create(['role' => 'manager_spi']);
        $auditor = User::factory()->create(['role' => 'auditor']);

        $letter = Letter::create([
            'letter_number' => '015/EXT/SKK/2026',
            'scope' => 'external',
            'direction' => 'incoming',
            'subject' => 'Evaluasi Kepatuhan K3LL',
            'sender' => 'SKK Migas',
            'recipient' => 'Komisaris',
            'letter_date' => '2026-04-01',
            'confidentiality' => 'Biasa',
            'approval_status' => 'approved',
            'created_by' => $auditor->id,
        ]);

        $disposition = Disposition::create([
            'letter_id' => $letter->id,
            'from_user_id' => $manager->id,
            'to_user_id' => $auditor->id,
            'instruction' => 'Siapkan Bahan Rapat Komite',
            'urgency' => 'Segera',
            'due_date' => '2026-04-10',
            'status' => 'pending',
        ]);
        DispositionRecipient::create([
            'disposition_id' => $disposition->id,
            'user_id' => $auditor->id,
            'status' => 'pending',
        ]);

        $this->actingAs($auditor);

        // Tahap 1: in_progress
        $this->patch(route('dispositions.update-status', $disposition->id), [
            'status' => 'in_progress',
            'completion_notes' => 'Sedang menyusun matriks telaah K3LL.',
        ])->assertRedirect();
        $this->assertSame('in_progress', $disposition->fresh()->status);

        // Tahap 2: completed beserta catatan penyelesaian
        $this->patch(route('dispositions.update-status', $disposition->id), [
            'status' => 'completed',
            'completion_notes' => 'Telaah selesai dan telah dilampirkan untuk bahan rapat.',
        ])->assertRedirect();

        $disposition->refresh();
        $this->assertSame('completed', $disposition->status);
        $this->assertNotNull($disposition->completed_at);
        $this->assertDatabaseHas('disposition_recipients', [
            'disposition_id' => $disposition->id,
            'user_id' => $auditor->id,
            'status' => 'completed',
        ]);
    }

    public function test_enotulen_is_locked_until_meeting_completed_then_saves_6_points_and_exports_pdf(): void
    {
        $manager = User::factory()->create(['role' => 'manager_spi']);
        $auditor = User::factory()->create(['role' => 'auditor']);

        $meeting = Meeting::create([
            'title' => 'Rapat Koordinasi Pengawasan Triwulan II',
            'meeting_type' => 'Rapat Komite Audit',
            'meeting_mode' => 'Offline',
            'platform' => 'Tatap Muka',
            'meeting_date_start' => '2026-05-20',
            'start_time' => '09:00',
            'end_time' => '11:30',
            'location' => 'Ruang Rapat Komisaris Lt. 6',
            'invitees' => [$auditor->email],
            'confidentiality' => 'Terbatas',
            'status' => 'Terjadwal',
            'created_by' => $manager->id,
        ]);

        $sixPointPayload = [
            'sub_agenda' => 'Evaluasi Realisasi Investasi Hulu Migas',
            'minutes_attendees' => '1. Komisaris Utama; 2. Ketua Komite Audit; 3. Direktur Operasi.',
            'minutes_basis' => 'Surat Undangan Komisaris Nomor 012/DK-BSP/PA/V/2026.',
            'minutes_opening' => 'Rapat dibuka pukul 09.00 WIB oleh Ketua Komite Audit.',
            'minutes_directions' => 'Direktur Operasi memaparkan capaian pengeboran sumur pengembangan.',
            'minutes_responses' => 'Komisaris menekankan percepatan mitigasi risiko keterlambatan rig.',
            'minutes_decisions' => 'Manajemen wajib menyampaikan laporan mingguan progres pengeboran.',
            'status' => 'Selesai',
        ];

        // 1. Saat status rapat masih 'Terjadwal', pengisian E-Notulen HARUS DITOLAK (403)
        $this->actingAs($auditor)
            ->patch(route('meetings.update-minutes', $meeting->id), $sixPointPayload)
            ->assertStatus(403);

        // 2. Pimpinan mengubah status rapat menjadi 'Selesai'
        $this->actingAs($manager)
            ->patch(route('meetings.update-status', $meeting->id), ['status' => 'Selesai'])
            ->assertRedirect();

        // 3. Staf Sekretariat mengisi seluruh 6 poin E-Notulen -> berhasil disimpan
        $this->actingAs($auditor)
            ->patch(route('meetings.update-minutes', $meeting->id), $sixPointPayload)
            ->assertRedirect();

        $this->assertDatabaseHas('meetings', [
            'id' => $meeting->id,
            'sub_agenda' => 'Evaluasi Realisasi Investasi Hulu Migas',
            'minutes_decisions' => 'Manajemen wajib menyampaikan laporan mingguan progres pengeboran.',
        ]);

        // 4. Unduh PDF E-Notulen -> HTTP 200 (application/pdf)
        $pdfResponse = $this->actingAs($auditor)->get(route('meetings.pdf', $meeting->id));
        $pdfResponse->assertStatus(200);
        $this->assertStringContainsString('application/pdf', (string) $pdfResponse->headers->get('Content-Type'));
    }

    public function test_auditor_rbac_negative_boundaries_return_403(): void
    {
        Storage::fake('local');

        $admin = User::factory()->create(['role' => 'super_admin']);
        $manager = User::factory()->create(['role' => 'manager_spi']);
        $auditor = User::factory()->create(['role' => 'auditor']);

        $dept = Department::create(['code' => 'HRD', 'name' => 'Human Capital']);
        $docType = DocumentType::firstOrCreate(['code' => 'SOP'], ['name' => 'SOP', 'is_active' => true]);
        $period = KpiPeriod::create(['year' => '2026', 'is_active' => true]);

        $letter = Letter::create([
            'letter_number' => 'DRAFT-NEG01',
            'scope' => 'internal',
            'direction' => 'outgoing',
            'subject' => 'Uji Negatif Approval',
            'sender' => 'Komisaris',
            'recipient' => 'HRD',
            'letter_date' => '2026-05-01',
            'confidentiality' => 'Biasa',
            'approval_status' => 'pending_approval',
            'created_by' => $auditor->id,
        ]);

        $meeting = Meeting::create([
            'title' => 'Rapat Pimpinan',
            'meeting_type' => 'Entry Meeting',
            'meeting_mode' => 'Offline',
            'platform' => 'Tatap Muka',
            'meeting_date_start' => '2026-06-01',
            'start_time' => '10:00',
            'location' => 'Ruang Lt. 6',
            'invitees' => [$auditor->email],
            'confidentiality' => 'Terbatas',
            'status' => 'Terjadwal',
            'created_by' => $manager->id,
        ]);

        $doc = MasterDocument::create([
            'document_number' => 'HRD-BSP/SOP/001',
            'title' => 'SOP HRD',
            'department_id' => $dept->id,
            'document_type_id' => $docType->id,
            'version' => '01',
            'effective_date' => '2026-01-01',
            'control_status' => 'TERKENDALI',
            'confidentiality' => 'Biasa',
            'file_path' => 'private/documents/dummy.pdf',
            'created_by' => $admin->id,
        ]);

        $kpi = Kpi::create([
            'title' => 'Indikator Uji',
            'category' => 'Pengawasan',
            'target_value' => 100,
            'realization_value' => 50,
            'unit' => '%',
            'kpi_period_id' => $period->id,
            'polarity' => 'positive',
            'status' => 'Dalam Proses',
            'created_by' => $manager->id,
        ]);

        $this->actingAs($auditor);

        // 1. Approval surat -> 403
        $this->patch(route('letters.approve', $letter->id), ['approval_status' => 'approved'])->assertStatus(403);

        // 2. Terbitkan disposisi baru -> 403
        $this->post(route('dispositions.store'), [
            'letter_id' => $letter->id,
            'recipient_ids' => [$auditor->id],
            'urgency' => 'Biasa',
            'instruction' => 'Tindak Lanjuti',
            'due_date' => '2026-06-15',
        ])->assertStatus(403);

        // 3. Jadwalkan, ubah, dan hapus rapat -> 403
        $this->post(route('meetings.store'), [
            'title' => 'Rapat Ilegal',
            'meeting_type' => 'Entry Meeting',
            'meeting_mode' => 'Offline',
            'meeting_date_start' => '2026-06-10',
            'start_time' => '09:00',
            'location' => 'Ruang Lt. 6',
            'invitees' => [$auditor->email],
            'confidentiality' => 'Umum',
            'status' => 'Terjadwal',
        ])->assertStatus(403);
        $this->put(route('meetings.update', $meeting->id), [
            'title' => 'Ubah Rapat Ilegal',
            'meeting_type' => 'Entry Meeting',
            'meeting_mode' => 'Offline',
            'meeting_date_start' => '2026-06-10',
            'start_time' => '09:00',
            'location' => 'Ruang Lt. 6',
            'invitees' => [$auditor->email],
            'confidentiality' => 'Umum',
            'status' => 'Terjadwal',
        ])->assertStatus(403);
        $this->delete(route('meetings.destroy', $meeting->id))->assertStatus(403);

        // 4. CRUD SOP -> 403
        $this->post(route('documents.store'), [
            'document_number' => 'DK-BSP/SOP/999',
            'title' => 'SOP Ilegal',
            'department_id' => $dept->id,
            'document_type_id' => $docType->id,
            'effective_date' => '2026-01-01',
            'control_status' => 'TERKENDALI',
            'confidentiality' => 'Biasa',
            'file' => UploadedFile::fake()->create('ilegal.pdf', 100, 'application/pdf'),
        ])->assertStatus(403);
        $this->put(route('documents.update', $doc->id), [
            'document_number' => 'HRD-BSP/SOP/001',
            'title' => 'Ubah SOP Ilegal',
            'department_id' => $dept->id,
            'document_type_id' => $docType->id,
            'effective_date' => '2026-01-01',
            'control_status' => 'TERKENDALI',
            'confidentiality' => 'Biasa',
        ])->assertStatus(403);
        $this->delete(route('documents.destroy', $doc->id))->assertStatus(403);

        // 5. CRUD KPI -> 403
        $this->post(route('kpis.store'), [
            'title' => 'KPI Ilegal',
            'category' => 'Pengawasan',
            'target_value' => 10,
            'realization_value' => 0,
            'unit' => 'Kali',
            'kpi_period_id' => $period->id,
            'polarity' => 'positive',
            'status' => 'Dalam Proses',
        ])->assertStatus(403);
        $this->put(route('kpis.update', $kpi->id), [
            'title' => 'Ubah KPI Ilegal',
            'category' => 'Pengawasan',
            'target_value' => 10,
            'realization_value' => 5,
            'unit' => 'Kali',
            'kpi_period_id' => $period->id,
            'polarity' => 'positive',
            'status' => 'Dalam Proses',
        ])->assertStatus(403);
        $this->post(route('kpis.update-progress', $kpi->id), [
            'realization_value' => 8,
            'status' => 'Dalam Proses',
        ])->assertStatus(403);
        $this->delete(route('kpis.destroy', $kpi->id))->assertStatus(403);

        // 6. Pengaturan Sistem & seluruh 10 Data Master -> 403
        $restrictedGetRoutes = [
            route('users.index'),
            route('permissions.index'),
            route('activity-logs.index'),
            route('departments.index'),
            route('employees.index'),
            route('document-types.index'),
            route('meeting-types.index'),
            route('meeting-rooms.index'),
            route('meeting-platforms.index'),
            route('kpi-categories.index'),
            route('kpi-periods.index'),
            route('disposition-instructions.index'),
            route('master-roles.index'),
        ];

        foreach ($restrictedGetRoutes as $url) {
            $this->get($url)->assertStatus(403);
        }

        $sysRole = MasterRole::firstOrFail();
        $this->delete(route('master-roles.destroy', $sysRole->id))->assertStatus(403);
    }
}
