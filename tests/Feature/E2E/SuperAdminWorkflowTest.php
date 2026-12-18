<?php

namespace Tests\Feature\E2E;

use App\Models\ActivityLog;
use App\Models\Department;
use App\Models\DispositionInstruction;
use App\Models\DocumentType;
use App\Models\Employee;
use App\Models\KpiCategory;
use App\Models\KpiPeriod;
use App\Models\MasterDocument;
use App\Models\MasterRole;
use App\Models\MeetingPlatform;
use App\Models\MeetingRoom;
use App\Models\MeetingType;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class SuperAdminWorkflowTest extends TestCase
{
    use RefreshDatabase;

    private function fakeTurnstileSuccess(): void
    {
        Http::fake([
            'https://challenges.cloudflare.com/turnstile/v0/siteverify' => Http::response(['success' => true], 200),
        ]);
    }

    public function test_super_admin_login_soft_delete_rejection_and_restore_lifecycle(): void
    {
        $this->fakeTurnstileSuccess();

        $admin = User::factory()->create([
            'name' => 'H. Heriyanto, S.H',
            'email' => 'superadmin@bsp.co.id',
            'role' => 'super_admin',
        ]);

        // 1. Super Admin login berhasil
        $loginResponse = $this->post('/login', [
            'email' => $admin->email,
            'password' => 'password',
            'cf_turnstile_response' => 'valid-captcha-token',
        ]);
        $this->assertAuthenticatedAs($admin);
        $loginResponse->assertRedirect(route('dashboard', absolute: false));

        // 2. Buat user staf, lalu soft-delete akun tersebut
        $staff = User::factory()->create([
            'name' => 'Staf Sekretariat Nonaktif',
            'email' => 'staf.nonaktif@bsp.co.id',
            'role' => 'auditor',
        ]);

        $this->actingAs($admin)
            ->delete(route('users.destroy', $staff->id))
            ->assertRedirect();

        $this->assertSoftDeleted('users', ['id' => $staff->id]);

        // 3. Logout Super Admin & coba login menggunakan akun soft-deleted -> wajib ditolak
        $this->post('/logout');
        $this->assertGuest();

        $blockedLogin = $this->post('/login', [
            'email' => $staff->email,
            'password' => 'password',
            'cf_turnstile_response' => 'valid-captcha-token',
        ]);
        $this->assertGuest();
        $blockedLogin->assertSessionHasErrors('email');

        // 4. Restore akun oleh Super Admin -> login kembali berhasil
        $this->actingAs($admin)
            ->patch(route('users.restore', $staff->id))
            ->assertRedirect();

        $this->assertDatabaseHas('users', [
            'id' => $staff->id,
            'deleted_at' => null,
        ]);

        $this->post('/logout');

        $restoredLogin = $this->post('/login', [
            'email' => $staff->email,
            'password' => 'password',
            'cf_turnstile_response' => 'valid-captcha-token',
        ]);
        $this->assertAuthenticatedAs($staff);
        $restoredLogin->assertRedirect(route('dashboard', absolute: false));
    }

    public function test_super_admin_full_crud_across_all_10_master_data_modules_and_system_role_protection(): void
    {
        $admin = User::factory()->create(['role' => 'super_admin']);
        $this->actingAs($admin);

        // 1. Master Departemen
        $this->post(route('departments.store'), ['code' => 'QHSE', 'name' => 'Health Safety Environment'])->assertRedirect();
        $dept = Department::where('code', 'QHSE')->firstOrFail();
        $this->put(route('departments.update', $dept->id), ['code' => 'QHSE', 'name' => 'QHSE & Sustainability'])->assertRedirect();
        $this->assertDatabaseHas('departments', ['id' => $dept->id, 'name' => 'QHSE & Sustainability']);

        $tempDept = Department::create(['code' => 'TMP', 'name' => 'Temporary Dept']);
        $this->delete(route('departments.destroy', $tempDept->id))->assertRedirect();
        $this->assertSoftDeleted('departments', ['id' => $tempDept->id]);

        // 2. Master Pegawai (termasuk Jabatan & Departemen)
        $this->post(route('employees.store'), [
            'name' => 'Ir. Budi Santoso',
            'email' => 'budi.santoso@bsp.co.id',
            'department_id' => $dept->id,
            'position' => 'Manager QHSE',
        ])->assertRedirect();
        $emp = Employee::where('email', 'budi.santoso@bsp.co.id')->firstOrFail();
        $this->put(route('employees.update', $emp->id), [
            'name' => 'Ir. Budi Santoso, M.T.',
            'email' => 'budi.santoso@bsp.co.id',
            'department_id' => $dept->id,
            'position' => 'Senior Manager QHSE',
        ])->assertRedirect();
        $this->assertDatabaseHas('employees', ['id' => $emp->id, 'position' => 'Senior Manager QHSE']);
        $this->delete(route('employees.destroy', $emp->id))->assertRedirect();
        $this->assertSoftDeleted('employees', ['id' => $emp->id]);

        // 3. Master Tipe Dokumen
        $this->post(route('document-types.store'), ['code' => 'PED', 'name' => 'Pedoman Tata Kelola', 'is_active' => true])->assertRedirect();
        $docType = DocumentType::where('code', 'PED')->firstOrFail();
        $this->put(route('document-types.update', $docType->id), ['code' => 'PED', 'name' => 'Pedoman Kerja Komisaris', 'is_active' => true])->assertRedirect();
        $this->assertDatabaseHas('document_types', ['id' => $docType->id, 'name' => 'Pedoman Kerja Komisaris']);
        $this->delete(route('document-types.destroy', $docType->id))->assertRedirect();
        $this->assertSoftDeleted('document_types', ['id' => $docType->id]);

        // 4. Master Jenis Rapat
        $this->post(route('meeting-types.store'), ['name' => 'Rapat Komite Audit', 'description' => 'Evaluasi berkala'])->assertRedirect();
        $mType = MeetingType::where('name', 'Rapat Komite Audit')->firstOrFail();
        $this->put(route('meeting-types.update', $mType->id), ['name' => 'Rapat Pleno Komisaris', 'description' => 'Pleno bulanan'])->assertRedirect();
        $this->assertDatabaseHas('meeting_types', ['id' => $mType->id, 'name' => 'Rapat Pleno Komisaris']);
        $this->delete(route('meeting-types.destroy', $mType->id))->assertRedirect();
        $this->assertSoftDeleted('meeting_types', ['id' => $mType->id]);

        // 5. Master Ruang Rapat
        $this->post(route('meeting-rooms.store'), ['name' => 'Ruang Rapat Pedada Lt. 6', 'capacity' => 25])->assertRedirect();
        $mRoom = MeetingRoom::where('name', 'Ruang Rapat Pedada Lt. 6')->firstOrFail();
        $this->put(route('meeting-rooms.update', $mRoom->id), ['name' => 'Ruang Rapat Pedada VIP Lt. 6', 'capacity' => 30])->assertRedirect();
        $this->assertDatabaseHas('meeting_rooms', ['id' => $mRoom->id, 'capacity' => 30]);
        $this->delete(route('meeting-rooms.destroy', $mRoom->id))->assertRedirect();
        $this->assertSoftDeleted('meeting_rooms', ['id' => $mRoom->id]);

        // 6. Master Platform Rapat
        $this->post(route('meeting-platforms.store'), ['name' => 'Zoom Workplace Enterprise', 'is_active' => true])->assertRedirect();
        $mPlat = MeetingPlatform::where('name', 'Zoom Workplace Enterprise')->firstOrFail();
        $this->put(route('meeting-platforms.update', $mPlat->id), ['name' => 'Zoom Enterprise PT BSP', 'is_active' => true])->assertRedirect();
        $this->assertDatabaseHas('meeting_platforms', ['id' => $mPlat->id, 'name' => 'Zoom Enterprise PT BSP']);
        $this->delete(route('meeting-platforms.destroy', $mPlat->id))->assertRedirect();
        $this->assertSoftDeleted('meeting_platforms', ['id' => $mPlat->id]);

        // 7. Master Kategori KPI
        $this->post(route('kpi-categories.store'), ['name' => 'Pengawasan Tata Kelola', 'description' => 'GCG'])->assertRedirect();
        $kCat = KpiCategory::where('name', 'Pengawasan Tata Kelola')->firstOrFail();
        $this->put(route('kpi-categories.update', $kCat->id), ['name' => 'Pengawasan GCG & Risiko', 'description' => 'GCG'])->assertRedirect();
        $this->assertDatabaseHas('kpi_categories', ['id' => $kCat->id, 'name' => 'Pengawasan GCG & Risiko']);
        $this->delete(route('kpi-categories.destroy', $kCat->id))->assertRedirect();
        $this->assertSoftDeleted('kpi_categories', ['id' => $kCat->id]);

        // 8. Master Periode KPI
        $this->post(route('kpi-periods.store'), ['year' => '2026', 'is_active' => true])->assertRedirect();
        $kPer = KpiPeriod::where('year', '2026')->firstOrFail();
        $this->put(route('kpi-periods.update', $kPer->id), ['year' => '2027', 'is_active' => true])->assertRedirect();
        $this->assertDatabaseHas('kpi_periods', ['id' => $kPer->id, 'year' => '2027']);
        $this->delete(route('kpi-periods.destroy', $kPer->id))->assertRedirect();
        $this->assertSoftDeleted('kpi_periods', ['id' => $kPer->id]);

        // 9. Master Instruksi Disposisi
        $this->post(route('disposition-instructions.store'), [
            'name' => 'Teliti & Sampaikan Kajian',
            'description' => 'Kajian komite',
            'order_index' => 1,
            'is_active' => true,
        ])->assertRedirect();
        $dIns = DispositionInstruction::where('name', 'Teliti & Sampaikan Kajian')->firstOrFail();
        $this->put(route('disposition-instructions.update', $dIns->id), [
            'name' => 'Teliti & Laporkan Segera',
            'description' => 'Prioritas komite',
            'order_index' => 2,
            'is_active' => true,
        ])->assertRedirect();
        $this->assertDatabaseHas('disposition-instructions' === 'x' ? 'x' : 'disposition_instructions', [
            'id' => $dIns->id,
            'name' => 'Teliti & Laporkan Segera',
        ]);
        $this->delete(route('disposition-instructions.destroy', $dIns->id))->assertRedirect();
        $this->assertSoftDeleted('disposition_instructions', ['id' => $dIns->id]);

        // 10. Master Peran (CRUD peran kustom + proteksi peran inti sistem is_system = true)
        $this->post(route('master-roles.store'), [
            'code' => 'komite_pemantau_risiko',
            'name' => 'Komite Pemantau Risiko',
            'description' => 'Unit pendukung Komisaris',
            'order_index' => 10,
            'is_active' => true,
        ])->assertRedirect();
        $customRole = MasterRole::where('code', 'komite_pemantau_risiko')->firstOrFail();
        $this->put(route('master-roles.update', $customRole->id), [
            'code' => 'komite_pemantau_risiko',
            'name' => 'Komite Pemantau Risiko & Investasi',
            'description' => 'Diperbarui',
            'order_index' => 10,
            'is_active' => true,
        ])->assertRedirect();
        $this->assertDatabaseHas('master_roles', ['id' => $customRole->id, 'name' => 'Komite Pemantau Risiko & Investasi']);
        $this->delete(route('master-roles.destroy', $customRole->id))->assertRedirect();
        $this->assertSoftDeleted('master_roles', ['id' => $customRole->id]);

        // Peran inti sistem (super_admin, manager_spi, auditor, auditee) TIDAK BISA dihapus
        $sysRole = MasterRole::where('code', 'super_admin')->firstOrFail();
        $this->delete(route('master-roles.destroy', $sysRole->id));
        $this->assertDatabaseHas('master_roles', [
            'id' => $sysRole->id,
            'code' => 'super_admin',
            'deleted_at' => null,
        ]);
    }

    public function test_user_creation_linked_to_employee_resolves_department_and_position_null_safely(): void
    {
        $admin = User::factory()->create(['role' => 'super_admin', 'employee_id' => null]);
        $dept = Department::create(['code' => 'FIN', 'name' => 'Finance & Accounting']);
        $employee = Employee::create([
            'name' => 'Dewi Sartika, S.E., Ak.',
            'email' => 'dewi.fin@bsp.co.id',
            'department_id' => $dept->id,
            'position' => 'Kepala Bagian Akuntansi',
        ]);

        // Buat user tertaut ke employee_id tanpa mengisi password maupun department_id manual -> password awal otomatis = email
        $this->actingAs($admin)->post(route('users.store'), [
            'name' => $employee->name,
            'email' => 'user.dewi@bsp.co.id',
            'role' => 'auditee',
            'employee_id' => $employee->id,
        ])->assertRedirect();

        $linkedUser = User::where('email', 'user.dewi@bsp.co.id')->firstOrFail();
        $this->assertTrue(Hash::check('user.dewi@bsp.co.id', $linkedUser->password));
        $this->assertSame($dept->id, $linkedUser->department_id);
        $this->assertSame('Kepala Bagian Akuntansi', $linkedUser->position);

        // Super Admin dapat mengubah user tertaut pegawai ke departemen lain maupun ke "Tanpa Departemen Khusus" (null)
        $otherDept = Department::create(['code' => 'SCM', 'name' => 'Supply Chain Management']);
        $this->actingAs($admin)->put(route('users.update', $linkedUser->id), [
            'name' => $linkedUser->name,
            'email' => $linkedUser->email,
            'role' => 'auditee',
            'employee_id' => $employee->id,
            'department_id' => $otherDept->id,
        ])->assertRedirect();

        $linkedUser->refresh();
        $this->assertSame($otherDept->id, $linkedUser->department_id);
        $this->assertSame($otherDept->id, $employee->fresh()->department_id);

        $this->actingAs($admin)->put(route('users.update', $linkedUser->id), [
            'name' => $linkedUser->name,
            'email' => $linkedUser->email,
            'role' => 'auditee',
            'employee_id' => $employee->id,
            'department_id' => '',
        ])->assertRedirect();

        $linkedUser->refresh();
        $this->assertNull($linkedUser->department_id);
        $this->assertNull($employee->fresh()->department_id);

        // Pastikan user tanpa employee_id tetap null-safe saat membuka Dashboard & halaman utama
        $unlinkedUser = User::factory()->create([
            'role' => 'auditee',
            'employee_id' => null,
            'department_id' => null,
        ]);
        $this->assertNull($unlinkedUser->position);
        $this->assertNull($unlinkedUser->department_id);

        $this->actingAs($unlinkedUser)->get(route('dashboard'))->assertStatus(200);
        $this->actingAs($unlinkedUser)->get(route('letters.external'))->assertStatus(200);
    }

    public function test_master_document_sop_upload_auto_versioning_download_and_audit_trail(): void
    {
        Storage::fake('local');

        $admin = User::factory()->create(['role' => 'super_admin']);
        $dept = Department::create(['code' => 'DK', 'name' => 'Sekretariat Komisaris']);
        $docType = DocumentType::firstOrCreate(['code' => 'SOP'], ['name' => 'Prosedur Baku', 'is_active' => true]);

        $this->actingAs($admin);

        // 1. Unggah SOP Baru -> Versi 01 (TERKENDALI) di private storage
        $fileV1 = UploadedFile::fake()->create('sop_pengawasan_v1.pdf', 256, 'application/pdf');
        $this->post(route('documents.store'), [
            'document_number' => 'DK-BSP/SOP/001',
            'title' => 'SOP Tata Kerja Sekretariat Komisaris',
            'department_id' => $dept->id,
            'document_type_id' => $docType->id,
            'effective_date' => '2026-01-10',
            'control_status' => 'TERKENDALI',
            'confidentiality' => 'Rahasia',
            'file' => $fileV1,
        ])->assertRedirect();

        $docV1 = MasterDocument::where('document_number', 'DK-BSP/SOP/001')->firstOrFail();
        $this->assertSame('01', $docV1->version);
        $this->assertSame('TERKENDALI', $docV1->control_status);
        Storage::disk('local')->assertExists($docV1->file_path);

        // 2. Unggah Revisi dengan nomor sama -> Versi 02 (TERKENDALI), Versi 01 otomatis menjadi KADALUARSA
        $fileV2 = UploadedFile::fake()->create('sop_pengawasan_v2.pdf', 312, 'application/pdf');
        $this->post(route('documents.store'), [
            'document_number' => 'DK-BSP/SOP/001',
            'title' => 'SOP Tata Kerja Sekretariat Komisaris (Revisi)',
            'department_id' => $dept->id,
            'document_type_id' => $docType->id,
            'effective_date' => '2026-06-01',
            'control_status' => 'TERKENDALI',
            'confidentiality' => 'Rahasia',
            'file' => $fileV2,
        ])->assertRedirect();

        $docV1->refresh();
        $docV2 = MasterDocument::where('document_number', 'DK-BSP/SOP/001')
            ->where('version', '02')
            ->firstOrFail();

        $this->assertSame('KADALUARSA', $docV1->control_status);
        $this->assertSame('02', $docV2->version);
        $this->assertSame('TERKENDALI', $docV2->control_status);
        Storage::disk('local')->assertExists($docV2->file_path);

        // 3. Update metadata dokumen (memicu log perubahan dengan old_values & new_values)
        $this->put(route('documents.update', $docV2->id), [
            'document_number' => 'DK-BSP/SOP/001',
            'title' => 'SOP Tata Kerja Sekretariat Komisaris (Final)',
            'department_id' => $dept->id,
            'document_type_id' => $docType->id,
            'version' => '02',
            'effective_date' => '2026-06-01',
            'control_status' => 'TERKENDALI',
            'confidentiality' => 'Rahasia',
        ])->assertRedirect();

        // 4. Unduh file SOP -> HTTP 200
        $downloadResponse = $this->get(route('documents.download', $docV2->id));
        $downloadResponse->assertStatus(200);

        // 5. Soft Delete versi lama -> verifikasi Activity Logs merekam Create, Update (old/new values), dan Delete
        $this->delete(route('documents.destroy', $docV1->id))->assertRedirect();
        $this->assertSoftDeleted('master_documents', ['id' => $docV1->id]);

        $this->assertDatabaseHas('activity_logs', ['user_id' => $admin->id, 'action' => 'CREATE_MASTER_DOCUMENT']);
        $this->assertDatabaseHas('activity_logs', ['user_id' => $admin->id, 'action' => 'DELETE_MASTER_DOCUMENT']);

        $updateLog = ActivityLog::where('action', 'UPDATE_MASTER_DOCUMENT')->latest('id')->first();
        $this->assertNotNull($updateLog);
        $this->assertNotEmpty($updateLog->old_values);
        $this->assertNotEmpty($updateLog->new_values);
    }

    public function test_master_document_auto_expires_after_3_year_retention_and_filters_by_effective_date_year(): void
    {
        Storage::fake('local');

        $admin = User::factory()->create(['role' => 'super_admin']);
        $dept = Department::firstOrCreate(['code' => 'QHSE'], ['name' => 'QHSE PT BSP']);
        $docType = DocumentType::firstOrCreate(['code' => 'WI'], ['name' => 'Work Instruction', 'is_active' => true]);

        $this->actingAs($admin);

        // Dokumen lama tahun 2022 yang diinput di tahun berjalan sebagai TERKENDALI tanpa expired_date manual
        $legacyDoc = MasterDocument::create([
            'document_number' => 'QHSE-BSP/WI/004',
            'title' => 'Instruksi Kerja Investigasi Insiden K3LL',
            'department_id' => $dept->id,
            'document_type_id' => $docType->id,
            'version' => '03',
            'effective_date' => '2022-12-23',
            'expired_date' => null,
            'control_status' => 'TERKENDALI',
            'confidentiality' => 'Biasa',
            'file_path' => 'private/documents/wi_004.pdf',
            'created_by' => $admin->id,
        ]);

        // Dokumen aktif tahun 2026
        $activeDoc = MasterDocument::create([
            'document_number' => 'SPI-BSP/SOP/010',
            'title' => 'SOP Pengawasan Lapangan 2026',
            'department_id' => $dept->id,
            'document_type_id' => $docType->id,
            'version' => '01',
            'effective_date' => '2026-09-05',
            'expired_date' => null,
            'control_status' => 'TERKENDALI',
            'confidentiality' => 'Rahasia',
            'file_path' => 'private/documents/sop_010.pdf',
            'created_by' => $admin->id,
        ]);

        // 1. Membuka tab Aktif memicu auto-expire dokumen 2022 (>3 tahun retensi) -> tersisa hanya dokumen 2026 & tahun tab aktif hanya [2026]
        $this->get(route('documents.index', ['tab' => 'active']))
            ->assertStatus(200)
            ->assertInertia(fn (Assert $page) => $page
                ->where('documents.data', fn ($items) => count($items) === 1 && $items[0]['id'] === $activeDoc->id)
                ->where('availableYears', fn ($years) => collect($years)->all() === [2026])
            );

        $legacyDoc->refresh();
        $this->assertSame('KADALUARSA', $legacyDoc->control_status);
        $this->assertSame('2025-12-23', $legacyDoc->expired_date?->format('Y-m-d'));
        $this->assertDatabaseHas('activity_logs', ['action' => 'AUTO_EXPIRE_SOP']);

        // 2. Dokumen 2022 kini muncul di tab Arsip Kadaluarsa & availableYears tab kadaluarsa berisi [2022]
        $this->get(route('documents.index', ['tab' => 'expired']))
            ->assertStatus(200)
            ->assertInertia(fn (Assert $page) => $page
                ->where('documents.data', fn ($items) => count($items) === 1 && $items[0]['id'] === $legacyDoc->id)
                ->where('availableYears', fn ($years) => collect($years)->all() === [2022])
            );

        // 3. Filter tahun 2022 pada tab Seluruh Dokumen memfilter berdasarkan effective_date (bukan created_at yang bernilai 2026)
        $this->get(route('documents.index', ['tab' => 'all', 'year' => 2022]))
            ->assertStatus(200)
            ->assertInertia(fn (Assert $page) => $page
                ->where('documents.data', fn ($items) => count($items) === 1 && $items[0]['id'] === $legacyDoc->id)
                ->where('availableYears', fn ($years) => in_array(2022, collect($years)->all(), true) && in_array(2026, collect($years)->all(), true))
            );
    }

    public function test_super_admin_is_excluded_from_employees_master_data_and_cannot_be_linked(): void
    {
        $dept = Department::create(['code' => 'OPS', 'name' => 'Operations']);
        $admin = User::factory()->create([
            'name' => 'H. Heriyanto, S.H',
            'email' => 'superadmin.audit@bsp.com',
            'role' => 'super_admin',
            'employee_id' => null,
        ]);

        $regularEmployee = Employee::create([
            'name' => 'Pegawai Operasional',
            'email' => 'pegawai.ops@bsp.co.id',
            'department_id' => $dept->id,
            'position' => 'Staf Operasional',
        ]);

        $this->actingAs($admin);

        // 1. Mendaftarkan akun Super Admin baru meskipun mengirim employee_id tetap tidak tertaut ke tabel employees
        $this->post(route('users.store'), [
            'name' => 'Super Admin Cadangan',
            'email' => 'superadmin2@bsp.com',
            'role' => 'super_admin',
            'employee_id' => $regularEmployee->id,
        ])->assertRedirect(route('users.index'));

        $secondAdmin = User::where('email', 'superadmin2@bsp.com')->firstOrFail();
        $this->assertNull($secondAdmin->employee_id);
        $this->assertSame('Pegawai Operasional', $regularEmployee->fresh()->name);

        // 2. Mengubah akun Super Admin juga tetap menjaga employee_id = null
        $this->put(route('users.update', $secondAdmin->id), [
            'name' => 'Super Admin Cadangan Revisi',
            'email' => 'superadmin2@bsp.com',
            'role' => 'super_admin',
            'employee_id' => $regularEmployee->id,
        ])->assertRedirect();

        $this->assertNull($secondAdmin->fresh()->employee_id);

        // 3. Email milik akun Super Admin ditolak masuk ke Data Master Pegawai
        $this->post(route('employees.store'), [
            'name' => 'Super Admin Nyasar',
            'email' => 'superadmin.audit@bsp.com',
            'department_id' => $dept->id,
            'position' => 'Administrator',
        ])->assertSessionHasErrors('email');

        // 4. Daftar Data Master Pegawai (/employees) hanya menampilkan pegawai reguler, bukan Super Admin
        $this->get(route('employees.index'))
            ->assertStatus(200)
            ->assertInertia(fn (Assert $page) => $page
                ->where('employees.data', fn ($items) => count($items) === 1 && $items[0]['id'] === $regularEmployee->id)
            );
    }
}
