<?php

use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return auth()->check() ? redirect()->route('dashboard') : redirect()->route('login');
});

Route::get('/dashboard', [\App\Http\Controllers\DashboardController::class, 'index'])
    ->middleware(['auth', 'verified'])
    ->name('dashboard');

// Konfirmasi Kehadiran Rapat (RSVP Publik via Token Email)
Route::get('/meetings/rsvp/{token}/{status}', [\App\Http\Controllers\MeetingController::class, 'respondRsvp'])
    ->whereIn('status', ['attending', 'declined'])
    ->middleware('throttle:30,1')
    ->name('meetings.rsvp');
Route::post('/meetings/rsvp/{token}/reason', [\App\Http\Controllers\MeetingController::class, 'saveRsvpReason'])
    ->middleware('throttle:30,1')
    ->name('meetings.rsvp-reason');


Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');

    // Notifikasi Sistem
    Route::post('/notifications/mark-all-as-read', [\App\Http\Controllers\NotificationController::class, 'markAllAsRead'])->name('notifications.mark-all-as-read');
    Route::post('/notifications/{id}/mark-as-read', [\App\Http\Controllers\NotificationController::class, 'markAsRead'])->name('notifications.mark-as-read');

    // E-Book Panduan Sistem Interaktif (Akses seluruh peran terautentikasi)
    Route::get('/panduan', [\App\Http\Controllers\GuideController::class, 'index'])->name('guide.index');
    Route::get('/panduan/pdf', [\App\Http\Controllers\GuideController::class, 'downloadPdf'])->name('guide.pdf');

    // Lampiran Multi-File Global (Private Storage Terproteksi)
    Route::get('/attachments/{attachment}/download', [\App\Http\Controllers\AttachmentController::class, 'download'])->name('attachments.download');
    Route::get('/attachments/{attachment}/preview', [\App\Http\Controllers\AttachmentController::class, 'preview'])->name('attachments.preview');
    Route::delete('/attachments/{attachment}', [\App\Http\Controllers\AttachmentController::class, 'destroy'])->name('attachments.destroy');

    // Dokumen Master SOP
    Route::get('/documents/generate-number', [\App\Http\Controllers\MasterDocumentController::class, 'generateNumber'])->name('documents.generate-number');
    Route::get('/documents/{document}/download', [\App\Http\Controllers\MasterDocumentController::class, 'download'])->name('documents.download');
    Route::resource('documents', \App\Http\Controllers\MasterDocumentController::class)->except(['create', 'show', 'edit']);

    // Persuratan Internal & Eksternal
    Route::get('/letters/internal', [\App\Http\Controllers\LetterController::class, 'internal'])->name('letters.internal');
    Route::get('/letters/external', [\App\Http\Controllers\LetterController::class, 'external'])->name('letters.external');
    Route::get('/letters/generate-number', [\App\Http\Controllers\LetterController::class, 'generateNumber'])->name('letters.generate-number');
    Route::post('/letters', [\App\Http\Controllers\LetterController::class, 'store'])->name('letters.store');
    Route::put('/letters/{letter}', [\App\Http\Controllers\LetterController::class, 'update'])->name('letters.update');
    Route::patch('/letters/{letter}/followup', [\App\Http\Controllers\LetterController::class, 'updateFollowUp'])->name('letters.update-followup');
    Route::patch('/letters/{letter}/approve', [\App\Http\Controllers\LetterController::class, 'approve'])->name('letters.approve');
    Route::delete('/letters/{letter}', [\App\Http\Controllers\LetterController::class, 'destroy'])->name('letters.destroy');
    Route::get('/letters/{letter}/download', [\App\Http\Controllers\LetterController::class, 'download'])->name('letters.download');

    // Lembar Disposisi Digital
    Route::get('/dispositions', [\App\Http\Controllers\DispositionController::class, 'index'])->name('dispositions.index');
    Route::post('/dispositions', [\App\Http\Controllers\DispositionController::class, 'store'])->name('dispositions.store');
    Route::put('/dispositions/{disposition}', [\App\Http\Controllers\DispositionController::class, 'update'])->name('dispositions.update');
    Route::patch('/dispositions/{disposition}/status', [\App\Http\Controllers\DispositionController::class, 'updateStatus'])->name('dispositions.update-status');
    Route::get('/dispositions/{disposition}/pdf', [\App\Http\Controllers\DispositionController::class, 'exportPdf'])->name('dispositions.pdf');
    Route::delete('/dispositions/{disposition}', [\App\Http\Controllers\DispositionController::class, 'destroy'])->name('dispositions.destroy');

    // Manajemen Rapat & Repositori E-Notulen
    Route::get('/meetings', [\App\Http\Controllers\MeetingController::class, 'index'])->name('meetings.index');
    Route::get('/minutes', [\App\Http\Controllers\MeetingController::class, 'minutesIndex'])->name('minutes.index');
    Route::post('/minutes/archive', [\App\Http\Controllers\MeetingController::class, 'storePastArchive'])->name('minutes.archive.store');
    Route::get('/minutes/{meeting}', [\App\Http\Controllers\MeetingController::class, 'show'])->whereNumber('meeting')->name('minutes.show');
    Route::post('/meetings', [\App\Http\Controllers\MeetingController::class, 'store'])->name('meetings.store');
    Route::get('/meetings/{meeting}', [\App\Http\Controllers\MeetingController::class, 'show'])->name('meetings.show');
    Route::put('/meetings/{meeting}', [\App\Http\Controllers\MeetingController::class, 'update'])->name('meetings.update');
    Route::patch('/meetings/{meeting}/status', [\App\Http\Controllers\MeetingController::class, 'updateStatus'])->name('meetings.update-status');
    Route::match(['post', 'put', 'patch'], '/meetings/{meeting}/minutes', [\App\Http\Controllers\MeetingController::class, 'updateMinutes'])->name('meetings.update-minutes');
    Route::patch('/meetings/{meeting}/rsvp', [\App\Http\Controllers\MeetingController::class, 'respondRsvpInApp'])->name('meetings.rsvp-self');
    Route::delete('/meetings/{meeting}', [\App\Http\Controllers\MeetingController::class, 'destroy'])->name('meetings.destroy');
    Route::get('/meetings/{meeting}/download', [\App\Http\Controllers\MeetingController::class, 'downloadAttachment'])->name('meetings.download');
    Route::get('/meetings/{meeting}/minutes-attachment', [\App\Http\Controllers\MeetingController::class, 'downloadMinutesAttachment'])->name('meetings.minutes-attachment');
    Route::get('/meetings/{meeting}/pdf', [\App\Http\Controllers\MeetingController::class, 'exportPdf'])->name('meetings.pdf');
    
    // Pencatatan Indikator Kinerja (KPI) Fleksibel
    Route::get('/kpis', [\App\Http\Controllers\KpiController::class, 'index'])->name('kpis.index');
    Route::get('/kpis/report-summary/pdf', [\App\Http\Controllers\KpiController::class, 'exportPdfSummary'])->name('kpis.report_summary.pdf');
    Route::post('/kpis', [\App\Http\Controllers\KpiController::class, 'store'])->name('kpis.store');
    Route::put('/kpis/{kpi}', [\App\Http\Controllers\KpiController::class, 'update'])->name('kpis.update');
    Route::post('/kpis/{kpi}/progress', [\App\Http\Controllers\KpiController::class, 'updateProgress'])->name('kpis.update-progress');
    Route::get('/kpis/{kpi}/evidence', [\App\Http\Controllers\KpiController::class, 'downloadEvidence'])->name('kpis.evidence');
    Route::delete('/kpis/{kpi}', [\App\Http\Controllers\KpiController::class, 'destroy'])->name('kpis.destroy');
    
    // Log Aktivitas / Audit Trail (dikendalikan oleh hak akses read_activity_log)
    Route::get('/activity-logs', [\App\Http\Controllers\ActivityLogController::class, 'index'])->name('activity-logs.index');

    // Khusus Super Admin (Kelola Pengguna, Hak Akses & PJS, dan Data Master)
    Route::middleware('role:super_admin')->group(function () {
        Route::resource('users', \App\Http\Controllers\UserController::class)->except(['create', 'show', 'edit']);
        Route::patch('/users/{id}/restore', [\App\Http\Controllers\UserController::class, 'restore'])->name('users.restore');
        Route::get('/permissions', [\App\Http\Controllers\PermissionController::class, 'index'])->name('permissions.index');
        Route::put('/permissions/{user}', [\App\Http\Controllers\PermissionController::class, 'updateUserPermissions'])->name('permissions.update');
        Route::post('/permissions/{user}/pjs', [\App\Http\Controllers\PermissionController::class, 'updateUserPjs'])->name('permissions.update-pjs');
        Route::delete('/permissions/{user}/pjs', [\App\Http\Controllers\PermissionController::class, 'revokeUserPjs'])->name('permissions.revoke-pjs');

        // Manajemen Data Master
        Route::resource('departments', \App\Http\Controllers\DepartmentController::class)->except(['create', 'show', 'edit']);
        Route::resource('meeting-types', \App\Http\Controllers\MeetingTypeController::class)->except(['create', 'show', 'edit']);
        Route::resource('kpi-categories', \App\Http\Controllers\KpiCategoryController::class)->except(['create', 'show', 'edit']);
        Route::resource('meeting-rooms', \App\Http\Controllers\MeetingRoomController::class)->except(['create', 'show', 'edit']);
        Route::resource('meeting-platforms', \App\Http\Controllers\MeetingPlatformController::class)->except(['create', 'show', 'edit']);
        Route::resource('employees', \App\Http\Controllers\EmployeeController::class)->except(['create', 'show', 'edit']);
        Route::resource('kpi-periods', \App\Http\Controllers\KpiPeriodController::class)->except(['create', 'show', 'edit']);
        Route::resource('document-types', \App\Http\Controllers\DocumentTypeController::class)->except(['create', 'show', 'edit']);
        Route::resource('disposition-instructions', \App\Http\Controllers\DispositionInstructionController::class)->except(['create', 'show', 'edit']);
        Route::resource('master-roles', \App\Http\Controllers\MasterRoleController::class)->except(['create', 'show', 'edit']);
        Route::resource('letter-types', \App\Http\Controllers\LetterTypeController::class)->except(['create', 'show', 'edit']);
        Route::resource('kpi-units', \App\Http\Controllers\KpiUnitController::class)->except(['create', 'show', 'edit']);
        Route::resource('document-classifications', \App\Http\Controllers\DocumentClassificationController::class)->except(['create', 'show', 'edit']);
        Route::resource('document-statuses', \App\Http\Controllers\DocumentStatusController::class)->except(['create', 'show', 'edit']);
    });
});

require __DIR__.'/auth.php';
