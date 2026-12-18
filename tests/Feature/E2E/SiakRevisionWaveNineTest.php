<?php

namespace Tests\Feature\E2E;

use App\Models\Department;
use App\Models\Disposition;
use App\Models\DispositionInstruction;
use App\Models\DocumentClassification;
use App\Models\DocumentType;
use App\Models\FileAttachment;
use App\Models\Kpi;
use App\Models\KpiCategory;
use App\Models\KpiPeriod;
use App\Models\KpiUnit;
use App\Models\Letter;
use App\Models\LetterType;
use App\Models\MasterDocument;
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

class SiakRevisionWaveNineTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(PermissionSeeder::class);
    }

    public function test_siak_branding_super_admin_default_name_and_standardized_pdf_ttd_blocks(): void
    {
        $admin = User::factory()->create([
            'name' => 'H. Heriyanto, S.H',
            'email' => 'superadmin@bsp.co.id',
            'role' => 'super_admin',
        ]);

        // 1. APP_NAME & config selaras ke SIAK
        $this->assertStringContainsString('SIAK', (string) config('app.name'));
        $this->assertStringNotContainsString('Sistem Integrasi Komisaris', (string) config('app.name'));

        // 2. Render template PDF KPI Summary -> TTD memakai PT Bumi Siak Pusako tanpa baris "Komisaris" di atasnya + H. Heriyanto, SH
        $period = KpiPeriod::create(['year' => '2026', 'is_active' => true]);
        $kpiUnit = KpiUnit::firstOrCreate(['name' => 'Laporan'], ['is_active' => true]);
        $kpi = Kpi::create([
            'title' => 'Penyelesaian Pengawasan Triwulan',
            'category' => 'Pengawasan',
            'target_value' => 4,
            'realization_value' => 4,
            'unit' => 'Laporan',
            'kpi_unit_id' => $kpiUnit->id,
            'kpi_period_id' => $period->id,
            'polarity' => 'positive',
            'status' => 'Tercapai',
            'evaluation_notes' => 'Seluruh laporan triwulan selesai tepat waktu.',
            'created_by' => $admin->id,
        ]);

        $kpiHtml = view('pdf.kpi_summary', [
            'period' => $period,
            'year' => '2026',
            'kpis' => collect([$kpi]),
            'totalKpis' => 1,
            'achievedKpis' => 1,
            'inProgressKpis' => 0,
            'needAttentionKpis' => 0,
            'notAchievedKpis' => 0,
            'avgAchievement' => 100.0,
            'categoryStats' => ['Pengawasan' => ['name' => 'Pengawasan', 'total' => 1, 'achieved' => 1, 'avgPct' => 100.0]],
            'skkLogoBase64' => null,
            'bspLogoBase64' => null,
            'signerTitle' => 'Komisaris',
            'printedBy' => 'H. Heriyanto, S.H',
            'printedAt' => '18 Desember 2026, 10:00 WIB',
        ])->render();

        $this->assertStringContainsString('SIAK', $kpiHtml);
        $this->assertStringContainsString('PT Bumi Siak Pusako', $kpiHtml);
        $this->assertStringContainsString('H. Heriyanto, S.H', $kpiHtml);
        $this->assertStringNotContainsString('Sistem Integrasi Komisaris', $kpiHtml);
        $this->assertDoesNotMatchRegularExpression('/Komisaris\s*<\/div>\s*<div[^>]*>\s*PT Bumi Siak Pusako/i', $kpiHtml);

        // 3. Render template PDF Disposisi -> Sifat Perintah (Biasa/Segera), C.Q. dengan titik, TTD tanpa Komisaris di atas PT BSP
        $letter = Letter::create([
            'letter_number' => '001/EXT/2026',
            'scope' => 'external',
            'direction' => 'incoming',
            'subject' => 'Permohonan Arahan Operasional',
            'sender' => 'SKK Migas',
            'recipient' => 'Komisaris PT Bumi Siak Pusako',
            'letter_date' => '2026-12-10',
            'confidentiality' => 'Biasa',
            'approval_status' => 'approved',
            'created_by' => $admin->id,
        ]);

        $disposition = Disposition::create([
            'letter_id' => $letter->id,
            'from_user_id' => $admin->id,
            'to_user_id' => $admin->id,
            'urgency' => 'Segera',
            'instruction' => 'Untuk Ditindaklanjuti',
            'notes' => 'Segera siapkan bahan koordinasi.',
            'due_date' => '2026-12-20',
            'status' => 'pending',
        ]);
        $disposition->load(['letter', 'sender', 'recipient', 'recipients.user.department']);

        $dispHtml = view('pdf.disposition', [
            'disposition' => $disposition,
            'instructions' => ['Untuk Ditindaklanjuti'],
            'logoBase64' => null,
            'skkLogoBase64' => null,
            'senderRoleTitle' => 'Komisaris',
            'printedAt' => '18 Desember 2026, 10:00 WIB',
        ])->render();

        $this->assertStringContainsString('Sifat Perintah', $dispHtml);
        $this->assertStringContainsString('C.Q.', $dispHtml);
        $this->assertStringContainsString('PT Bumi Siak Pusako', $dispHtml);
        $this->assertStringContainsString('H. Heriyanto, S.H', $dispHtml);
        $this->assertStringNotContainsString('Sistem Integrasi Komisaris', $dispHtml);
        $this->assertStringNotContainsString('DOKUMEN RAHASIA', $dispHtml);

        // 4. Render template PDF Notulen -> TTD standar SIAK
        $meeting = Meeting::create([
            'title' => 'Rapat Koordinasi SIAK',
            'meeting_type' => 'Rapat Pleno Komisaris',
            'meeting_mode' => 'Offline',
            'meeting_date_start' => '2026-12-10',
            'start_time' => '09:00',
            'location' => 'Ruang Pedada Lt. 6',
            'invitees' => [],
            'confidentiality' => 'Umum',
            'status' => 'Selesai',
            'created_by' => $admin->id,
        ]);

        $notulenHtml = view('pdf.notulen', [
            'meeting' => $meeting,
            'bspLogoBase64' => null,
            'skkLogoBase64' => null,
            'komisarisName' => 'H. Heriyanto, S.H',
            'directorName' => 'Direktur',
        ])->render();

        $this->assertStringContainsString('PT Bumi Siak Pusako', $notulenHtml);
        $this->assertStringContainsString('H. Heriyanto, S.H', $notulenHtml);
        $this->assertStringNotContainsString('Sistem Integrasi Komisaris', $notulenHtml);
    }

    public function test_dashboard_metrics_and_donut_distribution_are_100_percent_consistent_across_categories(): void
    {
        $admin = User::factory()->create(['role' => 'super_admin']);
        $depts = [];
        for ($i = 1; $i <= 8; $i++) {
            $depts[$i] = Department::create([
                'code' => "D0{$i}",
                'name' => "Departemen Uji {$i}",
            ]);
        }

        // Buat 14 surat tahun 2026 (8 departemen berbeda + 2 eksternal/tanpa departemen = uji anti-selisih 14 vs 13 vs 10!)
        // 5 Incoming (4 dari dept berbeda + 1 eksternal tanpa dept)
        for ($i = 1; $i <= 4; $i++) {
            Letter::create([
                'letter_number' => "IN-2026-0{$i}",
                'scope' => 'internal',
                'direction' => 'incoming',
                'subject' => "Surat Masuk {$i}",
                'sender' => "Departemen Uji {$i}",
                'sender_department_id' => $depts[$i]->id,
                'recipient' => 'Komisaris PT BSP',
                'letter_date' => '2026-03-10',
                'confidentiality' => 'Biasa',
                'approval_status' => 'approved',
                'created_by' => $admin->id,
            ]);
        }
        Letter::create([
            'letter_number' => 'IN-EXT-2026-05',
            'scope' => 'external',
            'direction' => 'incoming',
            'subject' => 'Surat Masuk Eksternal SKK Migas',
            'sender' => 'SKK Migas',
            'sender_department_id' => null,
            'recipient' => 'Komisaris PT BSP',
            'letter_date' => '2026-04-12',
            'confidentiality' => 'Biasa',
            'approval_status' => 'approved',
            'created_by' => $admin->id,
        ]);

        // 5 Outgoing (4 ke dept 5..8 + 1 ke eksternal tanpa dept)
        for ($i = 5; $i <= 8; $i++) {
            Letter::create([
                'letter_number' => "OUT-2026-0{$i}",
                'scope' => 'internal',
                'direction' => 'outgoing',
                'subject' => "Surat Keluar {$i}",
                'sender' => 'Komisaris PT BSP',
                'recipient' => "Departemen Uji {$i}",
                'recipient_department_id' => $depts[$i]->id,
                'letter_date' => '2026-05-15',
                'confidentiality' => 'Biasa',
                'approval_status' => 'approved',
                'created_by' => $admin->id,
            ]);
        }
        Letter::create([
            'letter_number' => 'OUT-EXT-2026-09',
            'scope' => 'external',
            'direction' => 'outgoing',
            'subject' => 'Surat Keluar Eksternal Pemda',
            'sender' => 'Komisaris PT BSP',
            'recipient' => 'Pemkab Siak',
            'recipient_department_id' => null,
            'letter_date' => '2026-06-20',
            'confidentiality' => 'Biasa',
            'approval_status' => 'approved',
            'created_by' => $admin->id,
        ]);

        // 4 CC (Tembusan) di tahun 2026
        for ($i = 1; $i <= 4; $i++) {
            Letter::create([
                'letter_number' => "CC-2026-0{$i}",
                'scope' => 'internal',
                'direction' => 'cc',
                'subject' => "Tembusan {$i}",
                'sender' => 'Direksi',
                'recipient' => "Departemen Uji {$i}",
                'recipient_department_id' => $depts[$i]->id,
                'letter_date' => '2026-07-05',
                'confidentiality' => 'Biasa',
                'approval_status' => 'approved',
                'created_by' => $admin->id,
            ]);
        }

        // 1 Surat tahun 2024 (dibuat hari ini di 2026, tapi letter_date = 2024 -> harus terpisah saat filter tahun 2026!)
        Letter::create([
            'letter_number' => 'OLD-2024-01',
            'scope' => 'internal',
            'direction' => 'incoming',
            'subject' => 'Arsip Surat Tahun 2024',
            'sender' => 'Departemen Uji 1',
            'sender_department_id' => $depts[1]->id,
            'recipient' => 'Komisaris PT BSP',
            'letter_date' => '2024-02-10',
            'confidentiality' => 'Biasa',
            'approval_status' => 'approved',
            'created_by' => $admin->id,
        ]);

        $this->actingAs($admin)
            ->get(route('dashboard', ['year' => 2026]))
            ->assertStatus(200)
            ->assertInertia(fn (Assert $page) => $page
                ->where('stats.total_letters', 14)
                ->where('stats.incoming_letters', 5)
                ->where('stats.outgoing_letters', 5)
                ->where('stats.cc_letters', 4)
                ->where('availableYears', fn ($years) => in_array(2026, collect($years)->all(), true) && in_array(2024, collect($years)->all(), true))
                ->where('monthlyMovements.0.month_name', 'Januari')
                ->where('monthlyMovements.11.month_name', 'Desember')
                ->where('departmentDistributionByCategory.all', function ($rows) {
                    $col = collect($rows);
                    // 8 departemen + 1 Eksternal/Lainnya = 9 baris (TIDAK terpotong 6 baris!)
                    return $col->count() === 9
                        && (int) $col->sum('count') === 14
                        && $col->contains(fn ($r) => $r['code'] === 'EKST' && (int) $r['count'] === 2);
                })
                ->where('departmentDistributionByCategory.incoming', fn ($rows) => (int) collect($rows)->sum('count') === 5)
                ->where('departmentDistributionByCategory.outgoing', fn ($rows) => (int) collect($rows)->sum('count') === 5)
                ->where('departmentDistributionByCategory.cc', fn ($rows) => (int) collect($rows)->sum('count') === 4)
            );
    }

    public function test_letters_adaptive_forms_multi_department_outgoing_multi_file_upload_and_owasp_block(): void
    {
        Storage::fake('local');

        $admin = User::factory()->create(['role' => 'super_admin']);
        $deptFin = Department::create(['code' => 'FIN', 'name' => 'Finance & ICT']);
        $deptOps = Department::create(['code' => 'OPS', 'name' => 'Operations']);
        $deptHcm = Department::create(['code' => 'HCM', 'name' => 'Human Capital']);
        $letterType = LetterType::firstOrCreate(['code' => 'SD'], ['name' => 'Surat Dinas', 'is_active' => true]);
        $clsRahasia = DocumentClassification::firstOrCreate(['code' => 'RAHASIA'], ['name' => 'Rahasia', 'is_active' => true]);
        $clsBiasa = DocumentClassification::firstOrCreate(['code' => 'BIASA'], ['name' => 'Biasa', 'is_active' => true]);

        $this->actingAs($admin);

        // 1. Surat Masuk Eksternal tanpa target dept / PIC & otomatis followup_status = not_required
        $this->post(route('letters.store'), [
            'letter_number' => 'SKK-001/EXT/2026',
            'scope' => 'external',
            'direction' => 'incoming',
            'letter_type_id' => $letterType->id,
            'classification_id' => $clsBiasa->id,
            'subject' => 'Surat Masuk Eksternal Resmi',
            'sender' => 'SKK Migas Perwakilan Sumbagut',
            'letter_date' => '2026-11-10',
            'confidentiality' => 'Biasa',
            'attachments' => [
                UploadedFile::fake()->create('surat_utama.pdf', 120, 'application/pdf'),
                UploadedFile::fake()->create('lampiran_tabel.xlsx', 90),
            ],
        ])->assertRedirect(route('letters.external'));

        $extIn = Letter::where('letter_number', 'SKK-001/EXT/2026')->firstOrFail();
        $this->assertNull($extIn->recipient_department_id);
        $this->assertSame('not_required', $extIn->followup_status);
        $this->assertCount(2, $extIn->attachments);

        // 2. Surat Keluar Internal dengan Multi-Pilihan Departemen (3 departemen sekaligus) + 2 file lampiran
        $this->post(route('letters.store'), [
            'scope' => 'internal',
            'direction' => 'outgoing',
            'letter_type_id' => $letterType->id,
            'classification_id' => $clsRahasia->id,
            'subject' => 'Arahan Komisaris Lintas 3 Departemen',
            'sender' => 'Komisaris PT Bumi Siak Pusako',
            'recipient' => 'Para Kepala Departemen Terkait',
            'department_ids' => [$deptFin->id, $deptOps->id, $deptHcm->id],
            'letter_date' => '2026-11-12',
            'confidentiality' => 'Rahasia',
            'attachments' => [
                UploadedFile::fake()->create('arahan_resmi.pdf', 150, 'application/pdf'),
                UploadedFile::fake()->create('lampiran_pendukung.docx', 110),
            ],
        ])->assertRedirect(route('letters.internal'));

        $outMulti = Letter::where('subject', 'Arahan Komisaris Lintas 3 Departemen')->firstOrFail();
        $this->assertCount(3, $outMulti->targetDepartments);
        $this->assertCount(2, $outMulti->attachments);
        $this->assertSame($clsRahasia->id, $outMulti->classification_id);

        // 3. Surat Tembusan (CC) tanpa input PIC manual, cukup departemen tujuan
        $this->post(route('letters.store'), [
            'letter_number' => 'CC-010/DIR/2026',
            'scope' => 'internal',
            'direction' => 'cc',
            'letter_type_id' => $letterType->id,
            'classification_id' => $clsBiasa->id,
            'subject' => 'Tembusan Memo Internal Direksi',
            'sender' => 'Direksi PT BSP',
            'recipient_department_id' => $deptOps->id,
            'letter_date' => '2026-11-15',
            'confidentiality' => 'Biasa',
            'attachments' => [
                UploadedFile::fake()->create('tembusan.pdf', 100, 'application/pdf'),
            ],
        ])->assertRedirect(route('letters.internal'));

        $ccLetter = Letter::where('letter_number', 'CC-010/DIR/2026')->firstOrFail();
        $this->assertSame($deptOps->id, $ccLetter->recipient_department_id);
        $this->assertStringContainsString('Operations', (string) $ccLetter->recipient);

        // 4. Sifat surat lama ('Terbatas' / 'Sangat Rahasia') dan berkas eksekusi berbahaya (.php / .exe) WAJIB ditolak
        $this->post(route('letters.store'), [
            'letter_number' => 'BAD-CLS-01',
            'scope' => 'internal',
            'direction' => 'incoming',
            'subject' => 'Klasifikasi Lama Ditolak',
            'sender' => 'Finance',
            'letter_date' => '2026-11-16',
            'confidentiality' => 'Sangat Rahasia',
            'attachments' => [UploadedFile::fake()->create('ok.pdf', 50, 'application/pdf')],
        ])->assertSessionHasErrors('confidentiality');

        $this->post(route('letters.store'), [
            'letter_number' => 'BAD-FILE-01',
            'scope' => 'internal',
            'direction' => 'incoming',
            'subject' => 'File Eksekusi Ditolak',
            'sender' => 'Finance',
            'letter_date' => '2026-11-16',
            'confidentiality' => 'Biasa',
            'attachments' => [UploadedFile::fake()->create('payload.exe', 50, 'application/x-msdownload')],
        ])->assertSessionHasErrors('attachments.0');
    }

    public function test_dispositions_filter_undispositioned_letters_support_10_recipients_and_multi_file_upload(): void
    {
        Storage::fake('local');

        $admin = User::factory()->create(['role' => 'super_admin']);
        $instruction = DispositionInstruction::firstOrCreate(
            ['name' => 'Untuk Ditindaklanjuti'],
            ['order_index' => 1, 'is_active' => true]
        );

        $recipients = [];
        for ($i = 1; $i <= 10; $i++) {
            $u = User::factory()->create([
                'name' => "Penerima Disposisi {$i}",
                'role' => 'auditor',
            ]);
            $u->syncDefaultRolePermissions();
            $recipients[] = $u;
        }

        $letterAvailable = Letter::create([
            'letter_number' => 'DISP-AVAIL-01',
            'scope' => 'external',
            'direction' => 'incoming',
            'subject' => 'Surat Belum Didisposisikan',
            'sender' => 'SKK Migas',
            'recipient' => 'Komisaris',
            'letter_date' => '2026-11-20',
            'confidentiality' => 'Biasa',
            'approval_status' => 'approved',
            'created_by' => $admin->id,
        ]);

        $letterAlreadyDisposed = Letter::create([
            'letter_number' => 'DISP-USED-02',
            'scope' => 'external',
            'direction' => 'incoming',
            'subject' => 'Surat Sudah Pernah Didisposisikan',
            'sender' => 'Pemprov Riau',
            'recipient' => 'Komisaris',
            'letter_date' => '2026-11-19',
            'confidentiality' => 'Biasa',
            'approval_status' => 'approved',
            'created_by' => $admin->id,
        ]);

        Disposition::create([
            'letter_id' => $letterAlreadyDisposed->id,
            'from_user_id' => $admin->id,
            'to_user_id' => $recipients[0]->id,
            'urgency' => 'Biasa',
            'instruction' => $instruction->name,
            'due_date' => '2026-12-01',
            'status' => 'pending',
        ]);

        $this->actingAs($admin);

        // 1. Dropdown incomingLetters HANYA menampilkan surat yang belum pernah didisposisikan
        $this->get(route('dispositions.index'))
            ->assertStatus(200)
            ->assertInertia(fn (Assert $page) => $page
                ->where('incomingLetters', function ($letters) use ($letterAvailable, $letterAlreadyDisposed) {
                    $ids = collect($letters)->pluck('id')->all();
                    return in_array($letterAvailable->id, $ids, true)
                        && ! in_array($letterAlreadyDisposed->id, $ids, true);
                })
            );

        // 2. Sifat Perintah menolak 'Rahasia', menerima 'Segera' dengan 10 penerima + 2 scan fisik bertanda tangan
        $this->post(route('dispositions.store'), [
            'letter_id' => $letterAvailable->id,
            'recipient_ids' => collect($recipients)->pluck('id')->all(),
            'urgency' => 'Rahasia',
            'instruction' => $instruction->name,
            'due_date' => '2026-12-10',
        ])->assertSessionHasErrors('urgency');

        $this->post(route('dispositions.store'), [
            'letter_id' => $letterAvailable->id,
            'recipient_ids' => collect($recipients)->pluck('id')->all(),
            'urgency' => 'Segera',
            'instruction' => $instruction->name,
            'notes' => 'Catatan tambahan khusus pimpinan untuk 10 penerima.',
            'due_date' => '2026-12-10',
            'attachments' => [
                UploadedFile::fake()->create('lembar_disposisi_ttd_1.pdf', 180, 'application/pdf'),
                UploadedFile::fake()->create('lembar_disposisi_ttd_2.jpg', 95, 'image/jpeg'),
            ],
        ])->assertRedirect(route('dispositions.index'));

        $createdDisp = Disposition::where('letter_id', $letterAvailable->id)->firstOrFail();
        $this->assertCount(10, $createdDisp->recipients);
        $this->assertCount(2, $createdDisp->attachments);
        $this->assertNotNull($createdDisp->attachment_path);

        /** @var FileAttachment $firstAtt */
        $firstAtt = $createdDisp->attachments()->firstOrFail();
        $this->get(route('attachments.download', $firstAtt->id))->assertStatus(200);
    }

    public function test_meetings_and_enotulen_umum_terbatas_and_multi_format_file_upload_with_inline_preview(): void
    {
        Storage::fake('local');

        $admin = User::factory()->create(['role' => 'super_admin']);
        $auditeeUninvited = User::factory()->create(['role' => 'auditee', 'email' => 'outsider@bsp.co.id']);
        $auditeeUninvited->syncDefaultRolePermissions();

        $this->actingAs($admin);

        // 1. Sifat Rapat menolak nilai lama ('Biasa' / 'Rahasia') dan hanya menerima 'Umum' / 'Terbatas'
        $this->post(route('meetings.store'), [
            'title' => 'Rapat Sifat Lama Ditolak',
            'meeting_type' => 'Rapat Pleno Komisaris',
            'meeting_mode' => 'Offline',
            'meeting_date_start' => '2026-12-10',
            'start_time' => '09:00',
            'location' => 'Ruang Pedada Lt. 6',
            'invitees' => [],
            'confidentiality' => 'Rahasia',
            'status' => 'Terjadwal',
        ])->assertSessionHasErrors('confidentiality');

        // 2. Buat Rapat 'Terbatas' selesai lalu unggah multi-file e-Notulen berbagai format (PDF + DOCX + TXT) tanpa 6 poin manual
        $meeting = Meeting::create([
            'title' => 'Rapat Evaluasi Kinerja SIAK',
            'meeting_type' => 'Rapat Pleno Komisaris',
            'meeting_mode' => 'Offline',
            'meeting_date_start' => '2026-12-11',
            'start_time' => '09:00',
            'location' => 'Ruang Pedada Lt. 6',
            'invitees' => ['komisaris@bsp.co.id'],
            'confidentiality' => 'Terbatas',
            'status' => 'Selesai',
            'created_by' => $admin->id,
        ]);

        $pdfFile = UploadedFile::fake()->createWithContent('risalah_utama.pdf', "%PDF-1.4\n1 0 obj\n<<>>\nendobj\ntrailer\n<<>>\n%%EOF");
        $docxFile = UploadedFile::fake()->create('lampiran_materi.docx', 120, 'application/vnd.openxmlformats-officedocument.wordprocessingml.document');
        $txtFile = UploadedFile::fake()->createWithContent('catatan_ringkas.txt', 'Ringkasan keputusan rapat.');

        $this->post(route('meetings.update-minutes', $meeting->id), [
            '_method' => 'PATCH',
            'minutes_attachments' => [$pdfFile, $docxFile, $txtFile],
            'status' => 'Selesai',
        ])->assertRedirect(route('minutes.show', $meeting->id));

        $meeting->refresh();
        $this->assertCount(3, $meeting->attachments);
        $this->assertNull($meeting->minutes_attendees); // Tidak dipaksa mengisi 6 poin manual

        // 3. Inline preview & download lampiran PDF berhasil bagi yang berizin, tetapi diblokir 403 bagi auditee non-undangan
        $pdfAttachment = $meeting->attachments()->where('original_name', 'risalah_utama.pdf')->firstOrFail();
        $this->get(route('attachments.preview', $pdfAttachment->id))->assertStatus(200);
        $this->get(route('attachments.download', $pdfAttachment->id))->assertStatus(200);

        $this->actingAs($auditeeUninvited)
            ->get(route('attachments.preview', $pdfAttachment->id))
            ->assertStatus(403);
        $this->actingAs($auditeeUninvited)
            ->get(route('attachments.download', $pdfAttachment->id))
            ->assertStatus(403);
    }

    public function test_kpi_units_auto_percentage_auto_polarity_multi_evidence_and_pdf_summary(): void
    {
        Storage::fake('local');

        $admin = User::factory()->create(['role' => 'super_admin']);
        $period = KpiPeriod::create(['year' => '2026', 'is_active' => true]);
        $cat = KpiCategory::create(['name' => 'Pengawasan Operasional']);
        $unitDokumen = KpiUnit::firstOrCreate(['name' => 'Dokumen'], ['is_active' => true]);

        $this->actingAs($admin);

        // 1. Tambah KPI dengan kpi_unit_id & realisasi 5/10 -> persentase 50%, polaritas otomatis 'positive', status 'Dalam Proses'
        $this->post(route('kpis.store'), [
            'title' => 'Penyelesaian Kajian Dokumen Komisaris',
            'category' => $cat->name,
            'target_value' => 10,
            'realization_value' => 5,
            'kpi_unit_id' => $unitDokumen->id,
            'kpi_period_id' => $period->id,
            'notes' => 'Progres semester I berjalan sesuai rencana.',
        ])->assertRedirect();

        $kpi = Kpi::where('title', 'Penyelesaian Kajian Dokumen Komisaris')->firstOrFail();
        $this->assertSame($unitDokumen->id, $kpi->kpi_unit_id);
        $this->assertSame('Dokumen', $kpi->unit);
        $this->assertEquals(50.0, $kpi->achievement_percentage);
        $this->assertSame('positive', $kpi->polarity);
        $this->assertSame('Dalam Proses', $kpi->status);

        // 2. Update progres menjadi 10/10 + multi-file bukti -> otomatis 100%, polaritas 'positive', status 'Tercapai'
        $this->post(route('kpis.update-progress', $kpi->id), [
            'realization_value' => 10,
            'evaluation_notes' => 'Seluruh 10 dokumen kajian telah disahkan.',
            'attachments' => [
                UploadedFile::fake()->create('bukti_kajian_1.pdf', 150, 'application/pdf'),
                UploadedFile::fake()->create('bukti_kajian_2.xlsx', 100),
            ],
        ])->assertRedirect();

        $kpi->refresh();
        $this->assertEquals(100.0, $kpi->achievement_percentage);
        $this->assertSame('positive', $kpi->polarity);
        $this->assertSame('Tercapai', $kpi->status);
        $this->assertCount(2, $kpi->attachments);

        // 3. Cetak PDF Report Summary KPI SIAK -> 200 application/pdf
        $pdfRes = $this->get(route('kpis.report_summary.pdf', ['kpi_period_id' => $period->id]));
        $pdfRes->assertStatus(200);
        $this->assertStringContainsString('application/pdf', (string) $pdfRes->headers->get('Content-Type'));
    }

    public function test_one_door_users_and_access_atomic_save_plus_three_new_master_data_cruds(): void
    {
        $admin = User::factory()->create(['role' => 'super_admin']);
        $dept = Department::create(['code' => 'KOM', 'name' => 'Komisaris']);
        MasterRole::firstOrCreate(['code' => 'komite_audit'], ['name' => 'Komite Audit', 'is_active' => true, 'order_index' => 5]);

        $this->actingAs($admin);

        // 1. /permissions kini mengarahkan ke manajemen satu pintu /users
        $this->get(route('permissions.index'))->assertRedirect(route('users.index'));

        // 2. Simpan user baru + hak akses granular + PJS dalam 1 transaksi atomik lewat POST /users
        $permIds = Permission::whereIn('name', ['read_kpi', 'read_letters_internal', 'approve_letter'])->pluck('id')->all();
        $this->post(route('users.store'), [
            'name' => 'Anggota Komite Audit',
            'email' => 'komite.siak@bsp.co.id',
            'role' => 'komite_audit',
            'department_id' => $dept->id,
            'sync_permissions' => true,
            'permission_ids' => $permIds,
            'pjs_enabled' => true,
            'pjs_role' => 'komisaris',
            'pjs_start_date' => now()->toDateString(),
            'pjs_end_date' => now()->addDays(7)->toDateString(),
        ])->assertRedirect(route('users.index'));

        $created = User::where('email', 'komite.siak@bsp.co.id')->firstOrFail();
        $this->assertTrue($created->has_custom_permissions);
        $this->assertTrue($created->hasPermission('approve_letter'));
        $this->assertTrue($created->is_pjs);
        $this->assertTrue($created->is_pjs_active);
        $this->assertSame('komisaris', $created->pjs_role);

        // 3. Perbarui user sekaligus cabut PJS & ubah hak akses lewat PUT /users/{id}
        $reducedPerms = Permission::whereIn('name', ['read_kpi'])->pluck('id')->all();
        $this->put(route('users.update', $created->id), [
            'name' => 'Anggota Komite Audit (Update)',
            'email' => 'komite.siak@bsp.co.id',
            'role' => 'komite_audit',
            'department_id' => $dept->id,
            'sync_permissions' => true,
            'permission_ids' => $reducedPerms,
            'pjs_enabled' => false,
        ])->assertRedirect();

        $created->refresh();
        $this->assertFalse($created->is_pjs);
        $this->assertNull($created->pjs_role);
        $this->assertFalse($created->hasPermission('approve_letter'));
        $this->assertTrue($created->hasPermission('read_kpi'));

        // 4. CRUD + Auto-Restore 3 Data Master Baru (letter_types, kpi_units, document_classifications)
        // (a) Master Jenis Surat
        $this->post(route('letter-types.store'), ['code' => 'SE', 'name' => 'Surat Edaran', 'is_active' => true])->assertRedirect();
        $lt = LetterType::where('code', 'SE')->firstOrFail();
        $this->put(route('letter-types.update', $lt->id), ['code' => 'SE', 'name' => 'Surat Edaran Komisaris', 'is_active' => true])->assertRedirect();
        $this->assertDatabaseHas('letter_types', ['id' => $lt->id, 'name' => 'Surat Edaran Komisaris']);
        $this->delete(route('letter-types.destroy', $lt->id))->assertRedirect();
        $this->assertSoftDeleted('letter_types', ['id' => $lt->id]);
        $this->post(route('letter-types.store'), ['code' => 'SE', 'name' => 'Surat Edaran Restored', 'is_active' => true])->assertRedirect();
        $this->assertDatabaseHas('letter_types', ['id' => $lt->id, 'name' => 'Surat Edaran Restored', 'deleted_at' => null]);

        // (b) Master Satuan KPI
        $this->post(route('kpi-units.store'), ['name' => 'Kunjungan', 'description' => 'Satuan kunjungan lapangan', 'is_active' => true])->assertRedirect();
        $ku = KpiUnit::where('name', 'Kunjungan')->firstOrFail();
        $this->put(route('kpi-units.update', $ku->id), ['name' => 'Kunjungan Lapangan', 'description' => 'Diperbarui', 'is_active' => true])->assertRedirect();
        $this->delete(route('kpi-units.destroy', $ku->id))->assertRedirect();
        $this->assertSoftDeleted('kpi_units', ['id' => $ku->id]);
        $this->post(route('kpi-units.store'), ['name' => 'Kunjungan Lapangan', 'description' => 'Pulih otomatis', 'is_active' => true])->assertRedirect();
        $this->assertDatabaseHas('kpi_units', ['id' => $ku->id, 'deleted_at' => null]);

        // (c) Master Sifat Dokumen/Surat
        $this->post(route('document-classifications.store'), ['code' => 'INTERNAL', 'name' => 'Internal Khusus', 'is_active' => true])->assertRedirect();
        $dc = DocumentClassification::where('code', 'INTERNAL')->firstOrFail();
        $this->put(route('document-classifications.update', $dc->id), ['code' => 'INTERNAL', 'name' => 'Internal Komisaris', 'is_active' => true])->assertRedirect();
        $this->delete(route('document-classifications.destroy', $dc->id))->assertRedirect();
        $this->assertSoftDeleted('document_classifications', ['id' => $dc->id]);
        $this->post(route('document-classifications.store'), ['code' => 'INTERNAL', 'name' => 'Internal Pulih', 'is_active' => true])->assertRedirect();
        $this->assertDatabaseHas('document_classifications', ['id' => $dc->id, 'deleted_at' => null]);
    }
}
