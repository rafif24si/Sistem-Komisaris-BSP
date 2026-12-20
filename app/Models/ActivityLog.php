<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ActivityLog extends Model
{
    use HasFactory;

    const UPDATED_AT = null;

    protected $fillable = [
        'user_id',
        'action',
        'description',
        'old_values',
        'new_values',
        'ip_address',
        'created_at',
    ];

    protected $appends = [
        'action_label',
    ];

    protected function casts(): array
    {
        return [
            'old_values' => 'array',
            'new_values' => 'array',
            'created_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class)->withTrashed();
    }

    /**
     * Dictionary mapping technical action strings to Indonesian human-readable labels.
     */
    public static function actionDictionary(): array
    {
        return [
            'CREATE_LETTER' => 'Membuat Surat',
            'UPDATE_LETTER' => 'Memperbarui Surat',
            'DELETE_LETTER' => 'Menghapus Surat',
            'APPROVE_LETTER' => 'Memproses Persetujuan Surat',
            'REJECT_LETTER' => 'Menolak Surat',
            'FOLLOW_UP_LETTER' => 'Tindak Lanjut Surat',
            'UPDATE_LETTER_FOLLOWUP' => 'Memperbarui Tindak Lanjut Surat',
            'DOWNLOAD_LETTER_ATTACHMENT' => 'Mengunduh Lampiran Surat',
            'CREATE_DOCUMENT' => 'Membuat Dokumen SOP',
            'UPDATE_DOCUMENT' => 'Memperbarui Dokumen SOP',
            'DELETE_DOCUMENT' => 'Menghapus Dokumen SOP',
            'CREATE_MASTER_DOCUMENT' => 'Menambahkan Dokumen Master SOP',
            'UPDATE_MASTER_DOCUMENT' => 'Memperbarui Dokumen Master SOP',
            'DELETE_MASTER_DOCUMENT' => 'Menghapus Dokumen Master SOP',
            'ARCHIVE_SOP' => 'Mengarsipkan Versi Lama SOP',
            'AUTO_EXPIRE_SOP' => 'Kedaluwarsa Otomatis SOP (Retensi 3 Tahun)',
            'DOWNLOAD_MASTER_DOCUMENT' => 'Mengunduh Dokumen Master SOP',
            'CREATE_DISPOSITION' => 'Membuat Disposisi',
            'UPDATE_DISPOSITION' => 'Memperbarui Disposisi',
            'UPDATE_DISPOSITION_STATUS' => 'Memperbarui Status Disposisi',
            'DELETE_DISPOSITION' => 'Menghapus Disposisi',
            'EXPORT_DISPOSITION_PDF' => 'Mengunduh PDF Lembar Disposisi',
            'CREATE_MEETING' => 'Membuat Jadwal Rapat',
            'UPDATE_MEETING' => 'Memperbarui Jadwal Rapat',
            'UPDATE_MEETING_STATUS' => 'Memperbarui Status Rapat',
            'DELETE_MEETING' => 'Menghapus Jadwal Rapat',
            'CREATE_PAST_MEETING_ARCHIVE' => 'Mencatat Arsip Rapat Lampau',
            'UPDATE_MINUTES' => 'Memperbarui Notulen Rapat',
            'UPDATE_NOTULEN' => 'Memperbarui E-Notulen Rapat',
            'MEETING_RSVP' => 'Konfirmasi Kehadiran Rapat (RSVP)',
            'DOWNLOAD_MEETING_ATTACHMENT' => 'Mengunduh Lampiran Rapat',
            'DOWNLOAD_MINUTES_ATTACHMENT' => 'Mengunduh File Notulen Rapat',
            'EXPORT_MEETING_PDF' => 'Mengunduh PDF E-Notulen Rapat',
            'CREATE_KPI' => 'Membuat Indikator KPI',
            'UPDATE_KPI' => 'Memperbarui Parameter KPI',
            'DELETE_KPI' => 'Menghapus Indikator KPI',
            'UPDATE_KPI_PROGRESS' => 'Memperbarui Progres KPI',
            'DOWNLOAD_KPI_EVIDENCE' => 'Mengunduh Bukti Capaian KPI',
            'EXPORT_KPI_SUMMARY_PDF' => 'Mengunduh PDF Laporan Ringkasan KPI',
            'DOWNLOAD_GUIDE_PDF' => 'Mengunduh PDF E-Book Panduan Sistem',
            'CREATE_USER' => 'Menambahkan Pengguna Baru',
            'UPDATE_USER' => 'Memperbarui Data Pengguna',
            'DELETE_USER' => 'Menonaktifkan Akun Pengguna',
            'RESTORE_USER' => 'Mengaktifkan Kembali Pengguna',
            'UPDATE_PROFILE' => 'Memperbarui Informasi Profil',
            'UPDATE_PASSWORD' => 'Memperbarui Kata Sandi',
            'RESET_PASSWORD' => 'Mengatur Ulang Kata Sandi',
            'UPDATE_PERMISSIONS' => 'Memperbarui Matriks Hak Akses',
            'ASSIGN_PJS' => 'Menetapkan Peran PJS',
            'REVOKE_PJS' => 'Mencabut Penugasan PJS',
            'CREATE_DEPARTMENT' => 'Menambahkan Departemen',
            'UPDATE_DEPARTMENT' => 'Memperbarui Departemen',
            'DELETE_DEPARTMENT' => 'Menghapus Departemen',
            'CREATE_EMPLOYEE' => 'Menambahkan Master Pegawai',
            'UPDATE_EMPLOYEE' => 'Memperbarui Data Pegawai',
            'DELETE_EMPLOYEE' => 'Menghapus Data Pegawai',
            'CREATE_MASTER_ROLE' => 'Menambahkan Master Peran',
            'UPDATE_MASTER_ROLE' => 'Memperbarui Master Peran',
            'DELETE_MASTER_ROLE' => 'Menghapus Master Peran',
            'CREATE_DOCUMENT_TYPE' => 'Menambahkan Tipe Dokumen',
            'UPDATE_DOCUMENT_TYPE' => 'Memperbarui Tipe Dokumen',
            'DELETE_DOCUMENT_TYPE' => 'Menghapus Tipe Dokumen',
            'CREATE_MEETING_TYPE' => 'Menambahkan Jenis Rapat',
            'UPDATE_MEETING_TYPE' => 'Memperbarui Jenis Rapat',
            'DELETE_MEETING_TYPE' => 'Menghapus Jenis Rapat',
            'CREATE_MEETING_ROOM' => 'Menambahkan Ruang Rapat',
            'UPDATE_MEETING_ROOM' => 'Memperbarui Ruang Rapat',
            'DELETE_MEETING_ROOM' => 'Menghapus Ruang Rapat',
            'CREATE_MEETING_PLATFORM' => 'Menambahkan Platform Rapat',
            'UPDATE_MEETING_PLATFORM' => 'Memperbarui Platform Rapat',
            'DELETE_MEETING_PLATFORM' => 'Menghapus Platform Rapat',
            'CREATE_DISPOSITION_INSTRUCTION' => 'Menambahkan Instruksi Disposisi',
            'UPDATE_DISPOSITION_INSTRUCTION' => 'Memperbarui Instruksi Disposisi',
            'DELETE_DISPOSITION_INSTRUCTION' => 'Menghapus Instruksi Disposisi',
            'CREATE_KPI_CATEGORY' => 'Menambahkan Kategori KPI',
            'UPDATE_KPI_CATEGORY' => 'Memperbarui Kategori KPI',
            'DELETE_KPI_CATEGORY' => 'Menghapus Kategori KPI',
            'CREATE_KPI_PERIOD' => 'Menambahkan Periode KPI',
            'UPDATE_KPI_PERIOD' => 'Memperbarui Periode KPI',
            'DELETE_KPI_PERIOD' => 'Menghapus Periode KPI',
            'CREATE_LETTER_TYPE' => 'Menambahkan Jenis Surat',
            'UPDATE_LETTER_TYPE' => 'Memperbarui Jenis Surat',
            'DELETE_LETTER_TYPE' => 'Menghapus Jenis Surat',
            'CREATE_KPI_UNIT' => 'Menambahkan Satuan Ukur KPI',
            'UPDATE_KPI_UNIT' => 'Memperbarui Satuan Ukur KPI',
            'DELETE_KPI_UNIT' => 'Menghapus Satuan Ukur KPI',
            'CREATE_DOCUMENT_CLASSIFICATION' => 'Menambahkan Status & Kerahasiaan Dokumen',
            'UPDATE_DOCUMENT_CLASSIFICATION' => 'Memperbarui Status & Kerahasiaan Dokumen',
            'DELETE_DOCUMENT_CLASSIFICATION' => 'Menghapus Status & Kerahasiaan Dokumen',
            'CREATE_DOCUMENT_STATUS' => 'Menambahkan Status Kelayakan Dokumen',
            'UPDATE_DOCUMENT_STATUS' => 'Memperbarui Status Kelayakan Dokumen',
            'DELETE_DOCUMENT_STATUS' => 'Menghapus Status Kelayakan Dokumen',
            'DOWNLOAD_ATTACHMENT' => 'Mengunduh Berkas Lampiran',
            'PREVIEW_ATTACHMENT' => 'Mempratinjau Berkas Lampiran',
            'DELETE_ATTACHMENT' => 'Menghapus Berkas Lampiran',
            'LOGIN' => 'Masuk ke Sistem (Login)',
            'LOGOUT' => 'Keluar dari Sistem (Logout)',
        ];
    }

    /**
     * Accessor for translated action label.
     */
    public function getActionLabelAttribute(): string
    {
        $dict = self::actionDictionary();
        if (isset($dict[$this->action])) {
            return $dict[$this->action];
        }

        // Clean fallback
        $humanized = str_replace(['_', '-'], ' ', (string) $this->action);
        return ucwords(strtolower($humanized));
    }
}
