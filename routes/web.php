<?php

use App\Http\Controllers\FileViewController;
use App\Http\Controllers\Hrms\HrmsAttendanceImportTemplateController;
use App\Http\Controllers\Hrms\HrmsHospitalRegistrationFormDownloadController;
use App\Http\Controllers\Hrms\HrmsJobAnnouncementDownloadController;
use App\Http\Controllers\NvqfSsoConsumeController;
use App\Http\Controllers\NvqfSsoLaunchController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| HRMS web routes (Filament admin panel registers UI routes automatically).
|--------------------------------------------------------------------------
*/

Route::middleware(['web', 'throttle:30,1'])->group(function (): void {
    Route::get('/sso/consume', NvqfSsoConsumeController::class)->name('nvqf.sso.consume');
});

Route::middleware(['web', 'auth'])->group(function (): void {
    Route::get('/sso/launch/{nvqf_system}', NvqfSsoLaunchController::class)
        ->name('nvqf.sso.launch');
});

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
])->get('admin/attendances/export-download/{token}', [\App\Http\Controllers\Hrms\HrmsAttendanceExportDownloadController::class, 'download'])
    ->where('token', '[a-f0-9]{32}')
    ->name('hrms.attendance.export.download');

Route::middleware([
    'auth',
    \App\Http\Middleware\EnsureEmailVerified::class,
    \App\Http\Middleware\LoadUserRoles::class,
])->get('admin/reports/employee-analytics/export-download/{token}', [\App\Http\Controllers\Hrms\HrmsEmployeeAnalyticsExportDownloadController::class, 'download'])
    ->where('token', '[a-f0-9]{32}')
    ->name('hrms.employee-analytics.export.download');

Route::middleware([
    'auth',
    \App\Http\Middleware\EnsureEmailVerified::class,
    \App\Http\Middleware\LoadUserRoles::class,
])->get('admin/reports/leave/export-download/{token}', [\App\Http\Controllers\Hrms\HrmsLeaveReportExportDownloadController::class, 'download'])
    ->where('token', '[a-f0-9]{32}')
    ->name('hrms.leave-report.export.download');

Route::middleware([
    'auth',
    \App\Http\Middleware\EnsureEmailVerified::class,
    \App\Http\Middleware\LoadUserRoles::class,
])->get('admin/employees/profile-export-download/{token}', [\App\Http\Controllers\Hrms\HrmsEmployeeProfileExportDownloadController::class, 'download'])
    ->where('token', '[a-f0-9]{32}')
    ->name('hrms.employee-profile.export.download');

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

Route::middleware([
    'auth',
    \App\Http\Middleware\EnsureEmailVerified::class,
    \App\Http\Middleware\LoadUserRoles::class,
])->get('admin/jobs/{job}/announcement/print', [HrmsJobAnnouncementDownloadController::class, 'print'])
    ->name('hrms.jobs.announcement.print');

Route::middleware([
    'auth',
    \App\Http\Middleware\EnsureEmailVerified::class,
    \App\Http\Middleware\LoadUserRoles::class,
])->get('admin/employees/{employee}/hospital-registration-form', [HrmsHospitalRegistrationFormDownloadController::class, 'download'])
    ->name('hrms.employees.hospital-registration.download');

require __DIR__.'/hrms-legacy-url-redirects.php';
