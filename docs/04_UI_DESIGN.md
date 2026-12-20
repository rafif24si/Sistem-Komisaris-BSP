# UI/UX Design Guidelines - SIAK (Sistem Informasi Administrasi Komisaris) PT BSP

## 1. Karakter Visual, Identitas & Palet Warna (Terkunci)
- **Identitas Visual:** Seluruh judul aplikasi, topbar (`SIAK — Sistem Informasi Administrasi Komisaris`), sapaan dashboard (**`Selamat Datang di SIAK, [Nama Pengguna]`** — singkatan **`SIAK`** kapital semua), footer sidebar, email, dan kop dokumen PDF menggunakan identitas resmi **SIAK PT Bumi Siak Pusako**.
- **Standar Blok TTD PDF:** Tanpa baris `Komisaris` di atas `PT Bumi Siak Pusako`:
  - `Pekanbaru, [Tanggal]` -> **`PT Bumi Siak Pusako`** -> ruang TTD -> **`H. Heriyanto, S.H`** (bergaris bawah tebal) -> `Komisaris` (atau jabatan dinamis).
- **Warna Utama Sidebar:** Hijau Tua Korporat **`#194f2b`** dengan teks putih/abu terang (`text-white` / `text-emerald-100`).
- **Struktur Navigasi Rapi di Sidebar:**
  - **Menu Utama:** `Dashboard`, `Target & Capaian Kinerja`, `Dokumen Master SOP`, `Surat Internal`, `Surat Eksternal`, `Lembar Disposisi`, `Manajemen Rapat`, `e-Notulen`.
  - **Pengaturan Sistem (Khusus Super Admin — Diringkas Menjadi 6 Menu Bersih):**
    1. **`Kelola Pengguna dan Akses`** (`/users` — satu pintu Akun + Matriks CRUD 9 Modul + PJS)
    2. **`Master Departemen & Pegawai`** (Tab: *Departemen*, *Pegawai*, *Peran*)
    3. **`Master Persuratan & Dokumen`** (Tab: *Jenis Surat*, *Tipe Dokumen*, *Status Kelayakan*, *Status & Kerahasiaan*, *Instruksi Disposisi*)
    4. **`Master Rapat`** (Tab: *Jenis Rapat*, *Ruang Rapat*, *Platform Rapat*)
    5. **`Master KPI`** (Tab: *Kategori KPI*, *Periode KPI*, *Satuan Ukur*)
    6. **`Log Aktivitas`** (`/activity-logs` — juga dapat dibuka bagi peran lain berizin `read_activity_log`)

## 2. Standar Badge Warna Status & Klasifikasi
- **Kelayakan Dokumen Master SOP (Dinamis dari Data Master `document_statuses`):**
  - `Berlaku` (`TERKENDALI`): Hijau (`bg-emerald-100 text-emerald-800 border-emerald-200`)
  - `Tidak Berlaku` (`KADALUARSA`): Merah (`bg-red-100 text-red-800 border-red-200`)
  - Status kelayakan kustom tambahan: Biru muda (`bg-sky-100 text-sky-800 border-sky-200`)
- **Arah Persuratan:**
  - `Surat Masuk` (`incoming`): Biru (`bg-blue-100 text-blue-800`)
  - `Surat Keluar` (`outgoing`): Hijau (`bg-emerald-100 text-emerald-800`)
  - `Tembusan` (`cc`): Ungu/Indigo (`bg-indigo-100 text-indigo-800`)
- **Kerahasiaan Surat/SOP & Sifat Rapat:**
  - `Biasa` / `Umum`: Biru (`bg-blue-100 text-blue-800`)
  - `Terbatas`: Kuning/Amber (`bg-amber-100 text-amber-800`)
  - `Rahasia`: Oranye (`bg-orange-100 text-orange-800`)
- **Sifat Perintah Disposisi:**
  - `Biasa`: Hijau (`bg-emerald-100 text-emerald-800`)
  - `Segera`: Biru (`bg-blue-100 text-blue-800`)
- **Polaritas Otomatis KPI:**
  - `Positif` (Capaian >= 50%): Hijau (`bg-emerald-50 text-emerald-700 border-emerald-200`)
  - `Negatif` (Capaian < 50%): Merah muda (`bg-rose-50 text-rose-700 border-rose-200`)

## 3. Standar Komponen Interaktif & Dashboard
- **8 Kontainer Dashboard:** Grid responsif 4 kolom (desktop) / 2 kolom (mobile) untuk Total Persuratan, Surat Masuk, Surat Keluar, Surat Tembusan, Disposisi Aktif, Dokumen Master SOP, Jadwal Rapat Terdekat, dan e-Notulen / Rapat Selesai.
- **Grafik dengan Dropdown Kategori:** Baik **Diagram Batang Bulanan** (label penuh `Januari`–`Desember`) maupun **Diagram Donat Distribusi Departemen** dilengkapi dropdown kategori (`Semua Surat`, `Surat Masuk`, `Surat Keluar`, `Surat Tembusan`), dan rincian departemen di bawah donat tampil lengkap tanpa pemotongan.
- **Komponen Reusable (`resources/js/Components/Common/`):** `FilterBar.jsx`, `ActionButtons.jsx`, `DataTable.jsx`, **`MultiFileUpload.jsx`**, dan **`AttachmentList.jsx`** (dengan tombol Pratinjau & Unduh).
- **Modularitas Ketat:** Seluruh file `.jsx` dijaga `<= 250` baris kode dengan 0 pelanggaran *Rules of Hooks*.
