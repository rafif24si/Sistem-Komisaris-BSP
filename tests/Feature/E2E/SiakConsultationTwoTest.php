<?php

namespace Tests\Feature\E2E;

use App\Models\Department;
use App\Models\Disposition;
use App\Models\DispositionInstruction;
use App\Models\DocumentClassification;
use App\Models\DocumentStatus;
use App\Models\DocumentType;
use App\Models\FileAttachment;
use App\Models\Kpi;
use App\Models\KpiPeriod;
use App\Models\KpiUnit;
use App\Models\Letter;
use App\Models\LetterType;
use App\Models\MasterDocument;
use App\Models\Meeting;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class SiakConsultationTwoTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(PermissionSeeder::class);
    }

    public function test_external_incoming_and_outgoing_letters_follow_consultation_two_rules_without_followup(): void
    {
        Storage::fake('local');

        $admin = User::factory()->create(['role' => 'super_admin']);
        $deptOps = Department::create(['code' => 'OPS', 'name' => 'Operations']);
        $letterType = LetterType::firstOrCreate(['code' => 'SD'], ['name' => 'Surat Dinas', 'is_active' => true]);
        $clsBiasa = DocumentClassification::firstOrCreate(['code' => 'BIASA'], ['name' => 'Biasa', 'is_active' => true]);
        $clsRahasia = DocumentClassification::firstOrCreate(['code' => 'RAHASIA'], ['name' => 'Rahasia', 'is_active' => true]);

        $this->actingAs($admin);

        // 1. Surat Masuk Eksternal: Instansi Pengirim + PIC Pengirim (tanpa Dept Tujuan & tanpa Follow-Up)
        $this->post(route('letters.store'), [
            'scope' => 'external',
            'direction' => 'incoming',
            'letter_number' => '001/BUP-SIAK/XII/2026',
            'letter_type_id' => $letterType->id,
            'classification_id' => $clsBiasa->id,
            'subject' => 'Undangan Koordinasi Pemerintah Kabupaten Siak',
            'sender' => 'Pemerintah Kabupaten Siak',
            'sender_pic' => 'Sekretaris Daerah Kabupaten Siak',
            'letter_date' => '2026-12-16',
            'received_date' => '2026-12-17',
            'confidentiality' => 'Biasa',
            'attachments' => [
                UploadedFile::fake()->create('surat_pemkab.pdf', 130, 'application/pdf'),
            ],
        ])->assertRedirect(route('letters.external'));

        $extIn = Letter::where('letter_number', '001/BUP-SIAK/XII/2026')->firstOrFail();
        $this->assertSame('Pemerintah Kabupaten Siak', $extIn->sender);
        $this->assertSame('Sekretaris Daerah Kabupaten Siak', $extIn->sender_pic);
        $this->assertNull($extIn->recipient_department_id);
        $this->assertNull($extIn->recipient_institution);
        $this->assertNull($extIn->recipient_pic);
        $this->assertSame('not_required', $extIn->followup_status);

        // 2. Surat Keluar Eksternal wajib Instansi Tujuan (recipient_institution)
        $this->post(route('letters.store'), [
            'scope' => 'external',
            'direction' => 'outgoing',
            'letter_type_id' => $letterType->id,
            'subject' => 'Balasan Tanpa Instansi Tujuan',
            'recipient' => 'Bupati Siak',
            'letter_date' => '2026-12-18',
            'confidentiality' => 'Biasa',
            'attachments' => [UploadedFile::fake()->create('balasan.pdf', 80, 'application/pdf')],
        ])->assertSessionHasErrors('recipient_institution');

        // 3. Surat Keluar Eksternal lengkap: tanpa sender (otomatis Komisaris PT BSP) & tanpa Departemen Tujuan (null + 0 pivot)
        $this->post(route('letters.store'), [
            'scope' => 'external',
            'direction' => 'outgoing',
            'letter_type_id' => $letterType->id,
            'classification_id' => $clsRahasia->id,
            'subject' => 'Tanggapan Resmi Komisaris atas Undangan Pemkab Siak',
            'recipient_institution' => 'Pemerintah Kabupaten Siak',
            'recipient' => 'Bupati Siak',
            'recipient_pic' => 'Staf Protokol Pemkab Siak',
            'department_ids' => [$deptOps->id], // harus diabaikan/dikosongkan untuk keluar eksternal
            'letter_date' => '2026-12-18',
            'received_date' => '2026-12-18',
            'confidentiality' => 'Rahasia',
            'attachments' => [
                UploadedFile::fake()->create('balasan_resmi.pdf', 150, 'application/pdf'),
                UploadedFile::fake()->create('tanda_terima.jpg', 90, 'image/jpeg'),
            ],
        ])->assertRedirect(route('letters.external'));

        $extOut = Letter::where('subject', 'Tanggapan Resmi Komisaris atas Undangan Pemkab Siak')->firstOrFail();
        $this->assertSame('Komisaris PT Bumi Siak Pusako', $extOut->sender);
        $this->assertNull($extOut->sender_department_id);
        $this->assertNull($extOut->sender_pic);
        $this->assertNull($extOut->recipient_department_id);
        $this->assertCount(0, $extOut->targetDepartments);
        $this->assertSame('Pemerintah Kabupaten Siak', $extOut->recipient_institution);
        $this->assertSame('Bupati Siak', $extOut->recipient);
        $this->assertSame('Staf Protokol Pemkab Siak', $extOut->recipient_pic);
        $this->assertCount(2, $extOut->attachments);
    }

    public function test_cc_letters_internal_and_external_save_sender_pic_and_side_by_side_original_targets(): void
    {
        Storage::fake('local');

        $admin = User::factory()->create(['role' => 'super_admin']);
        $deptEa = Department::create(['code' => 'EA', 'name' => 'External Affairs']);
        $deptDir = Department::create(['code' => 'DIR', 'name' => 'Direktur']);
        $letterType = LetterType::firstOrCreate(['code' => 'SD'], ['name' => 'Surat Dinas', 'is_active' => true]);

        $this->actingAs($admin);

        // 1. Surat Tembusan Internal: Departemen Asal + PIC Pengirim + Departemen Tujuan & Pejabat Tujuan
        $this->post(route('letters.store'), [
            'scope' => 'internal',
            'direction' => 'cc',
            'letter_number' => 'CC-INT-001/EA/XII/2026',
            'letter_type_id' => $letterType->id,
            'subject' => 'Tembusan Laporan Koordinasi Operasional',
            'sender_department_id' => $deptEa->id,
            'sender_pic' => 'Manajer EA',
            'recipient_department_id' => $deptDir->id,
            'recipient' => 'Pak Robi / Robi Junipa, S.T.',
            'letter_date' => '2026-12-17',
            'confidentiality' => 'Biasa',
            'attachments' => [UploadedFile::fake()->create('cc_int.pdf', 100, 'application/pdf')],
        ])->assertRedirect(route('letters.internal'));

        $ccInt = Letter::where('letter_number', 'CC-INT-001/EA/XII/2026')->firstOrFail();
        $this->assertSame($deptEa->id, $ccInt->sender_department_id);
        $this->assertSame('EA - External Affairs', $ccInt->sender);
        $this->assertSame('Manajer EA', $ccInt->sender_pic);
        $this->assertSame($deptDir->id, $ccInt->recipient_department_id);
        $this->assertSame('Pak Robi / Robi Junipa, S.T.', $ccInt->recipient);
        $this->assertNull($ccInt->recipient_pic);
        $this->assertNull($ccInt->recipient_institution);

        // 2. Surat Tembusan Eksternal: Instansi Pengirim + PIC Pengirim + Departemen Tujuan & Pejabat Tujuan
        $this->post(route('letters.store'), [
            'scope' => 'external',
            'direction' => 'cc',
            'letter_number' => 'CC-EXT-002/SKK/XII/2026',
            'letter_type_id' => $letterType->id,
            'subject' => 'Tembusan Evaluasi Produksi WK CPP',
            'sender' => 'SKK Migas Perwakilan Sumbagut',
            'sender_pic' => 'Kepala Divisi Operasi',
            'recipient_department_id' => $deptDir->id,
            'recipient' => 'Robi Junipa, S.T. (Direktur)',
            'letter_date' => '2026-12-18',
            'confidentiality' => 'Biasa',
            'attachments' => [UploadedFile::fake()->create('cc_ext.pdf', 110, 'application/pdf')],
        ])->assertRedirect(route('letters.external'));

        $ccExt = Letter::where('letter_number', 'CC-EXT-002/SKK/XII/2026')->firstOrFail();
        $this->assertNull($ccExt->sender_department_id);
        $this->assertSame('SKK Migas Perwakilan Sumbagut', $ccExt->sender);
        $this->assertSame('Kepala Divisi Operasi', $ccExt->sender_pic);
        $this->assertSame($deptDir->id, $ccExt->recipient_department_id);
        $this->assertSame('Robi Junipa, S.T. (Direktur)', $ccExt->recipient);
        $this->assertNull($ccExt->recipient_pic);
    }

    public function test_external_incoming_letter_flows_directly_into_centralized_disposition_dropdown(): void
    {
        Storage::fake('local');

        $admin = User::factory()->create(['role' => 'super_admin']);
        $staff = User::factory()->create(['role' => 'auditor']);
        $staff->syncDefaultRolePermissions();
        $instruction = DispositionInstruction::firstOrCreate(['name' => 'Untuk Ditindaklanjuti'], ['order_index' => 1, 'is_active' => true]);

        $this->actingAs($admin);

        // Catat surat masuk dari Bupati Siak
        $this->post(route('letters.store'), [
            'scope' => 'external',
            'direction' => 'incoming',
            'letter_number' => '100/BUPATI-SIAK/XII/2026',
            'subject' => 'Permohonan Dukungan CSR Kabupaten Siak',
            'sender' => 'Pemerintah Kabupaten Siak',
            'sender_pic' => 'Bupati Siak',
            'letter_date' => '2026-12-18',
            'confidentiality' => 'Biasa',
            'attachments' => [UploadedFile::fake()->create('bupati.pdf', 90, 'application/pdf')],
        ])->assertRedirect(route('letters.external'));

        $bupatiLetter = Letter::where('letter_number', '100/BUPATI-SIAK/XII/2026')->firstOrFail();

        // Surat tersebut langsung tersedia di dropdown Disposisi (belum didisposisi)
        $this->get(route('dispositions.index'))
            ->assertStatus(200)
            ->assertInertia(fn (Assert $page) => $page
                ->where('incomingLetters', fn ($items) => collect($items)->pluck('id')->contains($bupatiLetter->id))
            );

        // Terbitkan Disposisi -> surat hilang dari dropdown belum didisposisi
        $this->post(route('dispositions.store'), [
            'letter_id' => $bupatiLetter->id,
            'recipient_ids' => [$staff->id],
            'urgency' => 'Segera',
            'instruction' => $instruction->name,
            'notes' => 'Mohon segera ditelaah dan siapkan tanggapan.',
            'due_date' => '2026-12-24',
        ])->assertRedirect(route('dispositions.index'));

        $this->get(route('dispositions.index'))
            ->assertStatus(200)
            ->assertInertia(fn (Assert $page) => $page
                ->where('incomingLetters', fn ($items) => ! collect($items)->pluck('id')->contains($bupatiLetter->id))
            );
    }

    public function test_all_pdf_templates_always_print_h_heriyanto_sh_and_never_superadmin_email(): void
    {
        // Uji ekstrem: bahkan bila nama di tabel users masih berisi email 'superadmin@bsp.co.id' atau 'Super Administrator'
        $emailNamedAdmin = User::factory()->create([
            'name' => 'superadmin@bsp.co.id',
            'email' => 'superadmin@bsp.co.id',
            'role' => 'super_admin',
        ]);

        $this->assertSame('H. Heriyanto, S.H', $emailNamedAdmin->getFormalSignerName());
        $this->assertSame('H. Heriyanto, S.H', User::resolveFormalSignerName('Super Administrator'));
        $this->assertSame('H. Heriyanto, S.H', User::resolveFormalSignerName('Super Admin'));
        $this->assertSame('H. Heriyanto, S.H', User::resolveFormalSignerName('Komisaris'));
        $this->assertSame('Bambang Irawan', User::resolveFormalSignerName('Bambang Irawan', 'komite_audit'));

        $letter = Letter::create([
            'letter_number' => 'PDF-TEST-001/2026',
            'scope' => 'external',
            'direction' => 'incoming',
            'subject' => 'Uji Cetak TTD PDF SIAK',
            'sender' => 'Pemerintah Kabupaten Siak',
            'sender_pic' => 'Sekda Siak',
            'recipient' => 'Komisaris PT Bumi Siak Pusako',
            'letter_date' => '2026-12-18',
            'confidentiality' => 'Biasa',
            'approval_status' => 'approved',
            'created_by' => $emailNamedAdmin->id,
        ]);

        $disposition = Disposition::create([
            'letter_id' => $letter->id,
            'from_user_id' => $emailNamedAdmin->id,
            'to_user_id' => $emailNamedAdmin->id,
            'urgency' => 'Segera',
            'instruction' => 'Untuk Ditindaklanjuti',
            'notes' => 'Uji TTD Disposisi.',
            'due_date' => '2026-12-25',
            'status' => 'pending',
        ]);
        $disposition->load(['letter', 'sender', 'recipient', 'recipients.user.department']);

        // 1. PDF Disposisi HTML -> wajib H. Heriyanto, S.H & 0 superadmin@bsp.co.id
        $dispHtml = view('pdf.disposition', [
            'disposition' => $disposition,
            'allInstructions' => ['Untuk Ditindaklanjuti'],
            'bspLogoBase64' => null,
            'skkLogoBase64' => null,
            'signerName' => $emailNamedAdmin->getFormalSignerName(),
            'senderTitle' => 'Komisaris',
            'printedAt' => '18 Desember 2026, 15:00 WIB',
        ])->render();

        $this->assertStringContainsString('H. Heriyanto, S.H', $dispHtml);
        $this->assertStringNotContainsString('superadmin@bsp.co.id', $dispHtml);
        $this->assertDoesNotMatchRegularExpression('/Komisaris\s*<\/div>\s*<div[^>]*>\s*PT Bumi Siak Pusako/i', $dispHtml);

        // 2. PDF KPI Summary HTML -> wajib H. Heriyanto, S.H & 0 superadmin@bsp.co.id
        $period = KpiPeriod::create(['year' => '2026', 'is_active' => true]);
        $unit = KpiUnit::firstOrCreate(['name' => 'Dokumen'], ['is_active' => true]);
        $kpi = Kpi::create([
            'title' => 'KPI Uji TTD',
            'category' => 'Pengawasan',
            'target_value' => 10,
            'realization_value' => 6,
            'unit' => 'Dokumen',
            'kpi_unit_id' => $unit->id,
            'kpi_period_id' => $period->id,
            'polarity' => 'positive',
            'status' => 'Dalam Proses',
            'created_by' => $emailNamedAdmin->id,
        ]);

        $kpiHtml = view('pdf.kpi_summary', [
            'period' => $period,
            'year' => '2026',
            'kpis' => collect([$kpi]),
            'totalKpis' => 1,
            'achievedKpis' => 0,
            'inProgressKpis' => 1,
            'needAttentionKpis' => 0,
            'notAchievedKpis' => 0,
            'avgAchievement' => 60,
            'categoryStats' => ['Pengawasan' => ['name' => 'Pengawasan', 'total' => 1, 'achieved' => 0, 'avgPct' => 60]],
            'skkLogoBase64' => null,
            'bspLogoBase64' => null,
            'signerTitle' => 'Komisaris',
            'printedBy' => 'superadmin@bsp.co.id',
            'printedAt' => '18 Desember 2026, 15:00 WIB',
        ])->render();

        $this->assertStringContainsString('H. Heriyanto, S.H', $kpiHtml);
        $this->assertStringNotContainsString('superadmin@bsp.co.id', $kpiHtml);

        // 3. PDF Notulen HTML -> wajib H. Heriyanto, S.H & 0 superadmin@bsp.co.id
        $meeting = Meeting::create([
            'title' => 'Rapat Uji TTD PDF',
            'meeting_type' => 'Rapat Pleno Komisaris',
            'meeting_mode' => 'Offline',
            'meeting_date_start' => '2026-12-18',
            'start_time' => '09:00',
            'location' => 'Ruang Pedada Lt. 6',
            'invitees' => [],
            'confidentiality' => 'Umum',
            'status' => 'Selesai',
            'created_by' => $emailNamedAdmin->id,
        ]);

        $notulenHtml = view('pdf.notulen', [
            'meeting' => $meeting,
            'bspLogoBase64' => null,
            'skkLogoBase64' => null,
            'komisarisName' => 'superadmin@bsp.co.id',
            'directorName' => 'Direktur',
        ])->render();

        $this->assertStringContainsString('H. Heriyanto, S.H', $notulenHtml);
        $this->assertStringNotContainsString('superadmin@bsp.co.id', $notulenHtml);

        // 4. PDF Guide HTML -> wajib H. Heriyanto, S.H & 0 superadmin@bsp.co.id
        $guideHtml = view('pdf.guide', [
            'chapters' => [],
            'totalChapters' => 0,
            'isSuperAdmin' => true,
            'skkLogoBase64' => null,
            'bspLogoBase64' => null,
            'downloadedBy' => 'superadmin@bsp.co.id',
            'downloadedAt' => '18 Desember 2026, 15:00 WIB',
        ])->render();

        $this->assertStringContainsString('H. Heriyanto, S.H', $guideHtml);
        $this->assertStringNotContainsString('superadmin@bsp.co.id', $guideHtml);

        // 5. Endpoint HTTP PDF controller seluruhnya merespons 200 application/pdf
        $this->actingAs($emailNamedAdmin);
        $this->get(route('dispositions.pdf', $disposition->id))->assertStatus(200);
        $this->get(route('kpis.report_summary.pdf', ['kpi_period_id' => $period->id]))->assertStatus(200);
        $this->get(route('meetings.pdf', $meeting->id))->assertStatus(200);
        $this->get(route('guide.pdf'))->assertStatus(200);
    }

    public function test_multi_department_outgoing_letter_approval_notifies_all_target_departments_and_isolates_others(): void
    {
        Storage::fake('local');

        $admin = User::factory()->create(['role' => 'super_admin']);
        $deptFin = Department::create(['code' => 'FIN', 'name' => 'Finance']);
        $deptOps = Department::create(['code' => 'OPS', 'name' => 'Operations']);
        $deptHcm = Department::create(['code' => 'HCM', 'name' => 'Human Capital']);

        $auditeeFin = User::factory()->create(['role' => 'auditee', 'department_id' => $deptFin->id]);
        $auditeeFin->syncDefaultRolePermissions();
        $auditeeOps = User::factory()->create(['role' => 'auditee', 'department_id' => $deptOps->id]);
        $auditeeOps->syncDefaultRolePermissions();
        $auditeeHcm = User::factory()->create(['role' => 'auditee', 'department_id' => $deptHcm->id]);
        $auditeeHcm->syncDefaultRolePermissions();

        $letterType = LetterType::firstOrCreate(['code' => 'SD'], ['name' => 'Surat Dinas', 'is_active' => true]);

        $this->actingAs($admin);
        $this->post(route('letters.store'), [
            'scope' => 'internal',
            'direction' => 'outgoing',
            'letter_type_id' => $letterType->id,
            'subject' => 'Edaran Audit Multi Departemen FIN & OPS',
            'department_ids' => [$deptFin->id, $deptOps->id],
            'recipient' => 'Kepala Departemen Finance & Operations',
            'recipient_pic' => 'Admin Unit',
            'letter_date' => '2026-12-18',
            'confidentiality' => 'Biasa',
            'attachments' => [UploadedFile::fake()->create('edaran.pdf', 100, 'application/pdf')],
        ])->assertRedirect(route('letters.internal'));

        $letter = Letter::where('subject', 'Edaran Audit Multi Departemen FIN & OPS')->firstOrFail();

        // Approve surat keluar -> seluruh departemen di pivot letter_departments wajib mendapat notifikasi
        $this->patch(route('letters.approve', $letter->id), [
            'approval_status' => 'approved',
            'approval_notes' => 'Disetujui untuk segera ditindaklanjuti.',
        ])->assertRedirect();

        $this->assertTrue(
            $auditeeFin->fresh()->notifications()->where('data', 'like', '%"reference_type":"letter_received"%')->where('data', 'like', '%"reference_id":"' . $letter->id . '"%')->exists(),
            'Auditee departemen pertama (FIN) wajib menerima notifikasi.'
        );
        $this->assertTrue(
            $auditeeOps->fresh()->notifications()->where('data', 'like', '%"reference_type":"letter_received"%')->where('data', 'like', '%"reference_id":"' . $letter->id . '"%')->exists(),
            'Auditee departemen kedua pada pivot multi-departemen (OPS) wajib menerima notifikasi.'
        );
        $this->assertFalse(
            $auditeeHcm->fresh()->notifications()->where('data', 'like', '%"reference_type":"letter_received"%')->where('data', 'like', '%"reference_id":"' . $letter->id . '"%')->exists(),
            'Auditee departemen yang tidak dituju (HCM) tidak boleh menerima notifikasi.'
        );
    }

    public function test_attachment_deletion_enforces_idor_department_scope_approved_lock_and_ownership(): void
    {
        Storage::fake('local');

        $admin = User::factory()->create(['role' => 'super_admin']);
        $auditor = User::factory()->create(['role' => 'auditor']);
        $auditor->syncDefaultRolePermissions();

        $deptFin = Department::create(['code' => 'FIN', 'name' => 'Finance']);
        $deptOps = Department::create(['code' => 'OPS', 'name' => 'Operations']);
        $auditeeFin = User::factory()->create(['role' => 'auditee', 'department_id' => $deptFin->id]);
        $auditeeFin->syncDefaultRolePermissions();

        // 1. Surat Eksternal milik departemen OPS -> Auditee FIN dilarang hapus lampirannya (403)
        $opsLetter = Letter::create([
            'letter_number' => 'EXT-OPS-001/2026',
            'scope' => 'external',
            'direction' => 'incoming',
            'subject' => 'Surat Eksternal OPS',
            'sender' => 'SKK Migas',
            'recipient' => 'Komisaris PT Bumi Siak Pusako',
            'recipient_department_id' => $deptOps->id,
            'letter_date' => '2026-12-18',
            'confidentiality' => 'Biasa',
            'approval_status' => 'approved',
            'created_by' => $admin->id,
        ]);
        $opsAtt = FileAttachment::create([
            'attachable_type' => Letter::class,
            'attachable_id' => $opsLetter->id,
            'original_name' => 'ops.pdf',
            'stored_path' => 'attachments/letters/ops.pdf',
            'mime_type' => 'application/pdf',
            'file_size' => 1024,
            'uploaded_by' => $admin->id,
        ]);

        // 2. Surat Keluar yang sudah approved -> Auditor (non-super_admin) dilarang hapus lampirannya (403)
        $approvedOutgoing = Letter::create([
            'letter_number' => '001/KOM-BSP/SD/XII/2026',
            'scope' => 'internal',
            'direction' => 'outgoing',
            'subject' => 'Surat Keluar Resmi Terkunci',
            'sender' => 'Komisaris PT Bumi Siak Pusako',
            'recipient' => 'Kepala Departemen Finance',
            'recipient_department_id' => $deptFin->id,
            'letter_date' => '2026-12-18',
            'confidentiality' => 'Biasa',
            'approval_status' => 'approved',
            'created_by' => $auditor->id,
        ]);
        $lockedAtt = FileAttachment::create([
            'attachable_type' => Letter::class,
            'attachable_id' => $approvedOutgoing->id,
            'original_name' => 'locked.pdf',
            'stored_path' => 'attachments/letters/locked.pdf',
            'mime_type' => 'application/pdf',
            'file_size' => 1024,
            'uploaded_by' => $auditor->id,
        ]);

        // 3. Disposisi milik Admin -> Auditor & Auditee dilarang hapus lampirannya (403)
        $disposition = Disposition::create([
            'letter_id' => $opsLetter->id,
            'from_user_id' => $admin->id,
            'to_user_id' => $auditeeFin->id,
            'urgency' => 'Segera',
            'instruction' => 'Untuk Ditindaklanjuti',
            'due_date' => '2026-12-25',
            'status' => 'pending',
        ]);
        $dispAtt = FileAttachment::create([
            'attachable_type' => Disposition::class,
            'attachable_id' => $disposition->id,
            'original_name' => 'disp.pdf',
            'stored_path' => 'attachments/dispositions/disp.pdf',
            'mime_type' => 'application/pdf',
            'file_size' => 1024,
            'uploaded_by' => $admin->id,
        ]);

        // 4. Rapat Terbatas (tidak mengundang auditeeFin) -> Auditee dilarang hapus lampirannya (403)
        $secretMeeting = Meeting::create([
            'title' => 'Rapat Terbatas Komisaris',
            'meeting_type' => 'Rapat Pleno Komisaris',
            'meeting_mode' => 'Offline',
            'meeting_date_start' => '2026-12-18',
            'start_time' => '10:00',
            'location' => 'Ruang Komisaris',
            'invitees' => ['superadmin@bsp.co.id'],
            'confidentiality' => 'Terbatas',
            'status' => 'Terjadwal',
            'created_by' => $admin->id,
        ]);
        $meetingAtt = FileAttachment::create([
            'attachable_type' => Meeting::class,
            'attachable_id' => $secretMeeting->id,
            'original_name' => 'notulen_rahasia.pdf',
            'stored_path' => 'attachments/meetings/notulen_rahasia.pdf',
            'mime_type' => 'application/pdf',
            'file_size' => 1024,
            'uploaded_by' => $admin->id,
        ]);

        $this->actingAs($auditeeFin)->delete(route('attachments.destroy', $opsAtt->id))->assertStatus(403);
        $this->actingAs($auditor)->delete(route('attachments.destroy', $lockedAtt->id))->assertStatus(403);
        $this->actingAs($auditor)->delete(route('attachments.destroy', $dispAtt->id))->assertStatus(403);
        $this->actingAs($auditeeFin)->delete(route('attachments.destroy', $dispAtt->id))->assertStatus(403);
        $this->actingAs($auditeeFin)->delete(route('attachments.destroy', $meetingAtt->id))->assertStatus(403);

        // Super Admin tetap berwenang menghapus lampiran (soft delete)
        $this->actingAs($admin)->delete(route('attachments.destroy', $dispAtt->id))->assertRedirect();
        $this->assertSoftDeleted('file_attachments', ['id' => $dispAtt->id]);
    }

    public function test_master_document_statuses_crud_system_guard_and_integration_with_master_documents(): void
    {
        Storage::fake('local');

        $admin = User::factory()->create(['role' => 'super_admin']);
        $dept = Department::create(['code' => 'KOMISARIS', 'name' => 'Komisaris']);
        $docType = DocumentType::firstOrCreate(['code' => 'SOP'], ['name' => 'Standard Operating Procedure', 'is_active' => true]);

        $this->actingAs($admin);

        // 1. 2 status bawaan sistem (Berlaku & Tidak Berlaku) tersedia pada /document-statuses
        $this->get(route('document-statuses.index'))
            ->assertStatus(200)
            ->assertInertia(fn (Assert $page) => $page
                ->component('MasterData/DocumentStatuses/Index')
                ->where('statuses.data', fn ($items) => collect($items)->pluck('name')->contains('Berlaku')
                    && collect($items)->pluck('name')->contains('Tidak Berlaku')
                    && ! collect($items)->pluck('code')->contains('TIDAK_TERKENDALI'))
            );

        // 2. Status inti sistem tidak boleh dihapus
        $coreStatus = DocumentStatus::where('code', 'TERKENDALI')->firstOrFail();
        $this->delete(route('document-statuses.destroy', $coreStatus->id))
            ->assertRedirect()
            ->assertSessionHas('error');
        $this->assertDatabaseHas('document_statuses', ['id' => $coreStatus->id, 'deleted_at' => null]);

        // 3. Tambah status kelayakan kustom baru & gunakan pada Dokumen Master SOP
        $this->post(route('document-statuses.store'), [
            'code' => 'REVISI',
            'name' => 'Dalam Proses Revisi',
            'is_active' => true,
        ])->assertRedirect(route('document-statuses.index'));

        $customStatus = DocumentStatus::where('code', 'REVISI')->firstOrFail();

        $this->post(route('documents.store'), [
            'document_number' => 'KOM-BSP/SOP/099',
            'title' => 'SOP Uji Status Kelayakan Kustom',
            'department_id' => $dept->id,
            'document_type_id' => $docType->id,
            'effective_date' => '2026-12-18',
            'control_status' => 'REVISI',
            'document_status_id' => $customStatus->id,
            'confidentiality' => 'Biasa',
            'attachments' => [UploadedFile::fake()->create('sop_revisi.pdf', 120, 'application/pdf')],
        ])->assertRedirect(route('documents.index'));

        $doc = MasterDocument::where('document_number', 'KOM-BSP/SOP/099')->firstOrFail();
        $this->assertSame('REVISI', $doc->control_status);
        $this->assertSame($customStatus->id, $doc->document_status_id);

        // 4. Status yang masih digunakan dokumen aktif dilarang dihapus
        $this->delete(route('document-statuses.destroy', $customStatus->id))
            ->assertRedirect()
            ->assertSessionHas('error');

        // 5. Status kustom tidak terpakai dapat dihapus (soft-delete) lalu di-auto-restore saat dibuat ulang
        $this->post(route('document-statuses.store'), [
            'code' => 'DRAFT_SOP',
            'name' => 'Draf Penyusunan',
            'is_active' => true,
        ])->assertRedirect(route('document-statuses.index'));

        $draftStatus = DocumentStatus::where('code', 'DRAFT_SOP')->firstOrFail();
        $this->delete(route('document-statuses.destroy', $draftStatus->id))->assertRedirect();
        $this->assertSoftDeleted('document_statuses', ['id' => $draftStatus->id]);

        $this->post(route('document-statuses.store'), [
            'code' => 'DRAFT_SOP',
            'name' => 'Draf Penyusunan Ulang',
            'is_active' => true,
        ])->assertRedirect(route('document-statuses.index'));

        $restored = DocumentStatus::where('code', 'DRAFT_SOP')->firstOrFail();
        $this->assertSame($draftStatus->id, $restored->id);
        $this->assertSame('Draf Penyusunan Ulang', $restored->name);
    }
}
