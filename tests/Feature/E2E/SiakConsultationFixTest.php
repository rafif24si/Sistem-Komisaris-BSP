<?php

namespace Tests\Feature\E2E;

use App\Models\ActivityLog;
use App\Models\Department;
use App\Models\DocumentClassification;
use App\Models\Kpi;
use App\Models\KpiCategory;
use App\Models\KpiPeriod;
use App\Models\KpiUnit;
use App\Models\Letter;
use App\Models\LetterType;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class SiakConsultationFixTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(PermissionSeeder::class);
    }

    public function test_kpi_automatic_percentage_polarity_status_and_all_five_units_work_accurately(): void
    {
        $admin = User::factory()->create(['role' => 'super_admin']);
        $period = KpiPeriod::create(['year' => '2026', 'is_active' => true]);
        $cat = KpiCategory::create(['name' => 'Pengawasan Kinerja']);

        // 1. Seluruh 5 satuan ukur KPI (Dokumen, Kegiatan, Hari, Persen, Laporan) wajib tersedia dari migrasi
        foreach (['Dokumen', 'Kegiatan', 'Hari', 'Persen', 'Laporan'] as $unitName) {
            $this->assertDatabaseHas('kpi_units', ['name' => $unitName, 'is_active' => true]);
        }

        $unitDokumen = KpiUnit::where('name', 'Dokumen')->firstOrFail();
        $unitKegiatan = KpiUnit::where('name', 'Kegiatan')->firstOrFail();

        $this->actingAs($admin);

        // 2. Target default 0, Realisasi 0 -> 0%, Negatif, Belum Tercapai (anti division-by-zero)
        $this->post(route('kpis.store'), [
            'title' => 'KPI Target Awal Nol',
            'category' => $cat->name,
            'target_value' => 0,
            'realization_value' => 0,
            'kpi_unit_id' => $unitDokumen->id,
            'kpi_period_id' => $period->id,
        ])->assertRedirect();

        $kpiZero = Kpi::where('title', 'KPI Target Awal Nol')->firstOrFail();
        $this->assertEquals(0.0, $kpiZero->achievement_percentage);
        $this->assertSame('negative', $kpiZero->polarity);
        $this->assertSame('Belum Tercapai', $kpiZero->status);

        // 3. Target 4 Kegiatan, Realisasi 2 Kegiatan -> 50%, Positif, Dalam Proses
        $this->post(route('kpis.store'), [
            'title' => 'Kunjungan Lapangan Komisaris',
            'category' => $cat->name,
            'target_value' => 4,
            'realization_value' => 2,
            'kpi_unit_id' => $unitKegiatan->id,
            'kpi_period_id' => $period->id,
        ])->assertRedirect();

        $kpiKegiatan = Kpi::where('title', 'Kunjungan Lapangan Komisaris')->firstOrFail();
        $this->assertEquals(50.0, $kpiKegiatan->achievement_percentage);
        $this->assertSame('positive', $kpiKegiatan->polarity);
        $this->assertSame('Dalam Proses', $kpiKegiatan->status);
        $this->assertSame('Kegiatan', $kpiKegiatan->unit);

        // 4. Target 10 Dokumen -> uji siklus Update Progress: 0% -> 40% -> 50% -> 60% -> 100%
        $this->post(route('kpis.store'), [
            'title' => 'Telaah Dokumen Pengawasan',
            'category' => $cat->name,
            'target_value' => 10,
            'realization_value' => 0,
            'kpi_unit_id' => $unitDokumen->id,
            'kpi_period_id' => $period->id,
            'notes' => 'Belum dimulai.',
        ])->assertRedirect();

        $kpiDoc = Kpi::where('title', 'Telaah Dokumen Pengawasan')->firstOrFail();
        $this->assertEquals(0.0, $kpiDoc->achievement_percentage);
        $this->assertSame('negative', $kpiDoc->polarity);
        $this->assertSame('Belum Tercapai', $kpiDoc->status);

        // 4 / 10 = 40% -> Negatif, Perlu Perhatian
        $this->post(route('kpis.update-progress', $kpiDoc->id), [
            'realization_value' => 4,
            'notes' => 'Baru 4 dokumen selesai ditelaah.',
        ])->assertRedirect();
        $kpiDoc->refresh();
        $this->assertEquals(40.0, $kpiDoc->achievement_percentage);
        $this->assertSame('negative', $kpiDoc->polarity);
        $this->assertSame('Perlu Perhatian', $kpiDoc->status);

        // 5 / 10 = 50% -> Positif, Dalam Proses
        $this->post(route('kpis.update-progress', $kpiDoc->id), [
            'realization_value' => 5,
            'notes' => 'Mencapai separuh target.',
        ])->assertRedirect();
        $kpiDoc->refresh();
        $this->assertEquals(50.0, $kpiDoc->achievement_percentage);
        $this->assertSame('positive', $kpiDoc->polarity);
        $this->assertSame('Dalam Proses', $kpiDoc->status);

        // 6 / 10 = 60% -> Positif (fix bug sebelumnya yang sempat terbaca Negatif!), Dalam Proses
        $this->post(route('kpis.update-progress', $kpiDoc->id), [
            'realization_value' => 6,
            'notes' => 'Progres naik ke 6 dokumen.',
        ])->assertRedirect();
        $kpiDoc->refresh();
        $this->assertEquals(60.0, $kpiDoc->achievement_percentage);
        $this->assertSame('positive', $kpiDoc->polarity);
        $this->assertSame('Dalam Proses', $kpiDoc->status);
        $this->assertSame('Progres naik ke 6 dokumen.', $kpiDoc->notes);

        // 10 / 10 = 100% -> Positif, Tercapai
        $this->post(route('kpis.update-progress', $kpiDoc->id), [
            'realization_value' => 10,
            'notes' => 'Seluruh 10 dokumen telah selesai.',
        ])->assertRedirect();
        $kpiDoc->refresh();
        $this->assertEquals(100.0, $kpiDoc->achievement_percentage);
        $this->assertSame('positive', $kpiDoc->polarity);
        $this->assertSame('Tercapai', $kpiDoc->status);

        // 5. Halaman /kpis menyertakan relasi kpi_unit lengkap untuk tiap item baru & daftar 5 kpiUnits
        $this->get(route('kpis.index', ['kpi_period_id' => $period->id]))
            ->assertStatus(200)
            ->assertInertia(fn (Assert $page) => $page
                ->where('kpiUnits', function ($units) {
                    $names = collect($units)->pluck('name')->all();
                    return count(array_intersect(['Dokumen', 'Kegiatan', 'Hari', 'Persen', 'Laporan'], $names)) === 5;
                })
                ->where('kpis', function ($items) use ($kpiKegiatan) {
                    $found = collect($items)->firstWhere('id', $kpiKegiatan->id);
                    return $found !== null && ($found['kpi_unit']['name'] ?? null) === 'Kegiatan';
                })
            );
    }

    public function test_internal_incoming_letter_saves_department_and_sender_pic_without_target_or_recipient_pic(): void
    {
        Storage::fake('local');

        $admin = User::factory()->create(['role' => 'super_admin']);
        $deptEa = Department::create(['code' => 'EA', 'name' => 'External Affairs']);
        $letterType = LetterType::firstOrCreate(['code' => 'SD'], ['name' => 'Surat Dinas', 'is_active' => true]);
        $clsBiasa = DocumentClassification::firstOrCreate(['code' => 'BIASA'], ['name' => 'Biasa', 'is_active' => true]);

        $this->actingAs($admin);

        // Simpan Surat Masuk Internal dengan Departemen Asal & PIC Pengirim (tanpa Departemen Tujuan / PIC Penerima)
        $this->post(route('letters.store'), [
            'scope' => 'internal',
            'direction' => 'incoming',
            'letter_number' => '012/EA-BSP/SD/XII/2026',
            'letter_type_id' => $letterType->id,
            'classification_id' => $clsBiasa->id,
            'subject' => 'Laporan Koordinasi Relasi Eksternal',
            'sender_department_id' => $deptEa->id,
            'sender_pic' => 'Manajer EA',
            'letter_date' => '2026-12-15',
            'received_date' => '2026-12-16',
            'confidentiality' => 'Biasa',
            'attachments' => [
                UploadedFile::fake()->create('surat_ea.pdf', 120, 'application/pdf'),
            ],
        ])->assertRedirect(route('letters.internal'));

        $letter = Letter::where('letter_number', '012/EA-BSP/SD/XII/2026')->firstOrFail();
        $this->assertSame($deptEa->id, $letter->sender_department_id);
        $this->assertSame('EA - External Affairs', $letter->sender);
        $this->assertSame('Manajer EA', $letter->sender_pic);
        $this->assertNull($letter->recipient_department_id);
        $this->assertNull($letter->recipient_pic);

        // Pencarian berdasarkan PIC Pengirim berfungsi & prop Inertia memuat sender_pic
        $this->get(route('letters.internal', ['search' => 'Manajer EA']))
            ->assertStatus(200)
            ->assertInertia(fn (Assert $page) => $page
                ->has('letters.data', 1)
                ->where('letters.data.0.sender_pic', 'Manajer EA')
            );

        // Perbarui PIC Pengirim -> terekam pada audit log (old_values vs new_values)
        $this->put(route('letters.update', $letter->id), [
            'scope' => 'internal',
            'direction' => 'incoming',
            'letter_number' => '012/EA-BSP/SD/XII/2026',
            'letter_type_id' => $letterType->id,
            'classification_id' => $clsBiasa->id,
            'subject' => 'Laporan Koordinasi Relasi Eksternal',
            'sender_department_id' => $deptEa->id,
            'sender_pic' => 'TM External Affairs',
            'letter_date' => '2026-12-15',
            'received_date' => '2026-12-16',
            'confidentiality' => 'Biasa',
        ])->assertRedirect();

        $this->assertSame('TM External Affairs', $letter->fresh()->sender_pic);
        $log = ActivityLog::where('action', 'UPDATE_LETTER')->latest('id')->firstOrFail();
        $this->assertSame('Manajer EA', $log->old_values['sender_pic'] ?? null);
        $this->assertSame('TM External Affairs', $log->new_values['sender_pic'] ?? null);
    }

    public function test_internal_outgoing_letter_auto_sets_sender_and_separates_recipient_from_recipient_pic(): void
    {
        Storage::fake('local');

        $admin = User::factory()->create(['role' => 'super_admin']);
        $deptEa = Department::create(['code' => 'EA', 'name' => 'External Affairs']);
        $deptFin = Department::create(['code' => 'FIN', 'name' => 'Finance & ICT']);
        $letterType = LetterType::firstOrCreate(['code' => 'SD'], ['name' => 'Surat Dinas', 'is_active' => true]);
        $clsRahasia = DocumentClassification::firstOrCreate(['code' => 'RAHASIA'], ['name' => 'Rahasia', 'is_active' => true]);

        $this->actingAs($admin);

        // Simpan Surat Keluar Internal TANPA mengisi field sender -> otomatis terisi 'Komisaris PT Bumi Siak Pusako'
        $this->post(route('letters.store'), [
            'scope' => 'internal',
            'direction' => 'outgoing',
            'letter_type_id' => $letterType->id,
            'classification_id' => $clsRahasia->id,
            'subject' => 'Arahan Komisaris Mengenai Efisiensi Anggaran',
            'department_ids' => [$deptEa->id, $deptFin->id],
            'recipient' => 'Robi Junipa, S.T. (Direktur)',
            'recipient_pic' => 'Ega (Sekretaris Direktur)',
            'letter_date' => '2026-12-18',
            'confidentiality' => 'Rahasia',
            'attachments' => [
                UploadedFile::fake()->create('arahan_komisaris.pdf', 140, 'application/pdf'),
            ],
        ])->assertRedirect(route('letters.internal'));

        $letter = Letter::where('subject', 'Arahan Komisaris Mengenai Efisiensi Anggaran')->firstOrFail();
        $this->assertSame('Komisaris PT Bumi Siak Pusako', $letter->sender);
        $this->assertNull($letter->sender_department_id);
        $this->assertNull($letter->sender_pic);
        $this->assertCount(2, $letter->targetDepartments);
        $this->assertSame('Robi Junipa, S.T. (Direktur)', $letter->recipient);
        $this->assertSame('Ega (Sekretaris Direktur)', $letter->recipient_pic);

        // Pencarian berdasarkan PIC Penerima berfungsi & prop Inertia memuat keduanya secara terpisah
        $this->get(route('letters.internal', ['search' => 'Sekretaris Direktur']))
            ->assertStatus(200)
            ->assertInertia(fn (Assert $page) => $page
                ->has('letters.data', 1)
                ->where('letters.data.0.recipient', 'Robi Junipa, S.T. (Direktur)')
                ->where('letters.data.0.recipient_pic', 'Ega (Sekretaris Direktur)')
            );

        // Surat Eksternal Masuk tetap mewajibkan & menyimpan input instansi pengirim luar
        $this->post(route('letters.store'), [
            'scope' => 'external',
            'direction' => 'incoming',
            'letter_number' => 'SKK-888/EXT/XII/2026',
            'letter_type_id' => $letterType->id,
            'subject' => 'Undangan Evaluasi WP&B',
            'sender' => 'SKK Migas Perwakilan Sumbagut',
            'sender_pic' => 'Kepala Divisi Operasi SKK',
            'letter_date' => '2026-12-18',
            'confidentiality' => 'Biasa',
            'attachments' => [
                UploadedFile::fake()->create('skk_undangan.pdf', 100, 'application/pdf'),
            ],
        ])->assertRedirect(route('letters.external'));

        $extLetter = Letter::where('letter_number', 'SKK-888/EXT/XII/2026')->firstOrFail();
        $this->assertSame('SKK Migas Perwakilan Sumbagut', $extLetter->sender);
        $this->assertSame('Kepala Divisi Operasi SKK', $extLetter->sender_pic);
    }
}
