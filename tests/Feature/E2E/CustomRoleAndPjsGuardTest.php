<?php

namespace Tests\Feature\E2E;

use App\Models\Department;
use App\Models\Disposition;
use App\Models\DispositionInstruction;
use App\Models\DocumentType;
use App\Models\Kpi;
use App\Models\KpiPeriod;
use App\Models\Letter;
use App\Models\MasterDocument;
use App\Models\MasterRole;
use App\Models\Meeting;
use App\Models\Permission;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CustomRoleAndPjsGuardTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(PermissionSeeder::class);
    }

    public function test_custom_role_komisaris_can_access_all_operational_downloads_and_notifications_without_403(): void
    {
        Storage::fake('local');

        $admin = User::factory()->create(['role' => 'super_admin']);
        $deptFin = Department::create(['code' => 'FIN', 'name' => 'Finance']);
        $deptOps = Department::create(['code' => 'OPS', 'name' => 'Operations']);
        $docType = DocumentType::firstOrCreate(['code' => 'SOP'], ['name' => 'SOP', 'is_active' => true]);
        $period = KpiPeriod::create(['year' => '2026', 'is_active' => true]);
        DispositionInstruction::firstOrCreate(['name' => 'Untuk Ditindaklanjuti'], ['is_active' => true, 'order_index' => 1]);

        MasterRole::create([
            'code' => 'komisaris',
            'name' => 'Komisaris',
            'is_active' => true,
            'order_index' => 10,
        ]);

        // Akun berperan kustom 'komisaris' dengan has_custom_permissions = true via Matriks CRUD
        $komisaris = User::factory()->create([
            'name' => 'Heriyanto',
            'email' => 'heriyanto@bsp.co.id',
            'role' => 'komisaris',
            'department_id' => $deptOps->id,
        ]);

        $komisarisPermIds = Permission::whereIn('name', [
            'read_kpi',
            'read_sop',
            'read_letters_internal',
            'read_letters_external',
            'approve_letter',
            'read_meeting',
            'create_meeting',
            'read_minutes',
            'read_disposition',
            'create_disposition',
        ])->pluck('id')->all();

        $this->actingAs($admin)
            ->put(route('permissions.update', $komisaris->id), ['permission_ids' => $komisarisPermIds])
            ->assertRedirect();

        $komisaris->refresh();
        $this->assertTrue($komisaris->has_custom_permissions);

        // Siapkan berkas privat untuk uji unduhan
        Storage::disk('local')->put('private/kpis/bukti_kpi_2026.pdf', '%PDF-1.4 KPI evidence');
        Storage::disk('local')->put('private/documents/sop_rahasia.pdf', '%PDF-1.4 SOP rahasia');
        Storage::disk('local')->put('private/letters/surat_rahasia.pdf', '%PDF-1.4 Surat rahasia');

        $kpi = Kpi::create([
            'title' => 'Pengawasan Operasional 2026',
            'category' => 'Pengawasan',
            'target_value' => 100,
            'realization_value' => 85,
            'unit' => '%',
            'kpi_period_id' => $period->id,
            'polarity' => 'positive',
            'status' => 'Dalam Proses',
            'evidence_path' => 'private/kpis/bukti_kpi_2026.pdf',
            'created_by' => $admin->id,
            'updated_by' => $admin->id,
        ]);

        $secretSop = MasterDocument::create([
            'document_number' => 'FIN-BSP/SOP/099',
            'title' => 'SOP Audit Internal Rahasia',
            'department_id' => $deptFin->id,
            'document_type_id' => $docType->id,
            'version' => '01',
            'effective_date' => '2026-01-01',
            'control_status' => 'TERKENDALI',
            'confidentiality' => 'Rahasia',
            'file_path' => 'private/documents/sop_rahasia.pdf',
            'created_by' => $admin->id,
        ]);

        $secretLetter = Letter::create([
            'letter_number' => '009/DK-BSP/ST/XII/2026',
            'scope' => 'internal',
            'direction' => 'incoming',
            'letter_type_code' => 'ST',
            'subject' => 'Laporan Khusus Rahasia',
            'sender' => 'Finance',
            'recipient' => 'Komisaris',
            'recipient_department_id' => $deptFin->id,
            'letter_date' => '2026-12-01',
            'confidentiality' => 'Rahasia',
            'approval_status' => 'approved',
            'file_path' => 'private/letters/surat_rahasia.pdf',
            'created_by' => $admin->id,
        ]);

        $secretMeeting = Meeting::create([
            'title' => 'Rapat Rahasia Evaluasi Khusus',
            'meeting_type' => 'Rapat Khusus',
            'meeting_mode' => 'Offline',
            'meeting_date_start' => '2026-12-02',
            'start_time' => '09:00',
            'location' => 'Ruang Rapat Lt. 6',
            'invitees' => ['other@bsp.co.id'],
            'confidentiality' => 'Rahasia',
            'status' => 'Selesai',
            'minutes_attendees' => 'Komisaris & Komite Audit.',
            'created_by' => $admin->id,
        ]);

        $disposition = Disposition::create([
            'letter_id' => $secretLetter->id,
            'from_user_id' => $admin->id,
            'to_user_id' => $admin->id,
            'urgency' => 'Segera',
            'instruction' => 'Untuk Ditindaklanjuti',
            'notes' => 'Arahan pengawasan rahasia.',
            'due_date' => '2026-12-15',
            'status' => 'pending',
        ]);

        // (a) Unduh bukti KPI -> 200
        $this->actingAs($komisaris)->get(route('kpis.evidence', $kpi->id))->assertStatus(200);

        // (b) Unduh SOP Rahasia milik departemen lain -> 200
        $this->actingAs($komisaris)->get(route('documents.download', $secretSop->id))->assertStatus(200);

        // (c) Unduh lampiran Surat Rahasia -> 200
        $this->actingAs($komisaris)->get(route('letters.download', $secretLetter->id))->assertStatus(200);

        // (d) Lihat & unduh PDF Rapat / E-Notulen Rahasia -> 200
        $this->actingAs($komisaris)->get(route('meetings.show', $secretMeeting->id))->assertStatus(200);
        $meetingPdf = $this->actingAs($komisaris)->get(route('meetings.pdf', $secretMeeting->id));
        $meetingPdf->assertStatus(200);
        $this->assertStringContainsString('application/pdf', (string) $meetingPdf->headers->get('content-type'));

        // (e) Unduh PDF Disposisi & akses tab given -> 200
        $this->actingAs($komisaris)->get(route('dispositions.index', ['tab' => 'given']))->assertStatus(200);
        $dispPdf = $this->actingAs($komisaris)->get(route('dispositions.pdf', $disposition->id));
        $dispPdf->assertStatus(200);
        $this->assertStringContainsString('application/pdf', (string) $dispPdf->headers->get('content-type'));

        // (f) Staf tanpa approve_letter mengajukan surat keluar -> Komisaris menerima notifikasi lonceng
        $staff = User::factory()->create(['role' => 'auditor']);
        $staffPermIds = Permission::whereIn('name', ['read_letters_internal', 'create_letters_internal'])->pluck('id')->all();
        $this->actingAs($admin)
            ->put(route('permissions.update', $staff->id), ['permission_ids' => $staffPermIds])
            ->assertRedirect();

        $staff->refresh();
        $this->actingAs($staff)->post(route('letters.store'), [
            'scope' => 'internal',
            'direction' => 'outgoing',
            'letter_type_code' => 'ST',
            'subject' => 'Konsep Surat Menunggu Persetujuan Komisaris',
            'sender' => 'Sekretariat Komisaris',
            'recipient' => 'Direksi',
            'letter_date' => '2026-12-05',
            'confidentiality' => 'Rahasia',
            'file' => UploadedFile::fake()->create('konsep.pdf', 100, 'application/pdf'),
        ])->assertRedirect(route('letters.internal'));

        $pendingLetter = Letter::where('subject', 'Konsep Surat Menunggu Persetujuan Komisaris')->firstOrFail();
        $this->assertSame('pending_approval', $pendingLetter->approval_status);

        $komisaris->refresh();
        $this->assertTrue(
            $komisaris->notifications()
                ->where('data', 'like', '%"reference_type":"letter_approval"%')
                ->where('data', 'like', '%"reference_id":"' . $pendingLetter->id . '"%')
                ->exists()
        );
    }

    public function test_auditee_remains_strictly_isolated_and_cannot_be_assigned_pjs(): void
    {
        Storage::fake('local');

        $admin = User::factory()->create(['role' => 'super_admin']);
        $deptFin = Department::create(['code' => 'FIN', 'name' => 'Finance']);
        $deptOps = Department::create(['code' => 'OPS', 'name' => 'Operations']);
        $period = KpiPeriod::create(['year' => '2026', 'is_active' => true]);

        $auditee = User::factory()->create([
            'name' => 'PIC Finance',
            'email' => 'pic.fin@bsp.co.id',
            'role' => 'auditee',
            'department_id' => $deptFin->id,
        ]);
        $auditee->syncDefaultRolePermissions();

        Storage::disk('local')->put('private/kpis/bukti_internal.pdf', '%PDF-1.4 KPI');
        Storage::disk('local')->put('private/letters/surat_ops.pdf', '%PDF-1.4 OPS');

        $kpi = Kpi::create([
            'title' => 'KPI Internal Komisaris',
            'category' => 'Pengawasan',
            'target_value' => 10,
            'realization_value' => 8,
            'unit' => 'Kegiatan',
            'kpi_period_id' => $period->id,
            'polarity' => 'positive',
            'status' => 'Dalam Proses',
            'evidence_path' => 'private/kpis/bukti_internal.pdf',
            'created_by' => $admin->id,
            'updated_by' => $admin->id,
        ]);

        $otherDeptLetter = Letter::create([
            'letter_number' => '019/DK-BSP/ST/XII/2026',
            'scope' => 'internal',
            'direction' => 'incoming',
            'letter_type_code' => 'ST',
            'subject' => 'Surat Khusus Operations',
            'sender' => 'Operations',
            'recipient' => 'Komisaris',
            'recipient_department_id' => $deptOps->id,
            'letter_date' => '2026-12-03',
            'confidentiality' => 'Terbatas',
            'approval_status' => 'approved',
            'file_path' => 'private/letters/surat_ops.pdf',
            'created_by' => $admin->id,
        ]);

        $secretMeeting = Meeting::create([
            'title' => 'Rapat Rahasia Non-Undangan',
            'meeting_type' => 'Rapat Khusus',
            'meeting_mode' => 'Offline',
            'meeting_date_start' => '2026-12-04',
            'start_time' => '10:00',
            'location' => 'Ruang Rapat Lt. 6',
            'invitees' => ['other@bsp.co.id'],
            'confidentiality' => 'Rahasia',
            'status' => 'Selesai',
            'minutes_attendees' => 'Komisaris.',
            'created_by' => $admin->id,
        ]);

        // Auditee wajib diblokir 403 pada bukti KPI, surat departemen lain, dan rapat rahasia
        $this->actingAs($auditee)->get(route('kpis.evidence', $kpi->id))->assertStatus(403);
        $this->actingAs($auditee)->get(route('letters.download', $otherDeptLetter->id))->assertStatus(403);
        $this->actingAs($auditee)->get(route('meetings.show', $secretMeeting->id))->assertStatus(403);
        $this->actingAs($auditee)->get(route('meetings.pdf', $secretMeeting->id))->assertStatus(403);

        // Super Admin mencoba menunjuk Auditee sebagai PJS -> DITOLAK dengan error validasi pjs_role
        $this->actingAs($admin)
            ->post(route('permissions.update-pjs', $auditee->id), [
                'pjs_role' => 'manager_spi',
                'pjs_start_date' => now()->toDateString(),
                'pjs_end_date' => now()->addDays(5)->toDateString(),
            ])
            ->assertSessionHasErrors('pjs_role');

        $auditee->refresh();
        $this->assertFalse($auditee->is_pjs);
        $this->assertNull($auditee->pjs_role);

        // Super Admin juga tidak dapat ditunjuk sebagai PJS
        $this->actingAs($admin)
            ->post(route('permissions.update-pjs', $admin->id), [
                'pjs_role' => 'manager_spi',
                'pjs_start_date' => now()->toDateString(),
                'pjs_end_date' => now()->addDays(5)->toDateString(),
            ])
            ->assertSessionHasErrors('pjs_role');
    }

    public function test_separate_pjs_roles_komisaris_komite_audit_manager_and_custom_master_role_inherit_and_expire(): void
    {
        $admin = User::factory()->create(['role' => 'super_admin']);

        MasterRole::create([
            'code' => 'manager_finance',
            'name' => 'Manager Finance',
            'is_active' => true,
            'order_index' => 20,
        ]);

        $staff = User::factory()->create([
            'name' => 'Staf Sekretariat Uji PJS',
            'email' => 'staf.pjs@bsp.co.id',
            'role' => 'auditor',
        ]);
        $staff->syncDefaultRolePermissions();
        $this->assertFalse($staff->hasPermission('approve_letter'));
        $this->assertFalse($staff->hasPermission('create_disposition'));

        foreach (['komisaris', 'komite_audit', 'manager', 'manager_finance'] as $pjsCode) {
            $this->actingAs($admin)
                ->post(route('permissions.update-pjs', $staff->id), [
                    'pjs_role' => $pjsCode,
                    'pjs_start_date' => now()->toDateString(),
                    'pjs_end_date' => now()->addDays(3)->toDateString(),
                ])
                ->assertRedirect()
                ->assertSessionHasNoErrors();

            $staff->refresh();
            $this->assertTrue($staff->is_pjs);
            $this->assertTrue($staff->is_pjs_active);
            $this->assertSame($pjsCode, $staff->pjs_role);
            $this->assertTrue($staff->hasPermission('approve_letter'));
            $this->assertTrue($staff->hasPermission('create_disposition'));
        }

        // Simulasikan masa PJS berakhir kemarin -> hak akses PJS otomatis gugur
        $staff->update([
            'pjs_start_date' => now()->subDays(5)->toDateString(),
            'pjs_end_date' => now()->subDay()->toDateString(),
        ]);
        $staff->refresh();

        $this->assertFalse($staff->is_pjs_active);
        $this->assertFalse($staff->hasPermission('approve_letter'));
        $this->assertFalse($staff->hasPermission('create_disposition'));

        $draftLetter = Letter::create([
            'letter_number' => 'DRAFT-PJS-EXP-01',
            'scope' => 'internal',
            'direction' => 'outgoing',
            'letter_type_code' => 'ST',
            'subject' => 'Surat Uji PJS Kedaluwarsa',
            'sender' => 'Sekretariat Komisaris',
            'recipient' => 'Direksi',
            'letter_date' => now()->toDateString(),
            'confidentiality' => 'Biasa',
            'approval_status' => 'pending_approval',
            'created_by' => $staff->id,
        ]);

        $this->actingAs($staff)
            ->patch(route('letters.approve', $draftLetter->id), [
                'approval_status' => 'approved',
            ])
            ->assertStatus(403);
    }

    public function test_legacy_roles_can_be_deleted_when_unused_and_custom_department_scoped_role_auto_isolates(): void
    {
        Storage::fake('local');

        $admin = User::factory()->create(['role' => 'super_admin']);
        $deptFin = Department::create(['code' => 'FIN', 'name' => 'Finance']);
        $deptOps = Department::create(['code' => 'OPS', 'name' => 'Operations']);
        $period = KpiPeriod::create(['year' => '2026', 'is_active' => true]);

        // 1. Peran lama (manager_spi, auditor, auditee) kini bebas dihapus jika tidak dipakai akun aktif,
        //    sementara super_admin tetap dilindungi (is_system = true)
        foreach (['manager_spi', 'auditor', 'auditee'] as $legacyCode) {
            $legacyRole = MasterRole::where('code', $legacyCode)->first();
            $this->assertNotNull($legacyRole);
            $this->assertFalse($legacyRole->is_system);

            $this->actingAs($admin)
                ->delete(route('master-roles.destroy', $legacyRole->id))
                ->assertRedirect(route('master-roles.index'));

            $this->assertSoftDeleted('master_roles', ['id' => $legacyRole->id]);
        }

        $superAdminRole = MasterRole::where('code', 'super_admin')->firstOrFail();
        $this->assertTrue($superAdminRole->is_system);
        $this->actingAs($admin)->delete(route('master-roles.destroy', $superAdminRole->id));
        $this->assertDatabaseHas('master_roles', ['id' => $superAdminRole->id, 'deleted_at' => null]);

        // 2. Buat peran kustom baru bertipe 'department_only' via CRUD Data Master Peran
        $this->actingAs($admin)->post(route('master-roles.store'), [
            'name' => 'PIC Divisi Keuangan',
            'description' => 'Perwakilan departemen keuangan',
            'access_scope' => MasterRole::SCOPE_DEPARTMENT_ONLY,
            'is_active' => true,
        ])->assertRedirect(route('master-roles.index'));

        $customDeptRole = MasterRole::where('name', 'PIC Divisi Keuangan')->firstOrFail();
        $this->assertSame(MasterRole::SCOPE_DEPARTMENT_ONLY, $customDeptRole->access_scope);

        // 3. Daftarkan user dengan peran kustom department_only -> otomatis mendapat preset izin PIC & isolasi penuh
        $this->actingAs($admin)->post(route('users.store'), [
            'name' => 'Siti PIC Keuangan',
            'email' => 'siti.fin@bsp.co.id',
            'role' => $customDeptRole->code,
            'department_id' => $deptFin->id,
        ])->assertRedirect(route('users.index'));

        $picUser = User::where('email', 'siti.fin@bsp.co.id')->firstOrFail();
        $this->assertTrue($picUser->isDepartmentScoped());
        $this->assertTrue($picUser->hasPermission('read_letters_external'));
        $this->assertTrue($picUser->hasPermission('update_letters_external'));
        $this->assertTrue($picUser->hasPermission('read_disposition'));
        $this->assertFalse($picUser->hasPermission('approve_letter'));
        $this->assertFalse($picUser->hasPermission('create_sop'));
        $this->assertFalse($picUser->hasPermission('create_meeting'));

        // Uji pagar isolasi keamanan otomatis berlaku pada peran kustom department_only
        Storage::disk('local')->put('private/kpis/bukti_k.pdf', '%PDF-1.4 KPI');
        Storage::disk('local')->put('private/letters/ops_only.pdf', '%PDF-1.4 OPS');

        $kpi = Kpi::create([
            'title' => 'KPI Internal',
            'category' => 'Pengawasan',
            'target_value' => 10,
            'realization_value' => 8,
            'unit' => 'Kegiatan',
            'kpi_period_id' => $period->id,
            'polarity' => 'positive',
            'status' => 'Dalam Proses',
            'evidence_path' => 'private/kpis/bukti_k.pdf',
            'created_by' => $admin->id,
            'updated_by' => $admin->id,
        ]);

        $opsLetter = Letter::create([
            'letter_number' => '055/DK-BSP/ST/XII/2026',
            'scope' => 'internal',
            'direction' => 'incoming',
            'letter_type_code' => 'ST',
            'subject' => 'Surat Khusus Operations',
            'sender' => 'Operations',
            'recipient' => 'Komisaris',
            'recipient_department_id' => $deptOps->id,
            'letter_date' => '2026-12-08',
            'confidentiality' => 'Terbatas',
            'approval_status' => 'approved',
            'file_path' => 'private/letters/ops_only.pdf',
            'created_by' => $admin->id,
        ]);

        $secretMeeting = Meeting::create([
            'title' => 'Rapat Rahasia Internal',
            'meeting_type' => 'Rapat Khusus',
            'meeting_mode' => 'Offline',
            'meeting_date_start' => '2026-12-08',
            'start_time' => '09:00',
            'location' => 'Ruang Lt. 6',
            'invitees' => ['other@bsp.co.id'],
            'confidentiality' => 'Rahasia',
            'status' => 'Selesai',
            'minutes_attendees' => 'Komisaris.',
            'created_by' => $admin->id,
        ]);

        $this->actingAs($picUser)->get(route('kpis.evidence', $kpi->id))->assertStatus(403);
        $this->actingAs($picUser)->get(route('letters.download', $opsLetter->id))->assertStatus(403);
        $this->actingAs($picUser)->get(route('meetings.show', $secretMeeting->id))->assertStatus(403);

        // Tidak dapat ditunjuk sebagai PJS Pimpinan
        $this->actingAs($admin)
            ->post(route('permissions.update-pjs', $picUser->id), [
                'pjs_role' => 'komisaris',
                'pjs_start_date' => now()->toDateString(),
                'pjs_end_date' => now()->addDays(5)->toDateString(),
            ])
            ->assertSessionHasErrors('pjs_role');
    }
}
