<?php

namespace App\Providers\Filament;

use App\Filament\Auth\Http\Responses\LoginResponse as CustomLoginResponse;
use App\Filament\Auth\Http\Responses\PasswordResetResponse as CustomPasswordResetResponse;
use App\Filament\Auth\Pages\Login as CustomLogin;
use App\Filament\Auth\Pages\RequestPasswordReset as CustomRequestPasswordReset;
use App\Filament\Auth\Pages\ResetPassword as CustomResetPassword;
use App\Filament\Pages\HrmsOrganizationalStructure;
use App\Filament\Pages\HrmsOrganizationalStructureRegionalCreate;
use App\Filament\Pages\HrmsOrganizationalStructureRegionalEdit;
use App\Filament\Pages\HrmsOrganizationalStructureSubCreate;
use App\Filament\Pages\HrmsOrganizationalStructureSubEdit;
use App\Filament\Pages\HrmsUserManager;
use App\Filament\Pages\HrmsUserManagerGrant;
use App\Filament\Pages\HrmsEmployeePool;
use App\Filament\Pages\HrmsEmployeeRecords;
use App\Filament\Pages\HrmsEmployeeRecordsModule;
use App\Filament\Pages\HrmsReports;
use App\Filament\Pages\HrmsBudgetSettings;
use App\Filament\Pages\HrmsHouseBudgetSettings;
use App\Filament\Pages\HrmsHouseBudgetSettingsCreate;
use App\Filament\Pages\HrmsHouseBudgetSettingsEdit;
use App\Filament\Pages\HrmsHouseBudgetSettingsReappropriate;
use App\Filament\Pages\HrmsHouseBudgetSettingsReappropriationHistory;
use App\Filament\Pages\HrmsMedicalBudgetSettings;
use App\Filament\Pages\HrmsMedicalBudgetSettingsCreate;
use App\Filament\Pages\HrmsMedicalBudgetSettingsEdit;
use App\Filament\Pages\HrmsMedicalBudgetSettingsReappropriate;
use App\Filament\Pages\HrmsMedicalBudgetSettingsReappropriationHistory;
use App\Filament\Pages\HrmsDistributedSeats;
use App\Filament\Pages\HrmsSanctionedStrength;
use App\Filament\Pages\Reports\HrmsReportAttendance;
use App\Filament\Pages\Reports\HrmsReportEmployeeAttendance;
use App\Filament\Pages\Reports\HrmsReportLeave;
use App\Filament\Pages\Reports\HrmsReportWorkforceAnalytics;
use App\Filament\Pages\MyHrmsAttendance;
use App\Filament\Pages\MyHrmsHouseRequisition;
use App\Filament\Pages\MyHrmsLeave;
use App\Filament\Pages\MyHrmsKnowledgeHub;
use App\Filament\Pages\MyHrmsMedicalReimbursement;
use App\Filament\Resources\ChangePassword\Pages\ChangePassword;
use App\Filament\Resources\Dashboard\Pages\Dashboard;
use App\Filament\Resources\HrmsAttendances\HrmsAttendanceResource;
use App\Filament\Resources\HrmsOrgUnits\HrmsOrganizationResource;
use App\Filament\Resources\HrmsOrgUnits\HrmsOrgHeadResource;
use App\Filament\Resources\HrmsOrgUnits\HrmsOrgRegionalOfficeResource;
use App\Filament\Resources\HrmsOrgUnits\HrmsOrgDirectorResource;
use App\Filament\Resources\HrmsOrgUnits\HrmsOrgSubOfficeResource;
use App\Filament\Resources\HrmsOrgUnits\HrmsOrgSubSection1Resource;
use App\Filament\Resources\HrmsOrgUnits\HrmsOrgSubSection2Resource;
use App\Filament\Resources\HrmsOrgUnits\HrmsOrgWingResource;
use App\Filament\Resources\HrmsDesignations\HrmsDesignationResource;
use App\Filament\Resources\HrmsPayScales\HrmsPayScaleResource;
use App\Filament\Resources\HrmsOrgDepartments\HrmsOrgDepartmentResource;
use App\Filament\Resources\HrmsSanctionedStrengths\HrmsSanctionedStrengthResource;
use App\Filament\Resources\HrmsProjects\HrmsProjectResource;
use App\Filament\Resources\HrmsEmployees\HrmsEmployeeResource;
use App\Filament\Resources\HrmsDeputationOuts\HrmsDeputationOutResource;
use App\Filament\Resources\HrmsJobs\HrmsJobResource;
use App\Filament\Resources\HrmsKnowledgeHub\HrmsKnowledgeHubResource;
use App\Filament\Resources\HrmsLeaveRequests\HrmsLeaveRequestResource;
use App\Filament\Resources\HrmsQuotas\HrmsQuotaResource;
use App\Filament\Resources\Profiles\Pages\Profile;
use App\Http\Middleware\CustomAuthenticate;
use App\Http\Middleware\EnsureHrmsPanelAccess;
use App\Http\Middleware\LoadUserRoles;
use App\Http\Middleware\PreventLoginPageCaching;
use Filament\Enums\ThemeMode;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\Support\Enums\Width;
use Filament\Support\Facades\FilamentView;
use Filament\View\PanelsRenderHook;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\View\Middleware\ShareErrorsFromSession;

class AdminPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('admin')
            ->path('admin')
            ->login(CustomLogin::class)
            ->passwordReset(CustomRequestPasswordReset::class, CustomResetPassword::class)
            ->brandName(fn (): string => (string) config('app.name', 'HRMS'))
            ->defaultThemeMode(ThemeMode::Light)
            ->darkMode(false)
            ->navigation(false)
            ->profile(Profile::class)
            ->favicon(asset('images/navttcfavicon.png'))
            ->colors([
                'primary' => Color::Amber,
            ])
            ->maxContentWidth(Width::Full)
            ->homeUrl('/admin/dashboard')
            ->resources([
                HrmsOrganizationResource::class,
                HrmsOrgHeadResource::class,
                HrmsOrgRegionalOfficeResource::class,
                HrmsOrgSubOfficeResource::class,
                HrmsOrgWingResource::class,
                HrmsOrgDirectorResource::class,
                HrmsOrgSubSection1Resource::class,
                HrmsOrgSubSection2Resource::class,
                HrmsDesignationResource::class,
                HrmsPayScaleResource::class,
                HrmsOrgDepartmentResource::class,
                HrmsSanctionedStrengthResource::class,
                HrmsProjectResource::class,
                HrmsQuotaResource::class,
                HrmsEmployeeResource::class,
                HrmsDeputationOutResource::class,
                HrmsAttendanceResource::class,
                HrmsLeaveRequestResource::class,
                HrmsJobResource::class,
                HrmsKnowledgeHubResource::class,
            ])
            ->pages([
                Dashboard::class,
                Profile::class,
                ChangePassword::class,
                HrmsEmployeePool::class,
                HrmsEmployeeRecords::class,
                HrmsEmployeeRecordsModule::class,
                HrmsReports::class,
                HrmsReportAttendance::class,
                HrmsReportEmployeeAttendance::class,
                HrmsReportLeave::class,
                HrmsReportWorkforceAnalytics::class,
                HrmsSanctionedStrength::class,
                HrmsDistributedSeats::class,
                HrmsBudgetSettings::class,
                HrmsHouseBudgetSettings::class,
                HrmsHouseBudgetSettingsCreate::class,
                HrmsHouseBudgetSettingsEdit::class,
                HrmsHouseBudgetSettingsReappropriate::class,
                HrmsHouseBudgetSettingsReappropriationHistory::class,
                HrmsMedicalBudgetSettings::class,
                HrmsMedicalBudgetSettingsCreate::class,
                HrmsMedicalBudgetSettingsEdit::class,
                HrmsMedicalBudgetSettingsReappropriate::class,
                HrmsMedicalBudgetSettingsReappropriationHistory::class,
                HrmsOrganizationalStructure::class,
                HrmsOrganizationalStructureRegionalCreate::class,
                HrmsOrganizationalStructureRegionalEdit::class,
                HrmsOrganizationalStructureSubCreate::class,
                HrmsOrganizationalStructureSubEdit::class,
                HrmsUserManager::class,
                HrmsUserManagerGrant::class,
                MyHrmsLeave::class,
                MyHrmsAttendance::class,
                MyHrmsKnowledgeHub::class,
                MyHrmsHouseRequisition::class,
                MyHrmsMedicalReimbursement::class,
            ])
            ->widgets([])
            ->middleware([
                PreventLoginPageCaching::class,
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                AuthenticateSession::class,
                ShareErrorsFromSession::class,
                VerifyCsrfToken::class,
                SubstituteBindings::class,
                DisableBladeIconComponents::class,
                DispatchServingFilamentEvent::class,
            ])
            ->authMiddleware([
                CustomAuthenticate::class,
                \App\Http\Middleware\EnsureEmailVerified::class,
                LoadUserRoles::class,
                EnsureHrmsPanelAccess::class,
            ]);
    }

    public function boot(): void
    {
        // Register custom LoginResponse to always redirect to dashboard
        $this->app->bind(
            \Filament\Auth\Http\Responses\Contracts\LoginResponse::class,
            CustomLoginResponse::class
        );

        $this->app->bind(
            \Filament\Auth\Http\Responses\Contracts\PasswordResetResponse::class,
            CustomPasswordResetResponse::class
        );

        // Hook kept for compatibility; CSS lives in Vite (_filament-hrms.scss), not inline Blade.
        FilamentView::registerRenderHook(
            PanelsRenderHook::STYLES_AFTER,
            fn (): string => view('filament.custom-styles')->render(),
        );
    }
}
