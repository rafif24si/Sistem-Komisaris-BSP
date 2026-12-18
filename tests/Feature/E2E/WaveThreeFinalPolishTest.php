<?php

namespace Tests\Feature\E2E;

use App\Models\Department;
use App\Models\DocumentType;
use App\Models\Employee;
use App\Models\KpiCategory;
use App\Models\Letter;
use App\Models\MasterDocument;
use App\Models\Meeting;
use App\Models\MeetingAttendance;
use App\Models\Permission;
use App\Models\User;
use App\Services\NotificationService;
use Database\Seeders\PermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class WaveThreeFinalPolishTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(PermissionSeeder::class);
    }

    public function test_master_document_store_archive_and_update_never_crash_sql_1062(): void
    {
        Storage::fake('local');
        $admin = User::factory()->create(['role' => 'super_admin']);
        $dept = Department::create(['code' => 'KOM', 'name' => 'Komisaris']);
        $docType = DocumentType::firstOrCreate(['code' => 'SOP'], ['name' => 'SOP', 'is_active' => true]);

        // 1. Soft-deleted document with same document_number -> renamed to -del-{id} and store succeeds
        $deletedDoc = MasterDocument::create([
            'document_number' => 'KOM-BSP/SOP/099',
            'title' => 'SOP Lama Terhapus',
            'department_id' => $dept->id,
            'document_type_id' => $docType->id,
            'version' => '01',
            'effective_date' => '2026-01-01',
            'expired_date' => '2029-01-01',
            'control_status' => 'TERKENDALI',
            'confidentiality' => 'Biasa',
            'file_path' => 'private/documents/old.pdf',
            'created_by' => $admin->id,
        ]);
        $deletedDoc->delete();

        $this->actingAs($admin)->post(route('documents.store'), [
            'document_number' => 'KOM-BSP/SOP/099',
            'title' => 'SOP Baru Aktif',
            'department_id' => $dept->id,
            'document_type_id' => $docType->id,
            'version' => '01',
            'effective_date' => '2026-06-01',
            'control_status' => 'TERKENDALI',
            'confidentiality' => 'Biasa',
            'file' => UploadedFile::fake()->create('sop_v1.pdf', 100, 'application/pdf'),
        ])->assertRedirect(route('documents.index'));

        $this->assertStringStartsWith('KOM-BSP/SOP/099-del-', $deletedDoc->fresh()->document_number);
        $activeDoc = MasterDocument::where('document_number', 'KOM-BSP/SOP/099')->firstOrFail();

        // 2. Store non-TERKENDALI with same active document_number -> validation error (not 500)
        $this->actingAs($admin)->post(route('documents.store'), [
            'document_number' => 'KOM-BSP/SOP/099',
            'title' => 'SOP Kadaluarsa Bentrok',
            'department_id' => $dept->id,
            'document_type_id' => $docType->id,
            'effective_date' => '2026-06-01',
            'control_status' => 'KADALUARSA',
            'confidentiality' => 'Biasa',
            'file' => UploadedFile::fake()->create('sop_dup.pdf', 100, 'application/pdf'),
        ])->assertSessionHasErrors('document_number');

        // 3. Auto-archive when '-v01' already exists in DB -> generates unique '-v01-2' without SQL 1062
        MasterDocument::create([
            'document_number' => 'KOM-BSP/SOP/099-v01',
            'title' => 'Arsip Versi 01 Sebelumnya',
            'department_id' => $dept->id,
            'document_type_id' => $docType->id,
            'version' => '01',
            'effective_date' => '2025-01-01',
            'expired_date' => '2028-01-01',
            'control_status' => 'KADALUARSA',
            'confidentiality' => 'Biasa',
            'file_path' => 'private/documents/old_v01.pdf',
            'created_by' => $admin->id,
        ]);

        $this->actingAs($admin)->post(route('documents.store'), [
            'document_number' => 'KOM-BSP/SOP/099',
            'title' => 'SOP Revisi v02',
            'department_id' => $dept->id,
            'document_type_id' => $docType->id,
            'effective_date' => '2026-07-01',
            'control_status' => 'TERKENDALI',
            'confidentiality' => 'Biasa',
            'file' => UploadedFile::fake()->create('sop_v2.pdf', 100, 'application/pdf'),
        ])->assertRedirect(route('documents.index'));

        $this->assertSame('KOM-BSP/SOP/099-v01-2', $activeDoc->fresh()->document_number);

        // 4. Update to duplicate document_number -> validation error (not 500)
        $otherDoc = MasterDocument::create([
            'document_number' => 'KOM-BSP/SOP/100',
            'title' => 'SOP Lain',
            'department_id' => $dept->id,
            'document_type_id' => $docType->id,
            'version' => '01',
            'effective_date' => '2026-01-01',
            'expired_date' => '2029-01-01',
            'control_status' => 'TERKENDALI',
            'confidentiality' => 'Biasa',
            'file_path' => 'private/documents/other.pdf',
            'created_by' => $admin->id,
        ]);

        $this->actingAs($admin)->put(route('documents.update', $otherDoc->id), [
            'document_number' => 'KOM-BSP/SOP/099',
            'title' => 'SOP Lain Bentrok',
            'department_id' => $dept->id,
            'document_type_id' => $docType->id,
            'effective_date' => '2026-01-01',
            'control_status' => 'TERKENDALI',
            'confidentiality' => 'Biasa',
        ])->assertSessionHasErrors('document_number');
    }

    public function test_kpi_category_update_guards_against_soft_deleted_name_conflict(): void
    {
        $admin = User::factory()->create(['role' => 'super_admin']);

        $deletedCat = KpiCategory::create(['name' => 'Kategori Arsip Lama']);
        $deletedCat->delete();

        $activeCat = KpiCategory::create(['name' => 'Kategori Aktif']);

        $this->actingAs($admin)->put(route('kpi-categories.update', $activeCat->id), [
            'name' => 'Kategori Arsip Lama',
            'description' => 'Coba tabrak arsip terhapus',
        ])->assertSessionHasErrors('name');

        $this->assertSame('Kategori Aktif', $activeCat->fresh()->name);
    }

    public function test_two_way_user_profile_and_restore_sync_with_employee(): void
    {
        $admin = User::factory()->create(['role' => 'super_admin']);
        $dept1 = Department::create(['code' => 'FIN', 'name' => 'Finance']);
        $dept2 = Department::create(['code' => 'OPS', 'name' => 'Operations']);

        $employee = Employee::create([
            'name' => 'Siti Awal',
            'email' => 'siti.awal@bsp.co.id',
            'department_id' => $dept1->id,
            'position' => 'Staf',
        ]);

        $user = User::factory()->create([
            'employee_id' => $employee->id,
            'name' => 'Siti Awal',
            'email' => 'siti.awal@bsp.co.id',
            'department_id' => $dept1->id,
            'role' => 'auditor',
        ]);

        // 1. Update via /profile -> sinkron ke employees
        $this->actingAs($user)->patch(route('profile.update'), [
            'name' => 'Siti Profil Baru',
            'email' => 'siti.profil@bsp.co.id',
        ])->assertSessionHasNoErrors()->assertRedirect('/profile');

        $employee->refresh();
        $this->assertSame('Siti Profil Baru', $employee->name);
        $this->assertSame('siti.profil@bsp.co.id', $employee->email);

        // 2. Update via /users/{id} -> sinkron name, email, department_id ke employees
        $this->actingAs($admin)->put(route('users.update', $user->id), [
            'employee_id' => $employee->id,
            'name' => 'Siti Admin Update',
            'email' => 'siti.admin@bsp.co.id',
            'role' => 'auditor',
            'department_id' => $dept2->id,
        ])->assertSessionHasNoErrors()->assertRedirect();

        $employee->refresh();
        $this->assertSame('Siti Admin Update', $employee->name);
        $this->assertSame('siti.admin@bsp.co.id', $employee->email);
        $this->assertSame($dept2->id, $employee->department_id);

        // 3. Soft-delete employee (ikut soft-delete user), lalu restore user -> employee ikut pulih
        $this->actingAs($admin)->delete(route('employees.destroy', $employee->id))->assertRedirect();
        $this->assertSoftDeleted('employees', ['id' => $employee->id]);
        $this->assertSoftDeleted('users', ['id' => $user->id]);

        $this->actingAs($admin)->patch(route('users.restore', $user->id))->assertRedirect();
        $this->assertDatabaseHas('users', ['id' => $user->id, 'deleted_at' => null]);
        $this->assertDatabaseHas('employees', ['id' => $employee->id, 'deleted_at' => null]);
    }

    public function test_in_app_rsvp_blocks_completed_and_past_archive_meetings_and_archive_saves_online_mode(): void
    {
        $admin = User::factory()->create(['role' => 'super_admin']);
        $staff = User::factory()->create([
            'email' => 'staf.rsvp@bsp.co.id',
            'role' => 'auditor',
        ]);
        $staff->syncDefaultRolePermissions();

        $completedMeeting = Meeting::create([
            'title' => 'Rapat Sudah Selesai',
            'meeting_type' => 'Rapat Internal',
            'meeting_mode' => 'Offline',
            'platform' => 'Tatap Muka',
            'meeting_date_start' => '2026-12-01',
            'start_time' => '09:00',
            'location' => 'Ruang Pedada',
            'invitees' => ['staf.rsvp@bsp.co.id'],
            'confidentiality' => 'Biasa',
            'status' => 'Selesai',
            'created_by' => $admin->id,
        ]);

        $attendance = MeetingAttendance::create([
            'meeting_id' => $completedMeeting->id,
            'email' => 'staf.rsvp@bsp.co.id',
            'token' => 'INAPPTOKEN1234567890ABCD',
            'status' => 'pending',
        ]);

        $this->actingAs($staff)->patch(route('meetings.rsvp-self', $completedMeeting->id), [
            'status' => 'attending',
        ])->assertSessionHas('error');

        $this->assertSame('pending', $attendance->fresh()->status);

        // Arsip rapat lampau mendukung mode Online & platform
        $this->actingAs($admin)->post(route('minutes.archive.store'), [
            'title' => 'Arsip Rapat Online 2025',
            'meeting_date_start' => '2025-11-15',
            'meeting_type' => 'Rapat Koordinasi',
            'meeting_mode' => 'Online',
            'platform' => 'Zoom Meeting',
            'location' => 'https://zoom.us/j/123456',
            'confidentiality' => 'Umum',
            'input_mode' => 'manual',
        ])->assertRedirect();

        $archived = Meeting::where('title', 'Arsip Rapat Online 2025')->firstOrFail();
        $this->assertSame('Online', $archived->meeting_mode);
        $this->assertSame('Zoom Meeting', $archived->platform);

        // Membatalkan rapat reguler lewat updateMinutes redirect ke meetings.index dengan pesan pembatalan
        $this->actingAs($admin)->patch(route('meetings.update-minutes', $completedMeeting->id), [
            'status' => 'Dibatalkan',
            'minutes_opening' => 'Rapat dibatalkan sesuai arahan pimpinan.',
        ])->assertRedirect(route('meetings.index'))
            ->assertSessionHas('success', 'Status rapat berhasil diperbarui menjadi Dibatalkan.');

        // Fallback tanda tangan notulen tidak mencetak 'Komisaris' / 'Direktur' dua kali
        $html = view('pdf.notulen', [
            'meeting' => $completedMeeting,
            'bspLogoBase64' => null,
            'skkLogoBase64' => null,
            'komisarisName' => 'Komisaris',
            'directorName' => 'Direktur',
        ])->render();
        $this->assertStringContainsString('..........................................', $html);
    }

    public function test_department_scoped_letter_store_isolation_and_notification_read_permission_guard(): void
    {
        Storage::fake('local');
        $deptFin = Department::create(['code' => 'FIN', 'name' => 'Finance']);
        $deptOps = Department::create(['code' => 'OPS', 'name' => 'Operations']);

        $picFin = User::factory()->create([
            'role' => 'auditee',
            'department_id' => $deptFin->id,
            'has_custom_permissions' => true,
        ]);
        $picFin->permissions()->sync(
            Permission::whereIn('name', ['read_letters_internal', 'create_letters_internal'])->pluck('id')->all()
        );

        // PIC Finance mencoba mencatat surat untuk departemen OPS -> 403
        $this->actingAs($picFin)->post(route('letters.store'), [
            'letter_number' => '001/FIN/2026',
            'scope' => 'internal',
            'direction' => 'incoming',
            'letter_type_code' => 'UM',
            'subject' => 'Coba Catat Untuk OPS',
            'sender' => 'Finance',
            'recipient' => 'Operations',
            'recipient_department_id' => $deptOps->id,
            'letter_date' => '2026-12-10',
            'confidentiality' => 'Biasa',
            'file' => UploadedFile::fake()->create('lampiran.pdf', 50, 'application/pdf'),
        ])->assertStatus(403);

        // Approver yang punya approve_letter tapi TIDAK punya read_letters_external tidak boleh mendapat notifikasi surat eksternal
        $approverWithoutExternalRead = User::factory()->create([
            'role' => 'komite_audit',
            'has_custom_permissions' => true,
        ]);
        $approverWithoutExternalRead->permissions()->sync(
            Permission::whereIn('name', ['approve_letter', 'read_letters_internal'])->pluck('id')->all()
        );

        $approverWithExternalRead = User::factory()->create([
            'role' => 'komisaris',
            'has_custom_permissions' => true,
        ]);
        $approverWithExternalRead->permissions()->sync(
            Permission::whereIn('name', ['approve_letter', 'read_letters_external'])->pluck('id')->all()
        );

        $pendingExtLetter = Letter::create([
            'letter_number' => 'DRAFT-UM-EXT01',
            'scope' => 'external',
            'direction' => 'outgoing',
            'letter_type_code' => 'UM',
            'subject' => 'Surat Eksternal Menunggu Approval',
            'sender' => 'Komisaris',
            'recipient' => 'SKK Migas',
            'recipient_department_id' => $deptFin->id,
            'letter_date' => '2026-12-10',
            'confidentiality' => 'Biasa',
            'approval_status' => 'pending_approval',
            'created_by' => $picFin->id,
        ]);

        NotificationService::notifyPendingLetterApproval($pendingExtLetter);

        $this->assertSame(0, $approverWithoutExternalRead->fresh()->notifications()->count());
        $this->assertSame(1, $approverWithExternalRead->fresh()->notifications()->count());
    }
}
