<?php

namespace Tests\Feature\E2E;

use App\Models\ActivityLog;
use App\Models\Department;
use App\Models\Disposition;
use App\Models\DocumentType;
use App\Models\FileAttachment;
use App\Models\Kpi;
use App\Models\KpiPeriod;
use App\Models\Letter;
use App\Models\MasterDocument;
use App\Models\MasterRole;
use App\Models\Meeting;
use App\Models\MeetingAttendance;
use App\Models\Permission;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class FinalSecurityAndRoleAuditTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(\Database\Seeders\PermissionSeeder::class);
    }

    public function test_security_headers_are_applied_on_web_responses_and_hsts_on_https(): void
    {
        $guestResponse = $this->get(route('login'));
        $guestResponse->assertOk()
            ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin')
            ->assertHeader('Permissions-Policy', 'camera=(), microphone=(), geolocation=()')
            ->assertHeaderMissing('Strict-Transport-Security');

        $admin = User::factory()->create(['role' => 'super_admin']);
        $authResponse = $this->actingAs($admin)->get(route('dashboard'));
        $authResponse->assertOk()
            ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
            ->assertHeader('X-Content-Type-Options', 'nosniff');

        $httpsResponse = $this->actingAs($admin)->get('https://localhost/dashboard');
        $httpsResponse->assertOk()
            ->assertHeader('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
    }

    public function test_password_recovery_and_rsvp_routes_enforce_rate_limiting(): void
    {
        Notification::fake();

        for ($i = 0; $i < 6; $i++) {
            $this->post(route('password.email'), ['email' => 'notfound@bsp.co.id']);
        }
        $this->post(route('password.email'), ['email' => 'notfound@bsp.co.id'])
            ->assertStatus(429);

        for ($i = 0; $i < 6; $i++) {
            $this->withServerVariables(['REMOTE_ADDR' => '10.10.10.2'])
                ->post(route('password.store'), [
                    'token' => 'invalid-token',
                    'email' => 'notfound@bsp.co.id',
                    'password' => 'Password123!',
                    'password_confirmation' => 'Password123!',
                ]);
        }
        $this->withServerVariables(['REMOTE_ADDR' => '10.10.10.2'])
            ->post(route('password.store'), [
                'token' => 'invalid-token',
                'email' => 'notfound@bsp.co.id',
                'password' => 'Password123!',
                'password_confirmation' => 'Password123!',
            ])
            ->assertStatus(429);

        $rsvpRoute = app('router')->getRoutes()->getByName('meetings.rsvp');
        $this->assertNotNull($rsvpRoute);
        $this->assertContains('throttle:30,1', $rsvpRoute->gatherMiddleware());
    }

    public function test_uploaded_file_spoofed_php_extension_is_neutralized_to_mime_extension(): void
    {
        Storage::fake('local');

        $admin = User::factory()->create(['role' => 'super_admin']);

        // 1. Both raw PHP and MIME-spoofed .php uploads are strictly rejected by validation
        $rawPhp = UploadedFile::fake()->createWithContent('shell.php', '<?php echo "owned"; ?>');
        $this->actingAs($admin)->post(route('letters.store'), [
            'letter_number' => '000/KOM-BSP/UM/XII/2026',
            'scope' => 'internal',
            'direction' => 'incoming',
            'letter_type_code' => 'UM',
            'subject' => 'Tolak Skrip PHP',
            'sender' => 'Direksi',
            'recipient' => 'Komisaris',
            'letter_date' => '2026-12-10',
            'confidentiality' => 'Biasa',
            'file' => $rawPhp,
        ])->assertSessionHasErrors('file');

        $spoofedPhp = UploadedFile::fake()->create('evil.php', 10, 'application/pdf');
        $this->actingAs($admin)->post(route('letters.store'), [
            'letter_number' => '000B/KOM-BSP/UM/XII/2026',
            'scope' => 'internal',
            'direction' => 'incoming',
            'letter_type_code' => 'UM',
            'subject' => 'Tolak File Ekstensi PHP',
            'sender' => 'Direksi',
            'recipient' => 'Komisaris',
            'letter_date' => '2026-12-10',
            'confidentiality' => 'Biasa',
            'file' => $spoofedPhp,
        ])->assertSessionHasErrors('file');

        // 2. Real UploadedFile with valid PDF bytes disguised as .jpg is normalized to MIME-derived .pdf extension
        $pdfBytes = "%PDF-1.4\n1 0 obj\n<< /Type /Catalog >>\nendobj\ntrailer\n<< /Root 1 0 R >>\n%%EOF";
        $tmpPath = tempnam(sys_get_temp_dir(), 'sec_pdf_');
        file_put_contents($tmpPath, $pdfBytes);
        $disguisedFile = new UploadedFile($tmpPath, 'disguised.jpg', 'image/jpeg', null, true);

        $this->actingAs($admin)->post(route('letters.store'), [
            'letter_number' => '001/KOM-BSP/UM/XII/2026',
            'scope' => 'internal',
            'direction' => 'incoming',
            'letter_type_code' => 'UM',
            'subject' => 'Uji Netralisasi Ekstensi Spoof',
            'sender' => 'Direksi',
            'recipient' => 'Komisaris',
            'letter_date' => '2026-12-10',
            'confidentiality' => 'Biasa',
            'file' => $disguisedFile,
        ])->assertRedirect(route('letters.internal'));

        @unlink($tmpPath);

        $letter = Letter::latest('id')->firstOrFail();
        $this->assertStringEndsWith('.pdf', $letter->file_path);
        $this->assertStringNotContainsString('.jpg', $letter->file_path);
        Storage::disk('local')->assertExists($letter->file_path);
    }

    public function test_full_cross_role_simulation_komisaris_komite_audit_manager_auditor_pjs_auditee_and_public(): void
    {
        Storage::fake('local');

        $deptFin = Department::firstOrCreate(['code' => 'FIN'], ['name' => 'Finance']);
        $deptOps = Department::firstOrCreate(['code' => 'OPS'], ['name' => 'Operations']);
        $docType = DocumentType::firstOrCreate(['code' => 'SOP'], ['name' => 'Standard Operating Procedure']);
        $period = KpiPeriod::firstOrCreate(['year' => '2026'], ['is_active' => true]);

        MasterRole::updateOrCreate(['code' => 'komisaris'], ['name' => 'Komisaris', 'access_scope' => MasterRole::SCOPE_INTERNAL, 'is_active' => true, 'is_system' => false, 'order_index' => 2]);
        MasterRole::updateOrCreate(['code' => 'komite_audit'], ['name' => 'Komite Audit', 'access_scope' => MasterRole::SCOPE_INTERNAL, 'is_active' => true, 'is_system' => false, 'order_index' => 3]);
        MasterRole::updateOrCreate(['code' => 'manager'], ['name' => 'Manager', 'access_scope' => MasterRole::SCOPE_INTERNAL, 'is_active' => true, 'is_system' => false, 'order_index' => 4]);

        $admin = User::factory()->create(['role' => 'super_admin']);

        $komisaris = User::factory()->create([
            'name' => 'Pejabat Komisaris',
            'role' => 'komisaris',
            'department_id' => $deptFin->id,
            'has_custom_permissions' => true,
        ]);
        $komisaris->permissions()->sync(
            Permission::whereIn('name', ['read_letters_internal', 'approve_letter', 'read_disposition', 'create_disposition'])->pluck('id')->all()
        );

        $komiteAudit = User::factory()->create([
            'name' => 'Ketua Komite Audit',
            'role' => 'komite_audit',
            'has_custom_permissions' => true,
        ]);
        $komiteAudit->permissions()->sync(
            Permission::whereIn('name', ['read_letters_internal', 'read_kpi'])->pluck('id')->all()
        );

        $manager = User::factory()->create([
            'name' => 'Manager Terkait',
            'role' => 'manager',
            'has_custom_permissions' => true,
        ]);
        $manager->permissions()->sync(
            Permission::whereIn('name', ['read_meeting', 'read_minutes'])->pluck('id')->all()
        );

        $auditor = User::factory()->create(['name' => 'Staf Sekretariat', 'role' => 'auditor']);

        $picOps = User::factory()->create([
            'name' => 'PIC Operations',
            'role' => 'auditee',
            'department_id' => $deptOps->id,
        ]);

        // 1. Auditor membuat surat keluar -> wajib pending_approval & DRAFT-; tidak bisa approve sendiri (403)
        $this->actingAs($auditor)->post(route('letters.store'), [
            'scope' => 'internal',
            'direction' => 'outgoing',
            'letter_type_code' => 'ST',
            'subject' => 'Konsep Surat Tugas Komisaris',
            'sender' => 'Komisaris PT Bumi Siak Pusako',
            'recipient' => 'Kepala Departemen Finance',
            'recipient_department_id' => $deptFin->id,
            'letter_date' => '2026-12-10',
            'confidentiality' => 'Rahasia',
            'file' => UploadedFile::fake()->createWithContent('konsep.pdf', '%PDF-1.4 test'),
        ])->assertRedirect(route('letters.internal'));

        $outgoing = Letter::latest('id')->firstOrFail();
        $this->assertSame('pending_approval', $outgoing->approval_status);
        $this->assertStringStartsWith('DRAFT-', $outgoing->letter_number);

        $this->actingAs($auditor)->patch(route('letters.approve', $outgoing->id), ['approval_status' => 'approved'])->assertForbidden();

        // 2. Komisaris menyetujui surat -> auto-numbering KOM-BSP, lalu menerbitkan disposisi & unduh PDF, serta akses E-Book
        $this->actingAs($komisaris)->patch(route('letters.approve', $outgoing->id), ['approval_status' => 'approved'])->assertRedirect();
        $outgoing->refresh();
        $this->assertSame('approved', $outgoing->approval_status);
        $this->assertStringContainsString('/KOM-BSP/', $outgoing->letter_number);

        $this->actingAs($komisaris)->post(route('dispositions.store'), [
            'letter_id' => $outgoing->id,
            'recipient_ids' => [$auditor->id],
            'urgency' => 'Segera',
            'instruction' => 'Untuk Ditindaklanjuti',
            'due_date' => '2026-12-20',
            'notes' => 'Segera eksekusi.',
        ])->assertRedirect(route('dispositions.index'));

        $disp = Disposition::latest('id')->firstOrFail();
        $this->actingAs($komisaris)->get(route('dispositions.pdf', $disp->id))->assertOk();
        $this->actingAs($komisaris)->get(route('guide.index'))->assertOk();
        $this->actingAs($komisaris)->get(route('guide.pdf'))->assertOk();

        // 3. Komite Audit & Manager mematuhi Matriks CRUD (izin dicentang OK, tidak dicentang 403)
        $this->actingAs($komiteAudit)->get(route('kpis.index'))->assertOk();
        $this->actingAs($komiteAudit)->patch(route('letters.approve', $outgoing->id), ['approval_status' => 'approved'])->assertForbidden();
        $this->actingAs($manager)->get(route('meetings.index'))->assertOk();
        $this->actingAs($manager)->get(route('dispositions.index'))->assertForbidden();

        // 4. Siklus 4 kondisi PJS pada Staf Sekretariat (Terjadwal -> Aktif -> Kedaluwarsa -> Dicabut)
        $secondOutgoing = Letter::create([
            'letter_number' => 'DRAFT-ST-002',
            'scope' => 'internal',
            'direction' => 'outgoing',
            'letter_type_code' => 'ST',
            'subject' => 'Konsep Surat Uji PJS',
            'sender' => 'Komisaris',
            'recipient' => 'Finance',
            'recipient_department_id' => $deptFin->id,
            'letter_date' => '2026-12-10',
            'confidentiality' => 'Biasa',
            'approval_status' => 'pending_approval',
            'created_by' => $auditor->id,
        ]);

        // Terjadwal (besok -> +3 hari WIB) -> belum aktif
        $this->actingAs($admin)->post(route('permissions.update-pjs', $auditor->id), [
            'pjs_role' => 'komisaris',
            'pjs_start_date' => now()->addDay()->format('Y-m-d'),
            'pjs_end_date' => now()->addDays(3)->format('Y-m-d'),
        ])->assertRedirect();
        $this->assertFalse($auditor->fresh()->is_pjs_active);
        $this->actingAs($auditor->fresh())->patch(route('letters.approve', $secondOutgoing->id), ['approval_status' => 'approved'])->assertForbidden();

        // Aktif (hari ini -> +3 hari WIB) -> mewarisi approval
        $this->actingAs($admin)->post(route('permissions.update-pjs', $auditor->id), [
            'pjs_role' => 'komisaris',
            'pjs_start_date' => now()->format('Y-m-d'),
            'pjs_end_date' => now()->addDays(3)->format('Y-m-d'),
        ])->assertRedirect();
        $this->assertTrue($auditor->fresh()->is_pjs_active);
        $this->actingAs($auditor->fresh())->patch(route('letters.approve', $secondOutgoing->id), ['approval_status' => 'approved'])->assertRedirect();
        $this->assertSame('approved', $secondOutgoing->fresh()->approval_status);

        // Kedaluwarsa (kemarin) -> otomatis gugur
        $auditor->forceFill(['pjs_start_date' => now()->subDays(5)->format('Y-m-d'), 'pjs_end_date' => now()->subDay()->format('Y-m-d')])->save();
        $this->assertFalse($auditor->fresh()->is_pjs_active);

        // Dicabut -> ditolak saat coba tetapkan PJS pada PIC departemen
        $this->actingAs($admin)->delete(route('permissions.revoke-pjs', $auditor->id))->assertRedirect();
        $this->assertFalse((bool) $auditor->fresh()->is_pjs);

        $this->actingAs($admin)->post(route('permissions.update-pjs', $picOps->id), [
            'pjs_role' => 'komisaris',
            'pjs_start_date' => now()->format('Y-m-d'),
            'pjs_end_date' => now()->addDays(2)->format('Y-m-d'),
        ])->assertSessionHasErrors('pjs_role');

        // 5. Isolasi PIC Unit Kerja (department_only): blokir lintas unit untuk Surat, Disposisi, SOP Rahasia, KPI Evidence, Rapat Rahasia & Arsip Lampau
        Storage::disk('local')->put('private/documents/sop-fin-secret.pdf', '%PDF-1.4 secret');
        $finSecretSop = MasterDocument::create([
            'document_number' => 'FIN-BSP/SOP/999',
            'title' => 'SOP Keuangan Rahasia',
            'department_id' => $deptFin->id,
            'document_type_id' => $docType->id,
            'version' => '01',
            'effective_date' => '2026-12-01',
            'expired_date' => '2029-12-01',
            'control_status' => 'TERKENDALI',
            'confidentiality' => 'Rahasia',
            'file_path' => 'private/documents/sop-fin-secret.pdf',
            'created_by' => $admin->id,
        ]);

        Storage::disk('local')->put('private/kpis/kpi-bukti.pdf', '%PDF-1.4 kpi');
        $kpi = Kpi::create([
            'title' => 'KPI Internal Komisaris',
            'category' => 'Tata Kelola',
            'target_value' => 100,
            'realization_value' => 90,
            'unit' => '%',
            'kpi_period_id' => $period->id,
            'polarity' => 'positive',
            'status' => 'Dalam Proses',
            'evidence_path' => 'private/kpis/kpi-bukti.pdf',
            'created_by' => $admin->id,
        ]);

        $secretMeeting = Meeting::create([
            'title' => 'Rapat Rahasia Komisaris',
            'meeting_type' => 'Rapat Evaluasi',
            'meeting_mode' => 'Offline',
            'platform' => 'Tatap Muka',
            'meeting_date_start' => '2026-12-12',
            'confidentiality' => 'Rahasia',
            'status' => 'Terjadwal',
            'is_past_archive' => false,
            'invitees' => ['komisaris@bsp.co.id'],
            'created_by' => $admin->id,
        ]);

        $pastArchive = Meeting::create([
            'title' => 'Arsip Lampau 2024',
            'meeting_type' => 'Rapat Evaluasi',
            'meeting_mode' => 'Offline',
            'platform' => 'Tatap Muka',
            'meeting_date_start' => '2024-06-01',
            'confidentiality' => 'Biasa',
            'status' => 'Selesai',
            'is_past_archive' => true,
            'created_by' => $admin->id,
        ]);

        $this->actingAs($picOps)->get(route('letters.download', $outgoing->id))->assertForbidden();
        $this->actingAs($picOps)->get(route('documents.download', $finSecretSop->id))->assertForbidden();
        $this->actingAs($picOps)->get(route('kpis.evidence', $kpi->id))->assertForbidden();
        $this->actingAs($picOps)->get(route('meetings.show', $secretMeeting->id))->assertForbidden();
        $this->actingAs($admin)->patch(route('meetings.update-status', $pastArchive->id), ['status' => 'Dibatalkan'])->assertForbidden();

        // 6. Akses Publik / Tamu: /register 404, DELETE /profile 405, RSVP publik tanpa duplikasi log
        $this->get('/register')->assertNotFound();
        $this->actingAs($auditor)->delete('/profile')->assertStatus(405);

        $publicMeeting = Meeting::create([
            'title' => 'Rapat Koordinasi Terbuka',
            'meeting_type' => 'Rapat Koordinasi',
            'meeting_mode' => 'Offline',
            'platform' => 'Tatap Muka',
            'meeting_date_start' => now()->addDays(4)->format('Y-m-d'),
            'confidentiality' => 'Biasa',
            'status' => 'Terjadwal',
            'is_past_archive' => false,
            'created_by' => $admin->id,
        ]);
        $rsvpToken = 'AUDITPUBLICTOKEN1234567890';
        MeetingAttendance::create([
            'meeting_id' => $publicMeeting->id,
            'name' => 'Tamu Eksternal',
            'email' => 'tamu@skkmigas.go.id',
            'token' => $rsvpToken,
            'status' => 'pending',
        ]);

        $this->followingRedirects()->post(route('meetings.rsvp-reason', $rsvpToken), [
            'decline_reason' => 'Dinas luar daerah.',
        ])->assertOk();

        $this->assertSame(1, ActivityLog::where('action', 'MEETING_RSVP')->count());

        $publicMeeting->update(['status' => 'Selesai']);
        $this->get(route('meetings.rsvp', ['token' => $rsvpToken, 'status' => 'attending']))->assertNotFound();
    }

    public function test_pre_handover_owasp_hardening_guards_tokens_meeting_bypass_mime_soft_deleted_parents_and_idempotent_rsvp(): void
    {
        Storage::fake('local');

        $admin = User::factory()->create(['role' => 'super_admin']);
        $auditor = User::factory()->create(['role' => 'auditor']);
        $auditor->syncDefaultRolePermissions();

        $deptFin = Department::create(['code' => 'FIN', 'name' => 'Finance']);
        $auditee = User::factory()->create([
            'name' => 'PIC Finance',
            'email' => 'pic.fin@bsp.co.id',
            'role' => 'auditee',
            'department_id' => $deptFin->id,
        ]);
        $auditee->syncDefaultRolePermissions();

        // 1. MeetingAttendance::$hidden menyembunyikan secret RSVP token dari JSON/Inertia props
        $openMeeting = Meeting::create([
            'title' => 'Rapat Koordinasi Umum',
            'meeting_type' => 'Rapat Koordinasi',
            'meeting_mode' => 'Offline',
            'platform' => 'Tatap Muka',
            'meeting_date_start' => now()->addDays(2)->format('Y-m-d'),
            'confidentiality' => 'Umum',
            'status' => 'Terjadwal',
            'is_past_archive' => false,
            'invitees' => ['komisaris@bsp.co.id'],
            'created_by' => $admin->id,
        ]);
        $attRecord = MeetingAttendance::create([
            'meeting_id' => $openMeeting->id,
            'name' => 'H. Heriyanto, S.H',
            'email' => 'komisaris@bsp.co.id',
            'token' => 'SECRETKOMISARISTOKEN9876543210',
            'status' => 'pending',
        ]);
        $this->assertArrayNotHasKey('token', $attRecord->toArray());

        // 2. Bypass rapat Terbatas lewat perubahan nama profil ke email undangan WAJIB diblokir (403)
        $limitedMeeting = Meeting::create([
            'title' => 'Rapat Terbatas Pengawasan',
            'meeting_type' => 'Rapat Pleno Komisaris',
            'meeting_mode' => 'Offline',
            'platform' => 'Tatap Muka',
            'meeting_date_start' => now()->addDays(3)->format('Y-m-d'),
            'confidentiality' => 'Terbatas',
            'status' => 'Terjadwal',
            'is_past_archive' => false,
            'invitees' => ['komisaris@bsp.co.id'],
            'created_by' => $admin->id,
        ]);
        $auditee->update(['name' => 'komisaris@bsp.co.id']);
        $this->assertFalse($limitedMeeting->canBeAccessedBy($auditee->fresh()));
        $this->actingAs($auditee->fresh())->get(route('meetings.show', $limitedMeeting->id))->assertForbidden();

        // 3. MIME-first upload validation: file PHP / binary ELF disamarkan sebagai .pdf WAJIB ditolak
        $docType = DocumentType::firstOrCreate(['code' => 'SOP'], ['name' => 'SOP', 'is_active' => true]);
        $this->actingAs($admin)->post(route('documents.store'), [
            'document_number' => 'KOM-BSP/SOP/MAL-001',
            'title' => 'Uji Upload Disguised PHP',
            'department_id' => $deptFin->id,
            'document_type_id' => $docType->id,
            'effective_date' => now()->format('Y-m-d'),
            'control_status' => 'TERKENDALI',
            'confidentiality' => 'Biasa',
            'attachments' => [
                UploadedFile::fake()->createWithContent('shell.pdf', '<?php system($_GET["c"]); ?>'),
            ],
        ])->assertSessionHasErrors('attachments.0');

        $this->actingAs($admin)->post(route('documents.store'), [
            'document_number' => 'KOM-BSP/SOP/MAL-002',
            'title' => 'Uji Upload Disguised Binary',
            'department_id' => $deptFin->id,
            'document_type_id' => $docType->id,
            'effective_date' => now()->format('Y-m-d'),
            'control_status' => 'TERKENDALI',
            'confidentiality' => 'Biasa',
            'attachments' => [
                UploadedFile::fake()->createWithContent('binary.pdf', "\x7fELF\x02\x01\x01\x00randombinarypayload"),
            ],
        ])->assertSessionHasErrors('attachments.0');

        // 4. Lampiran milik induk soft-deleted WAJIB 404 pada download, preview, dan delete; serta stored_path tersembunyi
        $fakePdfBytes = "%PDF-1.4\n1 0 obj<<>>endobj\ntrailer<<>>\n%%EOF\n";
        Storage::disk('local')->put('private/documents/valid.pdf', $fakePdfBytes);
        $sop = MasterDocument::create([
            'document_number' => 'KOM-BSP/SOP/DEL-001',
            'title' => 'SOP Uji Soft Delete Induk',
            'department_id' => $deptFin->id,
            'document_type_id' => $docType->id,
            'version' => '01',
            'effective_date' => now()->format('Y-m-d'),
            'control_status' => 'TERKENDALI',
            'confidentiality' => 'Biasa',
            'file_path' => 'private/documents/valid.pdf',
            'created_by' => $admin->id,
        ]);
        $fileAtt = FileAttachment::create([
            'attachable_type' => MasterDocument::class,
            'attachable_id' => $sop->id,
            'original_name' => 'valid.pdf',
            'stored_path' => 'private/documents/valid.pdf',
            'mime_type' => 'application/pdf',
            'file_size' => strlen($fakePdfBytes),
            'uploaded_by' => $admin->id,
        ]);
        $this->assertArrayNotHasKey('stored_path', $fileAtt->toArray());

        // Preview aktif sukses & mencatat PREVIEW_ATTACHMENT di audit log
        $this->actingAs($admin)->get(route('attachments.preview', $fileAtt->id))->assertOk();
        $this->assertTrue(ActivityLog::where('action', 'PREVIEW_ATTACHMENT')->exists());

        // Setelah induk di-soft-delete -> download/preview/destroy wajib 404
        $sop->delete();
        $this->actingAs($admin)->get(route('attachments.download', $fileAtt->id))->assertNotFound();
        $this->actingAs($admin)->get(route('attachments.preview', $fileAtt->id))->assertNotFound();
        $this->actingAs($admin)->delete(route('attachments.destroy', $fileAtt->id))->assertNotFound();

        // 5. Hapus lampiran utama menyinkronkan legacy file_path agar legacy endpoint tidak bisa download lagi
        Storage::disk('local')->put('private/documents/primary.pdf', $fakePdfBytes);
        $sop2 = MasterDocument::create([
            'document_number' => 'KOM-BSP/SOP/SYNC-001',
            'title' => 'SOP Sync Legacy Path',
            'department_id' => $deptFin->id,
            'document_type_id' => $docType->id,
            'version' => '01',
            'effective_date' => now()->format('Y-m-d'),
            'control_status' => 'TERKENDALI',
            'confidentiality' => 'Biasa',
            'file_path' => 'private/documents/primary.pdf',
            'created_by' => $admin->id,
        ]);
        $primaryAtt = FileAttachment::create([
            'attachable_type' => MasterDocument::class,
            'attachable_id' => $sop2->id,
            'original_name' => 'primary.pdf',
            'stored_path' => 'private/documents/primary.pdf',
            'mime_type' => 'application/pdf',
            'file_size' => strlen($fakePdfBytes),
            'uploaded_by' => $admin->id,
        ]);
        $this->actingAs($admin)->delete(route('attachments.destroy', $primaryAtt->id))->assertRedirect();
        $this->assertSame('', $sop2->fresh()->file_path);
        $this->actingAs($admin)->get(route('documents.download', $sop2->id))->assertNotFound();

        // 6. Auditor (punya update_minutes tapi tanpa update_meeting) dilarang hapus lampiran rapat Terjadwal (403)
        Storage::disk('local')->put('private/meetings/undangan.pdf', $fakePdfBytes);
        $meetingAtt = FileAttachment::create([
            'attachable_type' => Meeting::class,
            'attachable_id' => $openMeeting->id,
            'original_name' => 'undangan.pdf',
            'stored_path' => 'private/meetings/undangan.pdf',
            'mime_type' => 'application/pdf',
            'file_size' => strlen($fakePdfBytes),
            'uploaded_by' => $admin->id,
        ]);
        $this->actingAs($auditor)->delete(route('attachments.destroy', $meetingAtt->id))->assertForbidden();

        // 7. Null-department auditee diblokir (403) dari SOP berklasifikasi 'RAHASIA' (case-insensitive)
        $nullDeptAuditee = User::factory()->create(['role' => 'auditee', 'department_id' => null]);
        $nullDeptAuditee->syncDefaultRolePermissions();
        $secretSopUppercase = MasterDocument::create([
            'document_number' => 'KOM-BSP/SOP/SEC-UPPER',
            'title' => 'SOP Rahasia Uppercase',
            'department_id' => $deptFin->id,
            'document_type_id' => $docType->id,
            'version' => '01',
            'effective_date' => now()->format('Y-m-d'),
            'control_status' => 'TERKENDALI',
            'confidentiality' => 'RAHASIA',
            'file_path' => 'private/documents/primary.pdf',
            'created_by' => $admin->id,
        ]);
        $secretUpperAtt = FileAttachment::create([
            'attachable_type' => MasterDocument::class,
            'attachable_id' => $secretSopUppercase->id,
            'original_name' => 'secret.pdf',
            'stored_path' => 'private/documents/primary.pdf',
            'mime_type' => 'application/pdf',
            'file_size' => strlen($fakePdfBytes),
            'uploaded_by' => $admin->id,
        ]);
        $this->actingAs($nullDeptAuditee)->get(route('attachments.download', $secretUpperAtt->id))->assertForbidden();
        $this->actingAs($nullDeptAuditee)->get(route('documents.download', $secretSopUppercase->id))->assertForbidden();

        // 8. RSVP GET berulang bersifat idempoten (tidak menggandakan audit log)
        $beforeCount = ActivityLog::where('action', 'MEETING_RSVP')->count();
        $this->get(route('meetings.rsvp', ['token' => $attRecord->token, 'status' => 'attending']))->assertOk();
        $this->get(route('meetings.rsvp', ['token' => $attRecord->token, 'status' => 'attending']))->assertOk();
        $this->assertSame($beforeCount + 1, ActivityLog::where('action', 'MEETING_RSVP')->count());
    }

    public function test_all_27_application_routes_render_valid_inertia_pages_with_http_200(): void
    {
        $admin = User::factory()->create(['role' => 'super_admin']);

        // Halaman publik /login
        $this->get(route('login'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page->component('Auth/Login'));

        // Seluruh 26 halaman terautentikasi (Operasional + 14 Data Master + Profil + Log + Panduan)
        $authenticatedRoutes = [
            'dashboard' => 'Dashboard',
            'kpis.index' => 'Kpis/Index',
            'documents.index' => 'Documents/Index',
            'letters.internal' => 'Letters/Internal',
            'letters.external' => 'Letters/External',
            'dispositions.index' => 'Dispositions/Index',
            'meetings.index' => 'Meetings/Index',
            'minutes.index' => 'Meetings/MinutesIndex',
            'users.index' => 'Users/Index',
            'departments.index' => 'MasterData/Departments/Index',
            'employees.index' => 'MasterData/Employees/Index',
            'master-roles.index' => 'MasterData/Roles/Index',
            'letter-types.index' => 'MasterData/LetterTypes/Index',
            'document-types.index' => 'MasterData/DocumentTypes/Index',
            'document-statuses.index' => 'MasterData/DocumentStatuses/Index',
            'document-classifications.index' => 'MasterData/DocumentClassifications/Index',
            'disposition-instructions.index' => 'MasterData/DispositionInstructions/Index',
            'meeting-types.index' => 'MasterData/MeetingTypes/Index',
            'meeting-rooms.index' => 'MasterData/MeetingRooms/Index',
            'meeting-platforms.index' => 'MasterData/MeetingPlatforms/Index',
            'kpi-categories.index' => 'MasterData/KpiCategories/Index',
            'kpi-periods.index' => 'MasterData/KpiPeriods/Index',
            'kpi-units.index' => 'MasterData/KpiUnits/Index',
            'activity-logs.index' => 'ActivityLogs/Index',
            'guide.index' => 'Guide/Index',
            'profile.edit' => 'Profile/Edit',
        ];

        $this->actingAs($admin);
        foreach ($authenticatedRoutes as $routeName => $expectedComponent) {
            $this->get(route($routeName))
                ->assertOk()
                ->assertInertia(fn ($page) => $page->component($expectedComponent));
        }

        // Verifikasi tab Pengguna Aktif (default), Nonaktif (Arsip), dan Semua Pengguna pada /users
        $inactiveStaff = User::factory()->create(['name' => 'Akun Nonaktif Uji', 'role' => 'auditor']);
        $inactiveStaff->delete();

        $this->get(route('users.index'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('filters.tab', 'active')
                ->where('users.data', fn ($items) => collect($items)->pluck('id')->contains($admin->id)
                    && ! collect($items)->pluck('id')->contains($inactiveStaff->id))
            );

        $this->get(route('users.index', ['tab' => 'inactive']))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('filters.tab', 'inactive')
                ->where('users.data', fn ($items) => collect($items)->pluck('id')->contains($inactiveStaff->id)
                    && ! collect($items)->pluck('id')->contains($admin->id))
            );

        $this->get(route('users.index', ['tab' => 'all']))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('filters.tab', 'all')
                ->where('users.data', fn ($items) => collect($items)->pluck('id')->contains($admin->id)
                    && collect($items)->pluck('id')->contains($inactiveStaff->id))
            );
    }
}
