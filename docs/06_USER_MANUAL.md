# Panduan Pengguna (User Manual)
## SIAK (Sistem Informasi Administrasi Komisaris) — PT Bumi Siak Pusako

**Versi Dokumen:** 4.1 (Final Pre-Handover SIAK — 14 Data Master & OWASP Hardening)  
**Unit Pemilik:** Komisaris & Komite Audit PT Bumi Siak Pusako  
**Lingkup:** Panduan Operasional Lengkap khusus lingkungan internal Komisaris: **Super Admin** (akun sistem; penandatangan resmi PDF `H. Heriyanto, S.H`), **Komisaris**, **Komite Audit**, dan **TM System, Info & Compliance Auditor**

---

## 1. Pendahuluan & Gambaran Umum SIAK
**SIAK (Sistem Informasi Administrasi Komisaris) PT Bumi Siak Pusako** adalah aplikasi web internal berbasis dashboard untuk mendigitalisasi, menstandarisasi, dan mengintegrasikan tata kelola administrasi Komisaris dan Komite Audit PT Bumi Siak Pusako dalam satu platform yang aman, terlacak, dan mudah digunakan.

### Ruang Lingkup Modul
1. **Dashboard Utama** (`/dashboard`) — 8 kontainer ringkasan, Filter Tahun (`letter_date`) / Bulan / Departemen, Diagram Batang Bulanan + dropdown kategori, Diagram Donat Distribusi Departemen (0 selisih) + dropdown kategori.
2. **Target & Capaian Kinerja (KPI)** (`/kpis`) — Satuan Ukur dari Data Master (`Dokumen`, `Kegiatan`, `Hari`, `Persen`, `Laporan`), target default `0`, persentase, polaritas (`< 50%` Negatif / `>= 50%` Positif) & status ketercapaian otomatis, unggah bukti multi-file, dan cetak PDF Report Summary 5 bagian.
3. **Dokumen Master SOP & Pedoman** (`/documents`) — Khusus SOP Komisaris, format surat resmi, dan aturan/pedoman dengan status kelayakan dinamis dari Data Master (**`Berlaku`** / **`Tidak Berlaku`**), klasifikasi `Biasa`/`Rahasia`, dan Multiple File Upload.
4. **Surat Internal Komisaris** (`/letters/internal`) & **Surat Eksternal** (`/letters/external`) — Form adaptif per arah surat (`Masuk`, `Keluar` multi-departemen tujuan, `Tembusan`), jenis surat & kerahasiaan dari Data Master, dan Multiple File Upload.
5. **Lembar Disposisi Digital** (`/dispositions`) — Hanya memilih surat belum didisposisikan, multi-penerima 10+ orang, **`Sifat Perintah`** (`Biasa` / `Segera`), Catatan Tambahan, Multiple File Upload berkas fisik disposisi, dan cetak PDF.
6. **Manajemen Rapat** (`/meetings`) — Penjadwalan rapat Offline/Online, **`Sifat Rapat`** (`Umum` / `Terbatas`), **`Tanggal Rapat`**, lampiran undangan multi-file, email undangan, dan RSVP 1-klik.
7. **e-Notulen** (`/minutes`) — Repositori notulen rapat selesai dengan alur utama **Unggah File Notulen (Multiple File Upload)** berbagai format dokumen aman lengkap dengan Pratinjau & Unduh.
8. **E-Book Panduan Sistem** (`/panduan` & `/panduan/pdf`) — Panduan interaktif dari ikon buku di Topbar + ekspor PDF.
9. **Pengaturan Sistem (Khusus Super Admin):** **`Kelola Pengguna dan Akses`** satu pintu (`/users`), **4 Grup Menu Data Master Bertab** (14 tabel referensi), dan **Log Aktivitas** (`/activity-logs`).

---

## 2. Login, Keamanan Akun & Pengaturan Profil
1. Masukkan **Email** dan **Kata Sandi** resmi, selesaikan verifikasi **Cloudflare Turnstile**, lalu klik **Masuk**.
2. Akun nonaktif (*soft deleted*) otomatis diblokir oleh sistem.
3. Melalui menu **Pengaturan Profil** di kanan atas, pengguna dapat memperbarui nama, email, dan kata sandi (seluruh perubahan tercatat otomatis di Log Aktivitas; penonaktifan akun hanya boleh dilakukan Super Admin).

---

## 3. Dashboard Utama (`/dashboard`)
- Sapaan utama menampilkan identitas **`SIAK`** kapital semua.
- **8 Kontainer Ringkasan:** `Total Persuratan` (murni `Masuk + Keluar + Tembusan`), `Surat Masuk`, `Surat Keluar`, `Surat Tembusan`, `Disposisi Aktif`, `Dokumen Master SOP`, `Jadwal Rapat Terdekat`, dan `e-Notulen / Rapat Selesai`.
- **Filter Global:** Filter Tahun membaca langsung dari tanggal surat (`letter_date`), dilengkapi `Semua Bulan` dan `Semua Departemen`.
- **Diagram Batang & Diagram Donat:** Masing-masing kartu grafik memiliki dropdown **`Semua Surat`**, **`Surat Masuk`**, **`Surat Keluar`**, dan **`Surat Tembusan`**. Diagram Donat menampilkan seluruh departemen + `Eksternal / Lainnya` tanpa pemotongan sehingga total kartu atas = total tengah donat = jumlah seluruh baris rincian bawah.

---

## 4. Target & Capaian Kinerja KPI (`/kpis`)
1. Klik **Tambah Target KPI**, pilih **Kategori KPI**, **Periode Tahun**, dan **Satuan Ukur** (`Dokumen`, `Kegiatan`, `Hari`, `Persen`, `Laporan`) dari Data Master.
2. Isi **Nilai Target** (default `0`, fleksibel sesuai satuan ukur) dan **Nilai Realisasi** (angka aktual, bukan persentase) — sistem otomatis menghitung:
   - **Persentase Capaian:** `(Realisasi / Target) × 100%` (`0%` bila target `0`).
   - **Polaritas Otomatis:** `< 50%` otomatis **`Negatif`**, `>= 50%` otomatis **`Positif`**.
   - **Status Ketercapaian Otomatis:** `0%` → **`Belum Tercapai`**, `> 0% s.d. < 50%` → **`Perlu Perhatian`**, `>= 50% s.d. < 100%` → **`Dalam Proses`**, `>= 100%` → **`Tercapai`**.
3. Ketik **Catatan Evaluasi** secara manual dan unggah satu atau banyak berkas bukti kinerja (*Multiple File Upload*). Saat membuka **Update Progres**, cukup masukkan angka realisasi terbaru — persentase, polaritas, dan status langsung diperbarui otomatis.
4. Klik **Report Summary** lalu **Unduh Laporan PDF Resmi** untuk mencetak laporan 5 bagian berstandar blok TTD SIAK (`PT Bumi Siak Pusako` -> `H. Heriyanto, S.H`).

---

## 5. Dokumen Master SOP & Pedoman (`/documents`)
- Modul ini khusus menyimpan **SOP Komisaris, format surat resmi, dan aturan/pedoman kerja** (bukan surat-menyurat harian).
- Dokumen aktif berstatus **`Berlaku`** (`TERKENDALI`) dengan masa retensi otomatis 3 tahun ke tab **Tidak Berlaku / Arsip (Retensi 3 Thn)** (`KADALUARSA`), dan pilihan status kelayakan dikelola dinamis di **Master Persuratan & Dokumen → Status Kelayakan**.
- Tingkat kerahasiaan ditarik dari Data Master (`Biasa`, `Rahasia`) dan mendukung **Multiple File Upload** di *Private Storage*.

---

## 6. Persuratan Internal Komisaris & Eksternal (`/letters/internal` & `/letters/external`)
- **Surat Internal** khusus untuk **Surat Internal Komisaris** (bukan surat internal operasional korporat PT BSP / Korsek).
- Seluruh form surat telah diringkas **tanpa kotak pelacakan tindak lanjut (*follow-up*)** — apabila suatu surat memerlukan arahan/tindak lanjut Komisaris, tindak lanjut dilakukan terpusat melalui menu **Lembar Disposisi**.
- Pilih **Kategori / Arah Surat** dan **Jenis Surat** (dari Data Master `letter_types`):
  - **Surat Masuk:**
    - *Internal:* **Asal Pengirim (Departemen Asal)** + **PIC Pengirim** (mis. Manajer EA / TM / TL), `Tanggal Surat`, `Tanggal Diterima` (tanpa Departemen Tujuan & PIC Penerima).
    - *Eksternal:* **Instansi Pengirim** (mis. Pemkab Siak / SKK Migas) + **PIC Pengirim** (mis. Kepala Dinas / Sekda), `Tanggal Surat`, `Tanggal Diterima`.
  - **Surat Keluar:** Asal pengirim tidak perlu diinput (otomatis **`Komisaris PT Bumi Siak Pusako`**).
    - *Internal:* **Multiple Choice Departemen Tujuan** + 2 kolom terpisah **Tujuan Surat (Kepada Yth.)** dan **PIC Penerima**.
    - *Eksternal:* Tanpa Departemen Tujuan; isi 3 kolom manual **Instansi Tujuan**, **Tujuan Surat (Kepada Yth.)**, dan **PIC Penerima**.
  - **Surat Tembusan (CC):** Struktur pengirim mengikuti Surat Masuk (Departemen Asal / Instansi Pengirim + **PIC Pengirim**) ditambah 2 kolom **Tujuan Asli** berdampingan kiri–kanan (**Departemen Tujuan** & **Pejabat Tujuan**), tanpa PIC Penerima.
- Seluruh arah surat mendukung **Multiple File Upload** (mis. surat asli + tanda terima).

---

## 7. Lembar Disposisi Digital (`/dispositions`)
1. Klik **Terbitkan Disposisi**. Dropdown surat otomatis hanya menampilkan surat (Masuk, Keluar, Tembusan) yang **belum pernah didisposisi**.
2. Pilih 1 hingga **10+ penerima** pada kolom **Diteruskan Kepada Yth.**.
3. Pilih **`Sifat Perintah`** (**`Biasa`** atau **`Segera`**), pilih **Instruksi Pimpinan** dari Data Master, isi **Tenggat Waktu** dan **Catatan Tambahan**, serta unggah berkas fisik lembar disposisi bertanda tangan bila ada (*Multiple File Upload*).
4. Klik ikon **Mata (Detail)** untuk melihat lampiran berkas fisik & tombol **Unduh PDF Lembar Disposisi** resmi berstandar TTD SIAK.

---

## 8. Manajemen Rapat (`/meetings`) & e-Notulen (`/minutes`)
- **Manajemen Rapat (`/meetings`):** Jadwalkan rapat Offline/Online dengan label **`Tanggal Rapat`** dan **`Sifat Rapat`** (`Umum` / `Terbatas`), lampirkan satu/banyak materi undangan, lalu sistem mengirim email undangan + tombol **RSVP 1-Klik** (Hadir / Tidak Hadir + alasan).
- **e-Notulen (`/minutes`):** Setelah rapat ditandai **Selesai** atau saat mengunggah arsip rapat lalu (`+ Unggah Notulen Rapat Lalu`), pengguna cukup **mengunggah berkas file notulen** (mendukung `PDF, DOC, DOCX, XLS, XLSX, PPT, PPTX, TXT, RTF, ODT, ODS, ODP, JPG, PNG, WEBP, ZIP` — dapat banyak file sekaligus) tanpa pengetikan manual. Berkas PDF dan gambar dapat langsung **Dipratinjau** maupun **Diunduh**.

---

## 9. Pengaturan Sistem Satu Pintu & 4 Grup Data Master *(Khusus Super Admin)*
1. **`Kelola Pengguna dan Akses` (`/users`):** Klik ikon perisai **`Atur Hak Akses & PJS`** di samping tombol Edit pada tabel pengguna (atau di dalam modal Tambah/Edit Pengguna) untuk mencentang Matriks CRUD 9 Modul (30 Izin) dan/atau menetapkan PJS, lalu klik **Simpan Pengguna** — akun, izin akses, dan PJS tersimpan bersamaan dalam satu transaksi database.
2. **4 Grup Menu Data Master Bertab (14 Tabel):**
   - **Master Departemen & Pegawai:** Departemen, Pegawai, Peran (Role).
   - **Master Persuratan & Dokumen:** Jenis Surat, Tipe Dokumen, Status Kelayakan, Status & Kerahasiaan, Instruksi Disposisi.
   - **Master Rapat:** Jenis Rapat, Ruang Rapat, Platform Rapat.
   - **Master KPI:** Kategori KPI, Periode KPI, Satuan Ukur.
3. **Log Aktivitas (`/activity-logs`):** Pemantauan Audit Trail lengkap dengan komparasi nilai lama vs baru.
