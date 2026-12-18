<?php

namespace Tests\Feature\E2E;

use App\Models\Department;
use App\Models\DocumentType;
use App\Models\KpiPeriod;
use App\Models\Letter;
use App\Models\MasterRole;
use App\Models\Meeting;
use App\Models\Permission;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class PermissionDrivenRbacTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(PermissionSeeder::class);
    }

    public function test_revoking_permissions_from_komisaris_strictly_blocks_actions_across_modules(): void
    {
        $admin = User::factory()->create(['role' => 'super_admin']);
        $komisaris = User::factory()->create(['role' => 'manager_spi']);
        $komisaris->syncDefaultRolePermissions();

        $period = KpiPeriod::create(['year' => '2026', 'is_active' => true]);

        $meeting = Meeting::create([
            'title' => 'Rapat Evaluasi Kinerja',
            'meeting_type' => 'Entry Meeting',
            'meeting_mode' => 'Offline',
            'meeting_date_start' => '2026-12-10',
            'start_time' => '09:00',
            'location' => 'Ruang Lt. 6',
            'invitees' => [],
            'confidentiality' => 'Terbatas',
            'status' => 'Selesai',
            'created_by' => $komisaris->id,
        ]);

        $letter = Letter::create([
            'letter_number' => 'DRAFT-PERM-01',
            'scope' => 'internal',
            'direction' => 'outgoing',
            'letter_type_code' => 'UM',
            'subject' => 'Surat Pengujian Cabut Izin Approval',
            'sender' => 'Komisaris',
            'recipient' => 'Direksi',
            'letter_date' => '2026-12-01',
            'confidentiality' => 'Biasa',
            'approval_status' => 'pending_approval',
            'created_by' => $admin->id,
        ]);

        // Awalnya Komisaris memiliki seluruh izin preset (boleh buka /minutes & /meetings)
        $this->actingAs($komisaris)->get(route('minutes.index'))->assertStatus(200);
        $this->actingAs($komisaris)->get(route('meetings.index'))->assertStatus(200);

        // Super Admin mencabut read_minutes, delete_meeting, create_kpi, approve_letter, dan create_disposition
        $keptIds = Permission::whereIn('name', [
            'read_kpi',
            'read_sop',
            'read_letters_internal',
            'read_letters_external',
            'read_disposition',
            'read_meeting',
        ])->pluck('id')->all();

        $this->actingAs($admin)
            ->put(route('permissions.update', $komisaris->id), ['permission_ids' => $keptIds])
            ->assertRedirect();

        $komisaris->refresh();
        $this->assertTrue($komisaris->has_custom_permissions);

        // Seluruh izin yang dicabut WAJIB ditolak 403 (tidak ada bypass role lagi!)
        $this->actingAs($komisaris)->get(route('minutes.index'))->assertStatus(403);
        $this->actingAs($komisaris)->delete(route('meetings.destroy', $meeting->id))->assertStatus(403);
        $this->actingAs($komisaris)->patch(route('letters.approve', $letter->id), [
            'approval_status' => 'approved',
        ])->assertStatus(403);
        $this->actingAs($komisaris)->post(route('kpis.store'), [
            'title' => 'KPI Diblokir',
            'category' => 'Pengawasan',
            'target_value' => 10,
            'realization_value' => 5,
            'unit' => '%',
            'kpi_period_id' => $period->id,
            'polarity' => 'positive',
            'status' => 'Dalam Proses',
        ])->assertStatus(403);
        $this->actingAs($komisaris)->post(route('dispositions.store'), [
            'letter_id' => $letter->id,
            'recipient_ids' => [$admin->id],
            'urgency' => 'Biasa',
            'instruction' => 'Tindak Lanjuti',
            'due_date' => '2026-12-20',
        ])->assertStatus(403);

        // Izin yang masih dicentang (read_meeting) tetap 200 dengan tombol create/update/delete = false
        $this->actingAs($komisaris)
            ->get(route('meetings.index'))
            ->assertStatus(200)
            ->assertInertia(fn (Assert $page) => $page
                ->where('canCreateMeeting', false)
                ->where('canUpdateMeeting', false)
                ->where('canDeleteMeeting', false)
            );
    }

    public function test_revoking_update_minutes_locks_auditor_to_read_only_and_clearing_all_blocks_all_modules(): void
    {
        $admin = User::factory()->create(['role' => 'super_admin']);
        $auditor = User::factory()->create(['role' => 'auditor']);
        $auditor->syncDefaultRolePermissions();

        $meeting = Meeting::create([
            'title' => 'Rapat Selesai Uji Cabut Edit Notulen',
            'meeting_type' => 'Entry Meeting',
            'meeting_mode' => 'Offline',
            'meeting_date_start' => '2026-12-12',
            'start_time' => '10:00',
            'location' => 'Ruang Rapat',
            'invitees' => [],
            'confidentiality' => 'Terbatas',
            'status' => 'Selesai',
            'created_by' => $admin->id,
        ]);

        // Cabut update_minutes dari Auditor, sisakan read_minutes saja
        $readMinutesId = Permission::where('name', 'read_minutes')->value('id');
        $this->actingAs($admin)
            ->put(route('permissions.update', $auditor->id), ['permission_ids' => [$readMinutesId]])
            ->assertRedirect();

        $auditor->refresh();

        // Auditor masih bisa membaca halaman E-Notulen, tetapi mode Read-Only (canEditNotulen = false) & PATCH -> 403
        $this->actingAs($auditor)
            ->get(route('meetings.show', $meeting->id))
            ->assertStatus(200)
            ->assertInertia(fn (Assert $page) => $page->where('canEditNotulen', false));

        $this->actingAs($auditor)
            ->patch(route('meetings.update-minutes', $meeting->id), [
                'minutes_attendees' => 'Percobaan edit tanpa izin.',
                'status' => 'Selesai',
            ])
            ->assertStatus(403);

        // Kosongkan seluruh izin (permission_ids = []) -> seluruh 8 rute halaman WAJIB 403
        $this->actingAs($admin)
            ->put(route('permissions.update', $auditor->id), ['permission_ids' => []])
            ->assertRedirect();

        $auditor->refresh();
        foreach ([
            route('kpis.index'),
            route('documents.index'),
            route('letters.internal'),
            route('letters.external'),
            route('dispositions.index'),
            route('meetings.index'),
            route('minutes.index'),
        ] as $url) {
            $this->actingAs($auditor)->get($url)->assertStatus(403);
        }
    }

    public function test_granting_sop_create_to_manager_and_creating_user_auto_syncs_preset(): void
    {
        Storage::fake('local');

        $admin = User::factory()->create(['role' => 'super_admin']);
        $dept = Department::create(['code' => 'OPS', 'name' => 'Operations']);
        $docType = DocumentType::firstOrCreate(['code' => 'SOP'], ['name' => 'SOP', 'is_active' => true]);

        // Buat pengguna baru lewat UserController@store -> otomatis sync preset role & has_custom_permissions = true
        $this->actingAs($admin)->post(route('users.store'), [
            'name' => 'Komisaris Baru Uji Preset',
            'email' => 'komisaris.preset@bsp.co.id',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
            'role' => 'manager_spi',
            'department_id' => $dept->id,
        ])->assertRedirect(route('users.index'));

        $newManager = User::where('email', 'komisaris.preset@bsp.co.id')->firstOrFail();
        $this->assertTrue($newManager->has_custom_permissions);
        $this->assertTrue($newManager->hasPermission('approve_letter'));
        $this->assertFalse($newManager->hasPermission('create_sop'));

        // Berikan izin tambahan create_sop ke Komisaris Baru -> kini boleh mengunggah SOP baru!
        $sopPermIds = Permission::whereIn('name', ['read_sop', 'create_sop'])->pluck('id')->all();
        $this->actingAs($admin)
            ->put(route('permissions.update', $newManager->id), ['permission_ids' => $sopPermIds])
            ->assertRedirect();

        $newManager->refresh();
        $this->actingAs($newManager)->post(route('documents.store'), [
            'document_number' => 'OPS-BSP/SOP/099',
            'title' => 'SOP Tambahan oleh Komisaris Berizin',
            'department_id' => $dept->id,
            'document_type_id' => $docType->id,
            'effective_date' => '2026-12-01',
            'control_status' => 'TERKENDALI',
            'confidentiality' => 'Biasa',
            'file' => UploadedFile::fake()->create('sop_komisaris.pdf', 120, 'application/pdf'),
        ])->assertRedirect(route('documents.index'));

        $this->assertDatabaseHas('master_documents', ['document_number' => 'OPS-BSP/SOP/099']);
    }

    public function test_disposition_recipient_options_follow_new_users_and_rbac_permissions(): void
    {
        $admin = User::factory()->create(['role' => 'super_admin']);
        $dept = Department::create(['code' => 'OPS', 'name' => 'Operations']);
        $existingAuditee = User::factory()->create([
            'name' => 'PIC Existing Departemen',
            'role' => 'auditee',
            'department_id' => $dept->id,
        ]);

        $letter = Letter::create([
            'letter_number' => '010/BSP/EXT/XII/2026',
            'direction' => 'incoming',
            'scope' => 'external',
            'sender' => 'SKK Migas',
            'recipient' => 'Komisaris',
            'letter_date' => '2026-12-01',
            'received_date' => '2026-12-01',
            'subject' => 'Koordinasi Operasional Q4',
            'urgency' => 'Biasa',
            'confidentiality' => 'Terbatas',
            'approval_status' => 'approved',
            'created_by' => $admin->id,
        ]);

        // 1. Buat MasterRole kustom & user baru tanpa izin read_disposition terlebih dahulu
        MasterRole::create([
            'code' => 'staf_ahli',
            'name' => 'Staf Ahli Komisaris',
            'is_active' => true,
            'order_index' => 99,
        ]);

        $this->actingAs($admin)->post(route('users.store'), [
            'name' => 'Budi Staf Ahli',
            'email' => 'budi.stafahli@bsp.co.id',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
            'role' => 'staf_ahli',
            'department_id' => $dept->id,
        ])->assertRedirect(route('users.index'));

        $customUser = User::where('email', 'budi.stafahli@bsp.co.id')->firstOrFail();

        // Sebelum diberi izin RBAC disposisi: tidak muncul di staffUsers & tidak bisa dijadikan penerima disposisi
        $this->actingAs($admin)->get(route('dispositions.index'))
            ->assertInertia(fn (Assert $page) => $page
                ->where('staffUsers', function ($users) use ($customUser, $existingAuditee) {
                    $ids = collect($users)->pluck('id')->all();
                    return ! in_array($customUser->id, $ids, true)
                        && in_array($existingAuditee->id, $ids, true);
                })
            );

        $this->actingAs($admin)->post(route('dispositions.store'), [
            'letter_id' => $letter->id,
            'recipient_ids' => [$customUser->id],
            'urgency' => 'Biasa',
            'instruction' => 'Untuk Ditindaklanjuti',
            'due_date' => '2026-12-10',
        ])->assertSessionHasErrors('recipient_ids');

        // 2. Berikan izin RBAC disposisi ke pengguna kustom baru -> otomatis muncul di dropdown & bisa didisposisikan
        $dispPermIds = Permission::whereIn('name', ['read_disposition', 'update_disposition'])->pluck('id')->all();
        $this->actingAs($admin)
            ->put(route('permissions.update', $customUser->id), ['permission_ids' => $dispPermIds])
            ->assertRedirect();

        $this->actingAs($admin)->get(route('dispositions.index'))
            ->assertInertia(fn (Assert $page) => $page
                ->where('staffUsers', function ($users) use ($customUser) {
                    $found = collect($users)->firstWhere('id', $customUser->id);
                    return $found !== null && ($found['role_label'] ?? null) === 'Staf Ahli Komisaris';
                })
            );

        $this->actingAs($admin)->post(route('dispositions.store'), [
            'letter_id' => $letter->id,
            'recipient_ids' => [$customUser->id],
            'urgency' => 'Biasa',
            'instruction' => 'Untuk Ditindaklanjuti',
            'due_date' => '2026-12-10',
        ])->assertRedirect(route('dispositions.index'));

        // 3. Cabut seluruh izin dari auditee lama -> hilang dari opsi penerima disposisi
        $this->actingAs($admin)
            ->put(route('permissions.update', $existingAuditee->id), ['permission_ids' => []])
            ->assertRedirect();

        $this->actingAs($admin)->get(route('dispositions.index'))
            ->assertInertia(fn (Assert $page) => $page
                ->where('staffUsers', fn ($users) => ! collect($users)->pluck('id')->contains($existingAuditee->id))
            );
    }

    public function test_activity_log_access_and_dashboard_feed_follow_read_activity_log_permission(): void
    {
        $admin = User::factory()->create(['role' => 'super_admin']);
        $komisaris = User::factory()->create(['role' => 'manager_spi']);
        $komisaris->syncDefaultRolePermissions();
        $auditee = User::factory()->create(['role' => 'auditee']);
        $auditee->syncDefaultRolePermissions();

        // Trigger at least 1 activity log record
        $this->actingAs($admin)
            ->post(route('users.store'), [
                'name' => 'Pegawai Audit Trigger',
                'email' => 'trigger.audit@bsp.co.id',
                'role' => 'auditee',
            ])
            ->assertRedirect(route('users.index'));

        // 1. Super Admin selalu berhak mengakses /activity-logs dan menerima recentActivities
        $this->actingAs($admin)->get(route('activity-logs.index'))->assertStatus(200);
        $this->actingAs($admin)->get(route('dashboard'))
            ->assertStatus(200)
            ->assertInertia(fn (Assert $page) => $page
                ->where('auth.permissions', fn ($perms) => collect($perms)->contains('read_activity_log'))
                ->where('recentActivities', fn ($logs) => count($logs) > 0)
            );

        // 2. Secara default Komisaris & Auditee TIDAK memiliki read_activity_log -> 403 & Dashboard feed kosong
        foreach ([$komisaris, $auditee] as $nonAdmin) {
            $this->actingAs($nonAdmin)->get(route('activity-logs.index'))->assertStatus(403);
            $this->actingAs($nonAdmin)->get(route('dashboard'))
                ->assertStatus(200)
                ->assertInertia(fn (Assert $page) => $page
                    ->where('auth.permissions', fn ($perms) => ! collect($perms)->contains('read_activity_log'))
                    ->where('recentActivities', fn ($logs) => count($logs) === 0)
                );
        }

        // 3. Super Admin memberikan centang read_activity_log ke Komisaris
        $readActivityLogId = Permission::where('name', 'read_activity_log')->value('id');
        $this->assertNotNull($readActivityLogId);

        $this->actingAs($admin)
            ->put(route('permissions.update', $komisaris->id), ['permission_ids' => [$readActivityLogId]])
            ->assertRedirect();

        $komisaris->refresh();
        $this->actingAs($komisaris)->get(route('activity-logs.index'))->assertStatus(200);
        $this->actingAs($komisaris)->get(route('dashboard'))
            ->assertStatus(200)
            ->assertInertia(fn (Assert $page) => $page
                ->where('auth.permissions', fn ($perms) => collect($perms)->contains('read_activity_log'))
                ->where('recentActivities', fn ($logs) => count($logs) > 0)
            );

        // 4. Super Admin mencabut izin read_activity_log dari Komisaris -> kembali 403 & Dashboard feed kosong
        $this->actingAs($admin)
            ->put(route('permissions.update', $komisaris->id), ['permission_ids' => []])
            ->assertRedirect();

        $komisaris->refresh();
        $this->actingAs($komisaris)->get(route('activity-logs.index'))->assertStatus(403);
        $this->actingAs($komisaris)->get(route('dashboard'))
            ->assertStatus(200)
            ->assertInertia(fn (Assert $page) => $page
                ->where('auth.permissions', fn ($perms) => ! collect($perms)->contains('read_activity_log'))
                ->where('recentActivities', fn ($logs) => count($logs) === 0)
            );
    }

    public function test_custom_role_approver_receives_notification_and_can_approve_auditor_outgoing_letter(): void
    {
        Storage::fake('local');

        $admin = User::factory()->create(['role' => 'super_admin']);

        MasterRole::create([
            'code' => 'komisaris',
            'name' => 'Komisaris',
            'is_active' => true,
            'order_index' => 10,
        ]);

        $komisaris = User::factory()->create(['role' => 'komisaris']);
        $komisarisPerms = Permission::whereIn('name', ['read_letters_external', 'approve_letter'])->pluck('id')->all();
        $this->actingAs($admin)
            ->put(route('permissions.update', $komisaris->id), ['permission_ids' => $komisarisPerms])
            ->assertRedirect();

        $auditor = User::factory()->create(['role' => 'auditor']);
        $auditorPerms = Permission::whereIn('name', ['read_letters_external', 'create_letters_external'])->pluck('id')->all();
        $this->actingAs($admin)
            ->put(route('permissions.update', $auditor->id), ['permission_ids' => $auditorPerms])
            ->assertRedirect();

        $auditor->refresh();
        $this->actingAs($auditor)
            ->post(route('letters.store'), [
                'scope' => 'external',
                'direction' => 'outgoing',
                'letter_type_code' => 'ST',
                'subject' => 'Surat Pengujian Approval Komisaris',
                'recipient_institution' => 'SKK Migas Perwakilan Sumbagut',
                'recipient' => 'Kepala Perwakilan SKK Migas',
                'letter_date' => '2026-12-06',
                'confidentiality' => 'Rahasia',
                'file' => UploadedFile::fake()->create('konsep_surat.pdf', 100, 'application/pdf'),
            ])
            ->assertRedirect(route('letters.external'));

        $letter = Letter::where('subject', 'Surat Pengujian Approval Komisaris')->firstOrFail();
        $this->assertSame('pending_approval', $letter->approval_status);

        $komisaris->refresh();
        $this->assertTrue(
            $komisaris->notifications()
                ->where('data', 'like', '%"reference_type":"letter_approval"%')
                ->where('data', 'like', '%"reference_id":"' . $letter->id . '"%')
                ->exists()
        );

        $this->actingAs($komisaris)
            ->patch(route('letters.approve', $letter->id), [
                'approval_status' => 'approved',
                'approval_notes' => 'Disetujui oleh Komisaris',
            ])
            ->assertRedirect();

        $letter->refresh();
        $this->assertSame('approved', $letter->approval_status);
        $this->assertStringNotContainsString('DRAFT-', $letter->letter_number);
    }
}
