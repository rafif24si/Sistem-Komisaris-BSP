<?php

namespace Tests\Feature\E2E;

use App\Models\Meeting;
use App\Models\MeetingType;
use App\Models\Permission;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class PastMeetingArchiveAndMinutesTest extends TestCase
{
    use RefreshDatabase;

    public function test_minutes_index_displays_completed_meetings_and_filters_past_years_dynamically(): void
    {
        $manager = User::factory()->create(['role' => 'manager_spi']);
        $auditor = User::factory()->create(['role' => 'auditor']);
        MeetingType::create(['name' => 'Rapat Komite Audit']);
        MeetingType::create(['name' => 'Rapat Pleno Komisaris']);

        // Rapat masih Terjadwal -> TIDAK BOLEH muncul di /minutes
        Meeting::create([
            'title' => 'Rapat Mendatang Belum Selesai',
            'meeting_type' => 'Rapat Komite Audit',
            'meeting_mode' => 'Offline',
            'meeting_date_start' => '2026-12-10',
            'start_time' => '09:00',
            'location' => 'Ruang Lt. 6',
            'invitees' => [$auditor->email],
            'confidentiality' => 'Terbatas',
            'status' => 'Terjadwal',
            'created_by' => $manager->id,
        ]);

        // Rapat terjadwal yang sudah Selesai (2025)
        Meeting::create([
            'title' => 'Rapat Terjadwal Selesai 2025',
            'meeting_type' => 'Rapat Komite Audit',
            'meeting_mode' => 'Offline',
            'meeting_date_start' => '2025-10-15',
            'start_time' => '10:00',
            'location' => 'Ruang Lt. 6',
            'invitees' => [$auditor->email],
            'confidentiality' => 'Terbatas',
            'status' => 'Selesai',
            'is_past_archive' => false,
            'created_by' => $manager->id,
        ]);

        // Arsip rapat lampau tahun 2023
        Meeting::create([
            'title' => 'Arsip Rapat Pleno Tahun 2023',
            'meeting_type' => 'Rapat Pleno Komisaris',
            'meeting_mode' => 'Offline',
            'meeting_date_start' => '2023-06-20',
            'invitees' => [],
            'confidentiality' => 'Rahasia',
            'status' => 'Selesai',
            'is_past_archive' => true,
            'minutes_attachment_path' => 'meetings/minutes/arsip-2023.pdf',
            'created_by' => $auditor->id,
        ]);

        $this->actingAs($auditor);

        $this->get(route('minutes.index'))
            ->assertStatus(200)
            ->assertInertia(fn (Assert $page) => $page
                ->component('Meetings/MinutesIndex')
                ->where('availableYears', [2025, 2023])
                ->has('meetings.data', 2)
            );

        // Filter tahun lampau 2023 & sumber arsip
        $this->get(route('minutes.index', ['year' => 2023, 'source' => 'archive']))
            ->assertStatus(200)
            ->assertInertia(fn (Assert $page) => $page
                ->has('meetings.data', 1)
                ->where('meetings.data.0.title', 'Arsip Rapat Pleno Tahun 2023')
                ->where('meetings.data.0.is_past_archive', true)
            );
    }

    public function test_store_past_archive_via_upload_stores_private_file_sets_selesai_and_sends_zero_emails(): void
    {
        Storage::fake('local');
        Mail::fake();

        $auditor = User::factory()->create(['role' => 'auditor']);
        $file = UploadedFile::fake()->create('notulen-2024.pdf', 500, 'application/pdf');

        $response = $this->actingAs($auditor)->post(route('minutes.archive.store'), [
            'title' => 'Rapat Pembahasan KPI Tahun 2024',
            'sub_agenda' => 'Evaluasi Anggaran Eksplorasi Semester I',
            'letter_number' => '012/DK-BSP/UND/IV/2024',
            'location' => 'Ruang Rapat Komisaris Lt. 6',
            'meeting_date_start' => '2024-04-12',
            'meeting_date_end' => '2024-04-12',
            'meeting_type' => 'Rapat Pleno Komisaris',
            'confidentiality' => 'Terbatas',
            'input_mode' => 'upload',
            'minutes_attachment' => $file,
        ]);

        $response->assertRedirect(route('minutes.index'));
        Mail::assertNothingSent();

        $meeting = Meeting::where('title', 'Rapat Pembahasan KPI Tahun 2024')->firstOrFail();
        $this->assertTrue($meeting->is_past_archive);
        $this->assertSame('Selesai', $meeting->status);
        $this->assertNull($meeting->start_time);
        $this->assertSame('012/DK-BSP/UND/IV/2024', $meeting->letter_number);
        $this->assertSame('Evaluasi Anggaran Eksplorasi Semester I', $meeting->sub_agenda);
        $this->assertSame('Ruang Rapat Komisaris Lt. 6', $meeting->location);
        $this->assertNotNull($meeting->minutes_attachment_path);
        $this->assertStringStartsWith('private/meetings/minutes/', $meeting->minutes_attachment_path);
        $this->assertSame('notulen-2024.pdf', $meeting->attachments()->first()?->original_name);
        Storage::disk('local')->assertExists($meeting->minutes_attachment_path);

        $downloadRes = $this->actingAs($auditor)
            ->get(route('meetings.minutes-attachment', $meeting->id));
        $downloadRes->assertStatus(200);
        $this->assertStringContainsString('notulen-2024.pdf', (string) $downloadRes->headers->get('Content-Disposition'));

        // Buka melalui route E-Notulen (/minutes/{meeting}) & edit metadata tanpa menyentuh file tersimpan
        $this->actingAs($auditor)
            ->get(route('minutes.show', $meeting->id))
            ->assertStatus(200);

        $savedPath = $meeting->minutes_attachment_path;
        $this->actingAs($auditor)->patch(route('meetings.update-minutes', $meeting->id), [
            'letter_number' => '012-REV/DK-BSP/UND/IV/2024',
            'location' => 'Ruang Rapat Komisaris Lt. 6 (Gedung Utama)',
            'sub_agenda' => 'Finalisasi KPI 2024',
            'status' => 'Selesai',
        ])->assertRedirect();

        $meeting->refresh();
        $this->assertSame('012-REV/DK-BSP/UND/IV/2024', $meeting->letter_number);
        $this->assertSame('Finalisasi KPI 2024', $meeting->sub_agenda);
        $this->assertSame($savedPath, $meeting->minutes_attachment_path);
        Storage::disk('local')->assertExists($savedPath);

        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $auditor->id,
            'action' => 'CREATE_PAST_MEETING_ARCHIVE',
        ]);
    }

    public function test_store_past_archive_via_manual_mode_redirects_to_show_and_exports_pdf(): void
    {
        Mail::fake();

        $manager = User::factory()->create(['role' => 'manager_spi']);

        $response = $this->actingAs($manager)->post(route('minutes.archive.store'), [
            'title' => 'Rapat Evaluasi Audit Lampau 2024 (Ketik Manual)',
            'meeting_date_start' => '2024-08-18',
            'start_time' => '09:30',
            'end_time' => '11:45',
            'meeting_type' => 'Rapat Komite Audit',
            'confidentiality' => 'Terbatas',
            'input_mode' => 'manual',
        ]);

        Mail::assertNothingSent();

        $meeting = Meeting::where('title', 'Rapat Evaluasi Audit Lampau 2024 (Ketik Manual)')->firstOrFail();
        $this->assertTrue($meeting->is_past_archive);
        $this->assertSame('Selesai', $meeting->status);
        $this->assertSame('09:30', substr((string) $meeting->start_time, 0, 5));
        $this->assertSame('11:45', substr((string) $meeting->end_time, 0, 5));
        $response->assertRedirect(route('minutes.show', $meeting->id));

        // Isi nomor surat, tempat pertemuan, & 6 poin manual -> simpan -> unduh PDF resmi
        $this->patch(route('meetings.update-minutes', $meeting->id), [
            'letter_number' => '025/DK-BSP/UND/VIII/2024',
            'location' => 'Hotel Pangeran Pekanbaru',
            'sub_agenda' => 'Evaluasi Kepatuhan 2024',
            'minutes_attendees' => 'Komisaris & Komite Audit.',
            'minutes_basis' => 'Program Pengawasan Tahunan 2024.',
            'minutes_opening' => 'Rapat dibuka oleh Ketua Komite Audit.',
            'minutes_directions' => 'Manajemen memaparkan progres tindak lanjut.',
            'minutes_responses' => 'Komisaris memberikan arahan perbaikan SOP.',
            'minutes_decisions' => 'Seluruh temuan diselesaikan pada Q4 2024.',
            'status' => 'Selesai',
        ])->assertRedirect();

        $meeting->refresh();
        $this->assertSame('025/DK-BSP/UND/VIII/2024', $meeting->letter_number);
        $this->assertSame('Hotel Pangeran Pekanbaru', $meeting->location);

        $pdfResponse = $this->get(route('meetings.pdf', $meeting->id));
        $pdfResponse->assertStatus(200);
        $this->assertStringContainsString('application/pdf', (string) $pdfResponse->headers->get('Content-Type'));
    }

    public function test_hybrid_minutes_supports_both_attachment_and_6_points_and_rejects_empty_submission(): void
    {
        Storage::fake('local');

        $auditor = User::factory()->create(['role' => 'auditor']);

        $meeting = Meeting::create([
            'title' => 'Rapat Hybrid E-Notulen 2025',
            'meeting_type' => 'Entry Meeting',
            'meeting_mode' => 'Offline',
            'meeting_date_start' => '2025-11-10',
            'invitees' => [],
            'confidentiality' => 'Terbatas',
            'status' => 'Selesai',
            'is_past_archive' => true,
            'created_by' => $auditor->id,
        ]);

        $this->actingAs($auditor);

        // 1. Menolak jika baik file maupun 6 poin sama sekali kosong
        $this->patch(route('meetings.update-minutes', $meeting->id), [
            'status' => 'Selesai',
        ])->assertSessionHasErrors('minutes_attachments');

        // 2. Hybrid mode: unggah file notulen sekaligus mengisi 6 poin manual
        $file = UploadedFile::fake()->create('risalah-hybrid.pdf', 320, 'application/pdf');
        $this->post(route('meetings.update-minutes', $meeting->id), [
            '_method' => 'PATCH',
            'minutes_attachment' => $file,
            'minutes_attendees' => 'Komisaris dan Direksi.',
            'minutes_basis' => 'Undangan Pleno.',
            'minutes_opening' => 'Pembukaan resmi.',
            'minutes_directions' => 'Paparan Direksi.',
            'minutes_responses' => 'Tanggapan Komisaris.',
            'minutes_decisions' => 'Keputusan bersama disahkan.',
            'status' => 'Selesai',
        ])->assertRedirect();

        $meeting->refresh();
        $this->assertNotNull($meeting->minutes_attachment_path);
        Storage::disk('local')->assertExists($meeting->minutes_attachment_path);
        $this->assertSame('Keputusan bersama disahkan.', $meeting->minutes_decisions);

        // 3. Kedua tombol unduh (File Lampiran Notulen & PDF Generator) berfungsi
        $this->get(route('meetings.minutes-attachment', $meeting->id))->assertStatus(200);
        $pdfRes = $this->get(route('meetings.pdf', $meeting->id));
        $pdfRes->assertStatus(200);
        $this->assertStringContainsString('application/pdf', (string) $pdfRes->headers->get('Content-Type'));
    }

    public function test_scheduled_completed_meeting_supports_file_upload_primary_flow_and_optional_manual_notes(): void
    {
        Storage::fake('local');

        $auditor = User::factory()->create(['role' => 'auditor']);

        $scheduledMeeting = Meeting::create([
            'title' => 'Rapat Terjadwal Baru Selesai 2026',
            'meeting_type' => 'Entry Meeting',
            'meeting_mode' => 'Offline',
            'meeting_date_start' => '2026-12-01',
            'start_time' => '09:00',
            'location' => 'Ruang Rapat Pedada Lt. 6',
            'invitees' => [$auditor->email],
            'confidentiality' => 'Terbatas',
            'status' => 'Selesai',
            'is_past_archive' => false,
            'created_by' => $auditor->id,
        ]);

        $this->actingAs($auditor);

        // 1. Menolak jika baik file notulen maupun catatan manual sama sekali kosong
        $this->patch(route('meetings.update-minutes', $scheduledMeeting->id), [
            'status' => 'Selesai',
        ])->assertSessionHasErrors('minutes_attachments');

        // 2. Alur Utama SIAK: unggah berkas notulen fisik langsung pada rapat terjadwal selesai tanpa wajib isi 6 poin manual
        $this->post(route('meetings.update-minutes', $scheduledMeeting->id), [
            '_method' => 'PATCH',
            'minutes_attachments' => [
                UploadedFile::fake()->create('notulen_rapat_resmi.pdf', 150, 'application/pdf'),
            ],
            'status' => 'Selesai',
        ])->assertRedirect(route('minutes.show', $scheduledMeeting->id));

        $scheduledMeeting->refresh();
        $this->assertNotNull($scheduledMeeting->minutes_attachment_path);
        Storage::disk('local')->assertExists($scheduledMeeting->minutes_attachment_path);

        // 3. Catatan 6 poin manual opsional tetap dapat dilengkapi & dicetak ke PDF resmi
        $this->patch(route('meetings.update-minutes', $scheduledMeeting->id), [
            'letter_number' => '099/KOM-BSP/XII/2026',
            'location' => 'Ruang Rapat Pedada Lt. 6',
            'minutes_attendees' => 'Komisaris dan Manajemen.',
            'minutes_decisions' => 'Hasil rapat disetujui bersama.',
            'status' => 'Selesai',
        ])->assertRedirect();

        $scheduledMeeting->refresh();
        $this->assertSame('Hasil rapat disetujui bersama.', $scheduledMeeting->minutes_decisions);

        $pdfRes = $this->get(route('meetings.pdf', $scheduledMeeting->id));
        $pdfRes->assertStatus(200);
        $this->assertStringContainsString('application/pdf', (string) $pdfRes->headers->get('Content-Type'));
    }

    public function test_custom_point_titles_and_dynamic_additional_points_can_be_saved_exported_and_cleared(): void
    {
        $manager = User::factory()->create(['role' => 'manager_spi']);

        $meeting = Meeting::create([
            'title' => 'Rapat Koordinasi Kustom Poin',
            'meeting_type' => 'Rapat Pleno Komisaris',
            'meeting_mode' => 'Offline',
            'meeting_date_start' => '2026-12-02',
            'start_time' => '10:00',
            'location' => 'Ruang Rapat Utama',
            'invitees' => [],
            'confidentiality' => 'Terbatas',
            'status' => 'Selesai',
            'is_past_archive' => false,
            'created_by' => $manager->id,
        ]);

        $this->actingAs($manager);

        // 1. Edit judul poin 1-6 (sebagian kustom, sebagian kosong -> fallback ke default) + tambah Poin 7 & 8
        $this->patch(route('meetings.update-minutes', $meeting->id), [
            'minutes_attendees' => 'Komisaris & Komite Audit.',
            'minutes_directions' => 'Paparan Manajer Operasi dan Legal.',
            'minutes_decisions' => 'Disetujui dengan tindak lanjut.',
            'minutes_point_titles' => [
                'attendees' => 'Pejabat & Peserta Hadir',
                'basis' => '',
                'opening' => 'Pembukaan oleh Komisaris Utama',
                'directions' => 'Paparan Operasional & Legal',
                'responses' => 'Tanggapan dan Arahan Komisaris',
                'decisions' => 'Keputusan Rapat',
            ],
            'additional_minutes_points' => [
                [
                    'title' => 'Rencana Tindak Lanjut (Action Plan)',
                    'content' => 'Divisi terkait menyusun laporan progres paling lambat 14 hari kerja.',
                ],
                [
                    'title' => 'Penutup Khusus',
                    'content' => 'Jadwal monitoring berikutnya ditetapkan pada bulan Januari.',
                ],
            ],
            'sync_additional_points' => true,
            'status' => 'Selesai',
        ])->assertRedirect();

        $meeting->refresh();
        $this->assertSame('Pejabat & Peserta Hadir', $meeting->getResolvedPointTitle('attendees'));
        $this->assertSame('Dasar Pelaksanaan Rapat', $meeting->getResolvedPointTitle('basis'));
        $this->assertSame('Paparan Operasional & Legal', $meeting->getResolvedPointTitle('directions'));
        $this->assertCount(2, $meeting->additional_minutes_points);
        $this->assertSame('Rencana Tindak Lanjut (Action Plan)', $meeting->additional_minutes_points[0]['title']);

        // 2. Pastikan view HTML & PDF export dapat dirender tanpa error
        $pdfRes = $this->get(route('meetings.pdf', $meeting->id));
        $pdfRes->assertStatus(200);
        $this->assertStringContainsString('application/pdf', (string) $pdfRes->headers->get('Content-Type'));

        // 3. Menghapus semua poin tambahan dengan sync_additional_points=true membersihkan array di DB
        $this->patch(route('meetings.update-minutes', $meeting->id), [
            'minutes_attendees' => 'Komisaris & Komite Audit.',
            'minutes_decisions' => 'Disetujui final.',
            'additional_minutes_points' => [],
            'sync_additional_points' => true,
            'status' => 'Selesai',
        ])->assertRedirect();

        $meeting->refresh();
        $this->assertSame([], $meeting->additional_minutes_points);
    }

    public function test_rbac_and_idor_protection_for_past_archive_and_minutes_attachment(): void
    {
        Storage::fake('local');
        Storage::disk('local')->put('meetings/minutes/terbatas.pdf', 'PDF-TERBATAS');
        Storage::disk('local')->put('meetings/minutes/rahasia.pdf', 'PDF-RAHASIA');
        Storage::disk('local')->put('meetings/minutes/biasa.pdf', 'PDF-BIASA');

        $superAdmin = User::factory()->create(['role' => 'super_admin']);
        $manager = User::factory()->create(['role' => 'manager_spi']);
        $auditor = User::factory()->create(['role' => 'auditor']);
        $invitedAuditee = User::factory()->create(['role' => 'auditee', 'email' => 'invited@bsp.co.id']);
        $uninvitedAuditee = User::factory()->create(['role' => 'auditee', 'email' => 'outsider@bsp.co.id']);

        // 1. Rapat BIASA (terbuka untuk seluruh PIC Departemen meskipun tidak diundang)
        $biasaMeeting = Meeting::create([
            'title' => 'Sosialisasi Kebijakan Umum (Biasa)',
            'meeting_type' => 'Rapat Koordinasi',
            'meeting_mode' => 'Offline',
            'meeting_date_start' => '2026-12-20',
            'invitees' => [],
            'confidentiality' => 'Biasa',
            'status' => 'Selesai',
            'is_past_archive' => false,
            'minutes_attendees' => 'Seluruh unit kerja.',
            'minutes_attachment_path' => 'meetings/minutes/biasa.pdf',
            'created_by' => $auditor->id,
        ]);

        // 2. Rapat TERBATAS (internal + hanya auditee yang diundang)
        $terbatasMeeting = Meeting::create([
            'title' => 'Notulen Rapat Terbatas Operasional',
            'meeting_type' => 'Entry Meeting',
            'meeting_mode' => 'Offline',
            'meeting_date_start' => '2026-12-21',
            'invitees' => [$invitedAuditee->email],
            'confidentiality' => 'Terbatas',
            'status' => 'Selesai',
            'is_past_archive' => false,
            'minutes_attendees' => 'Komisaris & PIC Terundang.',
            'minutes_attachment_path' => 'meetings/minutes/terbatas.pdf',
            'created_by' => $auditor->id,
        ]);

        // 3. Rapat RAHASIA (eksklusif Super Admin, Komisaris/Komite Audit & Auditor; Auditee diblokir meski diundang)
        $rahasiaMeeting = Meeting::create([
            'title' => 'Notulen Rapat Rahasia Tertutup',
            'meeting_type' => 'Rapat Pleno Komisaris',
            'meeting_mode' => 'Offline',
            'meeting_date_start' => '2026-12-22',
            'invitees' => [$invitedAuditee->email],
            'confidentiality' => 'Rahasia',
            'status' => 'Selesai',
            'is_past_archive' => false,
            'minutes_attendees' => 'Komisaris & Komite Audit.',
            'minutes_attachment_path' => 'meetings/minutes/rahasia.pdf',
            'created_by' => $auditor->id,
        ]);

        // Rapat mendatang berklasifikasi Rahasia untuk cek isolasi Dashboard
        Meeting::create([
            'title' => 'Agenda Mendatang Rahasia Komisaris',
            'meeting_type' => 'Rapat Pleno Komisaris',
            'meeting_mode' => 'Offline',
            'meeting_date_start' => now()->addDays(5)->toDateString(),
            'start_time' => '10:00',
            'location' => 'Ruang VIP',
            'invitees' => [$invitedAuditee->email],
            'confidentiality' => 'Rahasia',
            'status' => 'Terjadwal',
            'is_past_archive' => false,
            'created_by' => $manager->id,
        ]);

        // Auditee DILARANG membuat arsip rapat lampau (403)
        $this->actingAs($uninvitedAuditee)->post(route('minutes.archive.store'), [
            'title' => 'Percobaan Arsip Ilegal oleh Auditee',
            'meeting_date_start' => '2024-01-10',
            'meeting_type' => 'Rapat Komite Audit',
            'confidentiality' => 'Umum',
            'input_mode' => 'upload',
            'minutes_attachment' => UploadedFile::fake()->create('ilegal.pdf', 100, 'application/pdf'),
        ])->assertStatus(403);

        // --- VERIFIKASI LEVEL BIASA ---
        // Auditee tidak diundang TETAP boleh mengakses detail, PDF, dan file notulen Biasa
        $this->actingAs($uninvitedAuditee)->get(route('meetings.show', $biasaMeeting->id))->assertStatus(200);
        $this->actingAs($uninvitedAuditee)->get(route('meetings.pdf', $biasaMeeting->id))->assertStatus(200);
        $this->actingAs($uninvitedAuditee)->get(route('meetings.minutes-attachment', $biasaMeeting->id))->assertStatus(200);

        // --- VERIFIKASI LEVEL TERBATAS ---
        // Auditee tidak diundang -> 403; Auditee diundang -> 200
        $this->actingAs($uninvitedAuditee)->get(route('meetings.show', $terbatasMeeting->id))->assertStatus(403);
        $this->actingAs($uninvitedAuditee)->get(route('meetings.minutes-attachment', $terbatasMeeting->id))->assertStatus(403);
        $this->actingAs($invitedAuditee)->get(route('meetings.show', $terbatasMeeting->id))->assertStatus(200);
        $this->actingAs($invitedAuditee)->get(route('meetings.minutes-attachment', $terbatasMeeting->id))->assertStatus(200);

        // --- VERIFIKASI LEVEL RAHASIA ---
        // Baik auditee tidak diundang MAUPUN auditee yang tercantum di invitees -> WAJIB 403
        $this->actingAs($uninvitedAuditee)->get(route('meetings.show', $rahasiaMeeting->id))->assertStatus(403);
        $this->actingAs($invitedAuditee)->get(route('meetings.show', $rahasiaMeeting->id))->assertStatus(403);
        $this->actingAs($invitedAuditee)->get(route('meetings.pdf', $rahasiaMeeting->id))->assertStatus(403);
        $this->actingAs($invitedAuditee)->get(route('meetings.minutes-attachment', $rahasiaMeeting->id))->assertStatus(403);

        // Super Admin, Manager/Komisaris, DAN Auditor/Staf Sekretariat -> WAJIB 200 pada Rahasia
        foreach ([$superAdmin, $manager, $auditor] as $internalUser) {
            $this->actingAs($internalUser)->get(route('meetings.show', $rahasiaMeeting->id))->assertStatus(200);
            $this->actingAs($internalUser)->get(route('meetings.pdf', $rahasiaMeeting->id))->assertStatus(200);
            $this->actingAs($internalUser)->get(route('meetings.minutes-attachment', $rahasiaMeeting->id))->assertStatus(200);
        }

        // --- VERIFIKASI LIST /minutes & /dashboard UNTUK AUDITEE ---
        // Invited auditee hanya melihat Biasa + Terbatas (2 item), TIDAK melihat Rahasia; upcoming_meetings = 0
        $this->actingAs($invitedAuditee)
            ->get(route('minutes.index'))
            ->assertStatus(200)
            ->assertInertia(fn (Assert $page) => $page->has('meetings.data', 2));

        $this->actingAs($uninvitedAuditee)
            ->get(route('minutes.index'))
            ->assertStatus(200)
            ->assertInertia(fn (Assert $page) => $page
                ->has('meetings.data', 1)
                ->where('meetings.data.0.confidentiality', 'Biasa')
            );

        $this->actingAs($invitedAuditee)
            ->get(route('dashboard'))
            ->assertStatus(200)
            ->assertInertia(fn (Assert $page) => $page
                ->where('stats.upcoming_meetings', 0)
                ->where('stats.completed_minutes', 2)
                ->has('upcomingMeetings', 0)
            );

        // Auditor melihat semua (3 selesai + 1 upcoming rahasia)
        $this->actingAs($auditor)
            ->get(route('dashboard'))
            ->assertStatus(200)
            ->assertInertia(fn (Assert $page) => $page
                ->where('stats.upcoming_meetings', 1)
                ->where('stats.completed_minutes', 3)
                ->has('upcomingMeetings', 1)
            );
    }

    public function test_granular_minutes_crud_permissions_work_while_rahasia_remains_strict_to_role_and_pjs(): void
    {
        Storage::fake('local');
        Storage::disk('local')->put('meetings/minutes/secret-board.pdf', 'PDF-SECRET');

        $superAdmin = User::factory()->create(['role' => 'super_admin']);
        $specialAuditee = User::factory()->create(['role' => 'auditee', 'email' => 'corsec.pic@bsp.co.id']);
        $regularAuditee = User::factory()->create(['role' => 'auditee', 'email' => 'ops.pic@bsp.co.id']);

        $this->assertDatabaseMissing('permissions', ['name' => 'read_confidential_minutes']);

        $terbatasMeeting = Meeting::create([
            'title' => 'Rapat Koordinasi Terbatas Bersama Corsec',
            'meeting_type' => 'Entry Meeting',
            'meeting_mode' => 'Offline',
            'meeting_date_start' => '2026-12-23',
            'invitees' => [$specialAuditee->email],
            'confidentiality' => 'Terbatas',
            'status' => 'Selesai',
            'is_past_archive' => false,
            'minutes_attendees' => 'Komisaris & Corsec.',
            'created_by' => $superAdmin->id,
        ]);

        $rahasiaMeeting = Meeting::create([
            'title' => 'Rapat Pleno Rahasia Strategis',
            'meeting_type' => 'Rapat Pleno Komisaris',
            'meeting_mode' => 'Offline',
            'meeting_date_start' => '2026-12-23',
            'invitees' => [$specialAuditee->email],
            'confidentiality' => 'Rahasia',
            'status' => 'Selesai',
            'is_past_archive' => false,
            'minutes_attendees' => 'Komisaris.',
            'minutes_attachment_path' => 'meetings/minutes/secret-board.pdf',
            'created_by' => $superAdmin->id,
        ]);

        // Super Admin memberikan izin granular CRUD E-Notulen ke specialAuditee
        $permIds = Permission::whereIn('name', [
            'create_minutes',
            'update_minutes',
            'delete_minutes',
        ])->pluck('id')->all();

        $this->assertCount(3, $permIds);

        $this->actingAs($superAdmin)
            ->put(route('permissions.update', $specialAuditee->id), [
                'permission_ids' => $permIds,
            ])
            ->assertRedirect();

        $specialAuditee->refresh();

        // 1. specialAuditee kini boleh mengedit E-Notulen pada rapat Terbatas yang mengundangnya (302)
        $this->actingAs($specialAuditee)->patch(route('meetings.update-minutes', $terbatasMeeting->id), [
            'minutes_attendees' => 'Komisaris & Corporate Secretary.',
            'minutes_decisions' => 'Keputusan koordinasi disahkan.',
            'status' => 'Selesai',
        ])->assertRedirect();

        // 2. specialAuditee kini boleh mencatat & menghapus arsip rapat lampau (E-Notulen)
        $this->actingAs($specialAuditee)->post(route('minutes.archive.store'), [
            'title' => 'Arsip Rapat Lampau oleh PIC Berizin Khusus',
            'meeting_date_start' => '2024-05-10',
            'meeting_type' => 'Rapat Pleno Komisaris',
            'confidentiality' => 'Umum',
            'input_mode' => 'manual',
        ])->assertRedirect();

        $createdArchive = Meeting::where('title', 'Arsip Rapat Lampau oleh PIC Berizin Khusus')->firstOrFail();
        $this->actingAs($specialAuditee)
            ->delete(route('meetings.destroy', $createdArchive->id))
            ->assertRedirect(route('minutes.index'));
        $this->assertSoftDeleted('meetings', ['id' => $createdArchive->id]);

        // 3. Klasifikasi RAHASIA tetap diblokir mutlak (403) untuk semua auditee tanpa PJS aktif
        $this->actingAs($specialAuditee)->get(route('meetings.show', $rahasiaMeeting->id))->assertStatus(403);
        $this->actingAs($specialAuditee)->get(route('meetings.minutes-attachment', $rahasiaMeeting->id))->assertStatus(403);
        $this->actingAs($regularAuditee)->get(route('meetings.show', $rahasiaMeeting->id))->assertStatus(403);
    }

    public function test_saving_minutes_after_unlocking_scheduled_meeting_never_reverts_status_to_terjadwal(): void
    {
        $manager = User::factory()->create(['role' => 'manager_spi']);
        $auditor = User::factory()->create(['role' => 'auditor']);

        $meeting = Meeting::create([
            'title' => 'Rapat Terjadwal Menjadi E-Notulen',
            'meeting_type' => 'Entry Meeting',
            'meeting_mode' => 'Offline',
            'meeting_date_start' => '2026-12-02',
            'start_time' => '09:00',
            'end_time' => '11:00',
            'location' => 'Ruang Rapat Pedada Lt. 6',
            'invitees' => [],
            'confidentiality' => 'Terbatas',
            'status' => 'Terjadwal',
            'is_past_archive' => false,
            'created_by' => $manager->id,
        ]);

        // 1. User membuka E-Notulen lalu menekan 'Tandai Rapat Selesai & Buka E-Notulen'
        $this->actingAs($manager)
            ->patch(route('meetings.update-status', $meeting->id), ['status' => 'Selesai'])
            ->assertRedirect();

        // 2. Meskipun frontend mengirim status lama ('Terjadwal'), backend wajib mempertahankan 'Selesai'
        $response = $this->actingAs($auditor)->patch(route('meetings.update-minutes', $meeting->id), [
            'minutes_attendees' => 'Komisaris & Staf SPI.',
            'minutes_decisions' => 'Hasil rapat resmi disahkan.',
            'status' => 'Terjadwal',
        ]);

        $response->assertRedirect(route('minutes.show', $meeting->id));

        $meeting->refresh();
        $this->assertSame('Selesai', $meeting->status);
        $this->assertSame('Hasil rapat resmi disahkan.', $meeting->minutes_decisions);

        // 3. Rapat otomatis muncul di halaman daftar E-Notulen (/minutes)
        $minutesRes = $this->actingAs($auditor)->get(route('minutes.index'));
        $minutesRes->assertStatus(200);
        $minutesRes->assertSee('Rapat Terjadwal Menjadi E-Notulen');
    }
}
