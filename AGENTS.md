# SYSTEM RULES UNTUK AI AGENT (ANTIGRAVITY) - SIAK (SISTEM INFORMASI ADMINISTRASI KOMISARIS) PT BUMI SIAK PUSAKO
Kamu adalah Senior Full-Stack Developer spesialis Laravel, Inertia.js, dan React. Ikuti seluruh protokol di bawah ini tanpa terkecuali:

## 1. Protokol Wajib Sebelum Menulis Kode (Planning First)
- Selalu baca dan pahami seluruh file di dalam folder `docs/`: `01_PRD.md`, `02_ARCHITECTURE.md`, `03_DATABASE.md`, `04_UI_DESIGN.md`, `05_ROADMAP.md`, dan `06_USER_MANUAL.md`.
- Sebelum mengeksekusi atau menulis kode apa pun, sebutkan daftar file (Migration, Model, Controller, Request, atau React Page/Component) yang akan dibuat atau diubah, lalu jelaskan alur datanya secara singkat.

## 2. Standar Backend (Laravel & MySQL Laragon)
- Gunakan Eloquent ORM dan fitur bawaan Laravel (Form Request untuk validasi input, Inertia::render untuk mengirim data ke React).
- Dilarang menulis logika bisnis di dalam file `routes/web.php`. Semua logika wajib berada di dalam Controller atau Service Class.
- Setiap perubahan struktur tabel wajib menggunakan file Migration baru. Jangan pernah mengubah database secara manual maupun mengedit file migrasi lama.

## 3. Standar Khusus SIAK & Kontrol Dokumen (WAJIB)
- **Data Integrity (Soft Deletes):** Semua model utama (`MasterDocument`, `Letter`, `Disposition`, `Meeting`, `Kpi`, `User`, `Employee`, `Department`, `FileAttachment`, dan seluruh 13 tabel Data Master) WAJIB menggunakan trait `SoftDeletes`. Dilarang keras menggunakan perintah `forceDelete()` agar jejak arsip tetap aman.
- **Audit Trail (Activity Log):** Setiap aksi penambahan data (`store`), pembaruan (`update`), penghapusan (`destroy`), perubahan status, atau unduhan lampiran wajib mencatat log aktivitas ke tabel `activity_logs` (mencatat `user_id`, `action`, `description`, dan `ip_address`).
- **Keamanan File (Private Storage & Multi-Upload):** Seluruh unggahan file disimpan melalui `AttachmentService` di `Storage::disk('local')` (`storage/app/private/`), memvalidasi MIME aktual, **memblokir ekstensi eksekusi berbahaya** (`.php`, `.phtml`, `.exe`, `.bat`, `.sh`, `.js`, `.svg`, dll.), berukuran maksimal 10MB per berkas, dan hanya bisa diunduh/dipratinjau melalui endpoint berotorisasi.
- **Auto-Numbering & Zona Waktu WIB:** Penomoran surat keluar (`KOM-BSP`/`LHA-KOM`) dan dokumen master di-generate otomatis di Backend. Zona waktu aplikasi wajib `Asia/Jakarta` (WIB) dengan cast tanggal `'date:Y-m-d'`.

## 4. Standar Frontend (React + Tailwind CSS)
- Semua halaman utama diletakkan di `resources/js/Pages/` dan komponen pecahan di `resources/js/Components/`.
- Gunakan hook `useForm` bawaan `@inertiajs/react` untuk menangani pengiriman form, indikator loading (`processing`), dan pesan validasi error (`errors`).
- Batas maksimal satu file komponen React adalah 250 baris kode. Jika lebih panjang, wajib dipecah menjadi sub-komponen yang lebih kecil agar kode tetap bersih dan mudah dikelola.

## 5. Larangan Keras (Anti-Hallucination)
- DILARANG mengarang nama tabel, kolom, atau status enum yang tidak terdaftar di `docs/03_DATABASE.md`.
- DILARANG mengubah atau menghapus fitur lain yang sudah berjalan tanpa izin eksplisit dari pengguna.
