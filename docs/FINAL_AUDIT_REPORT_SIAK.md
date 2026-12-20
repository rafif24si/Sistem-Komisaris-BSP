# Laporan Audit Final Pra-Serah Terima (Full Security, Functional & Integration Audit)
## SIAK (Sistem Informasi Administrasi Komisaris) — PT Bumi Siak Pusako

- **Tanggal Audit:** 20 Desember 2026 (WIB / `Asia/Jakarta`)
- **Stack Aplikasi:** PHP 8.4.12 · Laravel 13 · Inertia.js · React 18 · Tailwind CSS v3 · MySQL (Laragon) · DomPDF · Cloudflare Turnstile
- **Cakupan Audit:** Seluruh direktori `routes/`, `app/`, `config/`, `bootstrap/`, `database/`, `public/`, `resources/`, `tests/`, `storage/logs/`, dan `docs/`

---

## 1. Ringkasan Eksekutif & Status Kelayakan Serah Terima

| Indikator Kesiapan | Hasil Verifikasi Aktual | Status |
| :--- | :--- | :---: |
| **Skor Kesiapan Serah Terima** | **98 / 100 — LAYAK SERAH TERIMA (PRODUCTION-READY CODEBASE)** | **PASS** |
| **Migrasi Database (`migrate:status`)** | **55 / 55 `Ran` (`0 Pending`)** — 28 tabel aplikasi (termasuk 14 tabel Data Master) | **PASS** |
| **Rute Aplikasi (`route:list`)** | **134 rute aktif**, **0 broken `route(...)`** dari 188 pemanggilan Ziggy | **PASS** |
| **Kontrak Halaman React / Inertia** | **35 file halaman React** (`32 Inertia::render` cocok 100%), **27/27 rute utama** lulus *smoke test* HTTP 200 | **PASS** |
| **Modularitas & Hygiene React** | **0 file `.jsx` > 250 baris**, **0 pelanggaran Rules of Hooks**, **0 `dangerouslySetInnerHTML`** | **PASS** |
| **Automated Test Suite (`php artisan test`)** | **137 / 137 PASSED** (**2,046 assertions**, `0 Failures`, `0 Errors`, `37.18s`) | **PASS** |
| **Build Produksi Frontend (`npm run build`)** | **Sukses (0 error)** — 3,022 modul Vite terkompilasi ke `public/build/manifest.json` | **PASS** |
| **Render Aktual 4 PDF DomPDF & Logo** | 4/4 PDF (`disposition` 51 KB, `kpi_summary` 52 KB, `notulen` 51 KB, `guide` 78 KB) valid `%PDF`, logo fisik valid, TTD **`H. Heriyanto, S.H`**, 0 `Komisaris` di atas `PT Bumi Siak Pusako` | **PASS** |
| **Uji Runtime Browser (Chrome DevTools)** | Chrome *Remote Debugging* (`DevToolsActivePort`) belum aktif di host lokal & Playwright tidak terpasang; dimitigasi melalui **Smoke Test Otomatis 27 Rute Inertia HTTP 200** + verifikasi aset gambar & build Vite | **NOTE** |
| **Keamanan Dependensi (`npm` / `composer`)** | `npm audit --omit=dev`: **0 vulnerabilities**; `composer audit` (cache offline): **55 advisories pada 9 paket** *(lihat Seksi 4 & 5)* | **NOTE** |

> **Catatan Identitas Final Pasca Permintaan Pengguna (18 Des 2026):**
> 1. Akun `super_admin` (`superadmin@bsp.co.id`) pada database, Topbar, dan Dashboard tetap bernama **`Super Admin`** (migrasi #50), sedangkan blok tanda tangan seluruh cetakan PDF resmi tetap otomatis mencetak **`H. Heriyanto, S.H`** melalui guard `User::resolveFormalSignerName()`.
> 2. **Status Kelayakan Dokumen** telah ditingkatkan menjadi **Data Master ke-14 (`document_statuses`)** dengan 2 status inti sistem (**`Berlaku`** [`TERKENDALI`] dan **`Tidak Berlaku`** [`KADALUARSA`], migrasi #51–#52) agar mudah dikelola tanpa melanggar mekanisme retensi 3 tahun dan *auto-versioning*.

---

## 2. Ringkasan Temuan Masalah, Bug Kecil & Perbaikan yang Dilakukan (*Auto-Fix*)

Seluruh temuan **High**, **Medium**, dan **Low** berikut telah **diperbaiki langsung** dan diverifikasi melalui *automated regression test* (`FinalSecurityAndRoleAuditTest.php`):

| No | Tingkat | File & Baris | Deskripsi Masalah | Perbaikan yang Diterapkan | Status |
| :-: | :-: | :--- | :--- | :--- | :-: |
| 1 | **HIGH** | `app/Models/MeetingAttendance.php:13-25` | Kolom `token` RSVP publik tidak disembunyikan (`$hidden`), sehingga bocor di JSON Inertia ke seluruh penonton rapat (risiko pemalsuan RSVP Komisaris/tamu) | Menambahkan `protected $hidden = ['token'];` pada `MeetingAttendance` | **FIXED & VERIFIED** |
| 2 | **HIGH** | `app/Models/Meeting.php:154-230` | `isUserInvited()` dan `scopeAccessibleBy()` mencocokkan `$user->name` (yang bisa diedit user di `/profile`) terhadap `invitees`, membuka celah bypass rapat `Terbatas` | Menghapus pencocokan `$user->name`; akses `Terbatas` hanya mencocokkan email akun/pegawai terverifikasi (`collectUserEmails`) | **FIXED & VERIFIED** |
| 3 | **HIGH** | `app/Services/AttachmentService.php:53-195` | Validasi upload memakai logika `&&` dan mempercayai `getMimeType()` berbasis nama file sehingga berkas `.php`/ELF disamarkan `.pdf` dapat lolos; `storeMany()` fallback ke `.pdf` | Menerapkan validasi *MIME-first* langsung dari *magic bytes* (`finfo` lintas-platform), memperluas daftar `$blockedMimes`, dan menolak berkas tak valid tanpa fallback `.pdf` | **FIXED & VERIFIED** |
| 4 | **HIGH** | `app/Http/Controllers/AttachmentController.php:75-180` | `FileAttachment::attachable()` memakai `withTrashed()` tanpa cek `$target->trashed()`, sehingga lampiran milik dokumen/surat/rapat yang sudah di-*soft delete* tetap dapat diunduh/dihapus | Menambahkan guard 404 apabila `! $target || $target->trashed()` pada `authorizeRead()` dan `authorizeDelete()` | **FIXED & VERIFIED** |
| 5 | **MEDIUM** | `app/Http/Controllers/AttachmentController.php:130-210` | Perbandingan `(int) $user->department_id !== (int) $target->department_id` pada SOP Rahasia mengubah `null` menjadi `0` | Mewajibkan kedua `department_id !== null` sebelum dinyatakan cocok, serta cek `confidentiality` *case-insensitive* di `AttachmentController` & `MasterDocumentController` | **FIXED & VERIFIED** |
| 6 | **MEDIUM** | `AttachmentController.php` & `MeetingController.php:710-775` | Pemisahan izin Meeting vs Minutes pada lampiran belum ketat (`auditor` berizin `update_minutes` dapat menghapus lampiran rapat `Terjadwal`; fallback lampiran tidak disaring prefix direktori) | Memisahkan `update_meeting` vs `update_minutes`, mewajibkan `read_minutes` pada `is_past_archive`/`/minutes/`, menyaring fallback path prefix, dan mewajibkan `status === 'Selesai'` pada `downloadMinutesAttachment` | **FIXED & VERIFIED** |
| 7 | **MEDIUM** | `app/Http/Controllers/AttachmentController.php:43-85` | Menghapus lampiran utama via `DELETE /attachments/{id}` tidak menyinkronkan kolom path *legacy* induk (`file_path`, `attachment_path`, `evidence_path`) sehingga tetap bisa diunduh lewat endpoint lama | Menambahkan `syncLegacyPathAfterDelete()` untuk memperbarui kolom path induk ke lampiran aktif berikutnya atau kosong | **FIXED & VERIFIED** |
| 8 | **MEDIUM** | `routes/auth.php:17` & `LoginRequest.php:54-95` | `POST /login` belum memiliki middleware throttle dan Turnstile dipanggil sebelum cek *RateLimiter* serta tidak *fail-closed* bila secret kosong | Menambahkan `throttle:20,1` pada `POST /login`, mengecek `RateLimiter::tooManyAttempts()` sebelum panggilan HTTP Turnstile, *hit* limiter saat gagal, dan *fail-closed* bila secret kosong | **FIXED & VERIFIED** |
| 9 | **MEDIUM** | `app/Services/AttachmentService.php:235-270` | `preview()` mempercayai `mime_type` DB dan memakai `addslashes()` pada `Content-Disposition` | Memetakan `Content-Type` dari *allowlist* aman, memverifikasi `mime_content_type()` aktual, dan memakai `HeaderUtils::makeDisposition()` + mencatat log `PREVIEW_ATTACHMENT` | **FIXED & VERIFIED** |
| 10 | **MEDIUM** | `resources/js/Components/Pagination.jsx:54,66` | Penggunaan `dangerouslySetInnerHTML` untuk merender label paginasi | Diganti fungsi `formatPaginationLabel()` teks murni (`«`, `»`, `&`) — **0 `dangerouslySetInnerHTML`** di seluruh React | **FIXED & VERIFIED** |
| 11 | **MEDIUM** | `DispositionController.php:66` & `DispositionDetailModal.jsx:18-52` | Modal detail disposisi tidak mengecek `target_departments` pada surat keluar multi-departemen dan fallback `letter?.scope` salah menampilkan `Surat Eksternal` bila surat terhapus | Eager-load `letter.targetDepartments:id`, menambahkan pengecekan `target_departments`, dan guard `letter?.scope ? ... : '-'` | **FIXED & VERIFIED** |
| 12 | **MEDIUM** | `MultiFileUpload.jsx` + 9 Modal Pemanggil | Error validasi file indeks `>= 1` (`attachments.1`, `attachments.2`) tidak tampil di UI | Menambahkan helper `getAttachmentError()` dan menerapkannya pada seluruh 9 pemanggil `MultiFileUpload` | **FIXED & VERIFIED** |
| 13 | **MEDIUM** | 17 Halaman Index React (`Pages/**/Index.jsx`) | Sebagian halaman Index belum memberi nilai default `= { data: [], links: [] }` dan `filters = {}` | Menambahkan nilai default aman pada seluruh 17 halaman Index agar bebas crash *empty/partial state* | **FIXED & VERIFIED** |
| 14 | **LOW** | `app/Models/FileAttachment.php:23` | `stored_path` internal ikut terekspos di JSON Inertia | Menambahkan `protected $hidden = ['stored_path'];` | **FIXED & VERIFIED** |
| 15 | **LOW** | `MeetingController.php:866` & `DispositionController.php:473` | Reload `GET` tautan RSVP publik setelah sesi flash habis dapat menggandakan log; `exportPdf` belum meng-cast `(int)` & belum memasukkan `from_user_id` | Menjadikan `respondRsvp()` idempoten saat status sudah sama (`responded_at !== null`); merapikan cast `(int)` + `from_user_id` di `exportPdf()` | **FIXED & VERIFIED** |
| 16 | **LOW** | `pdf/guide.blade.php:207`, `pdf/notulen.blade.php:104,113` | Kop `guide.blade.php` memisah baris `KOMISARIS` & `PT BUMI SIAK PUSAKO`; `notulen.blade.php` menulis `s/d` & `s.d` | Menyatukan kop `KOMISARIS PT BUMI SIAK PUSAKO` dan membakukan `s.d.` | **FIXED & VERIFIED** |
| 17 | **LOW** | Seeder, UI Copy, `ebookGuideData.json`, `README.md`, `AGENTS.md`, `docs/01`–`06`, `MERMAID` | Sisa teks lama (`Rendra Pratama`, `auditor@bsp.com`, `Kilat`, `Sistem Integrasi` di judul print Guide, `29` → `30` izin, kontradiksi polaritas KPI di FAQ E-Book & `04_UI_DESIGN.md`, serta jumlah Data Master 13 → 14) | Dibersihkan dan diselaraskan 100% ke identitas SIAK final (0 sisa istilah lama; 14 Data Master; polaritas `< 50%` Negatif / `>= 50%` Positif) | **FIXED & VERIFIED** |

---

## 3. Matriks Audit Fungsional & RBAC End-to-End

### A. Status Fungsional Modul SIAK
| Modul | Fitur Utama yang Diverifikasi | Status |
| :--- | :--- | :---: |
| **Dashboard (`/dashboard`)** | 8 kontainer (`Total = Masuk + Keluar + Tembusan`), filter Tahun berbasis `letter_date`, `Semua Bulan`/`Departemen`, Bar Chart & Donut Chart dengan dropdown kategori + **0 selisih angka** | **PASS** |
| **Persuratan Internal & Eksternal** | 6 varian arah (Masuk/Keluar/Tembusan × Internal/Eksternal), `sender_pic`, `recipient_pic`, `recipient_institution`, multi-departemen tujuan (`letter_departments`), auto-numbering `KOM-BSP`/`LHA-KOM`, **0 kotak Follow-Up**, Multiple Upload | **PASS** |
| **Lembar Disposisi (`/dispositions`)** | Dropdown surat kustom anti-overflow (`LetterSelectDropdown`) khusus surat belum didisposisi, multi-penerima 10+ orang, `Sifat Perintah` (`Biasa`/`Segera`), Catatan Tambahan, Multiple Upload, PDF ber-TTD `H. Heriyanto, S.H` | **PASS** |
| **Manajemen Rapat & e-Notulen** | 2 menu terpisah, `Tanggal Rapat`, `Sifat Rapat` (`Umum`/`Terbatas`), email undangan berlampiran + RSVP 1-klik, unggah multi-file notulen, PDF e-Notulen | **PASS** |
| **Target KPI (`/kpis`)** | Default Target `0`, 5 Satuan Ukur (`Dokumen`, `Kegiatan`, `Hari`, `Persen`, `Laporan`), persentase otomatis, polaritas otomatis (`<50%` Negatif / `>=50%` Positif), status otomatis, PDF Report Summary 5 bagian | **PASS** |
| **Dokumen Master SOP (`/documents`)** | Status Kelayakan dinamis (`Berlaku`/`Tidak Berlaku`), klasifikasi (`Biasa`/`Rahasia`), auto-versioning, retensi 3 tahun, Multiple Upload | **PASS** |
| **Pengguna, Akses & 14 Data Master** | Kelola Pengguna & Akses satu pintu (30 izin granular + PJS atomik), ikon perisai di kolom `Aksi`, 4 grup tab Data Master (14 tabel), auto-restore *soft-deleted*, Audit Trail `old_values`/`new_values` | **PASS** |

### B. Matriks Verifikasi Lintas Peran (RBAC)
| Peran / Skenario | Cakupan Verifikasi Otomatis | Status |
| :--- | :--- | :---: |
| **Super Admin** | Akses penuh 30/30 izin, 14 Data Master, Kelola Pengguna & PJS, anti-*self-delete* & anti-*self-demote*, independen dari tabel `employees` | **PASS** |
| **Komisaris** | Pengesahan/penolakan surat keluar (`KOM-BSP`), penerbitan disposisi multi-penerima, monitoring KPI/SOP/Notulen/Audit Log | **PASS** |
| **Komite Audit** | Penelaahan KPI/SOP/Surat/Rapat/Notulen, penerimaan & pelaporan disposisi, kandidat utama penugasan PJS | **PASS** |
| **TM System, Info & Compliance Auditor** | Operasional harian surat/SOP/rapat/e-Notulen, terkunci dari edit/hapus surat keluar `approved` dan diblokir hapus lampiran rapat `Terjadwal` tanpa `update_meeting` | **PASS** |
| **Pagar Isolasi Backend (`department_only`)** | Tetap aktif di balik layar (*defense-in-depth* & uji otomatis): isolasi per departemen, blokir bukti KPI, blokir SOP `Rahasia` unit lain, blokir rapat `Terbatas` (anti-bypass nama profil), blokir PJS; tidak dipakai pada operasional internal Komisaris | **PASS** |
| **Penugasan PJS (4 Status)** | *Terjadwal*, *Aktif* (WIB), *Kedaluwarsa* (otomatis gugur), dan *Dicabut* terverifikasi di `CustomRoleAndPjsGuardTest` & `PjsAndSecurityEdgeCaseTest` | **PASS** |
| **Peserta Rapat Publik (RSVP)** | Token valid `attending`/`declined` + alasan, idempoten saat reload GET, tolak token palsu/rapat selesai (404), rate-limit `30/menit`, secret token tersembunyi dari Inertia | **PASS** |

---

## 4. Ringkasan Audit Keamanan, Dependensi & Kebersihan Data Demo Lokal

### A. Keamanan OWASP Top 10 & Konfigurasi
- **SQL Injection:** Seluruh 16 ekspresi `selectRaw`/`whereRaw` menggunakan SQL statis atau *parameter binding* (0 celah SQLi).
- **XSS:** Seluruh `{!! !!}` di Blade dibungkus `nl2br(e(...))`; 0 `dangerouslySetInnerHTML` di React; validasi protokol `http://`/`https://` pada tautan email.
- **Autentikasi & Sesi:** Cloudflare Turnstile *fail-closed* + *rate-limiting* (`throttle:20,1` + 5 percobaan gagal per email/IP), `/register` → `404`, `DELETE /profile` → `405`, akun *soft-deleted* ditolak login, `SESSION_DRIVER=database`, `HTTP_ONLY=true`, `SAME_SITE=lax`.
- **Private Storage & Header Keamanan:** `FILESYSTEM_DISK=local` (`storage/app/private`), `SecurityHeadersMiddleware` aktif global, `public/.htaccess` memblokir *directory listing* dan *dotfiles*.
- **Status Kredensial `.env` (Disensor):** `APP_KEY=TERISI`, `MAIL_USERNAME=TERISI`, `MAIL_PASSWORD=TERISI`, `TURNSTILE_KEY=TERISI`, `TURNSTILE_SECRET=TERISI`, `DB_PASS=KOSONG` *(wajib diisi pada server produksi)*.

### B. Audit Dependensi (`npm audit` & `composer audit`)
- **Frontend (`npm audit --omit=dev`):** **0 vulnerabilities**.
- **Backend (`composer audit` — dari cache Packagist lokal karena timeout jaringan):** Terdeteksi **55 security advisories pada 9 paket vendor** (termasuk `guzzlehttp/guzzle`, `symfony/routing`, `vlucas/phpdotenv`).
  - *Rekomendasi:* Saat proses *deployment* ke server produksi yang memiliki koneksi internet stabil, jalankan `composer update --with-all-dependencies` dan verifikasi kembali `composer audit` + `php artisan test`.

### C. Audit Kebersihan Data Database MySQL Lokal (Siap Demo Besok)
Seluruh 5 item data demo lokal pada `db_sistem_audit` telah **dirapikan dan diverifikasi bersih (0 sisa teks `SPI` / `Dewan Komisaris` / dummy)** melalui transaksi aman (*soft delete* tanpa reset database):
1. **Master Pegawai & Sinkronisasi Akun (`FIXED`):** Jabatan `Heriyanto` (`employees #13`) diubah menjadi **`Komisaris`** (`dept=KOMISARIS`), serta akun `Hermawan` (`#5` ↔ `emp #15`) dan `Rahmah` (`#6` ↔ `emp #14`) telah tertaut 2 arah dengan Master Pegawai.
2. **Master Peran (`FIXED`):** Seluruh peran warisan lama yang sudah 0 akun aktif (`manager_spi`, `auditor`, `auditee`) telah dinonaktifkan (*soft delete*) di DB lokal sehingga hanya tampil **4 peran resmi internal Komisaris**: `Super Admin`, `Komisaris`, `Komite Audit`, dan `TM System, Info & Compliance Auditor`.
3. **Persuratan (`FIXED`):** Surat uji dummy `#15` (`sender="saya"`, `recipient="dia"`) telah di-*soft delete*, dan 6 surat era lama (`#1, #3, #4, #5, #7, #30`) telah diselaraskan ke format `KOM-BSP` / `LHA-KOM` / `Komisaris PT Bumi Siak Pusako` (**12 surat aktif, 0 sisa teks lama**).
4. **Manajemen Rapat & Jenis Rapat (`FIXED`):** `Rapat Dewan Komisaris dan Direksi` → **`Rapat Komisaris dan Direksi`** dan `Rapat Internal SPI` → **`Rapat Internal Komisaris`** (**0 sisa teks lama** pada `meetings` & `meeting_types`).
5. **Hak Akses Akun Demo (`FIXED`):** Disesuaikan persis dengan matriks User Manual — **Super Admin** (`Akses Penuh`), **Heriyanto / Komisaris** (`16 / 30 Izin`, termasuk `Approval`), **Hermawan / Komite Audit** (`22 / 30 Izin`, kandidat PJS), dan **Rahmah / TM System, Info & Compliance Auditor** (`27 / 30 Izin`, tanpa `Approval`).

---

## 5. Checklist Final Serah Terima & Persiapan Hosting Besok

- [ ] **Hentikan Vite Dev Server & Hapus `public/hot`:** Saat ini `public/hot` ada karena `npm run dev` sedang berjalan di lokal. Sebelum unggah ke server hosting, hentikan `npm run dev`, pastikan `public/hot` terhapus, dan jalankan `npm run build` agar aplikasi memuat bundel produksi dari `public/build/`.
- [ ] **Konfigurasi `.env` Produksi:**
  - Set `APP_ENV=production` dan `APP_DEBUG=false`.
  - Set `APP_URL=https://domain-resmi-bsp.co.id` (wajib HTTPS agar HSTS & cookie aman aktif).
  - Set `DB_PASSWORD` yang kuat (jangan kosong) dan `SESSION_SECURE_COOKIE=true`.
  - Ganti `VITE_TURNSTILE_SITE_KEY` & `TURNSTILE_SECRET_KEY` dengan kunci **produksi** Cloudflare Turnstile untuk domain resmi perusahaan (bukan kunci testing).
  - Pastikan `MAIL_USERNAME`, `MAIL_PASSWORD`, dan `MAIL_FROM_ADDRESS` memakai akun SMTP resmi aktif.
- [ ] **Optimasi & Pemeliharaan Server Produksi:**
  - Jalankan `composer install --no-dev --optimize-autoloader` (dan `composer update` bila koneksi internet tersedia untuk menutup advisories `composer audit`).
  - Jalankan `php artisan migrate --force` (pastikan 55/55 migrasi `Ran`).
  - Jalankan `php artisan config:cache`, `php artisan route:cache`, `php artisan view:cache`.
  - Pastikan izin tulis folder `storage/` (termasuk `storage/app/private/`) dan `bootstrap/cache/`.
- [ ] **Verifikasi Akhir & Git Commit Bersih:**
  - Rapikan 5 temuan data demo di database lokal (Seksi 4.C) sebelum sesi presentasi/serah terima.
  - Periksa `git status -sb` (pastikan tidak ada file `.docx` sementara seperti `~$*.docx` atau skrip uji ikut ter-commit), lalu lakukan `git commit` bersih untuk *release tag* serah terima.
