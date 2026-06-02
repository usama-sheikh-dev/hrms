<?php

use App\Http\Controllers\AdvanceduiController;
use App\Http\Controllers\AppsController;
use App\Http\Controllers\AuthenticationController;
use App\Http\Controllers\CertificateVerificationController;
use App\Http\Controllers\ChartsController;
use App\Http\Controllers\DashboardsController;
use App\Http\Controllers\ErrorController;
use App\Http\Controllers\FormsController;
use App\Http\Controllers\Hrms\AttendanceApiController;
use App\Http\Controllers\Hrms\HrmsAttendanceImportTemplateController;
use App\Http\Controllers\Api\HrmsPerformanceController;
use App\Http\Controllers\Hrms\LeaveApiController;
use App\Http\Controllers\Hrms\RecruitmentApiController;
use App\Http\Controllers\IconsController;
use App\Http\Controllers\InstituteRegistration\InstituteRegistrationStepController;
use App\Http\Controllers\MapsController;
use App\Http\Controllers\NvqfDashboardController;
use App\Http\Controllers\PagesController;
use App\Http\Controllers\TablesController;
use App\Http\Controllers\UielementsController;
use App\Http\Controllers\UtilitiesController;
use App\Http\Controllers\VisitAssignmentController;
use App\Http\Controllers\VisitInvitationResponseController;
use App\Http\Controllers\VisitRecommendationResponseController;
use App\Http\Controllers\WidgetsController;
use Illuminate\Support\Facades\Route;

// use App\Http\Controllers\Controller;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "web" middleware group. Make something great!
|
*/

// Route::get('', [Controller::class, 'index']);

// AUTHENTICATION //
// Note: Login, Register, OTP Verify, QR Instructions, and PDF Download routes
// are now handled by Filament Pages and are auto-registered by Filament.
// See: app/Filament/Pages/Register.php, OtpVerify.php, QrInstructions.php, DownloadRegistrationPdf.php
// and app/Filament/Auth/Pages/Login.php

/** Public NAVTTC institute registration certificate verification (QR code target). */
Route::get('/certificate/verify/{regNo}', [CertificateVerificationController::class, 'show'])
    ->where('regNo', '[^/]+')
    ->name('certificate.verify');

// DASHBOARDS //
Route::get('/', function () {
    if (\Illuminate\Support\Facades\Auth::check()) {
        return redirect()->route('filament.admin.pages.dashboard');
    }

    return redirect()->to('/admin/login');
});
Route::get('index', function () {
    return redirect()->route('filament.admin.pages.dashboard');
}); // Old Filament Dashboard

/**
 * Filament compatibility route:
 * Some parts of Filament (or customized user menu) may still reference the legacy route name
 * `filament.admin.auth.profile`. Our system uses the custom Profile page at
 * `filament.admin.pages.profile`, so we provide an alias route.
 */
Route::middleware(['auth'])->get('admin/auth/profile', function () {
    return redirect()->route('filament.admin.pages.profile');
})->name('filament.admin.auth.profile');

Route::middleware(['auth'])->get('admin/registration-dashboard', function () {
    return redirect()->to('/admin/dashboard');
})->name('admin.registration-dashboard');

/** HRMS attendance bulk-import example workbook (same permission as manual create). */
Route::middleware([
    'auth',
    \App\Http\Middleware\EnsureEmailVerified::class,
    \App\Http\Middleware\LoadUserRoles::class,
    'hrms.ability:attendance.import',
])->get('admin/hrms/attendance/import-template', [HrmsAttendanceImportTemplateController::class, 'download'])
    ->name('hrms.attendance.import-template');

/** HRMS — JSON APIs (session auth + RBAC middleware on sys_permissions). */
Route::middleware([
    'auth',
    \App\Http\Middleware\EnsureEmailVerified::class,
    \App\Http\Middleware\LoadUserRoles::class,
])->prefix('hrms-api')->group(function (): void {
    Route::middleware(['hrms.ability:attendance.view'])->prefix('attendance')->group(function (): void {
        Route::get('/', [AttendanceApiController::class, 'index'])->name('hrms.api.attendance.index');
        Route::get('/today', [AttendanceApiController::class, 'today'])->name('hrms.api.attendance.today');
        Route::get('/today/summary', [AttendanceApiController::class, 'todaySummary'])->name('hrms.api.attendance.today.summary');
        Route::get('/employee/{employeeId}/monthly-summary', [AttendanceApiController::class, 'monthlySummary'])->name('hrms.api.attendance.monthly');
        Route::get('/employee/{employeeId}', [AttendanceApiController::class, 'employeeHistory'])->name('hrms.api.attendance.employee');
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
        /** Cancel: employee (leave.update), HR manager (leave.approve), or support (handled in controller + workflow). */
        Route::patch('/requests/{id}/cancel', [LeaveApiController::class, 'cancel'])->name('hrms.api.leave.requests.cancel');
    });

    Route::middleware(['hrms.ability:employee.view'])->prefix('performance')->group(function (): void {
        Route::get('/goals', [HrmsPerformanceController::class, 'listGoals'])->name('hrms.api.performance.goals.index');
        Route::post('/goals', [HrmsPerformanceController::class, 'storeGoal'])->name('hrms.api.performance.goals.store');
        Route::patch('/goals/{id}/status', [HrmsPerformanceController::class, 'updateGoalStatus'])
            ->whereNumber('id')
            ->name('hrms.api.performance.goals.status');
        Route::get('/reviews', [HrmsPerformanceController::class, 'listReviews'])->name('hrms.api.performance.reviews.index');
        Route::post('/reviews', [HrmsPerformanceController::class, 'storeReview'])->name('hrms.api.performance.reviews.store');
        Route::post('/reviews/{id}/submit', [HrmsPerformanceController::class, 'submitReview'])
            ->whereNumber('id')
            ->name('hrms.api.performance.reviews.submit');
        Route::post('/feedback', [HrmsPerformanceController::class, 'storeFeedback'])->name('hrms.api.performance.feedback.store');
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

    Route::post('recruitment/applications/{id}/convert', [RecruitmentApiController::class, 'convertApplicationToEmployee'])
        ->whereNumber('id')
        ->name('hrms.api.recruitment.applications.convert');

    Route::middleware(['hrms.ability:employee.view'])->get('employees/{employeeId}/onboarding', [RecruitmentApiController::class, 'employeeOnboardingIndex'])
        ->whereNumber('employeeId')
        ->name('hrms.api.employees.onboarding');

    Route::middleware(['hrms.ability:employee.update'])->patch('onboarding-items/{id}/complete', [RecruitmentApiController::class, 'employeeOnboardingComplete'])
        ->whereNumber('id')
        ->name('hrms.api.onboarding-items.complete');
});

// Keep the NVQS dashboard on a non-conflicting URL:
Route::get('admin/nvqf-dashboard', [DashboardsController::class, 'index']); // NVQS Dashboard (non-Filament)
Route::get('index-original', [DashboardsController::class, 'indexBackup']); // Backup of original dashboard
Route::get('index-backup', [DashboardsController::class, 'indexBackup']); // Alias for backup
Route::get('index2', [DashboardsController::class, 'index2']);
Route::get('index3', [DashboardsController::class, 'index3']);
Route::get('index4', [DashboardsController::class, 'index4']);
Route::get('index5', [DashboardsController::class, 'index5']);
Route::get('index6', [DashboardsController::class, 'index6']);
Route::get('index7', [DashboardsController::class, 'index7']);
Route::get('index8', [DashboardsController::class, 'index8']);
Route::get('index9', [DashboardsController::class, 'index9']);
Route::get('index10', [DashboardsController::class, 'index10']);
Route::get('index11', [DashboardsController::class, 'index11']);
Route::get('index12', [DashboardsController::class, 'index12']);
Route::get('index13', [DashboardsController::class, 'index13']);
Route::get('index14', [DashboardsController::class, 'index14']);
Route::get('index15', [DashboardsController::class, 'index15']);
Route::get('index16', [DashboardsController::class, 'index16']);
Route::get('nvqf-dashboard', [NvqfDashboardController::class, 'index']);

// PAGES //
Route::get('blog', [PagesController::class, 'blog']);
Route::get('blog-details', [PagesController::class, 'blog_details']);
Route::get('blog-create', [PagesController::class, 'blog_create']);
Route::get('chat', [PagesController::class, 'chat']);
Route::get('empty', [PagesController::class, 'empty']);
Route::get('faqs', [PagesController::class, 'faqs']);
Route::get('filemanager', [PagesController::class, 'filemanager']);
Route::get('invoice-create', [PagesController::class, 'invoice_create']);
Route::get('invoice-details', [PagesController::class, 'invoice_details']);
Route::get('invoice-list', [PagesController::class, 'invoice_list']);
Route::get('landing', [PagesController::class, 'landing']);
Route::get('mail-settings', [PagesController::class, 'mail_settings']);
Route::get('mail', [PagesController::class, 'mail']);
Route::get('pricing', [PagesController::class, 'pricing']);
Route::get('profile', [PagesController::class, 'profile']);
Route::get('profile-settings', [PagesController::class, 'profile_settings']);
Route::get('reviews', [PagesController::class, 'reviews']);
Route::get('search-results', [PagesController::class, 'search_results']);
Route::get('team', [PagesController::class, 'team']);
Route::get('terms-conditions', [PagesController::class, 'terms_conditions']);
Route::get('timeline', [PagesController::class, 'timeline']);
Route::get('todo-list', [PagesController::class, 'todo_list']);

// AUTHENTICATION //
Route::get('comingsoon', [AuthenticationController::class, 'comingsoon']);
Route::get('create-password-basic', [AuthenticationController::class, 'create_password_basic']);
Route::get('create-password-cover', [AuthenticationController::class, 'create_password_cover']);
Route::get('lockscreen-basic', [AuthenticationController::class, 'lockscreen_basic']);
Route::get('lockscreen-cover', [AuthenticationController::class, 'lockscreen_cover']);
Route::get('reset-password-basic', [AuthenticationController::class, 'reset_password_basic']);
Route::get('reset-password-cover', [AuthenticationController::class, 'reset_password_cover']);
Route::get('signup-basic', [AuthenticationController::class, 'signup_basic']);
Route::get('signup-cover', [AuthenticationController::class, 'signup_cover']);
Route::get('signin-basic', [AuthenticationController::class, 'signin_basic']);
Route::get('signin-cover', [AuthenticationController::class, 'signin_cover']);
Route::get('twostep-verification-basic', [AuthenticationController::class, 'twostep_verification_basic']);
Route::get('twostep-verification-cover', [AuthenticationController::class, 'twostep_verification_cover']);
Route::get('under-maintenance', [AuthenticationController::class, 'under_maintenance']);

// ERROR //
Route::get('error401', [ErrorController::class, 'error401']);
Route::get('error404', [ErrorController::class, 'error404']);
Route::get('error500', [ErrorController::class, 'error500']);

// UI ELEMENTS //
Route::get('alerts', [UielementsController::class, 'alerts']);
Route::get('badges', [UielementsController::class, 'badges']);
Route::get('breadcrumbs', [UielementsController::class, 'breadcrumbs']);
Route::get('buttons', [UielementsController::class, 'buttons']);
Route::get('buttongroups', [UielementsController::class, 'buttongroups']);
Route::get('cards', [UielementsController::class, 'cards']);
Route::get('dropdowns', [UielementsController::class, 'dropdowns']);
Route::get('images-figures', [UielementsController::class, 'images_figures']);
Route::get('indicators', [UielementsController::class, 'indicators']);
Route::get('listgroups', [UielementsController::class, 'listgroups']);
Route::get('navs-tabs', [UielementsController::class, 'navs_tabs']);
Route::get('object-fit', [UielementsController::class, 'object_fit']);
Route::get('paginations', [UielementsController::class, 'paginations']);
Route::get('popovers', [UielementsController::class, 'popovers']);
Route::get('progress', [UielementsController::class, 'progress']);
Route::get('spinners', [UielementsController::class, 'spinners']);
Route::get('toasts', [UielementsController::class, 'toasts']);
Route::get('tooltips', [UielementsController::class, 'tooltips']);

// UTILITIES //
Route::get('avatars', [UtilitiesController::class, 'avatars']);
Route::get('borders', [UtilitiesController::class, 'borders']);
Route::get('colors', [UtilitiesController::class, 'colors']);
Route::get('columns', [UtilitiesController::class, 'columns']);
Route::get('css-grid', [UtilitiesController::class, 'css_grid']);
Route::get('flex', [UtilitiesController::class, 'flex']);

// FORMS //
Route::get('form-advanced-select', [FormsController::class, 'form_advanced_select']);
Route::get('form-check-radios', [FormsController::class, 'form_check_radios']);
Route::get('form-color-pickers', [FormsController::class, 'form_color_pickers']);
Route::get('form-counters-markup', [FormsController::class, 'form_counters_markup']);
Route::get('form-datetime-pickers', [FormsController::class, 'form_datetime_pickers']);
Route::get('form-file-uploads', [FormsController::class, 'form_file_uploads']);
Route::get('form-input-groups', [FormsController::class, 'form_input_groups']);
Route::get('form-input-masks', [FormsController::class, 'form_input_masks']);
Route::get('form-input-numbers', [FormsController::class, 'form_input_numbers']);
Route::get('form-inputs', [FormsController::class, 'form_inputs']);
Route::get('form-passwords', [FormsController::class, 'form_passwords']);
Route::get('form-range', [FormsController::class, 'form_range']);
Route::get('form-select', [FormsController::class, 'form_select']);
Route::get('form-switch', [FormsController::class, 'form_switch']);
Route::get('form-wizards', [FormsController::class, 'form_wizards']);
Route::get('form-advanced', [FormsController::class, 'form_advanced']);
Route::get('form-layouts', [FormsController::class, 'form_layouts']);
Route::get('form-select2', [FormsController::class, 'form_select2']);
Route::get('form-validations', [FormsController::class, 'form_validations']);
Route::get('quill-editor', [FormsController::class, 'quill_editor']);

// ADVANCED UI //
Route::get('accordions-collapse', [AdvanceduiController::class, 'accordions_collapse']);
Route::get('draggable-cards', [AdvanceduiController::class, 'draggable_cards']);
Route::get('media-player', [AdvanceduiController::class, 'media_player']);
Route::get('modals-closes', [AdvanceduiController::class, 'modals_closes']);
Route::get('navbars', [AdvanceduiController::class, 'navbars']);
Route::get('offcanvas', [AdvanceduiController::class, 'offcanvas']);
Route::get('ratings', [AdvanceduiController::class, 'ratings']);
Route::get('ribbons', [AdvanceduiController::class, 'ribbons']);
Route::get('scrollspy', [AdvanceduiController::class, 'scrollspy']);
Route::get('skeleton', [AdvanceduiController::class, 'skeleton']);
Route::get('sortable-list', [AdvanceduiController::class, 'sortable_list']);
Route::get('swiperjs', [AdvanceduiController::class, 'swiperjs']);
Route::get('tour', [AdvanceduiController::class, 'tour']);

// WIDGETS //
Route::get('widgets', [WidgetsController::class, 'widgets']);

// APPS //
Route::get('crm-companies', [AppsController::class, 'crm_companies']);
Route::get('crm-contacts', [AppsController::class, 'crm_contacts']);
Route::get('crm-deals', [AppsController::class, 'crm_deals']);
Route::get('crm-leads', [AppsController::class, 'crm_leads']);
Route::get('crypto-buy-sell', [AppsController::class, 'crypto_buy_sell']);
Route::get('crypto-currency-exchange', [AppsController::class, 'crypto_currency_exchange']);
Route::get('crypto-marketcap', [AppsController::class, 'crypto_marketcap']);
Route::get('crypto-transactions', [AppsController::class, 'crypto_transactions']);
Route::get('crypto-wallet', [AppsController::class, 'crypto_wallet']);
Route::get('add-products', [AppsController::class, 'add_products']);
Route::get('cart', [AppsController::class, 'cart']);
Route::get('checkout', [AppsController::class, 'checkout']);
Route::get('edit-products', [AppsController::class, 'edit_products']);
Route::get('order-details', [AppsController::class, 'order_details']);
Route::get('orders', [AppsController::class, 'orders']);
Route::get('product-details', [AppsController::class, 'product_details']);
Route::get('products-list', [AppsController::class, 'products_list']);
Route::get('products', [AppsController::class, 'products']);
Route::get('wishlist', [AppsController::class, 'wishlist']);
Route::get('job-candidate-details', [AppsController::class, 'job_candidate_details']);
Route::get('job-candidate-search', [AppsController::class, 'job_candidate_search']);
Route::get('job-company-search', [AppsController::class, 'job_company_search']);
Route::get('job-details', [AppsController::class, 'job_details']);
Route::get('job-post', [AppsController::class, 'job_post']);
Route::get('job-search', [AppsController::class, 'job_search']);
Route::get('job-list', [AppsController::class, 'job_list']);
Route::get('nft-create', [AppsController::class, 'nft_create']);
Route::get('nft-details', [AppsController::class, 'nft_details']);
Route::get('nft-live-auction', [AppsController::class, 'nft_live_auction']);
Route::get('nft-marketplace', [AppsController::class, 'nft_marketplace']);
Route::get('nft-wallet-integration', [AppsController::class, 'nft_wallet_integration']);
Route::get('projects-create', [AppsController::class, 'projects_create']);
Route::get('projects-list', [AppsController::class, 'projects_list']);
Route::get('projects-overview', [AppsController::class, 'projects_overview']);
Route::get('task-details', [AppsController::class, 'task_details']);
Route::get('task-kanban-board', [AppsController::class, 'task_kanban_board']);
Route::get('task-list-view', [AppsController::class, 'task_list_view']);
Route::get('full-calendar', [AppsController::class, 'full_calendar']);
Route::get('gallery', [AppsController::class, 'gallery']);
Route::get('sweet-alerts', [AppsController::class, 'sweet_alerts']);

// TSBLES //
Route::get('tables', [TablesController::class, 'tables']);
Route::get('grid-tables', [TablesController::class, 'grid_tables']);
Route::get('data-tables', [TablesController::class, 'data_tables']);

// CHARTS //
Route::get('apex-area-charts', [ChartsController::class, 'apex_area_charts']);
Route::get('apex-bar-charts', [ChartsController::class, 'apex_bar_charts']);
Route::get('apex-boxplot-charts', [ChartsController::class, 'apex_boxplot_charts']);
Route::get('apex-bubble-charts', [ChartsController::class, 'apex_bubble_charts']);
Route::get('apex-candlestick-charts', [ChartsController::class, 'apex_candlestick_charts']);
Route::get('apex-column-charts', [ChartsController::class, 'apex_column_charts']);
Route::get('apex-funnel-charts', [ChartsController::class, 'apex_funnel_charts']);
Route::get('apex-heatmap-charts', [ChartsController::class, 'apex_heatmap_charts']);
Route::get('apex-line-charts', [ChartsController::class, 'apex_line_charts']);
Route::get('apex-mixed-charts', [ChartsController::class, 'apex_mixed_charts']);
Route::get('apex-pie-charts', [ChartsController::class, 'apex_pie_charts']);
Route::get('apex-polararea-charts', [ChartsController::class, 'apex_polararea_charts']);
Route::get('apex-radar-charts', [ChartsController::class, 'apex_radar_charts']);
Route::get('apex-radialbar-charts', [ChartsController::class, 'apex_radialbar_charts']);
Route::get('apex-rangearea-charts', [ChartsController::class, 'apex_rangearea_charts']);
Route::get('apex-scatter-charts', [ChartsController::class, 'apex_scatter_charts']);
Route::get('apex-slope-charts', [ChartsController::class, 'apex_slope_charts']);
Route::get('apex-timeline-charts', [ChartsController::class, 'apex_timeline_charts']);
Route::get('apex-treemap-charts', [ChartsController::class, 'apex_treemap_charts']);
Route::get('chartjs-charts', [ChartsController::class, 'chartjs_charts']);
Route::get('echarts', [ChartsController::class, 'echarts']);

// MAPS //
Route::get('google-maps', [MapsController::class, 'google_maps']);
Route::get('leaflet-maps', [MapsController::class, 'leaflet_maps']);
Route::get('vector-maps', [MapsController::class, 'vector_maps']);

// ICONS //
Route::get('icons', [IconsController::class, 'icons']);

// FILE VIEWING //
Route::get('file/view', [\App\Http\Controllers\FileViewController::class, 'view'])->name('file.view');
Route::get('file/download', [\App\Http\Controllers\FileViewController::class, 'download'])->name('file.download');

// Institute Registration (AJAX step saves - single request with multipart files)
// Rate limiting: 10 requests per minute per user to prevent brute force/DoS attacks
Route::middleware(['auth', 'throttle:10,1'])->group(function () {
    // Institute Registration: score preview (used by submission modal)
    Route::get('admin/institute-registration/score-preview', \App\Http\Controllers\InstituteRegistration\ScorePreviewController::class)
        ->name('admin.institute-registration.score-preview');

    Route::post('admin/institute-registration/steps/principal-head', [InstituteRegistrationStepController::class, 'savePrincipalHead'])
        ->name('admin.institute-registration.steps.principal-head');
    Route::get('admin/institute-registration/steps/principal-head/ocr-status', [InstituteRegistrationStepController::class, 'getPrincipalCnicOcrStatus'])
        ->name('admin.institute-registration.steps.principal-head.ocr-status');
    Route::post('admin/institute-registration/steps/principal-head/validate-ocr', [InstituteRegistrationStepController::class, 'validatePrincipalCnicOcr'])
        ->name('admin.institute-registration.steps.principal-head.validate-ocr');
    Route::post('admin/institute-registration/steps/lease-agreement', [InstituteRegistrationStepController::class, 'saveLeaseAgreement'])
        ->name('admin.institute-registration.steps.lease-agreement');
    Route::get('admin/institute-registration/steps/lease-agreement/ocr-status', [InstituteRegistrationStepController::class, 'getLeaseAgreementOcrStatus'])
        ->name('admin.institute-registration.steps.lease-agreement.ocr-status');
    Route::post('admin/institute-registration/steps/lease-agreement/validate-ocr', [InstituteRegistrationStepController::class, 'validateLeaseAgreementOcr'])
        ->name('admin.institute-registration.steps.lease-agreement.validate-ocr');
    Route::post('admin/institute-registration/steps/layout-plan-building-approval', [InstituteRegistrationStepController::class, 'saveLayoutPlanBuildingApproval'])
        ->name('admin.institute-registration.steps.layout-plan-building-approval');
    Route::post('admin/institute-registration/steps/ntn-fbr-registration', [InstituteRegistrationStepController::class, 'saveNtnFbrRegistration'])
        ->name('admin.institute-registration.steps.ntn-fbr-registration');
    Route::get('admin/institute-registration/steps/ntn-fbr-registration/ocr-status', [InstituteRegistrationStepController::class, 'getNtnCertificateOcrStatus'])
        ->name('admin.institute-registration.steps.ntn-fbr-registration.ocr-status');
    Route::post('admin/institute-registration/steps/ntn-fbr-registration/validate-ocr', [InstituteRegistrationStepController::class, 'validateNtnFbrRegistrationOcr'])
        ->name('admin.institute-registration.steps.ntn-fbr-registration.validate-ocr');

    // Test route for OCR queue (remove in production)
    Route::get('admin/test-ocr-queue', function () {
        try {
            $instituteUserId = \App\Helpers\RegistrationHelper::getInstituteUserId();
            if (! $instituteUserId) {
                return response()->json(['error' => 'No institute user found'], 400);
            }

            $testPath = 'test/path/to/file.pdf';
            \App\Jobs\ProcessOcrJob::dispatch($instituteUserId, $testPath, 'ntn_certificate')
                ->onConnection('ocr');

            $jobCount = \Illuminate\Support\Facades\DB::table('tbl_ocr_jobs')
                ->where('queue', config('queue.connections.ocr.queue', 'default'))
                ->where('createdAt', '>=', now()->subMinute())
                ->count();

            return response()->json([
                'success' => true,
                'message' => 'Test job dispatched',
                'instituteUserId' => $instituteUserId,
                'jobs_in_queue' => $jobCount,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ], 500);
        }
    })->middleware('auth')->name('admin.test-ocr-queue');

    Route::post('admin/institute-registration/steps/affidavit-compliance', [InstituteRegistrationStepController::class, 'saveAffidavitCompliance'])
        ->name('admin.institute-registration.steps.affidavit-compliance');
    Route::get('admin/institute-registration/steps/affidavit-compliance/ocr-status', [InstituteRegistrationStepController::class, 'getAffidavitComplianceOcrStatus'])
        ->middleware('throttle:10,1')
        ->name('admin.institute-registration.steps.affidavit-compliance.ocr-status');
    Route::post('admin/institute-registration/steps/affidavit-compliance/validate-ocr', [InstituteRegistrationStepController::class, 'validateAffidavitComplianceOcr'])
        ->middleware('throttle:10,1')
        ->name('admin.institute-registration.steps.affidavit-compliance.validate-ocr');
    Route::post('admin/institute-registration/steps/firm-registration', [InstituteRegistrationStepController::class, 'saveFirmRegistration'])
        ->name('admin.institute-registration.steps.firm-registration');
    Route::get('admin/institute-registration/qualifications-by-sector/{isced_id}', [InstituteRegistrationStepController::class, 'qualificationsBySector'])
        ->name('admin.institute-registration.qualifications-by-sector');
    Route::post('admin/institute-registration/steps/administrative-staff', [InstituteRegistrationStepController::class, 'saveAdministrativeStaff'])
        ->name('admin.institute-registration.steps.administrative-staff');

    // Single staff member CRUD operations
    Route::get('admin/institute-registration/staff', [InstituteRegistrationStepController::class, 'listStaff'])
        ->name('admin.institute-registration.staff.list');
    Route::post('admin/institute-registration/staff', [InstituteRegistrationStepController::class, 'createStaff'])
        ->name('admin.institute-registration.staff.create');
    Route::patch('admin/institute-registration/staff/{id}', [InstituteRegistrationStepController::class, 'updateStaff'])
        ->name('admin.institute-registration.staff.update');
    Route::delete('admin/institute-registration/staff/{id}', [InstituteRegistrationStepController::class, 'deleteStaff'])
        ->name('admin.institute-registration.staff.delete');

    // Single teacher CRUD (Add New Teacher section)
    Route::get('admin/institute-registration/teachers', [InstituteRegistrationStepController::class, 'listTeachers'])
        ->name('admin.institute-registration.teachers.list');
    Route::get('admin/institute-registration/teachers/lookup-by-cnic', [InstituteRegistrationStepController::class, 'lookupTeacherByCnic'])
        ->name('admin.institute-registration.teachers.lookup-by-cnic');
    Route::post('admin/institute-registration/teachers', [InstituteRegistrationStepController::class, 'createTeacher'])
        ->name('admin.institute-registration.teachers.create');
    Route::patch('admin/institute-registration/teachers/{id}', [InstituteRegistrationStepController::class, 'updateTeacher'])
        ->name('admin.institute-registration.teachers.update');
    Route::delete('admin/institute-registration/teachers/{id}', [InstituteRegistrationStepController::class, 'deleteTeacher'])
        ->name('admin.institute-registration.teachers.delete');

    // Single classroom CRUD operations
    Route::get('admin/institute-registration/classrooms', [InstituteRegistrationStepController::class, 'listClassrooms'])
        ->name('admin.institute-registration.classrooms.list');
    Route::post('admin/institute-registration/classrooms', [InstituteRegistrationStepController::class, 'createClassroom'])
        ->name('admin.institute-registration.classrooms.create');
    Route::patch('admin/institute-registration/classrooms/{id}', [InstituteRegistrationStepController::class, 'updateClassroom'])
        ->name('admin.institute-registration.classrooms.update');
    Route::delete('admin/institute-registration/classrooms/{id}', [InstituteRegistrationStepController::class, 'deleteClassroom'])
        ->name('admin.institute-registration.classrooms.delete');
    Route::post('admin/institute-registration/steps/labs-workshop-details', [InstituteRegistrationStepController::class, 'saveLabsWorkshopDetails'])
        ->name('admin.institute-registration.steps.labs-workshop-details');
    Route::post('admin/institute-registration/steps/biometric-attendance-system', [InstituteRegistrationStepController::class, 'saveBiometricAttendanceSystem'])
        ->name('admin.institute-registration.steps.biometric-attendance-system');
    Route::post('admin/institute-registration/steps/cctv-system', [InstituteRegistrationStepController::class, 'saveCctvSystem'])
        ->name('admin.institute-registration.steps.cctv-system');
    Route::post('admin/institute-registration/steps/health-safety', [InstituteRegistrationStepController::class, 'saveHealthSafety'])
        ->name('admin.institute-registration.steps.health-safety');
    Route::post('admin/institute-registration/steps/pwd-accessibility-general-facility', [InstituteRegistrationStepController::class, 'savePwdAccessibilityGeneralFacility'])
        ->name('admin.institute-registration.steps.pwd-accessibility-general-facility');
    Route::post('admin/institute-registration/steps/bank-account-financial-details', [InstituteRegistrationStepController::class, 'saveBankAccountFinancialDetails'])
        ->name('admin.institute-registration.steps.bank-account-financial-details');
    Route::get('admin/institute-registration/steps/bank-account-financial-details/ocr-status', [InstituteRegistrationStepController::class, 'getBankAccountFinancialOcrStatus'])
        ->middleware('throttle:10,1')
        ->name('admin.institute-registration.steps.bank-account-financial-details.ocr-status');
    Route::post('admin/institute-registration/steps/bank-account-financial-details/validate-ocr', [InstituteRegistrationStepController::class, 'validateBankAccountFinancialOcr'])
        ->middleware('throttle:10,1')
        ->name('admin.institute-registration.steps.bank-account-financial-details.validate-ocr');
    Route::post('admin/profile/update-institute-basic-info', [InstituteRegistrationStepController::class, 'saveInstituteBasicInfo'])
        ->name('admin.profile.update-institute-basic-info');

    // Visit Assignment (AJAX save - Alpine-only UI)
    Route::post('admin/visit-details/assign-visits', [VisitAssignmentController::class, 'assign'])
        ->name('admin.visit-details.assign-visits');
    Route::post('admin/visit-details/check-visit-cap', [VisitAssignmentController::class, 'checkVisitCap'])
        ->name('admin.visit-details.check-visit-cap');
    Route::post('admin/visit-details/send-invitations', [VisitAssignmentController::class, 'sendInvitations'])
        ->name('admin.visit-details.send-invitations');
});

// Visit Invitation Routes (public - accessed via email links)
Route::get('visit-invitation/{invitation}', [VisitInvitationResponseController::class, 'show'])
    ->name('visit-invitation.show');
Route::post('visit-invitation/{invitation}/respond', [VisitInvitationResponseController::class, 'respond'])
    ->name('visit-invitation.respond');

// Post-visit NAVTTC recommendations — token URL redirects guests to login or institute users into the portal
Route::get('visit-recommendations/respond/{token}', [VisitRecommendationResponseController::class, 'show'])
    ->where('token', '[a-f0-9]{64}')
    ->name('visit-recommendations.respond');

Route::middleware([
    'auth',
    \App\Http\Middleware\EnsureEmailVerified::class,
    \App\Http\Middleware\LoadUserRoles::class,
])->post('visit-recommendations/institute-submit', [VisitRecommendationResponseController::class, 'submitAuthenticated'])
    ->name('visit-recommendations.institute-submit');
