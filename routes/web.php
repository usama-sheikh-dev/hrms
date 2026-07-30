<?php

use App\Http\Controllers\FileViewController;
use App\Http\Controllers\Hrms\HrmsAttendanceImportTemplateController;
use App\Http\Controllers\Hrms\HrmsJobAnnouncementDownloadController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| HRMS web routes (Filament admin panel registers UI routes automatically).
|--------------------------------------------------------------------------
*/

Route::get('/', function () {
    if (\Illuminate\Support\Facades\Auth::check()) {
        return redirect()->route('filament.admin.pages.dashboard');
    }

    return redirect()->to('/admin/login');
});

Route::get('index', fn () => redirect()->route('filament.admin.pages.dashboard'));

Route::middleware(['auth'])->get('admin/auth/profile', function () {
    return redirect()->route('filament.admin.pages.profile');
})->name('filament.admin.auth.profile');

Route::middleware(['auth'])->group(function (): void {
    Route::get('file/view', [FileViewController::class, 'view'])->name('file.view');
    Route::get('file/download', [FileViewController::class, 'download'])->name('file.download');
});

Route::middleware([
    'auth',
    \App\Http\Middleware\EnsureEmailVerified::class,
    \App\Http\Middleware\LoadUserRoles::class,
    'hrms.ability:attendance.import',
])->get('admin/attendances/import-template', [HrmsAttendanceImportTemplateController::class, 'download'])
    ->name('hrms.attendance.import-template');

Route::permanentRedirect('/admin/hrms/attendance/import-template', '/admin/attendances/import-template');

Route::middleware([
    'auth',
    \App\Http\Middleware\EnsureEmailVerified::class,
    \App\Http\Middleware\LoadUserRoles::class,
])->get('admin/jobs/{job}/announcement', [HrmsJobAnnouncementDownloadController::class, 'download'])
    ->name('hrms.jobs.announcement.download');

require __DIR__.'/hrms-legacy-url-redirects.php';
