# Product Requirements Document (PRD) - SIAK (Sistem Informasi Administrasi Komisaris) PT Bumi Siak Pusako

## 1. Ringkasan Proyek
- **Nama Aplikasi:** SIAK (Sistem Informasi Administrasi Komisaris) PT Bumi Siak Pusako.
- **Bentuk Aplikasi:** Aplikasi Web Internal berbentuk Dashboard Admin (Bukan Landing Page publik) khusus untuk tata kelola administrasi **Komisaris dan Komite Audit PT Bumi Siak Pusako**.
- **Masalah Utama:** Pengelolaan dokumen pedoman (SOP Komisaris), pencatatan surat masuk/keluar/tembusan, pemantauan disposisi pimpinan, pendataan jadwal rapat & pengarsipan berkas e-Notulen, serta pemantauan capaian KPI masih terpisah-pisah dan belum terstandarisasi secara digital.
- **Solusi:** Membangun platform terpusat **SIAK** untuk mengintegrasikan Kontrol Dokumen (Persuratan adaptif, Disposisi Multi-Penerima 10+ orang, Arsip SOP), Manajemen Rapat (Jadwal & RSVP Kehadiran), Repositori **e-Notulen** (berbasis unggahan multi-file aman), serta Pemantauan Target Kinerja (KPI) dengan kalkulasi persentase & polaritas otomatis dalam satu ekosistem yang aman dan terlacak.

## 2. Peran Pengguna (User Roles & Hak Akses — Eksklusif Internal Lingkungan Komisaris)
SIAK PT Bumi Siak Pusako digunakan **secara eksklusif oleh lingkungan internal Komisaris** (registrasi publik ditutup; tidak ada akses bagi pihak di luar lingkungan Komisaris):
1. **Super Admin (`Super Admin` — akun sistem; penandatangan resmi PDF default `H. Heriyanto, S.H`):** Memiliki akses penuh dan mutlak ke seluruh modul dan data. Satu-satunya peran yang berhak mengakses menu satu pintu **`Kelola Pengguna dan Akses`** (`/users`), mengelola seluruh 14 tabel Data Master yang diringkas dalam **4 halaman bertab**, dan memantau seluruh Log Aktivitas.
2. **Komisaris:** Pemegang otoritas pengawasan tertinggi — memantau Dashboard, **menyetujui/menolak konsep surat keluar (`Approval`)**, menerbitkan instruksi disposisi multi-penerima, memantau capaian KPI, meninjau SOP & e-Notulen, serta memantau Log Aktivitas.
3. **Komite Audit:** Pendamping pengawasan Komisaris — menelaah dan mengelola KPI, SOP, draf surat, disposisi, jadwal rapat, e-Notulen, serta menjadi **kandidat utama Penanggung Jawab Sementara (PJS)** saat Komisaris berhalangan.
4. **TM System, Info & Compliance Auditor:** Operator administrasi harian dan fungsi kepatuhan — mengelola Dokumen Master SOP, mencatat surat internal/eksternal & menyusun draf surat keluar, mengelola jadwal rapat & e-Notulen, memperbarui progres KPI & disposisi, serta memantau Log Aktivitas (tanpa hak *Approval* surat keluar sesuai prinsip *Segregation of Duties*).

### Manajemen Pengguna & Hak Akses Satu Pintu (`Kelola Pengguna dan Akses`):
- **Satu Pintu (`/users`):** Menggabungkan manajemen akun pengguna, Matriks Hak Akses CRUD (9 Modul / 30 Izin termasuk `read_activity_log`), dan penugasan **PJS (Penanggung Jawab Sementara)** ke dalam satu antarmuka terpadu.
- **Alur Transaksional:** Tombol ikon perisai **`Atur Hak Akses & PJS`** (di kolom `Aksi` tepat di sebelah tombol Edit) serta tombol **`Atur Hak Akses & PJS`** di dalam form Tambah/Edit Pengguna membuka checklist Matriks CRUD + PJS, kembali ke form pengguna, lalu menyimpan akun beserta izin & PJS secara atomik dalam satu transaksi `DB::transaction()` (sementara kolom `Akses` menampilkan ringkasan `X / 30 Izin` atau `Akses Penuh`). Rute lama `/permissions` secara otomatis mengarahkan (*redirect*) ke `/users`.
- **Proteksi Keamanan:** Akses Pengaturan Sistem & Data Master mutlak milik `super_admin` (tidak muncul di matriks peran lain); proteksi anti-*self-delete*, anti-*self-demote*, sinkronisasi 2 arah `employees` <-> `users`, dan blokir PJS bagi peran `department_only` tetap aktif.

## 3. Spesifikasi Modul & Fitur Utama

### Modul 1: Autentikasi, Dashboard Analitik & Navigasi SIAK
- **Identitas Sistem & Sapaan Dashboard:** Seluruh judul, sidebar, topbar, email, dan kop PDF menggunakan **`SIAK (Sistem Informasi Administrasi Komisaris)`** dengan sapaan utama memakai **`SIAK`** kapital semua (*"Selamat Datang di SIAK, [Nama Pengguna]"*).
- **Standar Blok TTD PDF:** Format resmi tanpa baris `Komisaris` di atas `PT Bumi Siak Pusako` (`Pekanbaru, [Tanggal]` -> **`PT Bumi Siak Pusako`** -> ruang tanda tangan -> **`H. Heriyanto, S.H`** -> `Komisaris` / jabatan penandatangan dinamis). Seluruh PDF dilindungi guard `User::resolveFormalSignerName()` sehingga email/nama generik (seperti `superadmin@bsp.co.id`) tidak pernah tercetak.
- **8 Kontainer Ringkasan Dashboard (`/dashboard`):**
  1. **Total Persuratan** = murni `Surat Masuk + Surat Keluar + Surat Tembusan`.
  2. **Surat Masuk** (internal + eksternal).
  3. **Surat Keluar** (internal + eksternal).
  4. **Surat Tembusan** (internal + eksternal).
  5. **Disposisi Aktif** (`pending` & `in_progress`).
  6. **Dokumen Master SOP** (`TERKENDALI` / `Berlaku`).
  7. **Jadwal Rapat Terdekat** (`Terjadwal`).
  8. **e-Notulen / Rapat Selesai** (`Selesai`).
- **Filter Global & Visualisasi Zero-Mismatch:**
  - Filter Tahun berbasis `letter_date` (bukan `created_at`), `Semua Bulan`, dan `Semua Departemen`.
  - **Diagram Batang Bulanan:** Label nama bulan lengkap (`Januari`–`Desember`) + dropdown kategori (`Semua Surat`, `Surat Masuk`, `Surat Keluar`, `Surat Tembusan`).
  - **Diagram Donat Distribusi Departemen:** Dropdown kategori (`Semua Surat`, `Surat Masuk`, `Surat Keluar`, `Surat Tembusan`), pemetaan akurat (`Masuk` via `sender_department_id`, `Keluar` via `letter_departments`/`recipient_department_id`, `Tembusan` via `recipient_department_id`, fallback `Eksternal / Lainnya`), menampilkan seluruh departemen tanpa pemotongan sehingga **angka kartu atas = angka total donat = jumlah seluruh rincian bawah (0 selisih)**.
- **4 Grup Menu Data Master Bertab (14 Tabel Master):**
  1. **Master Departemen & Pegawai:** *Departemen*, *Pegawai*, *Peran (Role)*.
  2. **Master Persuratan & Dokumen:** *Jenis Surat* (`letter_types`), *Tipe Dokumen* (`document_types`), *Status Kelayakan* (`document_statuses`), *Status & Kerahasiaan* (`document_classifications`), *Instruksi Disposisi* (`disposition_instructions`).
  3. **Master Rapat:** *Jenis Rapat*, *Ruang Rapat*, *Platform Rapat*.
  4. **Master KPI:** *Kategori KPI*, *Periode KPI*, *Satuan Ukur* (`kpi_units`).
- **E-Book Panduan Sistem (`/panduan` & `/panduan/pdf`):** Panduan interaktif role-aware beserta ekspor PDF.

### Modul 2: Persuratan Internal Komisaris, Eksternal & Tembusan
- **Penegasan Surat Internal:** Modul `/letters/internal` khusus untuk **Surat Internal Komisaris** (bukan surat internal operasional korporat PT BSP yang dikelola Korsek).
- **Form Adaptif Berdasarkan Arah Surat + Multiple File Upload (Tanpa Kotak Follow-Up di Form Surat):**
  - **Surat Masuk (`incoming`):**
    - *Internal:* **Asal Pengirim (Departemen Asal)** + **PIC Pengirim (`sender_pic`)**, `Tanggal Surat`, `Tanggal Diterima` (tanpa Departemen Tujuan & PIC Penerima).
    - *Eksternal:* **Instansi Pengirim (`sender`)** + **PIC Pengirim (`sender_pic`)**, `Tanggal Surat`, `Tanggal Diterima` (tanpa Departemen Tujuan, PIC Penerima, & kotak follow-up).
  - **Surat Keluar (`outgoing`):** Kolom Asal Pengirim dihilangkan dari form dan otomatis ditetapkan **`Komisaris PT Bumi Siak Pusako`** di backend.
    - *Internal:* **Multiple Choice Departemen Tujuan** (`letter_departments`) + 2 kolom terpisah **Tujuan Surat (`recipient` / Kepada Yth.)** dan **PIC Penerima (`recipient_pic`)**.
    - *Eksternal:* Tanpa kolom Departemen Tujuan (`recipient_department_id = null`); menampilkan 3 kolom manual **Instansi Tujuan (`recipient_institution`)**, **Tujuan Surat (`recipient`)**, dan **PIC Penerima (`recipient_pic`)**.
  - **Surat Tembusan (`cc`):** Struktur pengirim mengikuti Surat Masuk (Internal: Departemen Asal + PIC Pengirim; Eksternal: Instansi Pengirim + PIC Pengirim) ditambah 2 kolom **Tujuan Asli** berdampingan kiri–kanan (**Departemen Tujuan** & **Pejabat Tujuan**), tanpa PIC Penerima dan tanpa kotak follow-up.
- **Pemusatan Tindak Lanjut di Lembar Disposisi:** Seluruh kotak pelacakan *follow-up* dihilangkan dari form surat dan dipusatkan sepenuhnya di modul **Lembar Disposisi** (dropdown memilih seluruh surat Internal maupun Eksternal yang belum didisposisikan).
- **Jenis Surat & Kerahasiaan Dinamis:** Jenis Surat ditarik dari `letter_types` dan Kerahasiaan dari `document_classifications` (`Biasa`, `Rahasia`).
- **Multiple File Upload Global:** Seluruh surat mendukung banyak lampiran sekaligus (`file_attachments`, penyimpanan privat aman).

### Modul 3: Lembar Disposisi Digital (`/dispositions`)
- **Rujukan Surat Belum Didisposisi:** Dropdown surat otomatis hanya menampilkan surat (`incoming`, `outgoing`, `cc`) yang belum pernah didisposisi (`whereDoesntHave('dispositions')`).
- **Multi-Penerima (10+ Orang):** Input `Diteruskan Kepada Yth.` mendukung pemilihan 10+ penerima sekaligus dengan pencarian cepat, counter, dan chip gulir rapi.
- **Sifat Perintah & Catatan Tambahan:** Label **`Sifat Perintah`** hanya menyediakan **`Biasa`** dan **`Segera`**; instruksi ditarik dari `disposition_instructions`; dilengkapi **Catatan Tambahan** dan **Multiple File Upload** berkas lembar disposisi fisik bertanda tangan.
- **Cetak PDF Resmi:** Ber-Kop Komisaris PT BSP, label `Sifat Perintah`, pemisahan titik `Kepada Yth.` / `C.Q.`, dan blok TTD SIAK.

### Modul 4: Manajemen Rapat (`/meetings`) & e-Notulen (`/minutes`)
- **2 Menu Terpisah, 1 Tabel Terpadu (`meetings`):** `Manajemen Rapat` fokus penjadwalan, lampiran undangan multi-file, email undangan & RSVP 1-klik; `e-Notulen` fokus arsip dan berkas notulen rapat selesai.
- **Penamaan & Sifat Rapat:** Label **`Sifat Rapat`** hanya **`Umum`** dan **`Terbatas`**; label **`Tanggal Rapat`** (dengan tanggal selesai opsional).
- **Unggah File Notulen (Upload-Only):** Tidak ada form pengetikan notulen manual — pengguna cukup mengunggah **1 atau banyak berkas notulen** berbagai format aman (`pdf, doc, docx, xls, xlsx, ppt, pptx, txt, rtf, odt, ods, odp, jpg, jpeg, png, webp, zip`) lengkap dengan pratinjau *inline* (PDF/gambar) dan unduh privat.

### Modul 5: Target & Capaian Kinerja KPI (`/kpis`)
- **Satuan Ukur dari Data Master (`kpi_units`):** Pilihan awal **`Dokumen`**, **`Kegiatan`**, **`Hari`**, **`Persen`**, dan **`Laporan`**; nilai default Target awal **`0`** agar fleksibel sesuai satuan ukur.
- **Otomatisasi Penuh Persentase, Polaritas & Status:** Pengguna cukup menginput **Target**, **Realisasi** (angka aktual, bukan persentase), dan mengunggah **Bukti Kinerja (Multiple File Upload)**. Sistem otomatis menghitung **Persentase Capaian (`Realisasi / Target × 100%`, `0%` bila target ≤ 0)**, **Polaritas Otomatis (`Negatif` bila `< 50%`, `Positif` bila `>= 50%`)**, serta **Status Ketercapaian Otomatis** (`0%` → `Belum Tercapai`, `> 0% & < 50%` → `Perlu Perhatian`, `>= 50% & < 100%` → `Dalam Proses`, `>= 100%` → `Tercapai`), sementara **Catatan Evaluasi** diisi manual. Kartu KPI menampilkan persentase **`Capaian Target`** berukuran besar dengan satuan ukur menyatu langsung pada angka realisasi/target.
- **PDF Report Summary KPI:** Tersusun 5 bagian formal (Kop & Judul SIAK, Ringkasan Eksekutif 6 metrik termasuk Belum Tercapai, Rekap Kategori, Tabel Detail termasuk Polaritas & Catatan Evaluasi, Blok TTD SIAK).

### Modul 6: Dokumen Master SOP & Pedoman (`/documents`)
- **Cakupan Khusus:** Khusus untuk **SOP Komisaris, format surat resmi, serta aturan & pedoman kerja** (bukan surat harian).
- **Redaksi Status & Klasifikasi Dinamis:** Status kelayakan ditarik dinamis dari Data Master `document_statuses` (**`Berlaku`** [`TERKENDALI`] & **`Tidak Berlaku`** [`KADALUARSA`], dapat ditambah status kustom), retensi otomatis 3 tahun ke `Tidak Berlaku`, kerahasiaan dinamis dari `document_classifications` (`Biasa` / `Rahasia`), dan **Multiple File Upload** di penyimpanan privat.
