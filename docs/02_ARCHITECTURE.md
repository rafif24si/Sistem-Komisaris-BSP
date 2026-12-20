# Technical Architecture — SIAK (Laravel + Laragon + Inertia React)

## 1. Tech Stack Resmi (Terkunci)
- **Local Environment:** Laragon (PHP 8.3+, MySQL 8.0, Apache/Nginx, Node.js), Zona Waktu `Asia/Jakarta` (WIB).
- **Backend Framework:** Laravel 13 (`^13.17`).
- **Frontend Bridge:** Inertia.js (`@inertiajs/react`).
- **UI Library:** React.js + Tailwind CSS v3 + Lucide React (Ikon) + Komponen Grafik SVG/CSS Kustom.
- **PDF Generator:** `barryvdh/laravel-dompdf` (`^3.1`, untuk cetak e-Notulen, Lembar Disposisi Resmi, Report Summary KPI, dan E-Book Panduan Sistem).
- **Autentikasi:** Stack Inertia React + Verifikasi **Cloudflare Turnstile** (`@marsidev/react-turnstile`) + Relasi Sinkronisasi 2 Arah `users` <-> `employees`.

## 2. Struktur Direktori Utama
- `app/Models/`: 25 Model Eloquent dengan `SoftDeletes` dan cast tanggal `'date:Y-m-d'` (mencakup `LetterType`, `KpiUnit`, `DocumentClassification`, `DocumentStatus`, `FileAttachment`, serta relasi `Letter::targetDepartments()` via `letter_departments` dan relasi polimorfik `attachments()` pada `Letter`, `Disposition`, `Meeting`, `MasterDocument`, dan `Kpi`).
- `app/Http/Controllers/`: Pengatur logika bisnis untuk seluruh modul operasional, `AttachmentController` (unduh, pratinjau *inline*, hapus berkas multi-lampiran dengan otorisasi RBAC + isolasi departemen), 14 controller Data Master (termasuk `DocumentStatusController`), `UserController` (transaksi satu pintu akun + RBAC + PJS), `GuideController`, dan `DashboardController` (agregasi zero-mismatch).
- `app/Http/Requests/`: FormRequest untuk validasi input adaptif (termasuk `LetterRequest` per arah surat, `DispositionRequest`, `MeetingRequest`, `MeetingMinutesRequest`, `PastMeetingArchiveRequest`, `KpiRequest`, `MasterDocumentRequest`, `UserRequest`, dan 4 Request Data Master baru termasuk `DocumentStatusRequest`).
- `app/Mail/`: `MeetingInvitationMail.php` & `MeetingUpdatedMail.php` dengan lampiran undangan fisik dan token RSVP per peserta.
- `app/Services/`:
  - `AttachmentService.php`: Layanan terpusat *Multiple File Upload* di `storage/app/private/`, validasi MIME aktual & pemblokiran ekstensi eksekusi berbahaya (`.php`, `.phtml`, `.exe`, `.bat`, `.sh`, `.js`, `.svg`, dll.), *double-extension protection*, unduhan aman, dan pratinjau *inline* (`X-Content-Type-Options: nosniff`).
  - `DocumentNumberService.php`: Penomoran otomatis `KOM-BSP`, `LHA-KOM`, dan nomor Dokumen Master SOP.
  - `ActivityLogger.php`, `MeetingMailService.php`, dan `NotificationService.php`.
- `resources/js/Components/Common/`:
  - `FilterBar.jsx`, `ActionButtons.jsx`, `DataTable.jsx`
  - `MultiFileUpload.jsx`: Komponen seragam untuk pemilihan multi-file, daftar lampiran tersimpan, dan penandaan hapus berkas saat edit.
  - `AttachmentList.jsx`: Daftar lampiran terpadu lengkap dengan tombol **Pratinjau** (PDF/gambar) dan **Unduh** terproteksi.
- `resources/js/Components/MasterData/MasterTabNav.jsx`: Navigasi 4 grup tab Data Master terpadu.
- `resources/js/Components/Users/UserAccessPanel.jsx`: Panel Matriks CRUD 9 Modul + PJS satu pintu di dalam `UserModal.jsx`.
- `resources/js/Utils/`: `dateHelper.js` (WIB `getTodayLocalDate` & `formatDate` anti-geser UTC) dan `kpiHelper.js` (perhitungan persentase, polaritas, dan status KPI otomatis).
- `resources/views/pdf/`: 4 template cetak PDF berstandar SIAK (`notulen.blade.php`, `disposition.blade.php`, `kpi_summary.blade.php`, `guide.blade.php`) dengan blok TTD seragam tanpa `Komisaris` di atas `PT Bumi Siak Pusako` serta guard `User::resolveFormalSignerName()` (default **`H. Heriyanto, S.H`**).

## 3. Pola Alur Data & Keamanan File (OWASP)
1. **Penyimpanan Privat Multi-File (`AttachmentService`):**
   - Seluruh berkas dari modul Surat, Disposisi, Rapat/e-Notulen, KPI, dan Dokumen Master disimpan di `storage/app/private/` dengan tabel polimorfik `file_attachments`, sekaligus tetap *backward-compatible* menyinkronkan kolom path lama (`file_path`, `attachment_path`, `minutes_attachment_path`, `evidence_path`).
   - Akses unduh (`GET /attachments/{attachment}/download`) dan pratinjau (`GET /attachments/{attachment}/preview`) wajib melewati `AttachmentController::authorizeRead()` yang memeriksa izin modul, isolasi `department_only`, kerahasiaan dokumen/rapat, dan mencatat `DOWNLOAD_ATTACHMENT` ke `activity_logs`.
2. **Transaksi Satu Pintu Pengguna & Hak Akses:**
   - `UserController::store()` dan `update()` mengeksekusi penyimpanan akun `users`, sinkronisasi 2 arah `employees`, penyimpanan `user_permissions`, serta status PJS di dalam satu `DB::transaction()`.
3. **Agregasi Dashboard Tanpa Selisih (Zero-Mismatch):**
   - `DashboardController::index()` membangun metrik 8 kontainer dan 4 himpunan distribusi departemen (`all`, `incoming`, `outgoing`, `cc`) dari satu koleksi query surat terfilter (`letter_date`, bulan, departemen), memetakan setiap surat tepat ke 1 kelompok departemen (atau `Eksternal / Lainnya`), sehingga jumlah rincian donat selalu 100% sama dengan total kartu atas.
4. **Modularitas React:** Seluruh komponen `.jsx` di `resources/js/` dijaga maksimal **250 baris kode** dan mematuhi React *Rules of Hooks*.
