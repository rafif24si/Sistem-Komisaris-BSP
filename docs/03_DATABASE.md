# Database Schema - SIAK (Sistem Informasi Administrasi Komisaris) PT BSP (MySQL Laragon)

*Catatan Penting: Seluruh tabel utama di bawah ini wajib menyertakan `$table->timestamps();` dan `$table->softDeletes();` (kecuali `activity_logs`, `notifications`, dan tabel pivot operasional).*

## 1. Tabel `departments` (Master Unit Kerja / Departemen PT BSP)
- `id`: bigint unsigned, PK
- `code`: varchar(20), unique (Contoh: `KOMISARIS`, `KOMITE_AUDIT`, `SPI`, `QHSE`, `FIN&ICT`, `HCM`, `SCM`, `OPS`, `CORSEC`)
- `name`: varchar(255)
- `timestamps` & `softDeletes`

## 2. Tabel `users` (Akun Kredensial Pengguna Sistem)
- `id`: bigint unsigned, PK
- `employee_id`: foreignId (`employees.id`), nullable (Relasi 1-ke-1 ke `employees` untuk sinkronisasi 2 arah profil, email, departemen, dan jabatan)
- `department_id`: foreignId (`departments.id`), nullable
- `name`: varchar(255) (Default akun Super Admin: `Super Admin`; penandatangan formal PDF default via `User::resolveFormalSignerName()`: `H. Heriyanto, S.H`)
- `email`: varchar(255), unique
- `role`: varchar(50), default: 'auditor' *(Merujuk pada `master_roles.code`)*
- `password`: varchar(255)
- `is_pjs`: boolean, default: false
- `pjs_role`: varchar(50), nullable
- `pjs_start_date`: date (`date:Y-m-d`), nullable
- `pjs_end_date`: date (`date:Y-m-d`), nullable
- `has_custom_permissions`: boolean, default: false
- `timestamps` & `softDeletes`

## 3. Tabel `master_documents` (Dokumen Master SOP, Format Surat & Pedoman)
- `id`: bigint unsigned, PK
- `document_number`: varchar(100), unique (Contoh: `KOM-BSP/SOP/001`)
- `title`: varchar(255)
- `department_id`: foreignId (`departments.id`), nullable
- `document_type_id`: foreignId (`document_types.id`)
- `version`: varchar(10), default: '01' (Auto-versioning: `01`, `02`, `03`)
- `effective_date`: date (`date:Y-m-d`)
- `expired_date`: date (`date:Y-m-d`), nullable (Otomatis retensi 3 tahun)
- `control_status`: varchar(50), default: 'TERKENDALI' *(Sinkron dengan `document_statuses.code`; ditampilkan di UI sebagai `Berlaku`, `Tidak Berlaku`, atau status kustom)*
- `document_status_id`: foreignId (`document_statuses.id`), nullable
- `confidentiality`: varchar(50), default: 'Biasa' *(Dinamis dari `document_classifications`: `Biasa`, `Rahasia`)*
- `classification_id`: foreignId (`document_classifications.id`), nullable
- `file_path`: varchar(255) *(Sinkron dengan berkas pertama pada `file_attachments`)*
- `created_by`: foreignId (`users.id`)
- `timestamps` & `softDeletes`

## 4. Tabel `letters` (Surat Internal Komisaris, Eksternal & Tembusan)
- `id`: bigint unsigned, PK
- `agenda_number`: varchar(100), nullable
- `letter_number`: varchar(100), unique (Auto-generated `KOM-BSP` / `LHA-KOM` untuk surat keluar; manual untuk masuk/tembusan)
- `scope`: enum('internal', 'external')
- `direction`: enum('incoming', 'outgoing', 'cc')
- `letter_type_code`: varchar(30), nullable *(Dinamis dari `letter_types.code`)*
- `letter_type_id`: foreignId (`letter_types.id`), nullable
- `subject`: varchar(255)
- `sender`: varchar(255) *(Otomatis `Komisaris PT Bumi Siak Pusako` untuk seluruh Surat Keluar Internal & Eksternal; Instansi Pengirim untuk Surat Masuk/Tembusan Eksternal)*
- `sender_department_id`: foreignId (`departments.id`), nullable *(Departemen Asal untuk Surat Masuk & Tembusan Internal)*
- `sender_pic`: varchar(150), nullable *(PIC Pengirim untuk Surat Masuk & Tembusan, mis. Manajer EA / Kepala Dinas)*
- `recipient_institution`: varchar(255), nullable *(Instansi Tujuan khusus Surat Keluar Eksternal, mis. Pemerintah Kabupaten Siak)*
- `recipient`: varchar(255) *(Tujuan Surat resmi Kepada Yth. untuk Surat Keluar, atau Pejabat Tujuan pada Surat Tembusan)*
- `recipient_pic`: varchar(150), nullable *(PIC Penerima fisik surat di lapangan untuk Surat Keluar Internal & Eksternal)*
- `recipient_department_id`: foreignId (`departments.id`), nullable *(Departemen Tujuan untuk Surat Keluar Internal & Tujuan Asli Surat Tembusan; `null` untuk Surat Keluar Eksternal)*
- `letter_date`: date (`date:Y-m-d`) — **Acuan utama Filter Tahun & Statistik Dashboard**
- `received_date`: date (`date:Y-m-d`), nullable
- `confidentiality`: varchar(50), default: 'Biasa' *(Dinamis dari `document_classifications`: `Biasa`, `Rahasia`)*
- `classification_id`: foreignId (`document_classifications.id`), nullable
- `approval_status`: enum('draft', 'pending_approval', 'approved', 'rejected'), default: 'approved'
- `approved_by`: foreignId (`users.id`), nullable
- `approval_notes`: text, nullable
- `file_path`: varchar(255), nullable *(Sinkron dengan berkas pertama pada `file_attachments`)*
- `followup_status`: enum('not_required', 'pending', 'in_progress', 'completed'), default: 'not_required'
- `followup_notes`: text, nullable
- `followup_due_date`: date (`date:Y-m-d`), nullable
- `created_by`: foreignId (`users.id`)
- `timestamps` & `softDeletes`

## 5. Tabel Pivot `letter_departments` (Multi-Choice Departemen Tujuan Surat Keluar — Gelombang 9)
- `id`: bigint unsigned, PK
- `letter_id`: foreignId (`letters.id`), onDelete cascade
- `department_id`: foreignId (`departments.id`), onDelete cascade
- `unique(['letter_id', 'department_id'])`
- `timestamps`

## 6. Tabel `dispositions` (Lembar Disposisi Digital)
- `id`: bigint unsigned, PK
- `letter_id`: foreignId (`letters.id`), onDelete cascade
- `from_user_id`: foreignId (`users.id`)
- `to_user_id`: foreignId (`users.id`), nullable
- `urgency`: enum('Biasa', 'Segera'), default: 'Biasa' *(Label UI: `Sifat Perintah` — Hanya `Biasa` dan `Segera`)*
- `instruction`: varchar(100) *(Dinamis dari `disposition_instructions`)*
- `notes`: text, nullable *(Catatan Tambahan)*
- `due_date`: date (`date:Y-m-d`)
- `status`: enum('pending', 'in_progress', 'completed'), default: 'pending'
- `completion_notes`: text, nullable
- `attachment_path`: varchar(255), nullable *(Berkas fisik lembar disposisi bertanda tangan; multi-file tersimpan di `file_attachments`)*
- `completed_at`: timestamp, nullable
- `timestamps` & `softDeletes`

## 7. Tabel `meetings` (Manajemen Rapat & Repositori e-Notulen Terpadu)
- `id`: bigint unsigned, PK
- `title`: varchar(255)
- `sub_agenda`: varchar(255), nullable
- `letter_number`: varchar(100), nullable
- `meeting_type`: varchar(255) *(Dinamis dari `meeting_types`)*
- `meeting_mode`: enum('Offline', 'Online'), default: 'Offline'
- `platform`: varchar(255), nullable, default: 'Tatap Muka'
- `meeting_date_start`: date (`date:Y-m-d`) *(Label UI: `Tanggal Rapat`)*
- `meeting_date_end`: date (`date:Y-m-d`), nullable
- `start_time`: time, nullable
- `end_time`: time, nullable
- `location`: varchar(255), nullable
- `invitees`: json, nullable
- `discussion_points`: longText, nullable
- `decisions`: longText, nullable
- `minutes_attendees`, `minutes_basis`, `minutes_opening`, `minutes_directions`, `minutes_responses`, `minutes_decisions`: longText, nullable *(Opsional / Arsip Teks Lama)*
- `minutes_point_titles`: json, nullable
- `additional_minutes_points`: json, nullable
- `confidentiality`: varchar(50), default: 'Umum' *(Label UI: `Sifat Rapat` — Hanya `Umum` dan `Terbatas`)*
- `status`: enum('Terjadwal', 'Selesai', 'Dibatalkan'), default: 'Terjadwal'
- `attachment_path`: varchar(255), nullable *(Lampiran undangan/materi rapat)*
- `is_past_archive`: boolean, default: false
- `minutes_attachment_path`: varchar(255), nullable *(Sinkron dengan berkas pertama notulen pada `file_attachments`)*
- `created_by`: foreignId (`users.id`)
- `timestamps` & `softDeletes`

## 8. Tabel `activity_logs` (Audit Trail Sistem)
- `id`: bigint unsigned, PK
- `user_id`: foreignId (`users.id`), nullable
- `action`: varchar(100)
- `description`: text
- `old_values`: json, nullable
- `new_values`: json, nullable
- `ip_address`: varchar(45), nullable
- `created_at`: timestamp

## 9. Tabel `kpis` (Target & Capaian Kinerja KPI Komisaris)
- `id`: bigint unsigned, PK
- `title`: varchar(255)
- `category`: varchar(255) *(Dinamis dari `kpi_categories`)*
- `target_value`: decimal(8,2)
- `realization_value`: decimal(8,2)
- `unit`: varchar(50), default: '%' *(Disinkronkan dari `kpi_units`)*
- `kpi_unit_id`: foreignId (`kpi_units.id`), nullable *(Relasi ke Master Satuan Ukur KPI)*
- `kpi_period_id`: foreignId (`kpi_periods.id`)
- `polarity`: enum('positive', 'negative'), default: 'negative' *(Dihitung otomatis: `negative` jika capaian `< 50%`, `positive` jika capaian `>= 50%`)*
- `status`: enum('Tercapai', 'Dalam Proses', 'Perlu Perhatian', 'Belum Tercapai'), default: 'Belum Tercapai' *(Otomatis mengikuti persentase: `0%` Belum Tercapai, `>0% & <50%` Perlu Perhatian, `>=50% & <100%` Dalam Proses, `>=100%` Tercapai)*
- `notes`: text, nullable *(Catatan Evaluasi manual)*
- `evidence_path`: varchar(255), nullable *(Multi-bukti tersimpan di `file_attachments`)*
- `order_index`: int, default: 0
- `created_by`: foreignId (`users.id`), nullable
- `updated_by`: foreignId (`users.id`), nullable
- `timestamps` & `softDeletes`

## 10. Tabel `file_attachments` (Lampiran Multi-File Polimorfik Global — Gelombang 9)
- `id`: bigint unsigned, PK
- `attachable_type`: varchar(255) (`App\Models\Letter`, `Disposition`, `Meeting`, `MasterDocument`, `Kpi`)
- `attachable_id`: bigint unsigned
- `original_name`: varchar(255)
- `stored_path`: varchar(500) *(Tersimpan di `storage/app/private/`)*
- `mime_type`: varchar(150), nullable
- `file_size`: bigint unsigned, default: 0
- `uploaded_by`: foreignId (`users.id`), nullable
- Index: `['attachable_type', 'attachable_id']`
- `timestamps` & `softDeletes`

## 11. Tabel Hak Akses Dinamis (`permissions` & `user_permissions`)
- `permissions`: `id`, `name` (unique), `label`, `module`, `timestamps`
- `user_permissions`: `id`, `user_id` (`users.id`), `permission_id` (`permissions.id`), `timestamps`

## 12. Tabel Data Master Lainnya (14 Tabel Master dalam 4 Grup Bertab)
- **Grup 1 — Departemen & Pegawai:**
  - `departments` (lihat #1)
  - `employees`: `id`, `name`, `email` (unique), `department_id` (FK), `position`, `timestamps`, `softDeletes`
  - `master_roles`: `id`, `code` (unique), `name` (unique), `description`, `access_scope` (`internal` / `department_only`), `is_system`, `is_active`, `order_index`, `timestamps`, `softDeletes`
- **Grup 2 — Persuratan & Dokumen:**
  - `letter_types` *(Gelombang 9)*: `id`, `code` (unique), `name` (unique), `description`, `is_active`, `timestamps`, `softDeletes`
  - `document_types`: `id`, `code` (unique), `name`, `is_active`, `timestamps`, `softDeletes`
  - `document_statuses` *(Final Polish)*: `id`, `code` (unique), `name` (unique — seed awal: `Berlaku` [`TERKENDALI`], `Tidak Berlaku` [`KADALUARSA`]), `is_system`, `is_active`, `timestamps`, `softDeletes`
  - `document_classifications` *(Gelombang 9)*: `id`, `code` (unique), `name` (unique — seed awal: `Biasa`, `Rahasia`), `is_active`, `timestamps`, `softDeletes`
  - `disposition_instructions`: `id`, `name` (unique), `description`, `order_index`, `is_active`, `timestamps`, `softDeletes`
- **Grup 3 — Rapat:**
  - `meeting_types`: `id`, `name` (unique), `description`, `timestamps`, `softDeletes`
  - `meeting_rooms`: `id`, `name` (unique), `capacity`, `created_by`, `updated_by`, `timestamps`, `softDeletes`
  - `meeting_platforms`: `id`, `name` (unique), `is_active`, `timestamps`, `softDeletes`
- **Grup 4 — KPI:**
  - `kpi_categories`: `id`, `name` (unique), `description`, `is_active`, `created_by`, `updated_by`, `timestamps`, `softDeletes`
  - `kpi_periods`: `id`, `year` (unique), `is_active`, `timestamps`, `softDeletes`
  - `kpi_units` *(Gelombang 9+)*: `id`, `name` (unique — seed awal: `Dokumen`, `Kegiatan`, `Hari`, `Persen`, `Laporan`), `symbol`, `is_active`, `timestamps`, `softDeletes`

## 13. Tabel Pendukung Operasional Lainnya
- `disposition_recipients`: `id`, `disposition_id` (FK), `user_id` (FK), `status`, `completion_notes`, `completed_at`, `timestamps`
- `meeting_attendances`: `id`, `meeting_id` (FK), `email`, `name`, `status` (`pending`/`attending`/`declined`), `decline_reason`, `token` (unique), `responded_at`, `timestamps`
- `notifications`: `id` (uuid PK), `type`, `notifiable_type`, `notifiable_id`, `data`, `read_at`, `timestamps`
