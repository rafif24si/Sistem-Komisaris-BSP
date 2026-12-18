<?php

namespace Tests\Feature\E2E;

use App\Models\Department;
use App\Models\Disposition;
use App\Models\DispositionRecipient;
use App\Models\DocumentType;
use App\Models\Employee;
use App\Models\Kpi;
use App\Models\KpiPeriod;
use App\Models\Letter;
use App\Models\MasterDocument;
use App\Models\Meeting;
use App\Models\MeetingAttendance;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class AuditeeDeptWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_auditee_department_isolation_and_approval_visibility_on_letters(): void
    {
        Storage::fake('local');

        $deptQhse = Department::create(['code' => 'QHSE', 'name' => 'QHSE']);
        $deptFin = Department::create(['code' => 'FIN', 'name' => 'Finance & Accounting']);

        $empQhse = Employee::create([
            'name' => 'Ahmad Fauzi',
            'email' => 'fauzi.qhse@bsp.co.id',
            'department_id' => $deptQhse->id,
            'position' => 'PIC QHSE',
        ]);

        $auditor = User::factory()->create(['role' => 'auditor']);
        $auditeeQhse = User::factory()->create([
            'role' => 'auditee',
            'name' => $empQhse->name,
            'email' => $empQhse->email,
            'employee_id' => $empQhse->id,
            'department_id' => null, // Diuji murni melalui relasi employee.department_id
        ]);

        Storage::disk('local')->put('private/letters/dummy.pdf', 'PDF-CONTENT');

        // 1. Surat keluar ke QHSE yang masih pending_approval -> TIDAK BOLEH terlihat oleh Auditee QHSE
        $pendingQhse = Letter::create([
            'letter_number' => 'DRAFT-QHSE-01',
            'scope' => 'external',
            'direction' => 'outgoing',
            'subject' => 'Konsep Teguran K3 (Pending)',
            'sender' => 'Komisaris',
            'recipient' => 'QHSE',
            'recipient_department_id' => $deptQhse->id,
            'letter_date' => '2026-05-01',
            'confidentiality' => 'Biasa',
            'approval_status' => 'pending_approval',
            'file_path' => 'private/letters/dummy.pdf',
            'created_by' => $auditor->id,
        ]);

        // 2. Surat keluar ke QHSE yang berstatus rejected -> TIDAK BOLEH terlihat oleh Auditee QHSE
        Letter::create([
            'letter_number' => 'DRAFT-QHSE-02',
            'scope' => 'external',
            'direction' => 'outgoing',
            'subject' => 'Konsep Teguran K3 (Rejected)',
            'sender' => 'Komisaris',
            'recipient' => 'QHSE',
            'recipient_department_id' => $deptQhse->id,
            'letter_date' => '2026-05-02',
            'confidentiality' => 'Biasa',
            'approval_status' => 'rejected',
            'file_path' => 'private/letters/dummy.pdf',
            'created_by' => $auditor->id,
        ]);

        // 3. Surat keluar yang sudah approved tetapi milik Departemen Finance -> TIDAK BOLEH terlihat oleh Auditee QHSE
        $approvedFin = Letter::create([
            'letter_number' => '001/DK-BSP/KF/V/2026',
            'scope' => 'external',
            'direction' => 'outgoing',
            'subject' => 'Permintaan Rekonsiliasi Pajak Finance',
            'sender' => 'Komisaris',
            'recipient' => 'Finance',
            'recipient_department_id' => $deptFin->id,
            'letter_date' => '2026-05-03',
            'confidentiality' => 'Biasa',
            'approval_status' => 'approved',
            'file_path' => 'private/letters/dummy.pdf',
            'created_by' => $auditor->id,
        ]);

        // 4. Surat keluar yang sudah approved untuk Departemen QHSE -> WAJIB TERLIHAT & BISA DIUNDUH
        $approvedQhse = Letter::create([
            'letter_number' => '002/DK-BSP/TL/V/2026',
            'scope' => 'external',
            'direction' => 'outgoing',
            'subject' => 'Tindak Lanjut Audit Lingkungan QHSE',
            'sender' => 'Komisaris',
            'recipient' => 'QHSE',
            'recipient_department_id' => $deptQhse->id,
            'letter_date' => '2026-05-04',
            'confidentiality' => 'Rahasia',
            'approval_status' => 'approved',
            'followup_status' => 'pending',
            'file_path' => 'private/letters/dummy.pdf',
            'created_by' => $auditor->id,
        ]);

        $this->actingAs($auditeeQhse);

        // Hanya 1 surat resmi QHSE yang tampil
        $this->get(route('letters.external'))
            ->assertStatus(200)
            ->assertInertia(fn (Assert $page) => $page
                ->has('letters.data', 1)
                ->where('letters.data.0.id', $approvedQhse->id)
            );

        // Auditee dapat mengunduh surat approved milik departemennya sendiri
        $this->get(route('letters.download', $approvedQhse->id))->assertStatus(200);

        // IDOR Check: Auditee mencoba mengunduh surat departemen lain (meski sifat Biasa) & surat pending milik sendiri -> WAJIB 403
        $this->get(route('letters.download', $approvedFin->id))->assertStatus(403);
        $this->get(route('letters.download', $pendingQhse->id))->assertStatus(403);
    }

    public function test_auditee_can_update_external_letter_followup_only_for_own_department(): void
    {
        $deptQhse = Department::create(['code' => 'QHSE', 'name' => 'QHSE']);
        $deptFin = Department::create(['code' => 'FIN', 'name' => 'Finance']);
        $auditor = User::factory()->create(['role' => 'auditor']);
        $auditeeQhse = User::factory()->create([
            'role' => 'auditee',
            'department_id' => $deptQhse->id,
        ]);

        $ownLetter = Letter::create([
            'letter_number' => '010/DK-BSP/TL/VI/2026',
            'scope' => 'external',
            'direction' => 'outgoing',
            'subject' => 'Arahan Perbaikan Limbah B3',
            'sender' => 'Komisaris',
            'recipient' => 'QHSE',
            'recipient_department_id' => $deptQhse->id,
            'letter_date' => '2026-06-01',
            'confidentiality' => 'Terbatas',
            'approval_status' => 'approved',
            'followup_status' => 'pending',
            'created_by' => $auditor->id,
        ]);

        $otherDeptLetter = Letter::create([
            'letter_number' => '011/DK-BSP/TL/VI/2026',
            'scope' => 'external',
            'direction' => 'outgoing',
            'subject' => 'Arahan Audit Kas Finance',
            'sender' => 'Komisaris',
            'recipient' => 'Finance',
            'recipient_department_id' => $deptFin->id,
            'letter_date' => '2026-06-01',
            'confidentiality' => 'Terbatas',
            'approval_status' => 'approved',
            'followup_status' => 'pending',
            'created_by' => $auditor->id,
        ]);

        $this->actingAs($auditeeQhse);

        // Update tindak lanjut surat milik unit kerja sendiri -> Berhasil (in_progress -> completed)
        $this->patch(route('letters.update-followup', $ownLetter->id), [
            'followup_status' => 'in_progress',
            'followup_notes' => 'Sedang proses instalasi IPAL tambahan.',
        ])->assertRedirect();
        $this->assertSame('in_progress', $ownLetter->fresh()->followup_status);

        $this->patch(route('letters.update-followup', $ownLetter->id), [
            'followup_status' => 'completed',
            'followup_notes' => 'Instalasi selesai dan telah diverifikasi DLH.',
        ])->assertRedirect();
        $this->assertSame('completed', $ownLetter->fresh()->followup_status);

        // Mencoba update tindak lanjut surat unit kerja lain -> WAJIB DITOLAK (403)
        $this->patch(route('letters.update-followup', $otherDeptLetter->id), [
            'followup_status' => 'completed',
            'followup_notes' => 'Intervensi ilegal lintas departemen.',
        ])->assertStatus(403);
    }

    public function test_auditee_meeting_invitation_isolation_idor_protection_and_rbac_403(): void
    {
        Storage::fake('local');
        Storage::disk('local')->put('private/documents/rahasia_fin.pdf', 'SOP-SECRET');
        Storage::disk('local')->put('private/meetings/materi.pdf', 'MEETING-SECRET');
        Storage::disk('local')->put('private/kpis/bukti.pdf', 'KPI-SECRET');

        $admin = User::factory()->create(['role' => 'super_admin']);
        $manager = User::factory()->create(['role' => 'manager_spi']);
        $otherUser = User::factory()->create(['role' => 'auditor']);

        $deptQhse = Department::create(['code' => 'QHSE', 'name' => 'QHSE']);
        $deptFin = Department::create(['code' => 'FIN', 'name' => 'Finance']);
        $docType = DocumentType::firstOrCreate(['code' => 'SOP'], ['name' => 'SOP', 'is_active' => true]);
        $period = KpiPeriod::create(['year' => '2026', 'is_active' => true]);

        $auditee = User::factory()->create([
            'role' => 'auditee',
            'email' => 'pic.qhse@bsp.co.id',
            'department_id' => $deptQhse->id,
        ]);

        // Rapat 1: Auditee DIUNDANG -> boleh lihat detail, konfirmasi in-app RSVP, & unduh PDF Notulen
        $invitedMeeting = Meeting::create([
            'title' => 'Exit Meeting Evaluasi QHSE',
            'meeting_type' => 'Exit Meeting',
            'meeting_mode' => 'Offline',
            'platform' => 'Tatap Muka',
            'meeting_date_start' => '2026-08-10',
            'start_time' => '09:00',
            'location' => 'Ruang Rapat Lt. 6',
            'invitees' => [$auditee->email],
            'confidentiality' => 'Terbatas',
            'status' => 'Selesai',
            'attachment_path' => 'private/meetings/materi.pdf',
            'minutes_attendees' => 'Hadir lengkap',
            'minutes_basis' => 'Undangan resmi',
            'minutes_opening' => 'Dibuka Ketua',
            'minutes_directions' => 'Paparan QHSE',
            'minutes_responses' => 'Arahan Komisaris',
            'minutes_decisions' => 'Tindak lanjut 14 hari',
            'created_by' => $manager->id,
        ]);
        MeetingAttendance::create([
            'meeting_id' => $invitedMeeting->id,
            'user_id' => $auditee->id,
            'name' => $auditee->name,
            'email' => $auditee->email,
            'token' => Str::random(40),
            'status' => 'pending',
        ]);

        // Rapat 2: Auditee TIDAK DIUNDANG -> IDOR ke detail, lampiran, dan PDF WAJIB 403
        $uninvitedMeeting = Meeting::create([
            'title' => 'Rapat Tertutup Komisaris & Komite Remunerasi',
            'meeting_type' => 'Rapat Internal Komisaris',
            'meeting_mode' => 'Offline',
            'platform' => 'Tatap Muka',
            'meeting_date_start' => '2026-08-12',
            'start_time' => '13:00',
            'location' => 'Ruang VIP Komisaris',
            'invitees' => ['komisaris.utama@bsp.co.id'],
            'confidentiality' => 'Rahasia',
            'status' => 'Selesai',
            'attachment_path' => 'private/meetings/materi.pdf',
            'created_by' => $manager->id,
        ]);

        // Dokumen SOP Rahasia milik Departemen Finance -> IDOR WAJIB 403
        $secretDocFin = MasterDocument::create([
            'document_number' => 'FIN-BSP/SOP/099',
            'title' => 'SOP Audit Investigasi Keuangan',
            'department_id' => $deptFin->id,
            'document_type_id' => $docType->id,
            'version' => '01',
            'effective_date' => '2026-01-01',
            'control_status' => 'TERKENDALI',
            'confidentiality' => 'Sangat Rahasia',
            'file_path' => 'private/documents/rahasia_fin.pdf',
            'created_by' => $admin->id,
        ]);

        // Disposisi milik orang lain -> IDOR PDF & update status WAJIB 403
        $letter = Letter::create([
            'letter_number' => '055/IN/2026',
            'scope' => 'internal',
            'direction' => 'incoming',
            'subject' => 'Surat Internal Komisaris',
            'sender' => 'Direksi',
            'recipient' => 'Komisaris',
            'letter_date' => '2026-08-01',
            'confidentiality' => 'Rahasia',
            'approval_status' => 'approved',
            'created_by' => $otherUser->id,
        ]);
        $unassignedDisposition = Disposition::create([
            'letter_id' => $letter->id,
            'from_user_id' => $manager->id,
            'to_user_id' => $otherUser->id,
            'instruction' => 'Rahasia Internal',
            'urgency' => 'Segera',
            'due_date' => '2026-08-15',
            'status' => 'pending',
        ]);
        DispositionRecipient::create([
            'disposition_id' => $unassignedDisposition->id,
            'user_id' => $otherUser->id,
            'status' => 'pending',
        ]);

        // Bukti KPI internal Komisaris -> IDOR WAJIB 403 bagi Auditee
        $kpi = Kpi::create([
            'title' => 'KPI Internal Komisaris',
            'category' => 'Pengawasan',
            'target_value' => 10,
            'realization_value' => 10,
            'unit' => 'Laporan',
            'kpi_period_id' => $period->id,
            'polarity' => 'positive',
            'status' => 'Tercapai',
            'evidence_path' => 'private/kpis/bukti.pdf',
            'created_by' => $manager->id,
        ]);

        $this->actingAs($auditee);

        // Positif: Rapat yang mengundang Auditee dapat diakses & diunduh PDF Notulennya
        $this->get(route('meetings.show', $invitedMeeting->id))->assertStatus(200);
        $this->get(route('meetings.pdf', $invitedMeeting->id))->assertStatus(200);

        // Negatif 1: Auditee tidak boleh mengedit E-Notulen meskipun diundang & status Selesai
        $this->patch(route('meetings.update-minutes', $invitedMeeting->id), [
            'minutes_attendees' => 'Manipulasi',
            'minutes_basis' => 'Manipulasi',
            'minutes_opening' => 'Manipulasi',
            'minutes_directions' => 'Manipulasi',
            'minutes_responses' => 'Manipulasi',
            'minutes_decisions' => 'Manipulasi',
            'status' => 'Selesai',
        ])->assertStatus(403);

        // Negatif 2: Seluruh percobaan IDOR lintas hak akses WAJIB 403
        $this->get(route('meetings.show', $uninvitedMeeting->id))->assertStatus(403);
        $this->get(route('meetings.pdf', $uninvitedMeeting->id))->assertStatus(403);
        $this->get(route('meetings.download', $uninvitedMeeting->id))->assertStatus(403);
        $this->get(route('documents.download', $secretDocFin->id))->assertStatus(403);
        $this->get(route('dispositions.pdf', $unassignedDisposition->id))->assertStatus(403);
        $this->patch(route('dispositions.update-status', $unassignedDisposition->id), ['status' => 'completed'])->assertStatus(403);
        $this->get(route('kpis.evidence', $kpi->id))->assertStatus(403);

        // Negatif 3: Seluruh aksi Create/Update/Delete surat, disposisi, rapat, SOP, KPI, & Master Data WAJIB 403
        $this->post(route('letters.store'), [
            'letter_number' => 'ILEGAL-01',
            'scope' => 'external',
            'direction' => 'incoming',
            'subject' => 'Input Ilegal',
            'sender' => 'A',
            'recipient' => 'B',
            'letter_date' => '2026-08-01',
            'confidentiality' => 'Biasa',
            'file' => UploadedFile::fake()->create('a.pdf', 50, 'application/pdf'),
        ])->assertStatus(403);
        $this->delete(route('letters.destroy', $letter->id))->assertStatus(403);
        $this->post(route('dispositions.store'), [
            'letter_id' => $letter->id,
            'recipient_ids' => [$auditee->id],
            'urgency' => 'Biasa',
            'instruction' => 'Tes',
            'due_date' => '2026-08-20',
        ])->assertStatus(403);
        $this->get(route('users.index'))->assertStatus(403);
        $this->get(route('departments.index'))->assertStatus(403);
    }
}
