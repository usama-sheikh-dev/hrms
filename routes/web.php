<?php

use App\Http\Controllers\CertificateVerificationController;
use App\Http\Controllers\Hrms\AttendanceApiController;
use App\Http\Controllers\Hrms\HrmsAttendanceImportTemplateController;
use App\Http\Controllers\Hrms\LeaveApiController;
use App\Http\Controllers\Hrms\RecruitmentApiController;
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
        Route::get('/reports/department-day', [AttendanceApiController::class, 'departmentDay'])->name('hrms.api.attendance.reports.department-day');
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
            Route::get('/{id}/applications', [RecruitmentApiController::class, 'jobApplicationsPipeline'])
                ->whereNumber('id')
                ->name('hrms.api.jobs.applications');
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

    Route::prefix('candidates')->group(function (): void {
        Route::middleware(['hrms.ability:recruitment.view'])->group(function (): void {
            Route::get('/', [RecruitmentApiController::class, 'candidatesIndex'])->name('hrms.api.candidates.index');
            Route::get('/{id}', [RecruitmentApiController::class, 'candidatesShow'])
                ->whereNumber('id')
                ->name('hrms.api.candidates.show');
        });
        Route::middleware(['hrms.ability:recruitment.create'])->group(function (): void {
            Route::post('/', [RecruitmentApiController::class, 'candidatesStore'])->name('hrms.api.candidates.store');
            Route::post('/{id}/resume', [RecruitmentApiController::class, 'candidatesUploadResume'])
                ->whereNumber('id')
                ->name('hrms.api.candidates.resume');
        });
        Route::middleware(['hrms.ability:recruitment.manage'])->patch('/{id}', [RecruitmentApiController::class, 'candidatesUpdate'])
            ->whereNumber('id')
            ->name('hrms.api.candidates.update');
        Route::middleware(['hrms.ability:recruitment.delete'])->delete('/{id}', [RecruitmentApiController::class, 'candidatesDestroy'])
            ->whereNumber('id')
            ->name('hrms.api.candidates.destroy');
    });

    Route::prefix('job-applications')->group(function (): void {
        Route::middleware(['hrms.ability:recruitment.create'])->post('/', [RecruitmentApiController::class, 'applicationsStore'])->name('hrms.api.job-applications.store');
        Route::middleware(['hrms.ability:recruitment.manage'])->patch('/{id}/stage', [RecruitmentApiController::class, 'applicationsUpdateStage'])
            ->whereNumber('id')
            ->name('hrms.api.job-applications.stage');
    });

    Route::prefix('interviews')->group(function (): void {
        Route::middleware(['hrms.ability:recruitment.view'])->get('/', [RecruitmentApiController::class, 'interviewsIndex'])->name('hrms.api.interviews.index');
        Route::middleware(['hrms.ability:recruitment.create'])->post('/', [RecruitmentApiController::class, 'interviewsStore'])->name('hrms.api.interviews.store');
        Route::middleware(['hrms.ability:recruitment.manage'])->patch('/{id}', [RecruitmentApiController::class, 'interviewsUpdate'])
            ->whereNumber('id')
            ->name('hrms.api.interviews.update');
    });

    Route::post('job-applications/{job_application}/convert', [RecruitmentApiController::class, 'convertApplicationToEmployee'])
        ->whereNumber('job_application')
        ->name('hrms.api.job-applications.convert');

    Route::middleware(['hrms.ability:employee.view'])->get('employees/{employeeId}/onboarding', [RecruitmentApiController::class, 'employeeOnboardingIndex'])
        ->whereNumber('employeeId')
        ->name('hrms.api.employees.onboarding');

    Route::middleware(['hrms.ability:employee.update'])->patch('onboarding-items/{id}/complete', [RecruitmentApiController::class, 'employeeOnboardingComplete'])
        ->whereNumber('id')
        ->name('hrms.api.onboarding-items.complete');
});

require __DIR__.'/hrms-legacy-url-redirects.php';
