<?php

use App\Http\Controllers\CertificateVerificationController;
use App\Http\Controllers\FileViewController;
use App\Http\Controllers\Hrms\AttendanceApiController;
use App\Http\Controllers\Hrms\HrmsAttendanceImportTemplateController;
use App\Http\Controllers\Hrms\HrmsJobAnnouncementDownloadController;
use App\Http\Controllers\Hrms\LeaveApiController;
use App\Http\Controllers\Hrms\RecruitmentApiController;
use App\Http\Controllers\Hrms\ReportsApiController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| HRMS web routes (Filament admin panel registers UI routes automatically).
|--------------------------------------------------------------------------
*/

Route::get('/certificate/verify/{regNo}', [CertificateVerificationController::class, 'show'])
    ->where('regNo', '[^/]+')
    ->name('certificate.verify');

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

Route::middleware([
    'auth',
    \App\Http\Middleware\EnsureEmailVerified::class,
    \App\Http\Middleware\LoadUserRoles::class,
])->prefix('hrms-api')->group(function (): void {
    Route::middleware(['hrms.ability:attendance.view'])->prefix('attendance')->group(function (): void {
        Route::get('/', [AttendanceApiController::class, 'index'])->name('hrms.api.attendance.index');
        Route::get('/today', [AttendanceApiController::class, 'today'])->name('hrms.api.attendance.today');
        Route::get('/today/summary', [AttendanceApiController::class, 'todaySummary'])->name('hrms.api.attendance.today.summary');
        Route::get('/employee/{employeeId}/monthly-summary', [AttendanceApiController::class, 'monthlySummary'])
            ->whereNumber('employeeId')
            ->name('hrms.api.attendance.monthly');
        Route::get('/employee/{employeeId}', [AttendanceApiController::class, 'employeeHistory'])
            ->whereNumber('employeeId')
            ->name('hrms.api.attendance.employee');
        Route::get('/reports/wing-day', [AttendanceApiController::class, 'wingDay'])->name('hrms.api.attendance.reports.wing-day');
        Route::get('/reports/late', [AttendanceApiController::class, 'lateList'])->name('hrms.api.attendance.reports.late');
        Route::get('/reports/missing-check-out', [AttendanceApiController::class, 'missingCheckOut'])->name('hrms.api.attendance.reports.missing-checkout');
    });

    Route::middleware(['hrms.ability:attendance.mark'])->prefix('attendance')->group(function (): void {
        Route::post('/check-in', [AttendanceApiController::class, 'checkIn'])->name('hrms.api.attendance.check-in');
        Route::post('/check-out', [AttendanceApiController::class, 'checkOut'])->name('hrms.api.attendance.check-out');
        Route::post('/manual', [AttendanceApiController::class, 'manual'])->name('hrms.api.attendance.manual');
    });

    Route::prefix('leave')->group(function (): void {
        Route::middleware(['hrms.ability:leave.view'])->group(function (): void {
            Route::get('/types', [LeaveApiController::class, 'types'])->name('hrms.api.leave.types');
            Route::get('/requests', [LeaveApiController::class, 'index'])->name('hrms.api.leave.requests');
            Route::get('/balance/{employeeId}', [LeaveApiController::class, 'balance'])
                ->whereNumber('employeeId')
                ->name('hrms.api.leave.balance');
        });

        Route::middleware(['hrms.ability:leave.approve'])->group(function (): void {
            Route::get('/requests/pending', [LeaveApiController::class, 'pending'])->name('hrms.api.leave.requests.pending');
            Route::patch('/requests/{id}/approve', [LeaveApiController::class, 'approve'])->name('hrms.api.leave.requests.approve');
            Route::patch('/requests/{id}/reject', [LeaveApiController::class, 'reject'])->name('hrms.api.leave.requests.reject');
        });

        Route::middleware(['hrms.ability:leave.submit'])->post('/request', [LeaveApiController::class, 'store'])->name('hrms.api.leave.request');
        Route::patch('/requests/{id}/cancel', [LeaveApiController::class, 'cancel'])->name('hrms.api.leave.requests.cancel');
    });

    Route::prefix('jobs')->group(function (): void {
        Route::middleware(['hrms.ability:recruitment.view'])->group(function (): void {
            Route::get('/', [RecruitmentApiController::class, 'jobsIndex'])->name('hrms.api.jobs.index');
            Route::get('/{id}', [RecruitmentApiController::class, 'jobsShow'])
                ->whereNumber('id')
                ->name('hrms.api.jobs.show');
        });
        Route::middleware(['hrms.ability:recruitment.create'])->post('/', [RecruitmentApiController::class, 'jobsStore'])->name('hrms.api.jobs.store');
        Route::middleware(['hrms.ability:recruitment.manage'])->group(function (): void {
            Route::patch('/{id}', [RecruitmentApiController::class, 'jobsUpdate'])
                ->whereNumber('id')
                ->name('hrms.api.jobs.update');
            Route::patch('/{id}/status', [RecruitmentApiController::class, 'jobsUpdateStatus'])
                ->whereNumber('id')
                ->name('hrms.api.jobs.status');
        });
        Route::middleware(['hrms.ability:recruitment.delete'])->delete('/{id}', [RecruitmentApiController::class, 'jobsDestroy'])
            ->whereNumber('id')
            ->name('hrms.api.jobs.destroy');
    });

    Route::middleware(['hrms.ability:reports.view'])->prefix('reports')->group(function (): void {
        Route::get('/dashboard', [ReportsApiController::class, 'dashboard'])->name('hrms.api.reports.dashboard');
        Route::get('/attendance/daily', [ReportsApiController::class, 'attendanceDaily'])->name('hrms.api.reports.attendance.daily');
        Route::get('/attendance/monthly', [ReportsApiController::class, 'attendanceMonthly'])->name('hrms.api.reports.attendance.monthly');
        Route::get('/attendance/late', [ReportsApiController::class, 'attendanceLate'])->name('hrms.api.reports.attendance.late');
        Route::get('/attendance/absent', [ReportsApiController::class, 'attendanceAbsent'])->name('hrms.api.reports.attendance.absent');
        Route::get('/attendance/missing-check-out', [ReportsApiController::class, 'attendanceMissingCheckOut'])->name('hrms.api.reports.attendance.missing-checkout');
        Route::get('/employees/employment-types', [ReportsApiController::class, 'employeesEmploymentTypes'])->name('hrms.api.reports.employees.types');
        Route::get('/employees/status-summary', [ReportsApiController::class, 'employeesStatusSummary'])->name('hrms.api.reports.employees.status');
    });
});

require __DIR__.'/hrms-legacy-url-redirects.php';
