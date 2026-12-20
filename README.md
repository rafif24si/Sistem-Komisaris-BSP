# SIAK (Sistem Informasi Administrasi Komisaris) — PT Bumi Siak Pusako

Platform web internal berbasis dashboard untuk mendigitalisasi dan memusatkan tata kelola administrasi **Komisaris dan Komite Audit PT Bumi Siak Pusako**.

## Fitur Utama
- **Dashboard Analitik Interaktif (0 Selisih):** 8 kontainer ringkasan akurat (`Total Persuratan = Masuk + Keluar + Tembusan`), filter Tahun berbasis `letter_date`, `Semua Bulan`, dan `Semua Departemen`, Diagram Batang Bulanan (`Januari`–`Desember`) + dropdown kategori, serta Diagram Donat Distribusi Departemen + dropdown kategori dengan konsistensi 100% antara kartu atas, total donat, dan seluruh rincian departemen (`Eksternal / Lainnya`).
- **Kontrol Dokumen Master SOP & Pedoman:** Penyimpanan khusus SOP Komisaris, format surat resmi, serta aturan/pedoman dengan status kelayakan dinamis dari Data Master (`Berlaku` / `Tidak Berlaku`), *Auto-Versioning*, retensi 3 tahun, klasifikasi dinamis (`Biasa` / `Rahasia`), dan **Multiple File Upload** di *Private Storage*.
- **Manajemen Persuratan Internal Komisaris, Eksternal & Tembusan:** Form adaptif sesuai arah surat (`Masuk` dengan Departemen Asal/Instansi Pengirim + `PIC Pengirim`, `Keluar` internal dengan **Multiple Choice Departemen Tujuan** + `Tujuan Surat` & `PIC Penerima` serta `Keluar` eksternal dengan `Instansi Tujuan`, `Tujuan Surat`, `PIC Penerima` + penomoran otomatis `KOM-BSP`/`LHA-KOM` + persetujuan, `Tembusan` mengikuti struktur Surat Masuk + 2 kolom Tujuan Asli berdampingan: Departemen Tujuan & Pejabat Tujuan), pemusatan tindak lanjut sepenuhnya di **Lembar Disposisi**, jenis surat dinamis (`letter_types`), klasifikasi dinamis (`document_classifications`), dan **Multiple File Upload**.
- **Lembar Disposisi Digital Multi-Penerima (10+ Orang):** Pilihan surat khusus yang belum didisposisikan, label **`Sifat Perintah`** (`Biasa`, `Segera`), Instruksi dinamis dari Data Master, **Catatan Tambahan**, **Multiple File Upload** berkas fisik disposisi, notifikasi real-time, dan cetak **PDF Lembar Disposisi Resmi**.
- **Manajemen Rapat & e-Notulen (2 Menu Terpisah):** Penjadwalan rapat Offline/Online, email undangan otomatis berlampiran multi-file & **RSVP 1-Klik**, serta **e-Notulen** dengan **`Sifat Rapat`** (`Umum` / `Terbatas`), **`Tanggal Rapat`**, dan alur utama **Unggah File Notulen (Multiple File Upload)** berbagai format dokumen aman lengkap dengan pratinjau & unduhan.
- **Target & Capaian Kinerja (KPI) & PDF Report Summary:** Satuan Ukur dari Data Master (`Dokumen`, `Kegiatan`, `Hari`, `Persen`, `Laporan`), nilai target awal fleksibel (`0`), **perhitungan persentase otomatis**, **polaritas otomatis (`< 50%` Negatif / `>= 50%` Positif)**, status ketercapaian otomatis (`0%` Belum Tercapai, `>0%–<50%` Perlu Perhatian, `>=50%–<100%` Dalam Proses, `>=100%` Tercapai), catatan evaluasi manual, unggah bukti multi-file, dan cetak **PDF Report Summary** 5 bagian berstandar blok TTD SIAK (`H. Heriyanto, S.H`).
- **Keamanan, Kelola Pengguna & Akses Satu Pintu, dan 4 Grup Data Master Bertab:** Autentikasi **Cloudflare Turnstile**, menu **`Kelola Pengguna dan Akses`** satu pintu (akun + Matriks CRUD 9 Modul / 30 Izin + PJS dalam 1 transaksi `DB::transaction`), 14 tabel Data Master terkelola rapi dalam **4 halaman bertab**, E-Book Panduan (`/panduan` & PDF), serta Audit Trail komparasi nilai lama vs baru.

## Tech Stack
- **Backend:** Laravel 13 (PHP 8.3+), MySQL 8.0, `barryvdh/laravel-dompdf`
- **Frontend:** Inertia.js, React.js, Tailwind CSS v3, Lucide React
- **Environment:** Laragon / Vite

## Dokumentasi Proyek
Seluruh spesifikasi teknis dan panduan tersimpan di direktori `docs/`:
- `docs/01_PRD.md` — Product Requirements Document
- `docs/02_ARCHITECTURE.md` — Arsitektur Teknis & Standar Reusable Components
- `docs/03_DATABASE.md` — Skema Database & Relasi Tabel (28 Tabel Aplikasi)
- `docs/04_UI_DESIGN.md` — Pedoman Desain UI/UX & Badge Status
- `docs/05_ROADMAP.md` — Implementation Roadmap (Fase 1–21 & Gelombang 9 Transformasi SIAK)
- `docs/06_USER_MANUAL.md` — Panduan Pengguna Lengkap
- `docs/MERMAID_DIAGRAMS_LAPORAN_KP.md` — Diagram Use Case & ERD SIAK

## Instalasi Lokal (Laragon)
```bash
composer install
npm install
cp .env.example .env
php artisan key:generate
php artisan migrate --seed
npm run build
php artisan serve
```
