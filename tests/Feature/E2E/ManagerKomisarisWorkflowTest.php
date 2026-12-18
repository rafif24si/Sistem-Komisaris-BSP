<?php

namespace Tests\Feature\E2E;

use App\Mail\MeetingInvitationMail;
use App\Models\Department;
use App\Models\Disposition;
use App\Models\DispositionInstruction;
use App\Models\DocumentType;
use App\Models\Employee;
use App\Models\Kpi;
use App\Models\KpiCategory;
use App\Models\KpiPeriod;
use App\Models\Letter;
use App\Models\MasterDocument;
use App\Models\Meeting;
use App\Models\MeetingAttendance;
use App\Models\MeetingPlatform;
use App\Models\MeetingRoom;
use App\Models\MeetingType;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class ManagerKomisarisWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_outgoing_letter_rejection_then_approval_generates_auto_number_locks_record_and_notifies_auditee(): void
    {
        Storage::fake('local');

        $dept = Department::create(['code' => 'LEG', 'name' => 'Legal & Relations']);
        $empAuditee = Employee::create([
            'name' => 'Hendra Wijaya, S.H.',
            'email' => 'hendra.legal@bsp.co.id',
            'department_id' => $dept->id,
            'position' => 'Manager Legal',
        ]);

        $manager = User::factory()->create(['role' => 'manager_spi', 'name' => 'Komisaris Independen']);
        $auditor = User::factory()->create(['role' => 'auditor', 'name' => 'Staf Sekretariat Komisaris']);
        // Auditee tertaut ke departemen melalui relasi employee_id (department_id di users dikosongkan untuk menguji integritas relasi)
        $auditee = User::factory()->create([
            'role' => 'auditee',
            'name' => $empAuditee->name,
            'email' => $empAuditee->email,
            'employee_id' => $empAuditee->id,
            'department_id' => null,
        ]);

        // 1. Auditor membuat konsep surat keluar internal ke departemen tujuan
        $this->actingAs($auditor)->post(route('letters.store'), [
            'scope' => 'internal',
            'direction' => 'outgoing',
            'letter_type_code' => 'KF',
            'subject' => 'Konfirmasi Kepatuhan Perizinan Wilayah Kerja',
            'recipient' => 'Kepala Departemen Legal & Relations',
            'recipient_department_id' => $dept->id,
            'letter_date' => '2026-07-15',
            'confidentiality' => 'Rahasia',
            'file' => UploadedFile::fake()->create('konsep_legal.pdf', 200, 'application/pdf'),
        ])->assertRedirect();

        $letter = Letter::where('subject', 'Konfirmasi Kepatuhan Perizinan Wilayah Kerja')->firstOrFail();
        $this->assertStringStartsWith('DRAFT-', $letter->letter_number);

        // 2. Pimpinan menolak (rejected) dengan catatan -> notifikasi masuk ke Auditor
        $this->actingAs($manager)->patch(route('letters.approve', $letter->id), [
            'approval_status' => 'rejected',
            'approval_notes' => 'Perjelas pasal acuan kontrak bagi hasil gross split.',
        ])->assertRedirect();

        $this->assertSame('rejected', $letter->fresh()->approval_status);
        $this->assertTrue(
            $auditor->fresh()->unreadNotifications()
                ->where('data', 'like', '%"reference_type":"letter_revision"%')
                ->exists(),
            'Auditor wajib menerima notifikasi penolakan/revisi surat.'
        );

        // 3. Auditor merevisi surat
        $this->actingAs($auditor)->put(route('letters.update', $letter->id), [
            'letter_number' => $letter->letter_number,
            'scope' => 'internal',
            'direction' => 'outgoing',
            'letter_type_code' => 'KF',
            'subject' => 'Konfirmasi Kepatuhan Perizinan Wilayah Kerja (Final)',
            'recipient' => 'Kepala Departemen Legal & Relations',
            'recipient_department_id' => $dept->id,
            'letter_date' => '2026-07-15',
            'confidentiality' => 'Rahasia',
        ])->assertRedirect();

        // 4. Pimpinan menyetujui (approved) -> Auto-Numbering terbit, status terkunci, & notifikasi masuk ke Auditee tujuan
        $this->actingAs($manager)->patch(route('letters.approve', $letter->id), [
            'approval_status' => 'approved',
            'approval_notes' => 'Disetujui untuk diterbitkan.',
        ])->assertRedirect();

        $letter->refresh();
        $this->assertSame('approved', $letter->approval_status);
        $this->assertMatchesRegularExpression('~^\d{3}/KOM-BSP/KF/VII/2026$~', $letter->letter_number);

        // Status terkunci: Auditor tidak bisa lagi mengedit atau menghapus, dan Pimpinan tidak bisa membatalkan statusnya
        $this->actingAs($auditor)->put(route('letters.update', $letter->id), [
            'letter_number' => $letter->letter_number,
            'scope' => 'internal',
            'direction' => 'outgoing',
            'letter_type_code' => 'KF',
            'subject' => 'Coba Ubah Pasca Approved',
            'recipient' => 'Kepala Departemen Legal & Relations',
            'letter_date' => '2026-07-15',
            'confidentiality' => 'Rahasia',
        ])->assertStatus(403);

        $this->actingAs($auditor)->delete(route('letters.destroy', $letter->id))->assertStatus(403);
        $this->actingAs($manager)->patch(route('letters.approve', $letter->id), [
            'approval_status' => 'rejected',
        ])->assertStatus(403);

        // Notifikasi baru wajib masuk ke Auditee departemen tujuan
        $this->assertTrue(
            $auditee->fresh()->unreadNotifications()
                ->where('data', 'like', '%"reference_type":"letter_received"%')
                ->exists(),
            'Auditee departemen tujuan wajib menerima notifikasi surat resmi yang telah disetujui.'
        );
    }

    public function test_multi_recipient_disposition_all_urgencies_bell_notifications_and_pdf_export(): void
    {
        $manager = User::factory()->create(['role' => 'manager_spi', 'name' => 'Komisaris Utama']);
        $recipient1 = User::factory()->create(['role' => 'auditor', 'name' => 'Penerima Satu']);
        $recipient2 = User::factory()->create(['role' => 'auditor', 'name' => 'Penerima Dua']);
        $recipient3 = User::factory()->create(['role' => 'auditee', 'name' => 'Penerima Tiga']);

        $instruction = DispositionInstruction::create([
            'name' => 'Untuk Ditindaklanjuti & Dilaporkan',
            'order_index' => 1,
            'is_active' => true,
        ]);

        $letter = Letter::create([
            'letter_number' => '088/SKKMIGAS/VIII/2026',
            'scope' => 'external',
            'direction' => 'incoming',
            'subject' => 'Rekomendasi Optimalisasi Lifting 2026',
            'sender' => 'SKK Migas',
            'recipient' => 'Komisaris PT BSP',
            'letter_date' => '2026-08-05',
            'confidentiality' => 'Rahasia',
            'approval_status' => 'approved',
            'created_by' => $recipient1->id,
        ]);

        $this->actingAs($manager);

        // Pastikan nilai lawas 'Kilat' & 'Rahasia' ditolak oleh validasi Sifat Perintah (hanya Biasa & Segera)
        foreach (['Kilat', 'Rahasia'] as $invalidUrgency) {
            $this->post(route('dispositions.store'), [
                'letter_id' => $letter->id,
                'recipient_ids' => [$recipient1->id],
                'urgency' => $invalidUrgency,
                'instruction' => $instruction->name,
                'due_date' => '2026-08-20',
            ])->assertSessionHasErrors('urgency');
        }

        // 1. Terbitkan disposisi sifat 'Segera' kepada 3 penerima sekaligus
        $this->post(route('dispositions.store'), [
            'letter_id' => $letter->id,
            'recipient_ids' => [$recipient1->id, $recipient2->id, $recipient3->id],
            'urgency' => 'Segera',
            'instruction' => $instruction->name,
            'notes' => 'Mohon kajian komprehensif sebelum rapat pleno pekan depan.',
            'due_date' => '2026-08-20',
        ])->assertRedirect(route('dispositions.index'));

        $dispSegera = Disposition::where('urgency', 'Segera')->firstOrFail();
        $this->assertCount(3, $dispSegera->recipients);

        // Verifikasi ke-3 penerima tersimpan di disposition_recipients & masing-masing menerima notifikasi lonceng
        foreach ([$recipient1, $recipient2, $recipient3] as $user) {
            $this->assertDatabaseHas('disposition_recipients', [
                'disposition_id' => $dispSegera->id,
                'user_id' => $user->id,
                'status' => 'pending',
            ]);

            $this->assertTrue(
                $user->fresh()->unreadNotifications()
                    ->where('data', 'like', '%"reference_type":"disposition_assigned"%')
                    ->where('data', 'like', '%"reference_id":"' . $dispSegera->id . '"%')
                    ->exists(),
                "Penerima {$user->name} wajib menerima notifikasi lonceng disposisi."
            );
        }

        // Uji juga sifat 'Biasa'
        $this->post(route('dispositions.store'), [
            'letter_id' => $letter->id,
            'recipient_ids' => [$recipient1->id],
            'urgency' => 'Biasa',
            'instruction' => $instruction->name,
            'due_date' => '2026-08-25',
        ])->assertRedirect(route('dispositions.index'));

        $this->assertDatabaseHas('dispositions', ['urgency' => 'Biasa']);

        // 2. Unduh PDF Disposisi -> HTTP 200 (application/pdf)
        $pdfResponse = $this->get(route('dispositions.pdf', $dispSegera->id));
        $pdfResponse->assertStatus(200);
        $this->assertStringContainsString('application/pdf', (string) $pdfResponse->headers->get('Content-Type'));
    }

    public function test_meeting_scheduling_physical_email_attachment_public_rsvp_and_completion(): void
    {
        Storage::fake('local');
        Mail::fake();

        $manager = User::factory()->create(['role' => 'manager_spi', 'name' => 'Ketua Komite Audit']);
        $dept = Department::create(['code' => 'OPS', 'name' => 'Operations']);

        $emp1 = Employee::create([
            'name' => 'Rizky Pratama',
            'email' => 'rizky.ops@bsp.co.id',
            'department_id' => $dept->id,
            'position' => 'Manager Operations',
        ]);
        $emp2 = Employee::create([
            'name' => 'Siti Aminah',
            'email' => 'siti.ops@bsp.co.id',
            'department_id' => $dept->id,
            'position' => 'Specialist Planning',
        ]);

        $mType = MeetingType::create(['name' => 'Rapat Evaluasi Operasi']);
        $mRoom = MeetingRoom::create(['name' => 'Ruang Rapat Komisaris Lt. 6', 'capacity' => 25]);
        $mPlatform = MeetingPlatform::create(['name' => 'Zoom Enterprise BSP', 'is_active' => true]);

        // 1. Jadwalkan Rapat Offline (dari Master Ruangan) + upload PDF undangan fisik + pegawai & 1 email tamu eksternal
        $invitationPdf = UploadedFile::fake()->create('undangan_resmi_rapat_komisaris.pdf', 350, 'application/pdf');

        $this->actingAs($manager)->post(route('meetings.store'), [
            'title' => 'Rapat Evaluasi Lifting & Biaya Operasi Triwulan III',
            'meeting_type' => $mType->name,
            'meeting_mode' => 'Offline',
            'meeting_date_start' => '2026-09-10',
            'start_time' => '09:00',
            'end_time' => '12:00',
            'location' => $mRoom->name,
            'invitees' => [$emp1->email, $emp2->email, 'tamu.skkmigas@skkmigas.go.id'],
            'confidentiality' => 'Terbatas',
            'status' => 'Terjadwal',
            'attachment' => $invitationPdf,
        ])->assertRedirect(route('meetings.index'));

        $offlineMeeting = Meeting::where('title', 'Rapat Evaluasi Lifting & Biaya Operasi Triwulan III')->firstOrFail();
        Storage::disk('local')->assertExists($offlineMeeting->attachment_path);

        // Jadwalkan juga Rapat Online (dari Master Platform)
        $this->actingAs($manager)->post(route('meetings.store'), [
            'title' => 'Rapat Koordinasi Daring Komite Pemantau Risiko',
            'meeting_type' => $mType->name,
            'meeting_mode' => 'Online',
            'platform' => $mPlatform->name,
            'meeting_date_start' => '2026-09-15',
            'start_time' => '14:00',
            'end_time' => '16:00',
            'location' => 'https://zoom.us/j/8811223344',
            'invitees' => [$emp1->email],
            'confidentiality' => 'Umum',
            'status' => 'Terjadwal',
        ])->assertRedirect(route('meetings.index'));

        $this->assertDatabaseHas('meetings', [
            'title' => 'Rapat Koordinasi Daring Komite Pemantau Risiko',
            'platform' => 'Zoom Enterprise BSP',
        ]);

        // 2. Verifikasi meeting_attendances terbuat dengan token unik & email terkirim BESERTA lampiran fisik PDF
        $attendances = MeetingAttendance::where('meeting_id', $offlineMeeting->id)->get();
        $this->assertCount(3, $attendances);
        $this->assertEquals(3, $attendances->pluck('token')->unique()->count());

        foreach ([$emp1->email, $emp2->email, 'tamu.skkmigas@skkmigas.go.id'] as $targetEmail) {
            Mail::assertSent(MeetingInvitationMail::class, function (MeetingInvitationMail $mail) use ($targetEmail, $offlineMeeting) {
                return $mail->hasTo($targetEmail)
                    && $mail->meeting->id === $offlineMeeting->id
                    && count($mail->attachments()) === 1;
            });
        }

        // 3. Simulasi Peserta 1 klik RSVP publik 'attending' (Hadir) & Peserta 2 klik 'declined' (Tidak Hadir) + alasan
        $att1 = $attendances->firstWhere('email', $emp1->email);
        $att2 = $attendances->firstWhere('email', $emp2->email);

        auth()->logout();

        $this->get(route('meetings.rsvp', ['token' => $att1->token, 'status' => 'attending']))
            ->assertStatus(200)
            ->assertSee('Konfirmasi: HADIR');

        $this->assertDatabaseHas('meeting_attendances', [
            'id' => $att1->id,
            'status' => 'attending',
        ]);

        $this->get(route('meetings.rsvp', ['token' => $att2->token, 'status' => 'declined']))
            ->assertStatus(200)
            ->assertSee('Konfirmasi: TIDAK HADIR');

        $this->post(route('meetings.rsvp-reason', ['token' => $att2->token]), [
            'decline_reason' => 'Sedang inspeksi lapangan di Zamrud, diwakilkan oleh Supervisor Operasi.',
        ])->assertRedirect(route('meetings.rsvp', ['token' => $att2->token, 'status' => 'declined']));

        $this->assertDatabaseHas('meeting_attendances', [
            'id' => $att2->id,
            'status' => 'declined',
            'decline_reason' => 'Sedang inspeksi lapangan di Zamrud, diwakilkan oleh Supervisor Operasi.',
        ]);

        // Pembuat rapat (Manager) menerima notifikasi ketidak-hadiran beserta alasan
        $this->assertTrue(
            $manager->fresh()->unreadNotifications()
                ->where('data', 'like', '%TIDAK HADIR%')
                ->where('data', 'like', '%Zamrud%')
                ->exists(),
            'Pembuat rapat wajib menerima notifikasi ketidak-hadiran beserta keterangan alasan.'
        );

        // 4. Pimpinan mengubah status rapat menjadi 'Selesai'
        $this->actingAs($manager)
            ->patch(route('meetings.update-status', $offlineMeeting->id), ['status' => 'Selesai'])
            ->assertRedirect();
        $this->assertSame('Selesai', $offlineMeeting->fresh()->status);
    }

    public function test_kpi_five_indicators_positive_and_negative_polarity_progress_evidence_and_pdf(): void
    {
        Storage::fake('local');

        $manager = User::factory()->create(['role' => 'manager_spi', 'name' => 'Ketua Komite Audit']);
        $category = KpiCategory::create(['name' => 'Pengawasan Kinerja KPI Komisaris']);
        $period = KpiPeriod::create(['year' => '2026', 'is_active' => true]);

        $this->actingAs($manager);

        // 1. Tambahkan 5 Indikator KPI (mencakup polaritas positive & negative)
        $indicators = [
            ['title' => 'Pelaksanaan Rapat Rutin Komisaris', 'target' => 12, 'realization' => 9, 'unit' => 'Kali', 'polarity' => 'positive', 'status' => 'Dalam Proses'],
            ['title' => 'Penyelesaian Telaah Laporan Triwulan Direksi', 'target' => 4, 'realization' => 4, 'unit' => 'Laporan', 'polarity' => 'positive', 'status' => 'Tercapai'],
            ['title' => 'Kunjungan Pengawasan Lapangan WK CPP', 'target' => 6, 'realization' => 5, 'unit' => 'Kunjungan', 'polarity' => 'positive', 'status' => 'Dalam Proses'],
            ['title' => 'Waktu Tunggu Pengesahan Surat Keluar (Maksimal)', 'target' => 2, 'realization' => 1.5, 'unit' => 'Hari', 'polarity' => 'negative', 'status' => 'Tercapai'],
            ['title' => 'Jumlah Temuan Kepatuhan Berulang (Maksimal)', 'target' => 4, 'realization' => 6, 'unit' => 'Temuan', 'polarity' => 'negative', 'status' => 'Perlu Perhatian'],
        ];

        foreach ($indicators as $idx => $ind) {
            $this->post(route('kpis.store'), [
                'title' => $ind['title'],
                'category' => $category->name,
                'target_value' => $ind['target'],
                'realization_value' => $ind['realization'],
                'unit' => $ind['unit'],
                'kpi_period_id' => $period->id,
                'polarity' => $ind['polarity'],
                'status' => $ind['status'],
                'order_index' => $idx + 1,
            ])->assertRedirect();
        }

        $this->assertEquals(5, Kpi::where('kpi_period_id', $period->id)->count());

        // Verifikasi kalkulasi persentase, polaritas (< 50% negative, >= 50% positive), & status otomatis SIAK
        $posKpi = Kpi::where('title', 'Pelaksanaan Rapat Rutin Komisaris')->firstOrFail();
        $achievedKpi = Kpi::where('title', 'Penyelesaian Telaah Laporan Triwulan Direksi')->firstOrFail();
        $subTargetKpi = Kpi::where('title', 'Waktu Tunggu Pengesahan Surat Keluar (Maksimal)')->firstOrFail();
        $aboveTargetKpi = Kpi::where('title', 'Jumlah Temuan Kepatuhan Berulang (Maksimal)')->firstOrFail();

        $this->assertEquals(75.0, $posKpi->achievement_percentage); // 9 / 12 * 100
        $this->assertSame('positive', $posKpi->polarity); // 75% >= 50% -> Positif
        $this->assertSame('Dalam Proses', $posKpi->status);
        $this->assertEquals(100.0, $achievedKpi->achievement_percentage); // 4 / 4 * 100
        $this->assertSame('positive', $achievedKpi->polarity); // 100% >= 50% -> Positif
        $this->assertSame('Tercapai', $achievedKpi->status);
        $this->assertEquals(75.0, $subTargetKpi->achievement_percentage); // 1.5 / 2 * 100
        $this->assertSame('positive', $subTargetKpi->polarity);
        $this->assertEquals(150.0, $aboveTargetKpi->achievement_percentage); // 6 / 4 * 100
        $this->assertSame('positive', $aboveTargetKpi->polarity);
        $this->assertSame('Tercapai', $aboveTargetKpi->status);

        // 2. Update Progres + upload file bukti (evidence)
        $evidenceFile = UploadedFile::fake()->create('daftar_hadir_rapat_kpi_2026.pdf', 260, 'application/pdf');
        $this->post(route('kpis.update-progress', $posKpi->id), [
            'realization_value' => 12,
            'status' => 'Tercapai',
            'notes' => 'Seluruh 12 rapat bulanan terlaksana penuh.',
            'evidence' => $evidenceFile,
        ])->assertRedirect();

        $posKpi->refresh();
        $this->assertEquals(100.0, $posKpi->achievement_percentage);
        Storage::disk('local')->assertExists($posKpi->evidence_path);

        // Unduh bukti KPI -> HTTP 200
        $this->get(route('kpis.evidence', $posKpi->id))->assertStatus(200);

        // 3. Unduh PDF Report Summary KPI -> HTTP 200 (application/pdf)
        $pdfResponse = $this->get(route('kpis.report_summary.pdf', ['kpi_period_id' => $period->id]));
        $pdfResponse->assertStatus(200);
        $this->assertStringContainsString('application/pdf', (string) $pdfResponse->headers->get('Content-Type'));
    }

    public function test_dashboard_analytics_combinations_and_manager_negative_rbac_403(): void
    {
        $admin = User::factory()->create(['role' => 'super_admin']);
        $manager = User::factory()->create(['role' => 'manager_spi']);
        $deptA = Department::create(['code' => 'FIN', 'name' => 'Finance']);
        $deptB = Department::create(['code' => 'OPS', 'name' => 'Operations']);
        $docType = DocumentType::firstOrCreate(['code' => 'SOP'], ['name' => 'SOP', 'is_active' => true]);

        Letter::create([
            'letter_number' => '001/IN/FIN/2025',
            'scope' => 'internal',
            'direction' => 'incoming',
            'subject' => 'Laporan Keuangan Juni 2025',
            'sender' => 'Finance',
            'recipient' => 'Komisaris',
            'recipient_department_id' => $deptA->id,
            'letter_date' => '2025-06-15',
            'confidentiality' => 'Biasa',
            'approval_status' => 'approved',
            'created_by' => $admin->id,
        ]);
        Letter::create([
            'letter_number' => '002/CC/OPS/2025',
            'scope' => 'internal',
            'direction' => 'cc',
            'subject' => 'Tembusan Juli 2025',
            'sender' => 'Operations',
            'recipient' => 'Komisaris',
            'recipient_department_id' => $deptB->id,
            'letter_date' => '2025-07-10',
            'confidentiality' => 'Biasa',
            'approval_status' => 'approved',
            'created_by' => $admin->id,
        ]);

        $this->actingAs($manager);

        // Kombinasi filter Tahun + Bulan + Departemen pada Dashboard
        $this->get(route('dashboard', ['year' => 2025]))
            ->assertStatus(200)
            ->assertInertia(fn (Assert $page) => $page
                ->where('stats.total_letters', 2)
                ->where('stats.incoming_letters', 1)
                ->where('stats.cc_letters', 1)
            );

        $this->get(route('dashboard', ['year' => 2025, 'month' => 6, 'department_id' => $deptA->id]))
            ->assertStatus(200)
            ->assertInertia(fn (Assert $page) => $page
                ->where('stats.total_letters', 1)
                ->where('stats.incoming_letters', 1)
            );

        // Negative Test Manager (403): Kelola Pengguna, Hak Akses/PJS, Audit Trail, 10 Data Master, & CRUD SOP
        $forbiddenGetRoutes = [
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

        foreach ($forbiddenGetRoutes as $url) {
            $this->get($url)->assertStatus(403);
        }

        $doc = MasterDocument::create([
            'document_number' => 'FIN-BSP/SOP/001',
            'title' => 'SOP Keuangan',
            'department_id' => $deptA->id,
            'document_type_id' => $docType->id,
            'version' => '01',
            'effective_date' => '2026-01-01',
            'control_status' => 'TERKENDALI',
            'confidentiality' => 'Biasa',
            'file_path' => 'private/documents/fin.pdf',
            'created_by' => $admin->id,
        ]);

        $this->post(route('documents.store'), [
            'document_number' => 'FIN-BSP/SOP/002',
            'title' => 'Coba Tambah SOP',
            'department_id' => $deptA->id,
            'document_type_id' => $docType->id,
            'effective_date' => '2026-01-01',
            'control_status' => 'TERKENDALI',
            'confidentiality' => 'Biasa',
            'file' => UploadedFile::fake()->create('test.pdf', 100, 'application/pdf'),
        ])->assertStatus(403);
        $this->put(route('documents.update', $doc->id), [
            'document_number' => 'FIN-BSP/SOP/001',
            'title' => 'Ubah SOP',
            'department_id' => $deptA->id,
            'document_type_id' => $docType->id,
            'effective_date' => '2026-01-01',
            'control_status' => 'TERKENDALI',
            'confidentiality' => 'Biasa',
        ])->assertStatus(403);
        $this->delete(route('documents.destroy', $doc->id))->assertStatus(403);
    }
}
