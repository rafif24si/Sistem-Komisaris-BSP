<?php

namespace Tests\Feature\E2E;

use App\Models\Department;
use App\Models\DocumentType;
use App\Models\KpiPeriod;
use App\Models\Letter;
use App\Models\Meeting;
use App\Models\MeetingAttendance;
use App\Models\Permission;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class PjsAndSecurityEdgeCaseTest extends TestCase
{
    use RefreshDatabase;

    public function test_active_pjs_inherits_manager_authority_then_expired_pjs_is_strictly_blocked_403(): void
    {
        Mail::fake();
        Storage::fake('local');

        $admin = User::factory()->create(['role' => 'super_admin']);
        $pjsAuditor = User::factory()->create([
            'role' => 'auditor',
            'name' => 'Staf Pejabat Sementara',
        ]);
        $staffRecipient = User::factory()->create(['role' => 'auditor']);
        $period = KpiPeriod::create(['year' => '2026', 'is_active' => true]);

        $draftLetter1 = Letter::create([
            'letter_number' => 'DRAFT-PJS-01',
            'scope' => 'internal',
            'direction' => 'outgoing',
            'letter_type_code' => 'UM',
            'subject' => 'Surat Pengesahan Masa PJS Aktif',
            'sender' => 'Komisaris',
            'recipient' => 'Direksi',
            'letter_date' => '2026-10-01',
            'confidentiality' => 'Biasa',
            'approval_status' => 'pending_approval',
            'created_by' => $staffRecipient->id,
        ]);

        $draftLetter2 = Letter::create([
            'letter_number' => 'DRAFT-PJS-02',
            'scope' => 'internal',
            'direction' => 'outgoing',
            'letter_type_code' => 'UM',
            'subject' => 'Surat Saat PJS Sudah Kedaluwarsa',
            'sender' => 'Komisaris',
            'recipient' => 'Direksi',
            'letter_date' => '2026-10-02',
            'confidentiality' => 'Biasa',
            'approval_status' => 'pending_approval',
            'created_by' => $staffRecipient->id,
        ]);

        // 1. Super Admin menugaskan Auditor sebagai PJS Pimpinan Komisaris yang AKTIF hari ini
        $this->actingAs($admin)->post(route('permissions.update-pjs', $pjsAuditor->id), [
            'pjs_role' => 'manager_spi',
            'pjs_start_date' => now()->subDay()->toDateString(),
            'pjs_end_date' => now()->addDay()->toDateString(),
        ])->assertRedirect();

        $pjsAuditor->refresh();
        $this->assertTrue($pjsAuditor->is_pjs);
        $this->assertTrue($pjsAuditor->is_pjs_active);

        // Selama masa berlaku aktif, PJS dapat meng-approve surat keluar & menerbitkan disposisi & membuat KPI
        $this->actingAs($pjsAuditor)->patch(route('letters.approve', $draftLetter1->id), [
            'approval_status' => 'approved',
            'approval_notes' => 'Disahkan selaku PJS Pimpinan Komisaris.',
        ])->assertRedirect();
        $this->assertSame('approved', $draftLetter1->fresh()->approval_status);

        $this->actingAs($pjsAuditor)->post(route('dispositions.store'), [
            'letter_id' => $draftLetter1->id,
            'recipient_ids' => [$staffRecipient->id],
            'urgency' => 'Segera',
            'instruction' => 'Tindak Lanjuti',
            'due_date' => now()->addDays(5)->toDateString(),
        ])->assertRedirect(route('dispositions.index'));

        $this->actingAs($pjsAuditor)->post(route('kpis.store'), [
            'title' => 'Indikator KPI oleh PJS Aktif',
            'category' => 'Pengawasan',
            'target_value' => 100,
            'realization_value' => 80,
            'unit' => '%',
            'kpi_period_id' => $period->id,
            'polarity' => 'positive',
            'status' => 'Dalam Proses',
        ])->assertRedirect();

        // 2. Simulasi masa PJS KEDALUWARSA (pjs_end_date = kemarin, meskipun kolom is_pjs di DB masih bernilai true!)
        $pjsAuditor->update([
            'pjs_start_date' => now()->subDays(10)->toDateString(),
            'pjs_end_date' => now()->subDay()->toDateString(),
            'is_pjs' => true,
        ]);
        $pjsAuditor->refresh();
        $this->assertFalse($pjsAuditor->is_pjs_active);

        // Seluruh aksi khusus Pimpinan WAJIB DITOLAK (403) setelah PJS kedaluwarsa!
        $this->actingAs($pjsAuditor)->patch(route('letters.approve', $draftLetter2->id), [
            'approval_status' => 'approved',
        ])->assertStatus(403);

        $this->actingAs($pjsAuditor)->post(route('dispositions.store'), [
            'letter_id' => $draftLetter1->id,
            'recipient_ids' => [$staffRecipient->id],
            'urgency' => 'Biasa',
            'instruction' => 'Coba Disposisi Kedaluwarsa',
            'due_date' => now()->addDays(5)->toDateString(),
        ])->assertStatus(403);

        $this->actingAs($pjsAuditor)->post(route('meetings.store'), [
            'title' => 'Rapat oleh PJS Kedaluwarsa',
            'meeting_type' => 'Entry Meeting',
            'meeting_mode' => 'Offline',
            'meeting_date_start' => now()->addDays(2)->toDateString(),
            'start_time' => '09:00',
            'location' => 'Ruang Lt. 6',
            'invitees' => [$staffRecipient->email],
            'confidentiality' => 'Umum',
            'status' => 'Terjadwal',
        ])->assertStatus(403);

        $this->actingAs($pjsAuditor)->post(route('kpis.store'), [
            'title' => 'KPI oleh PJS Kedaluwarsa',
            'category' => 'Pengawasan',
            'target_value' => 100,
            'realization_value' => 0,
            'unit' => '%',
            'kpi_period_id' => $period->id,
            'polarity' => 'positive',
            'status' => 'Dalam Proses',
        ])->assertStatus(403);
    }

    public function test_master_data_permissions_cannot_be_delegated_to_non_super_admin(): void
    {
        $admin = User::factory()->create(['role' => 'super_admin']);
        $auditor = User::factory()->create(['role' => 'auditor']);

        $masterPerm = Permission::create([
            'name' => 'manage_master_data',
            'label' => 'Kelola Data Master',
            'module' => 'master_data',
        ]);
        $approvePerm = Permission::create([
            'name' => 'approve_letter',
            'label' => 'Setujui Surat Keluar',
            'module' => 'letters',
        ]);

        // Super Admin mencoba menyisipkan permission module 'master_data' ke Auditor
        $this->actingAs($admin)->put(route('permissions.update', $auditor->id), [
            'permission_ids' => [$masterPerm->id, $approvePerm->id],
        ])->assertRedirect();

        // Permission master_data wajib disaring keluar dan akses Master Data tetap 403 mutlak
        $this->assertDatabaseMissing('user_permissions', [
            'user_id' => $auditor->id,
            'permission_id' => $masterPerm->id,
        ]);
        $this->assertDatabaseHas('user_permissions', [
            'user_id' => $auditor->id,
            'permission_id' => $approvePerm->id,
        ]);

        $this->actingAs($auditor)->get(route('departments.index'))->assertStatus(403);
        $this->actingAs($auditor)->post(route('departments.store'), [
            'code' => 'HACK',
            'name' => 'Bypass Dept',
        ])->assertStatus(403);
    }

    public function test_public_rsvp_invalid_tokens_invalid_statuses_and_confidential_location_masking(): void
    {
        $manager = User::factory()->create(['role' => 'manager_spi']);

        $secretMeeting = Meeting::create([
            'title' => 'Rapat Evaluasi Investigasi Khusus',
            'meeting_type' => 'Rapat Komite Audit',
            'meeting_mode' => 'Online',
            'platform' => 'Zoom',
            'meeting_date_start' => '2026-11-15',
            'start_time' => '10:00',
            'end_time' => '12:00',
            'location' => 'https://zoom.us/j/9988776655?pwd=SUPER_SECRET_PASSCODE',
            'invitees' => ['peserta.resmi@bsp.co.id'],
            'confidentiality' => 'Rahasia',
            'status' => 'Terjadwal',
            'created_by' => $manager->id,
        ]);

        $validToken = Str::random(40);
        MeetingAttendance::create([
            'meeting_id' => $secretMeeting->id,
            'name' => 'Peserta Resmi',
            'email' => 'peserta.resmi@bsp.co.id',
            'token' => $validToken,
            'status' => 'pending',
        ]);

        // 1. Token palsu pendek / karakter aneh -> 404 bersih (tanpa 500 error)
        $this->get('/meetings/rsvp/token-palsu/attending')->assertStatus(404);
        $this->post('/meetings/rsvp/token-palsu/reason', ['decline_reason' => 'Tes'])->assertStatus(404);

        // 2. Token 40 karakter alfanumerik yang tidak terdaftar di DB -> 404
        $nonExistentToken = Str::random(40);
        $this->get("/meetings/rsvp/{$nonExistentToken}/attending")->assertStatus(404);

        // 3. Status RSVP ilegal di luar attending / declined -> 404
        $this->get("/meetings/rsvp/{$validToken}/manipulated_status")->assertStatus(404);

        // 4. Rapat berklasifikasi 'Rahasia' menyembunyikan tautan/lokasi rahasia pada halaman konfirmasi publik
        $rsvpResponse = $this->get("/meetings/rsvp/{$validToken}/attending");
        $rsvpResponse->assertStatus(200);
        $rsvpResponse->assertDontSee('SUPER_SECRET_PASSCODE');
        $rsvpResponse->assertSee('Rapat Rahasia');
    }

    public function test_mass_assignment_protection_malicious_file_upload_rejection_and_login_rate_limiting(): void
    {
        Storage::fake('local');
        Http::fake([
            'https://challenges.cloudflare.com/turnstile/v0/siteverify' => Http::response(['success' => true], 200),
        ]);

        $admin = User::factory()->create(['role' => 'super_admin']);
        $auditor = User::factory()->create([
            'name' => 'Staf Biasa',
            'email' => 'staf.biasa@bsp.co.id',
            'role' => 'auditor',
            'is_pjs' => false,
        ]);
        $dept = Department::create(['code' => 'DK', 'name' => 'Komisaris']);
        $docType = DocumentType::firstOrCreate(['code' => 'SOP'], ['name' => 'SOP', 'is_active' => true]);

        // 1. Mass Assignment Protection pada Update Profil: menyisipkan role='super_admin' & is_pjs=true harus diabaikan
        $this->actingAs($auditor)->patch(route('profile.update'), [
            'name' => 'Staf Biasa Terverifikasi',
            'email' => $auditor->email,
            'role' => 'super_admin',
            'is_pjs' => true,
            'pjs_role' => 'manager_spi',
        ])->assertRedirect();

        $auditor->refresh();
        $this->assertSame('Staf Biasa Terverifikasi', $auditor->name);
        $this->assertSame('auditor', $auditor->role);
        $this->assertFalse($auditor->is_pjs);

        // 2. Shared Inertia Props tidak boleh membocorkan password / remember_token
        $this->actingAs($auditor)->get(route('dashboard'))
            ->assertStatus(200)
            ->assertInertia(fn (Assert $page) => $page
                ->missing('auth.user.password')
                ->missing('auth.user.remember_token')
            );

        // 3. Keamanan Upload File: tolak ekstensi berbahaya (.php / .exe) & ukuran > 10MB (10240 KB)
        $maliciousPhp = UploadedFile::fake()->create('backdoor.php', 50, 'application/x-httpd-php');
        $oversizedPdf = UploadedFile::fake()->create('dokumen_raksasa.pdf', 11500, 'application/pdf');

        $this->actingAs($auditor)->post(route('letters.store'), [
            'letter_number' => '099/IN/2026',
            'scope' => 'internal',
            'direction' => 'incoming',
            'subject' => 'Uji File Berbahaya',
            'sender' => 'Pengirim',
            'recipient' => 'Penerima',
            'letter_date' => '2026-10-10',
            'confidentiality' => 'Biasa',
            'file' => $maliciousPhp,
        ])->assertSessionHasErrors('file');

        $this->actingAs($admin)->post(route('documents.store'), [
            'document_number' => 'DK-BSP/SOP/888',
            'title' => 'Uji File Lebih Dari 10MB',
            'department_id' => $dept->id,
            'document_type_id' => $docType->id,
            'effective_date' => '2026-10-10',
            'control_status' => 'TERKENDALI',
            'confidentiality' => 'Rahasia',
            'file' => $oversizedPdf,
        ])->assertSessionHasErrors('file');

        // 4. Rate Limiting Login (Brute-Force Protection): 5 percobaan gagal -> percobaan ke-6 terkena throttle lockout
        auth()->logout();
        for ($i = 1; $i <= 5; $i++) {
            $this->post('/login', [
                'email' => $auditor->email,
                'password' => 'wrong-password-' . $i,
                'cf_turnstile_response' => 'valid-token',
            ]);
        }

        $sixthAttempt = $this->post('/login', [
            'email' => $auditor->email,
            'password' => 'password', // bahkan dengan password benar sekalipun saat sedang ter-lockout!
            'cf_turnstile_response' => 'valid-token',
        ]);
        $this->assertGuest();
        $sixthAttempt->assertSessionHasErrors('email');
    }
}
