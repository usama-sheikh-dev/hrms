<?php

namespace App\Filament\Resources\Dashboard\Pages;

use App\Models\RegFacilitiesCompliance;
use App\Models\InstituteApplication;
use App\Models\Institute;
use App\Models\InstituteUser;
use App\Models\DepositSlip;
use App\Models\User;
use App\Models\InstituteVisit;
use App\Models\ApplicationType;
use App\Models\Region;
use App\Models\District;
use App\Models\Province;
use App\Models\Qualification;
use App\Models\AssessorInfo;
use App\Models\ConvenorInfo;
use App\Models\RegAssignedQualification;
use App\Models\AdminStaffMember;
use App\Models\RegInstituteTeacher;
use App\Models\ClassroomDetail;
use App\Models\LabsWorkshopDetail;
use Filament\Pages\Page;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use App\Enums\RegistrationRoleCode;
use App\Enums\VisitStatus;
use App\Helpers\RegistrationHelper;
use Illuminate\Support\Facades\Cache;
use Illuminate\Http\Request;
use Livewire\Attributes\Url;
use App\Services\ApplicationRequirementsPdfService;

class Dashboard extends Page
{
    protected static ?string $title = 'Dashboard';

    protected static ?string $navigationLabel = 'Dashboard';

    protected static ?int $navigationSort = 1;

    // Dashboard switcher: shows NVQS for admin and approved users, old dashboard for others
    protected string $view = 'filament.resources.dashboard.dashboard-switcher';

    public array $dashboardData = [];

    protected static string $routePath = 'dashboard';

    public function getLayout(): string
    {
        return 'layouts.filament-master';
    }

    public static function canAccess(): bool
    {
        $user = Auth::user();
        if (!$user) {
            return false;
        }

        // Allow both legacy institute-registration roles and AMS roles.
        $dashboardRoleCodes = [
            RegistrationRoleCode::INST_REG_INST_USER->value,
            RegistrationRoleCode::INST_REG_ADMIN->value,
            RegistrationRoleCode::INST_REG_CONVENOR->value,
            RegistrationRoleCode::INST_REG_ASSESSOR->value,
            'AMS_INST_USER',
            'AMS_TEVTA',
            'AMS_CONVENOR',
            'AMS_ASSESSOR',
            'AMS_LEAD_ASSESSOR',
        ];

        return $user->hasAnyRole($dashboardRoleCodes);
    }

    public function mount(Request $request): void
    {
        $jsonPath = public_path(config('nvqf_dashboard.nvqf_data_path', 'data/nvqf-dashboard-data.json'));
        $this->dashboardData = is_file($jsonPath)
            ? (json_decode((string) file_get_contents($jsonPath), true) ?: [])
            : [];

        if ($this->dashboardUsesDemoJson()) {
            $filamentPath = public_path(config('nvqf_dashboard.filament_demo_path', 'data/filament-registration-dashboard-demo.json'));
            if (is_file($filamentPath)) {
                $this->dashboardData['filamentRegistrationDemo'] = json_decode((string) file_get_contents($filamentPath), true) ?: [];
            }
        }

        // With #[Url] attributes, Livewire syncs fromDate/toDate from URL; set defaults if not present
        if (empty($this->fromDate)) {
            $this->fromDate = now()->subMonths(11)->startOfMonth()->format('Y-m-d');
        }
        if (empty($this->toDate)) {
            $this->toDate = now()->endOfMonth()->format('Y-m-d');
        }
    }

    public function updatedFromDate(): void
    {
        // Don't auto-apply filter on date change
    }

    public function updatedToDate(): void
    {
        // Don't auto-apply filter on date change
    }

    public function applyFilter(): void
    {
        // Validate dates if both are set
        if ($this->fromDate && $this->toDate) {
            // Ensure fromDate is before toDate
            if (strtotime($this->fromDate) > strtotime($this->toDate)) {
                // Swap dates if fromDate is after toDate
                $temp = $this->fromDate;
                $this->fromDate = $this->toDate;
                $this->toDate = $temp;
            }
        }
        
        // Trigger re-render to apply filter with current date values
        // The getStats() method will use $this->fromDate and $this->toDate
        $this->dispatch('$refresh');
        
        // Dispatch custom event to notify JavaScript that filter was applied
        $this->dispatch('dashboard-filter-applied', [
            'fromDate' => $this->fromDate,
            'toDate' => $this->toDate,
        ]);
    }

    protected function dashboardUsesDemoJson(): bool
    {
        return (bool) config('nvqf_dashboard.use_demo_json', true);
    }

    /**
     * @param  array<string, mixed>  $km
     * @return array<string, mixed>
     */
    protected function hydrateKeyMetricsCollectionsFromDemo(array $km): array
    {
        $parseCreated = static function (array $row): array {
            if (! empty($row['created_at']) && is_string($row['created_at'])) {
                $row['created_at'] = \Carbon\Carbon::parse($row['created_at']);
            }

            return $row;
        };

        foreach (['recentApplications', 'pendingApplications'] as $colKey) {
            $rows = $km[$colKey] ?? [];
            $km[$colKey] = collect(is_array($rows) ? $rows : [])->map(fn ($row) => is_array($row) ? $parseCreated($row) : $row);
        }

        if (! empty($km['instituteKeyMetrics']) && is_array($km['instituteKeyMetrics'])) {
            $ik = $km['instituteKeyMetrics'];
            foreach (['recentApplications', 'pendingApplications'] as $colKey) {
                if (isset($ik[$colKey])) {
                    $rows = $ik[$colKey];
                    $ik[$colKey] = collect(is_array($rows) ? $rows : [])->map(fn ($row) => is_array($row) ? $parseCreated($row) : $row);
                }
            }
            $km['instituteKeyMetrics'] = $ik;
        }

        foreach (['prevPeriodStart', 'prevPeriodEnd'] as $dk) {
            if (! empty($km[$dk]) && is_string($km[$dk])) {
                $km[$dk] = \Carbon\Carbon::parse($km[$dk]);
            }
        }

        $role = $this->getUserRole();
        $km['regDashboardUserRole'] = $role;
        $km['regDashboardIsAdmin'] = in_array($role, [
            RegistrationRoleCode::INST_REG_ADMIN->value,
            RegistrationRoleCode::INST_REG_SUPER_ADMIN->value,
            RegistrationRoleCode::INST_REG_QAB_MGR->value,
        ], true);
        $km['isInstituteUser'] = $role === RegistrationRoleCode::INST_REG_INST_USER->value;

        return $km;
    }

    public function resetFilter(): void
    {
        // Reset to last 12 months (default range)
        $this->fromDate = now()->subMonths(11)->startOfMonth()->format('Y-m-d');
        $this->toDate = now()->endOfMonth()->format('Y-m-d');
        
        // Trigger re-render after reset
        $this->dispatch('$refresh');

        // Dispatch custom event to notify JavaScript that filter was reset
        $this->dispatch('dashboard-filter-reset', [
            'fromDate' => $this->fromDate,
            'toDate' => $this->toDate,
        ]);
    }

    /**
     * True when the current range matches what {@see resetFilter()} would apply (hide Reset until user changes range).
     */
    public function isDashboardDateFilterAtDefault(): bool
    {
        $defaultFrom = now()->subMonths(11)->startOfMonth()->format('Y-m-d');
        $defaultTo = now()->endOfMonth()->format('Y-m-d');

        return ($this->fromDate ?? '') === $defaultFrom && ($this->toDate ?? '') === $defaultTo;
    }

    /**
     * Generate and download Application Requirements PDF (same flow as Assessor/Convenor PDF).
     * Uses shared ApplicationRequirementsPdfService; preparing-download modal when ready.
     */
    public function downloadApplicationRequirementsPdf(): void
    {
        $user = Auth::user();
        if (!$user || !$user->hasRole(RegistrationRoleCode::INST_REG_INST_USER->value)) {
            $this->dispatch('download-preparation-error', ['message' => 'Unauthorized.']);
            return;
        }

        try {
            $result = app(ApplicationRequirementsPdfService::class)->generateToTemp();
            $this->dispatch('download-assessment-pdf-direct', [
                'url' => $result['url'],
                'filename' => $result['filename'],
            ]);
        } catch (\Exception $e) {
            Log::error('Application requirements PDF download error: ' . $e->getMessage());
            $this->dispatch('download-preparation-error', ['message' => $e->getMessage()]);
        }
    }

    public function setChartPeriod(string $chartType, string $period): void
    {
        if (isset($this->chartPeriods[$chartType])) {
            $this->chartPeriods[$chartType] = $period;
        }
        // Don't dispatch refresh - let JavaScript handle the update directly
        // This prevents all charts from refreshing
    }

    public function getHeading(): string
    {
        return '';
    }

    public function getSubheading(): ?string
    {
        return null;
    }

    public function getStats(): array
    {
        \Log::info('Dashboard getStats() started');

        $user = Auth::user();

        if ($this->dashboardUsesDemoJson() && $user && $user->hasRole(RegistrationRoleCode::INST_REG_ADMIN->value)) {
            $stats = $this->dashboardData['filamentRegistrationDemo']['adminStats'] ?? null;

            return is_array($stats) ? $stats : [];
        }
        
        if (!$user) {
            \Log::warning('Dashboard getStats() - No authenticated user found');
            return [];
        }

        \Log::info('Dashboard getStats() - User authenticated', [
            'login_id' => $user->loginId,
            'user_roles' => $user->getRoles()->pluck('roleCode')->toArray()
        ]);

        $fromDate = $this->fromDate;
        $toDate = $this->toDate;
        
        \Log::info('Dashboard getStats() - Date filters', [
            'fromDate' => $fromDate,
            'toDate' => $toDate
        ]);

        // Date filter closure for queries with 'ds' alias
        $applyDateFilter = function ($query) use ($fromDate, $toDate) {
            if ($fromDate && $toDate) {
                $query->whereBetween('ds.dateOFDeposit', [
                    $fromDate . ' 00:00:00',
                    $toDate . ' 23:59:59'
                ]);
            }
        };
        
        // Date filter closure for queries without alias (using table name directly)
        $applyDateFilterForDepositSlips = function ($query) use ($fromDate, $toDate) {
            if ($fromDate && $toDate) {
                $query->whereBetween('reg_deposit_slips.dateOFDeposit', [
                    $fromDate . ' 00:00:00',
                    $toDate . ' 23:59:59'
                ]);
            }
        };

        // Only show stats for admin users
        if ($user->hasRole(RegistrationRoleCode::INST_REG_ADMIN->value)) {
            // Get monthly stats first to use for totals when no date filter is applied
            $monthlyStats = $this->getMonthlyStats();
            
            if ($fromDate && $toDate) {
                // Use custom date filter when provided
                
                // Total Institutes with Deposit Slip
                $totalInstituteIdsInDepositSlip = Institute::join('reg_institute_applications as ia', 'tbl_institute.instituteId', '=', 'ia.instituteId')
                    ->join('reg_deposit_slips as ds', function ($join) {
                        $join->on('ia.instApplicationId', '=', 'ds.instApplicationId')
                            ->on('tbl_institute.instituteId', '=', 'ds.instituteId');
                    })
                    ->where('ds.isFeeSubmitted', 1)
                    ->whereIn('ds.applicationType', [1, 2])
                    ->whereBetween('ds.dateOFDeposit', [
                        $fromDate . ' 00:00:00',
                        $toDate . ' 23:59:59'
                    ])
                    ->select('tbl_institute.instituteId as institute_id', 'ia.instApplicationId as application_id')
                    ->distinct()
                    ->count(DB::raw("CONCAT(tbl_institute.instituteId, '-', ia.instApplicationId)"));

                // New Registration Applications
                $registerAppCount = Institute::join('reg_institute_applications as ia', 'tbl_institute.instituteId', '=', 'ia.instituteId')
                    ->join('reg_deposit_slips as ds', function ($join) {
                        $join->on('ia.instApplicationId', '=', 'ds.instApplicationId')
                            ->on('tbl_institute.instituteId', '=', 'ds.instituteId');
                    })
                    ->where('ds.applicationType', 1)
                    ->where('ds.isFeeSubmitted', 1)
                    ->whereBetween('ds.dateOFDeposit', [
                        $fromDate . ' 00:00:00',
                        $toDate . ' 23:59:59'
                    ])
                    ->select('tbl_institute.instituteId as institute_id', 'ia.instApplicationId as application_id')
                    ->distinct()
                    ->count(DB::raw("CONCAT(tbl_institute.instituteId, '-', ia.instApplicationId)"));
                
                // New Registration - Recommended
                $newRegRecommended = Institute::join('reg_institute_applications as ia', 'tbl_institute.instituteId', '=', 'ia.instituteId')
                    ->join('reg_deposit_slips as ds', function ($join) {
                        $join->on('ia.instApplicationId', '=', 'ds.instApplicationId')
                            ->on('tbl_institute.instituteId', '=', 'ds.instituteId');
                    })
                    ->leftJoin('reg_institute_visits as iv', function($join) {
                        $join->on('ia.instApplicationId', '=', 'iv.applicationId')
                             ->on('tbl_institute.instituteId', '=', 'iv.instituteId');
                    })
                    ->where('ds.applicationType', 1)
                    ->where('ds.isFeeSubmitted', 1)
                    ->where('iv.status', VisitStatus::RECOMMENDED->value)
                    ->whereBetween('ds.dateOFDeposit', [
                        $fromDate . ' 00:00:00',
                        $toDate . ' 23:59:59'
                    ])
                    ->select('tbl_institute.instituteId as institute_id', 'ia.instApplicationId as application_id')
                    ->distinct()
                    ->count(DB::raw("CONCAT(tbl_institute.instituteId, '-', ia.instApplicationId)"));
                
                // New Registration - Not Recommended
                $newRegNotRecommended = Institute::join('reg_institute_applications as ia', 'tbl_institute.instituteId', '=', 'ia.instituteId')
                    ->join('reg_deposit_slips as ds', function ($join) {
                        $join->on('ia.instApplicationId', '=', 'ds.instApplicationId')
                            ->on('tbl_institute.instituteId', '=', 'ds.instituteId');
                    })
                    ->leftJoin('reg_institute_visits as iv', function($join) {
                        $join->on('ia.instApplicationId', '=', 'iv.applicationId')
                             ->on('tbl_institute.instituteId', '=', 'iv.instituteId');
                    })
                    ->where('ds.applicationType', 1)
                    ->where('ds.isFeeSubmitted', 1)
                    ->where('iv.status', VisitStatus::NOT_RECOMMENDED->value)
                    ->whereBetween('ds.dateOFDeposit', [
                        $fromDate . ' 00:00:00',
                        $toDate . ' 23:59:59'
                    ])
                    ->select('tbl_institute.instituteId as institute_id', 'ia.instApplicationId as application_id')
                    ->distinct()
                    ->count(DB::raw("CONCAT(tbl_institute.instituteId, '-', ia.instApplicationId)"));
                
                // Calculate percentages
                $newRegRecommendedPercent = $registerAppCount > 0 ? round(($newRegRecommended / $registerAppCount) * 100, 2) : 0;
                $newRegNotRecommendedPercent = $registerAppCount > 0 ? round(($newRegNotRecommended / $registerAppCount) * 100, 2) : 0;

                // Renewal Applications
                $renewRegisterAppCount = Institute::join('reg_institute_applications as ia', 'tbl_institute.instituteId', '=', 'ia.instituteId')
                    ->join('reg_deposit_slips as ds', function ($join) {
                        $join->on('ia.instApplicationId', '=', 'ds.instApplicationId')
                            ->on('tbl_institute.instituteId', '=', 'ds.instituteId');
                    })
                    ->where('ds.applicationType', 2)
                    ->where('ds.isFeeSubmitted', 1)
                    ->whereBetween('ds.dateOFDeposit', [
                        $fromDate . ' 00:00:00',
                        $toDate . ' 23:59:59'
                    ])
                    ->select('tbl_institute.instituteId as institute_id', 'ia.instApplicationId as application_id')
                    ->distinct()
                    ->count(DB::raw("CONCAT(tbl_institute.instituteId, '-', ia.instApplicationId)"));

                // TTC Institutes
                $ttcCount = Institute::join('reg_institute_applications as ia', 'tbl_institute.instituteId', '=', 'ia.instituteId')
                    ->join('reg_deposit_slips as ds', function ($join) {
                        $join->on('tbl_institute.instituteId', '=', 'ds.instituteId')
                            ->on('ia.instApplicationId', '=', 'ds.instApplicationId');
                    })
                    // ->where('tbl_institute.instituteStream', 'TTC (BEOE)') // Removed - column doesn't exist
                    ->where('ds.isFeeSubmitted', 1)
                    ->whereIn('ds.applicationType', [1, 2])
                    ->whereBetween('ds.dateOFDeposit', [
                        $fromDate . ' 00:00:00',
                        $toDate . ' 23:59:59'
                    ])
                    ->select('tbl_institute.instituteId as institute_id', 'ia.instApplicationId as application_id')
                    ->distinct()
                    ->count(DB::raw("CONCAT(tbl_institute.instituteId, '-', ia.instApplicationId)"));

                // TVET Institutes
                $tvetCount = Institute::join('reg_institute_applications as ia', 'tbl_institute.instituteId', '=', 'ia.instituteId')
                    ->join('reg_deposit_slips as ds', function ($join) {
                        $join->on('tbl_institute.instituteId', '=', 'ds.instituteId')
                            ->on('ia.instApplicationId', '=', 'ds.instApplicationId');
                    })
                    // ->where('tbl_institute.instituteStream', 'TVET Training Institute') // Removed - column doesn't exist
                    ->where('ds.isFeeSubmitted', 1)
                    ->whereIn('ds.applicationType', [1, 2])
                    ->whereBetween('ds.dateOFDeposit', [
                        $fromDate . ' 00:00:00',
                        $toDate . ' 23:59:59'
                    ])
                    ->select('tbl_institute.instituteId as institute_id', 'ia.instApplicationId as application_id')
                    ->distinct()
                    ->count(DB::raw("CONCAT(tbl_institute.instituteId, '-', ia.instApplicationId)"));

                // Total Fee Paid
                $totalPaidFee = DepositSlip::join('reg_institute_applications as ia', function ($join) {
                        $join->on('reg_deposit_slips.instApplicationId', '=', 'ia.instApplicationId')
                            ->on('reg_deposit_slips.instituteId', '=', 'ia.instituteId');
                    })
                    ->join('tbl_institute as ibi', 'ia.instituteId', '=', 'ibi.instituteId')
                    ->where('reg_deposit_slips.isFeeSubmitted', 1)
                    ->where(function ($query) {
                        $query->whereIn('reg_deposit_slips.applicationType', [1, 2])
                            ->orWhereNull('reg_deposit_slips.applicationType');
                    })
                    ->whereBetween('reg_deposit_slips.dateOFDeposit', [
                        $fromDate . ' 00:00:00',
                        $toDate . ' 23:59:59'
                    ])
                    ->sum('reg_deposit_slips.amountPaid');

                // Hard Copies Received
                $initiatedApplicationCount = InstituteApplication::where('status', 1)
                    ->whereBetween('createdAt', [
                        $fromDate . ' 00:00:00',
                        $toDate . ' 23:59:59'
                    ])
                    ->count();
            } else {
                // Default to sum of last 12 months to match chart data exactly
                $totalInstituteIdsInDepositSlip = array_sum($monthlyStats['total_deposit_slip'] ?? []);
                $registerAppCount = array_sum($monthlyStats['new_registration'] ?? []);
                $renewRegisterAppCount = array_sum($monthlyStats['renewal'] ?? []);
                $ttcCount = array_sum($monthlyStats['ttc'] ?? []);
                $tvetCount = array_sum($monthlyStats['tvet'] ?? []);
                $totalPaidFee = array_sum($monthlyStats['total_fee'] ?? []);
                $initiatedApplicationCount = array_sum($monthlyStats['hard_copies'] ?? []);
                
                // Calculate recommended and not recommended for new registrations (sum of all months)
                $newRegRecommended = array_sum($monthlyStats['new_registration_recommended'] ?? []);
                $newRegNotRecommended = array_sum($monthlyStats['new_registration_not_recommended'] ?? []);
                
                // Calculate percentages
                $newRegRecommendedPercent = $registerAppCount > 0 ? round(($newRegRecommended / $registerAppCount) * 100, 2) : 0;
                $newRegNotRecommendedPercent = $registerAppCount > 0 ? round(($newRegNotRecommended / $registerAppCount) * 100, 2) : 0;
            }

            $stats = [
                'total_deposit_slip' => $totalInstituteIdsInDepositSlip,
                'new_registration' => $registerAppCount,
                'new_registration_recommended' => $newRegRecommended ?? 0,
                'new_registration_not_recommended' => $newRegNotRecommended ?? 0,
                'new_registration_recommended_percent' => $newRegRecommendedPercent ?? 0,
                'new_registration_not_recommended_percent' => $newRegNotRecommendedPercent ?? 0,
                'renewal' => $renewRegisterAppCount,
                'ttc' => $ttcCount,
                'tvet' => $tvetCount,
                'total_fee' => $totalPaidFee ?? 0,
                'hard_copies' => $initiatedApplicationCount,
            ];
            
            \Log::info('Dashboard getStats() completed successfully for admin', [
                'stats' => $stats
            ]);
            
            return $stats;
        }

        \Log::warning('Dashboard getStats() - User is not admin, returning empty array', [
            'login_id' => $user->loginId,
            'user_roles' => $user->getRoles()->pluck('roleCode')->toArray()
        ]);
        
        return [];
    }

    public function getMonthlyStats(): array
    {
        $user = Auth::user();

        if ($this->dashboardUsesDemoJson() && $user && $user->hasRole(RegistrationRoleCode::INST_REG_ADMIN->value)) {
            $monthly = $this->dashboardData['filamentRegistrationDemo']['monthlyStats'] ?? null;

            return is_array($monthly) ? $monthly : [];
        }
        
        if (!$user || !$user->hasRole(RegistrationRoleCode::INST_REG_ADMIN->value)) {
            return [];
        }

        // Get last 12 months for monthly view
        // Show 12 months ending with current month, then add next month
        $months = [];
        
        // Start from 11 months ago (to get 12 months including current month)
        $startDate = now()->subMonths(11)->startOfMonth();
        
        // Generate 12 months
        for ($i = 0; $i < 12; $i++) {
            $date = $startDate->copy()->addMonths($i);
            $months[] = [
                'month' => $date->format('Y-m'),
                'month_name' => $date->format('M'), // Use Carbon's format directly (Jan, Feb, etc.)
                'start' => $date->copy()->startOfMonth()->format('Y-m-d'),
                'end' => $date->copy()->endOfMonth()->format('Y-m-d'),
            ];
        }
        
        // Add next month (January of next year if current month is December)
        $nextMonth = now()->addMonth()->startOfMonth();
        $months[] = [
            'month' => $nextMonth->format('Y-m'),
            'month_name' => $nextMonth->format('M'),
            'start' => $nextMonth->copy()->startOfMonth()->format('Y-m-d'),
            'end' => $nextMonth->copy()->endOfMonth()->format('Y-m-d'),
        ];
        
        // Also prepare weekly data for "This Week" and "Last Week" options
        $weeks = [];
        // This week (last 7 days)
        $thisWeekStart = now()->startOfWeek();
        $thisWeekEnd = now()->endOfWeek();
        $weeks['this_week'] = [
            'start' => $thisWeekStart->format('Y-m-d'),
            'end' => $thisWeekEnd->format('Y-m-d'),
            'labels' => ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'],
        ];
        
        // Last week (previous 7 days)
        $lastWeekStart = now()->subWeek()->startOfWeek();
        $lastWeekEnd = now()->subWeek()->endOfWeek();
        $weeks['last_week'] = [
            'start' => $lastWeekStart->format('Y-m-d'),
            'end' => $lastWeekEnd->format('Y-m-d'),
            'labels' => ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'],
        ];
        
        // Last month
        $lastMonthStart = now()->subMonth()->startOfMonth();
        $lastMonthEnd = now()->subMonth()->endOfMonth();
        $weeks['last_month'] = [
            'start' => $lastMonthStart->format('Y-m-d'),
            'end' => $lastMonthEnd->format('Y-m-d'),
            'labels' => [$lastMonthStart->format('M')],
        ];

        // Generate data for current year (all 12 months)
        $currentYear = now()->year;
        $currentYearMonths = [];
        for ($i = 1; $i <= 12; $i++) {
            $date = \Carbon\Carbon::create($currentYear, $i, 1);
            $currentYearMonths[] = [
                'month' => $date->format('Y-m'),
                'month_name' => $date->format('M'),
                'start' => $date->copy()->startOfMonth()->format('Y-m-d'),
                'end' => $date->copy()->endOfMonth()->format('Y-m-d'),
            ];
        }
        
        // Generate data for previous year (all 12 months)
        $previousYear = now()->year - 1;
        $previousYearMonths = [];
        for ($i = 1; $i <= 12; $i++) {
            $date = \Carbon\Carbon::create($previousYear, $i, 1);
            $previousYearMonths[] = [
                'month' => $date->format('Y-m'),
                'month_name' => $date->format('M'),
                'start' => $date->copy()->startOfMonth()->format('Y-m-d'),
                'end' => $date->copy()->endOfMonth()->format('Y-m-d'),
            ];
        }

        $monthlyData = [
            'labels' => array_column($months, 'month_name'),
            'new_registration' => [],
            'new_registration_recommended' => [],
            'new_registration_not_recommended' => [],
            'renewal' => [],
            'hard_copies' => [],
            'ttc' => [],
            'tvet' => [],
            'total_deposit_slip' => [],
            'total_fee' => [],
            // Year-based data
            'this_year' => [
                'labels' => array_column($currentYearMonths, 'month_name'),
                'new_registration' => [],
                'new_registration_recommended' => [],
                'new_registration_not_recommended' => [],
                'renewal' => [],
                'hard_copies' => [],
                'ttc' => [],
                'tvet' => [],
                'total_deposit_slip' => [],
                'total_fee' => [],
            ],
            'previous_year' => [
                'labels' => array_column($previousYearMonths, 'month_name'),
                'new_registration' => [],
                'new_registration_recommended' => [],
                'new_registration_not_recommended' => [],
                'renewal' => [],
                'hard_copies' => [],
                'ttc' => [],
                'tvet' => [],
                'total_deposit_slip' => [],
                'total_fee' => [],
            ],
        ];

        foreach ($months as $month) {
            // New Registration
            $newReg = Institute::join('reg_institute_applications as ia', 'tbl_institute.instituteId', '=', 'ia.instituteId')
                ->join('reg_deposit_slips as ds', function ($join) {
                    $join->on('ia.instApplicationId', '=', 'ds.instApplicationId')
                        ->on('tbl_institute.instituteId', '=', 'ds.instituteId');
                })
                ->where('ds.applicationType', 1)
                ->where('ds.isFeeSubmitted', 1)
                ->whereBetween('ds.dateOFDeposit', [$month['start'], $month['end']])
                ->distinct()
                ->count(DB::raw("CONCAT(tbl_institute.instituteId, '-', ia.instApplicationId)"));
            $monthlyData['new_registration'][] = $newReg;
            
            // New Registration - Recommended
            $newRegRecommended = Institute::join('reg_institute_applications as ia', 'tbl_institute.instituteId', '=', 'ia.instituteId')
                ->join('reg_deposit_slips as ds', function ($join) {
                    $join->on('ia.instApplicationId', '=', 'ds.instApplicationId')
                        ->on('tbl_institute.instituteId', '=', 'ds.instituteId');
                })
                ->leftJoin('reg_institute_visits as iv', function($join) {
                    $join->on('ia.instApplicationId', '=', 'iv.applicationId')
                         ->on('tbl_institute.instituteId', '=', 'iv.instituteId');
                })
                ->where('ds.applicationType', 1)
                ->where('ds.isFeeSubmitted', 1)
                ->whereBetween('ds.dateOFDeposit', [$month['start'], $month['end']])
                ->where('iv.status', VisitStatus::RECOMMENDED->value)
                ->distinct()
                ->count(DB::raw("CONCAT(tbl_institute.instituteId, '-', ia.instApplicationId)"));
            $monthlyData['new_registration_recommended'][] = $newRegRecommended;
            
            // New Registration - Not Recommended
            $newRegNotRecommended = Institute::join('reg_institute_applications as ia', 'tbl_institute.instituteId', '=', 'ia.instituteId')
                ->join('reg_deposit_slips as ds', function ($join) {
                    $join->on('ia.instApplicationId', '=', 'ds.instApplicationId')
                        ->on('tbl_institute.instituteId', '=', 'ds.instituteId');
                })
                ->leftJoin('reg_institute_visits as iv', function($join) {
                    $join->on('ia.instApplicationId', '=', 'iv.applicationId')
                         ->on('tbl_institute.instituteId', '=', 'iv.instituteId');
                })
                ->where('ds.applicationType', 1)
                ->where('ds.isFeeSubmitted', 1)
                ->whereBetween('ds.dateOFDeposit', [$month['start'], $month['end']])
                ->where('iv.status', VisitStatus::NOT_RECOMMENDED->value)
                ->distinct()
                ->count(DB::raw("CONCAT(tbl_institute.instituteId, '-', ia.instApplicationId)"));
            $monthlyData['new_registration_not_recommended'][] = $newRegNotRecommended;

            // Renewal
            $renewal = Institute::join('reg_institute_applications as ia', 'tbl_institute.instituteId', '=', 'ia.instituteId')
                ->join('reg_deposit_slips as ds', function ($join) {
                    $join->on('ia.instApplicationId', '=', 'ds.instApplicationId')
                        ->on('tbl_institute.instituteId', '=', 'ds.instituteId');
                })
                ->where('ds.applicationType', 2)
                ->where('ds.isFeeSubmitted', 1)
                ->whereBetween('ds.dateOFDeposit', [$month['start'], $month['end']])
                ->distinct()
                ->count(DB::raw("CONCAT(tbl_institute.instituteId, '-', ia.instApplicationId)"));
            $monthlyData['renewal'][] = $renewal;

            // Hard Copies
            $hardCopies = InstituteApplication::where('status', 1)
                ->whereBetween('createdAt', [$month['start'], $month['end']])
                ->count();
            $monthlyData['hard_copies'][] = $hardCopies;

            // TTC
            $ttc = Institute::join('reg_institute_applications as ia', 'tbl_institute.instituteId', '=', 'ia.instituteId')
                ->join('reg_deposit_slips as ds', function ($join) {
                    $join->on('tbl_institute.instituteId', '=', 'ds.instituteId')
                        ->on('ia.instApplicationId', '=', 'ds.instApplicationId');
                })
                // Removed: instituteStream column doesn't exist - removed stream filter
                ->where('ds.isFeeSubmitted', 1)
                ->whereIn('ds.applicationType', [1, 2])
                ->whereBetween('ds.dateOFDeposit', [$month['start'], $month['end']])
                ->distinct()
                ->count(DB::raw("CONCAT(tbl_institute.instituteId, '-', ia.instApplicationId)"));
            $monthlyData['ttc'][] = $ttc;

            // TVET
            $tvet = Institute::join('reg_institute_applications as ia', 'tbl_institute.instituteId', '=', 'ia.instituteId')
                ->join('reg_deposit_slips as ds', function ($join) {
                    $join->on('tbl_institute.instituteId', '=', 'ds.instituteId')
                        ->on('ia.instApplicationId', '=', 'ds.instApplicationId');
                })
                // Removed: instituteStream column doesn't exist - removed stream filter
                ->where('ds.isFeeSubmitted', 1)
                ->whereIn('ds.applicationType', [1, 2])
                ->whereBetween('ds.dateOFDeposit', [$month['start'], $month['end']])
                ->distinct()
                ->count(DB::raw("CONCAT(tbl_institute.instituteId, '-', ia.instApplicationId)"));
            $monthlyData['tvet'][] = $tvet;

            // Total Deposit Slip
            $totalDeposit = Institute::join('reg_institute_applications as ia', 'tbl_institute.instituteId', '=', 'ia.instituteId')
                ->join('reg_deposit_slips as ds', function ($join) {
                    $join->on('ia.instApplicationId', '=', 'ds.instApplicationId')
                        ->on('tbl_institute.instituteId', '=', 'ds.instituteId');
                })
                ->where('ds.isFeeSubmitted', 1)
                ->whereIn('ds.applicationType', [1, 2])
                ->whereBetween('ds.dateOFDeposit', [$month['start'], $month['end']])
                ->distinct()
                ->count(DB::raw("CONCAT(tbl_institute.instituteId, '-', ia.instApplicationId)"));
            $monthlyData['total_deposit_slip'][] = $totalDeposit;

            // Total Fee - Use same calculation as header to ensure consistency
            $totalFee = DepositSlip::join('reg_institute_applications as ia', function ($join) {
                    $join->on('reg_deposit_slips.instApplicationId', '=', 'ia.instApplicationId')
                        ->on('reg_deposit_slips.instituteId', '=', 'ia.instituteId');
                })
                ->join('tbl_institute as ibi', 'ia.instituteId', '=', 'ibi.instituteId')
                ->where('reg_deposit_slips.isFeeSubmitted', 1)
                ->where(function ($query) {
                    $query->whereIn('reg_deposit_slips.applicationType', [1, 2])
                        ->orWhereNull('reg_deposit_slips.applicationType');
                })
                ->whereBetween('reg_deposit_slips.dateOFDeposit', [
                    $month['start'] . ' 00:00:00',
                    $month['end'] . ' 23:59:59'
                ])
                ->sum('reg_deposit_slips.amountPaid');
            $monthlyData['total_fee'][] = round($totalFee ?? 0);
        }
        
        // Generate data for current year
        foreach ($currentYearMonths as $month) {
            // New Registration
            $newReg = Institute::join('reg_institute_applications as ia', 'tbl_institute.instituteId', '=', 'ia.instituteId')
                ->join('reg_deposit_slips as ds', function ($join) {
                    $join->on('ia.instApplicationId', '=', 'ds.instApplicationId')
                        ->on('tbl_institute.instituteId', '=', 'ds.instituteId');
                })
                ->where('ds.applicationType', 1)
                ->where('ds.isFeeSubmitted', 1)
                ->whereBetween('ds.dateOFDeposit', [$month['start'], $month['end']])
                ->distinct()
                ->count(DB::raw("CONCAT(tbl_institute.instituteId, '-', ia.instApplicationId)"));
            $monthlyData['this_year']['new_registration'][] = $newReg;
            
            // New Registration - Recommended
            $newRegRecommended = Institute::join('reg_institute_applications as ia', 'tbl_institute.instituteId', '=', 'ia.instituteId')
                ->join('reg_deposit_slips as ds', function ($join) {
                    $join->on('ia.instApplicationId', '=', 'ds.instApplicationId')
                        ->on('tbl_institute.instituteId', '=', 'ds.instituteId');
                })
                ->leftJoin('reg_institute_visits as iv', function($join) {
                    $join->on('ia.instApplicationId', '=', 'iv.applicationId')
                         ->on('tbl_institute.instituteId', '=', 'iv.instituteId');
                })
                ->where('ds.applicationType', 1)
                ->where('ds.isFeeSubmitted', 1)
                ->whereBetween('ds.dateOFDeposit', [$month['start'], $month['end']])
                ->where('iv.status', VisitStatus::RECOMMENDED->value)
                ->distinct()
                ->count(DB::raw("CONCAT(tbl_institute.instituteId, '-', ia.instApplicationId)"));
            $monthlyData['this_year']['new_registration_recommended'][] = $newRegRecommended;
            
            // New Registration - Not Recommended
            $newRegNotRecommended = Institute::join('reg_institute_applications as ia', 'tbl_institute.instituteId', '=', 'ia.instituteId')
                ->join('reg_deposit_slips as ds', function ($join) {
                    $join->on('ia.instApplicationId', '=', 'ds.instApplicationId')
                        ->on('tbl_institute.instituteId', '=', 'ds.instituteId');
                })
                ->leftJoin('reg_institute_visits as iv', function($join) {
                    $join->on('ia.instApplicationId', '=', 'iv.applicationId')
                         ->on('tbl_institute.instituteId', '=', 'iv.instituteId');
                })
                ->where('ds.applicationType', 1)
                ->where('ds.isFeeSubmitted', 1)
                ->whereBetween('ds.dateOFDeposit', [$month['start'], $month['end']])
                ->where('iv.status', VisitStatus::NOT_RECOMMENDED->value)
                ->distinct()
                ->count(DB::raw("CONCAT(tbl_institute.instituteId, '-', ia.instApplicationId)"));
            $monthlyData['this_year']['new_registration_not_recommended'][] = $newRegNotRecommended;

            // Renewal
            $renewal = Institute::join('reg_institute_applications as ia', 'tbl_institute.instituteId', '=', 'ia.instituteId')
                ->join('reg_deposit_slips as ds', function ($join) {
                    $join->on('ia.instApplicationId', '=', 'ds.instApplicationId')
                        ->on('tbl_institute.instituteId', '=', 'ds.instituteId');
                })
                ->where('ds.applicationType', 2)
                ->where('ds.isFeeSubmitted', 1)
                ->whereBetween('ds.dateOFDeposit', [$month['start'], $month['end']])
                ->distinct()
                ->count(DB::raw("CONCAT(tbl_institute.instituteId, '-', ia.instApplicationId)"));
            $monthlyData['this_year']['renewal'][] = $renewal;

            // Hard Copies
            $hardCopies = InstituteApplication::where('status', 1)
                ->whereBetween('createdAt', [$month['start'], $month['end']])
                ->count();
            $monthlyData['this_year']['hard_copies'][] = $hardCopies;

            // TTC
            $ttc = Institute::join('reg_institute_applications as ia', 'tbl_institute.instituteId', '=', 'ia.instituteId')
                ->join('reg_deposit_slips as ds', function ($join) {
                    $join->on('tbl_institute.instituteId', '=', 'ds.instituteId')
                        ->on('ia.instApplicationId', '=', 'ds.instApplicationId');
                })
                // Removed: instituteStream column doesn't exist - removed stream filter
                ->where('ds.isFeeSubmitted', 1)
                ->whereIn('ds.applicationType', [1, 2])
                ->whereBetween('ds.dateOFDeposit', [$month['start'], $month['end']])
                ->distinct()
                ->count(DB::raw("CONCAT(tbl_institute.instituteId, '-', ia.instApplicationId)"));
            $monthlyData['this_year']['ttc'][] = $ttc;

            // TVET
            $tvet = Institute::join('reg_institute_applications as ia', 'tbl_institute.instituteId', '=', 'ia.instituteId')
                ->join('reg_deposit_slips as ds', function ($join) {
                    $join->on('tbl_institute.instituteId', '=', 'ds.instituteId')
                        ->on('ia.instApplicationId', '=', 'ds.instApplicationId');
                })
                // Removed: instituteStream column doesn't exist - removed stream filter
                ->where('ds.isFeeSubmitted', 1)
                ->whereIn('ds.applicationType', [1, 2])
                ->whereBetween('ds.dateOFDeposit', [$month['start'], $month['end']])
                ->distinct()
                ->count(DB::raw("CONCAT(tbl_institute.instituteId, '-', ia.instApplicationId)"));
            $monthlyData['this_year']['tvet'][] = $tvet;

            // Total Deposit Slip
            $totalDeposit = Institute::join('reg_institute_applications as ia', 'tbl_institute.instituteId', '=', 'ia.instituteId')
                ->join('reg_deposit_slips as ds', function ($join) {
                    $join->on('ia.instApplicationId', '=', 'ds.instApplicationId')
                        ->on('tbl_institute.instituteId', '=', 'ds.instituteId');
                })
                ->where('ds.isFeeSubmitted', 1)
                ->whereIn('ds.applicationType', [1, 2])
                ->whereBetween('ds.dateOFDeposit', [$month['start'], $month['end']])
                ->distinct()
                ->count(DB::raw("CONCAT(tbl_institute.instituteId, '-', ia.instApplicationId)"));
            $monthlyData['this_year']['total_deposit_slip'][] = $totalDeposit;

            // Total Fee
            $totalFee = DepositSlip::join('reg_institute_applications as ia', function ($join) {
                    $join->on('reg_deposit_slips.instApplicationId', '=', 'ia.instApplicationId')
                        ->on('reg_deposit_slips.instituteId', '=', 'ia.instituteId');
                })
                ->join('tbl_institute as ibi', 'ia.instituteId', '=', 'ibi.instituteId')
                ->where('reg_deposit_slips.isFeeSubmitted', 1)
                ->where(function ($query) {
                    $query->whereIn('reg_deposit_slips.applicationType', [1, 2])
                        ->orWhereNull('reg_deposit_slips.applicationType');
                })
                ->whereBetween('reg_deposit_slips.dateOFDeposit', [
                    $month['start'] . ' 00:00:00',
                    $month['end'] . ' 23:59:59'
                ])
                ->sum('reg_deposit_slips.amountPaid');
            $monthlyData['this_year']['total_fee'][] = round($totalFee ?? 0);
        }
        
        // Generate data for previous year
        foreach ($previousYearMonths as $month) {
            // New Registration
            $newReg = Institute::join('reg_institute_applications as ia', 'tbl_institute.instituteId', '=', 'ia.instituteId')
                ->join('reg_deposit_slips as ds', function ($join) {
                    $join->on('ia.instApplicationId', '=', 'ds.instApplicationId')
                        ->on('tbl_institute.instituteId', '=', 'ds.instituteId');
                })
                ->where('ds.applicationType', 1)
                ->where('ds.isFeeSubmitted', 1)
                ->whereBetween('ds.dateOFDeposit', [$month['start'], $month['end']])
                ->distinct()
                ->count(DB::raw("CONCAT(tbl_institute.instituteId, '-', ia.instApplicationId)"));
            $monthlyData['previous_year']['new_registration'][] = $newReg;
            
            // New Registration - Recommended
            $newRegRecommended = Institute::join('reg_institute_applications as ia', 'tbl_institute.instituteId', '=', 'ia.instituteId')
                ->join('reg_deposit_slips as ds', function ($join) {
                    $join->on('ia.instApplicationId', '=', 'ds.instApplicationId')
                        ->on('tbl_institute.instituteId', '=', 'ds.instituteId');
                })
                ->leftJoin('reg_institute_visits as iv', function($join) {
                    $join->on('ia.instApplicationId', '=', 'iv.applicationId')
                         ->on('tbl_institute.instituteId', '=', 'iv.instituteId');
                })
                ->where('ds.applicationType', 1)
                ->where('ds.isFeeSubmitted', 1)
                ->whereBetween('ds.dateOFDeposit', [$month['start'], $month['end']])
                ->where('iv.status', VisitStatus::RECOMMENDED->value)
                ->distinct()
                ->count(DB::raw("CONCAT(tbl_institute.instituteId, '-', ia.instApplicationId)"));
            $monthlyData['previous_year']['new_registration_recommended'][] = $newRegRecommended;
            
            // New Registration - Not Recommended
            $newRegNotRecommended = Institute::join('reg_institute_applications as ia', 'tbl_institute.instituteId', '=', 'ia.instituteId')
                ->join('reg_deposit_slips as ds', function ($join) {
                    $join->on('ia.instApplicationId', '=', 'ds.instApplicationId')
                        ->on('tbl_institute.instituteId', '=', 'ds.instituteId');
                })
                ->leftJoin('reg_institute_visits as iv', function($join) {
                    $join->on('ia.instApplicationId', '=', 'iv.applicationId')
                         ->on('tbl_institute.instituteId', '=', 'iv.instituteId');
                })
                ->where('ds.applicationType', 1)
                ->where('ds.isFeeSubmitted', 1)
                ->whereBetween('ds.dateOFDeposit', [$month['start'], $month['end']])
                ->where('iv.status', VisitStatus::NOT_RECOMMENDED->value)
                ->distinct()
                ->count(DB::raw("CONCAT(tbl_institute.instituteId, '-', ia.instApplicationId)"));
            $monthlyData['previous_year']['new_registration_not_recommended'][] = $newRegNotRecommended;

            // Renewal
            $renewal = Institute::join('reg_institute_applications as ia', 'tbl_institute.instituteId', '=', 'ia.instituteId')
                ->join('reg_deposit_slips as ds', function ($join) {
                    $join->on('ia.instApplicationId', '=', 'ds.instApplicationId')
                        ->on('tbl_institute.instituteId', '=', 'ds.instituteId');
                })
                ->where('ds.applicationType', 2)
                ->where('ds.isFeeSubmitted', 1)
                ->whereBetween('ds.dateOFDeposit', [$month['start'], $month['end']])
                ->distinct()
                ->count(DB::raw("CONCAT(tbl_institute.instituteId, '-', ia.instApplicationId)"));
            $monthlyData['previous_year']['renewal'][] = $renewal;

            // Hard Copies
            $hardCopies = InstituteApplication::where('status', 1)
                ->whereBetween('createdAt', [$month['start'], $month['end']])
                ->count();
            $monthlyData['previous_year']['hard_copies'][] = $hardCopies;

            // TTC
            $ttc = Institute::join('reg_institute_applications as ia', 'tbl_institute.instituteId', '=', 'ia.instituteId')
                ->join('reg_deposit_slips as ds', function ($join) {
                    $join->on('tbl_institute.instituteId', '=', 'ds.instituteId')
                        ->on('ia.instApplicationId', '=', 'ds.instApplicationId');
                })
                // Removed: instituteStream column doesn't exist - removed stream filter
                ->where('ds.isFeeSubmitted', 1)
                ->whereIn('ds.applicationType', [1, 2])
                ->whereBetween('ds.dateOFDeposit', [$month['start'], $month['end']])
                ->distinct()
                ->count(DB::raw("CONCAT(tbl_institute.instituteId, '-', ia.instApplicationId)"));
            $monthlyData['previous_year']['ttc'][] = $ttc;

            // TVET
            $tvet = Institute::join('reg_institute_applications as ia', 'tbl_institute.instituteId', '=', 'ia.instituteId')
                ->join('reg_deposit_slips as ds', function ($join) {
                    $join->on('tbl_institute.instituteId', '=', 'ds.instituteId')
                        ->on('ia.instApplicationId', '=', 'ds.instApplicationId');
                })
                // Removed: instituteStream column doesn't exist - removed stream filter
                ->where('ds.isFeeSubmitted', 1)
                ->whereIn('ds.applicationType', [1, 2])
                ->whereBetween('ds.dateOFDeposit', [$month['start'], $month['end']])
                ->distinct()
                ->count(DB::raw("CONCAT(tbl_institute.instituteId, '-', ia.instApplicationId)"));
            $monthlyData['previous_year']['tvet'][] = $tvet;

            // Total Deposit Slip
            $totalDeposit = Institute::join('reg_institute_applications as ia', 'tbl_institute.instituteId', '=', 'ia.instituteId')
                ->join('reg_deposit_slips as ds', function ($join) {
                    $join->on('ia.instApplicationId', '=', 'ds.instApplicationId')
                        ->on('tbl_institute.instituteId', '=', 'ds.instituteId');
                })
                ->where('ds.isFeeSubmitted', 1)
                ->whereIn('ds.applicationType', [1, 2])
                ->whereBetween('ds.dateOFDeposit', [$month['start'], $month['end']])
                ->distinct()
                ->count(DB::raw("CONCAT(tbl_institute.instituteId, '-', ia.instApplicationId)"));
            $monthlyData['previous_year']['total_deposit_slip'][] = $totalDeposit;

            // Total Fee
            $totalFee = DepositSlip::join('reg_institute_applications as ia', function ($join) {
                    $join->on('reg_deposit_slips.instApplicationId', '=', 'ia.instApplicationId')
                        ->on('reg_deposit_slips.instituteId', '=', 'ia.instituteId');
                })
                ->join('tbl_institute as ibi', 'ia.instituteId', '=', 'ibi.instituteId')
                ->where('reg_deposit_slips.isFeeSubmitted', 1)
                ->where(function ($query) {
                    $query->whereIn('reg_deposit_slips.applicationType', [1, 2])
                        ->orWhereNull('reg_deposit_slips.applicationType');
                })
                ->whereBetween('reg_deposit_slips.dateOFDeposit', [
                    $month['start'] . ' 00:00:00',
                    $month['end'] . ' 23:59:59'
                ])
                ->sum('reg_deposit_slips.amountPaid');
            $monthlyData['previous_year']['total_fee'][] = round($totalFee ?? 0);
        }

        return $monthlyData;
    }

    public function getInstituteData(): \Illuminate\Support\Collection
    {
        $user = Auth::user();

        if (!$user || (!$user->hasRole(RegistrationRoleCode::INST_REG_INST_USER->value) && !$user->hasRole(RegistrationRoleCode::INST_REG_ADMIN->value))) {
            return collect();
        }

        if ($this->dashboardUsesDemoJson() && $user->hasRole(RegistrationRoleCode::INST_REG_INST_USER->value)) {
            $rows = data_get($this->dashboardData, 'filamentRegistrationDemo.instituteUser.institutes', []);

            return collect(is_array($rows) ? $rows : [])->map(function ($r) {
                $o = new \stdClass;
                foreach ((array) $r as $k => $v) {
                    $o->{$k} = $v;
                }

                return $o;
            });
        }

        $approve = (int) (DB::table('tbl_institute_users')->where('uid', $user->loginId)->value('approve') ?? 0);

        return Institute::query()
            ->where('tbl_institute.uid', $user->loginId)
            ->orderBy('tbl_institute.instituteId')
            ->get()
            ->map(function (Institute $institute) use ($approve) {
                $latestApp = InstituteApplication::query()
                    ->where('instituteId', $institute->instituteId)
                    ->orderByDesc('instApplicationId')
                    ->first();

                $isInitiated = 0;
                $isApprovedForVisit = 0;
                $hasVisitScheduled = 0;
                if ($latestApp) {
                    $isInitiated = ($latestApp->isInitiatedApplication === true || (int) $latestApp->isInitiatedApplication === 1) ? 1 : 0;
                    $isApprovedForVisit = ($latestApp->isApprovedForVisit === true || (int) $latestApp->isApprovedForVisit === 1) ? 1 : 0;
                    $hasVisitScheduled = InstituteVisit::query()
                        ->where('instituteId', $institute->instituteId)
                        ->where('applicationId', $latestApp->instApplicationId)
                        ->exists() ? 1 : 0;
                }

                $row = new \stdClass;
                $row->institute_id = $institute->instituteId;
                $row->institute_name = $institute->instituteName;
                $row->is_initiated_application = $isInitiated;
                $row->is_approved_for_visit = $isApprovedForVisit;
                $row->has_visit_scheduled = $hasVisitScheduled;
                $row->approve_old = $approve;
                $row->is_approved = $approve === 1 ? 1 : 0;

                return $row;
            });
    }

    public function getCertificateStatuses(): array
    {
        if ($this->dashboardUsesDemoJson()) {
            $user = Auth::user();
            if ($user && $user->hasRole(RegistrationRoleCode::INST_REG_INST_USER->value)) {
                $m = data_get($this->dashboardData, 'filamentRegistrationDemo.instituteUser.certificateStatuses', []);
                if (is_array($m) && $m !== []) {
                    return $m;
                }
            }
        }

        $institutes = $this->getInstituteData();
        $certificateStatuses = [];

        foreach ($institutes as $institute) {
            $certificateStatuses[$institute->institute_id] = $this->getCertificateStatusDetails($institute->institute_id);
        }

        return $certificateStatuses;
    }

    private function getCertificateStatusDetails($instituteId): array
    {
        $latestApplication = InstituteApplication::where('instituteId', $instituteId)
            ->orderByDesc('instApplicationId')
            ->first();

        if (!$latestApplication) {
            return [
                'status' => 'no_application',
                'message' => 'No application record found.',
                'application' => null,
                'visit' => null,
                'certificate' => null,
            ];
        }

        $latestVisit = null;
        $certificate = null;
        $status = 'pending';
        $message = 'Application submitted, waiting for visit.';

        // Check if institute_visits table exists before querying
        try {
            $latestVisit = InstituteVisit::where('instituteId', $instituteId)
                ->where('applicationId', $latestApplication->instApplicationId)
                ->orderByDesc('instVisitId')
                ->first();
        } catch (\Exception $e) {
            // Table doesn't exist or error occurred, continue without visit data
            \Log::warning('institute_visits table not found or error: ' . $e->getMessage());
        }

        if ($latestVisit) {
            try {
                $visitStatus = strtolower(trim($latestVisit->status?->value ?? ''));
                
                switch ($visitStatus) {
                    case 'recommended':
                        // Check if reg_institute_certificates table exists before querying
                        try {
                            $certificate = DB::table('reg_institute_certificates')
                                ->where('instituteId', $instituteId)
                                ->where('applicationId', $latestApplication->instApplicationId)
                                ->orderByDesc('instCertificateId')
                                ->first();
                        } catch (\Exception $e) {
                            \Log::warning('reg_institute_certificates table not found or error: ' . $e->getMessage());
                        }

                        if ($certificate) {
                            $status = 'certificate_printed';
                            $message = '🎉 Congratulations! Your certificate is Printed.';
                        } else {
                            $status = 'recommended';
                            $message = 'Your visit is Recommended, awaiting certificate printing.';
                        }
                        break;

                    case 'not recommended':
                        $status = 'not_recommended';
                        $message = '❌ Sorry, your application was Not Recommended based on visit details.';
                        break;

                    case 'visited':
                        $status = 'visited';
                        $message = 'Visit has been completed. Awaiting recommendation.';
                        break;

                    case 'in progress':
                        $status = 'in_progress';
                        $message = 'Visit is in progress.';
                        break;

                    case 'pending':
                        $status = 'pending';
                        $message = 'Visit is pending assignment.';
                        break;

                    case 'printed':
                        $status = 'certificate_printed';
                        $message = '🎉 Congratulations! Your certificate is Printed.';
                        break;

                    default:
                        $status = 'visit_pending';
                        $message = 'Visit status: ' . ($latestVisit->status instanceof VisitStatus ? $latestVisit->status->label() : ucfirst($visitStatus ?: 'unknown'));
                        break;
                }
            } catch (\Exception $e) {
                \Log::warning('Error processing visit status: ' . $e->getMessage());
            }
        }

        return [
            'status' => $status,
            'message' => $message,
            'application' => $latestApplication,
            'visit' => $latestVisit,
            'certificate' => $certificate,
        ];
    }

    /**
     * Certificate status for the current institute user (for NVQS dashboard).
     * Returns null for non-institute users. Used to show "Your Certificate Status" only to institute users.
     */
    public function getMyCertificateStatusForNvqf(): ?array
    {
        $user = Auth::user();
        if (!$user || !$user->hasRole(RegistrationRoleCode::INST_REG_INST_USER->value)) {
            return null;
        }

        if ($this->dashboardUsesDemoJson()) {
            $st = data_get($this->dashboardData, 'filamentRegistrationDemo.instituteUser.myCertificateStatusNvqf');

            return is_array($st) ? $st : null;
        }

        $institutes = $this->getInstituteData();
        if ($institutes->isEmpty()) {
            return null;
        }

        $firstInstitute = $institutes->first();
        $instituteId = $firstInstitute->institute_id ?? null;
        if (!$instituteId) {
            return null;
        }

        return $this->getCertificateStatusDetails($instituteId);
    }

    public function getAssessmentSuggestions(): \Illuminate\Support\Collection
    {
        $user = Auth::user();

        if (!$user || !$user->hasRole(RegistrationRoleCode::INST_REG_INST_USER->value)) {
            return collect();
        }

        if ($this->dashboardUsesDemoJson()) {
            $rows = data_get($this->dashboardData, 'filamentRegistrationDemo.instituteUser.assessmentSuggestions', []);

            return collect(is_array($rows) ? $rows : [])->map(fn ($r) => (object) $r);
        }

        $instituteId = Institute::where('uid', $user->loginId)->value('instituteId');

        if (!$instituteId) {
            return collect();
        }

        $latestApplication = InstituteApplication::where('instituteId', $instituteId)
            ->orderByDesc('createdAt')
            ->first();

        if (!$latestApplication || $latestApplication->status != 0) {
            return collect();
        }

        // Check if assessment_suggestions and reg_institute_visits tables exist before querying
        try {
            return DB::table('assessment_suggestions as s')
                ->join('reg_institute_visits as v', 's.instituteId', '=', 'v.instituteId')
                ->where('s.instituteId', $instituteId)
                ->where('v.visitCompletedByAssessor', 1)
                ->where('v.visitCompletedByConvenor', 1)
                ->where('v.isVisitActive', 0)
                ->select('s.suggestion', 's.createdAt', 'v.visitDate')
                ->get();
        } catch (\Exception $e) {
            // Tables don't exist or error occurred, return empty collection
            \Log::warning('assessment_suggestions or reg_institute_visits table not found or error: ' . $e->getMessage());
            return collect();
        }
    }

    public function getVisitStats(): array
    {
        $user = Auth::user();

        if (!$user || !$user->hasRole(RegistrationRoleCode::INST_REG_CONVENOR->value)) {
            return [
                'active_visits' => 0,
                'completed_visits' => 0,
            ];
        }

        if ($this->dashboardUsesDemoJson()) {
            $s = data_get($this->dashboardData, 'filamentRegistrationDemo.visitStats');
            if (is_array($s)) {
                return $s;
            }
        }

        // Check if institute_visits table exists before querying
        try {
            // Active visits: reg_institute_visits uses visitByConvener (camelCase)
            $activeVisits = \App\Models\InstituteVisit::where('convenerId', $user->loginId)
                ->where(function ($query) {
                    $query->where('visitByConvener', '!=', 1)
                          ->orWhereNull('visitByConvener');
                })
                ->count();

            $completedVisits = \App\Models\InstituteVisit::where('convenerId', $user->loginId)
                ->where('visitByConvener', true)
                ->count();

            return [
                'active_visits' => $activeVisits,
                'completed_visits' => $completedVisits,
            ];
        } catch (\Exception $e) {
            // Table doesn't exist or error occurred, return zeros
            \Log::warning('institute_visits table not found or error in getVisitStats: ' . $e->getMessage());
            return [
                'active_visits' => 0,
                'completed_visits' => 0,
            ];
        }
    }

    public function getAssessorVisitStats(): array
    {
        $user = Auth::user();

        if (!$user || !$user->hasRole(RegistrationRoleCode::INST_REG_ASSESSOR->value)) {
            return [
                'active_visits' => 0,
                'completed_visits' => 0,
            ];
        }

        if ($this->dashboardUsesDemoJson()) {
            $s = data_get($this->dashboardData, 'filamentRegistrationDemo.assessorVisitStats');
            if (is_array($s)) {
                return $s;
            }
        }

        // Check if institute_visits table exists before querying
        try {
            // Active visits: include pivot (reg_institute_visit_assessors); reg_institute_visits uses visitByAssessor
            $activeVisits = \App\Models\InstituteVisit::where(function ($q) use ($user) {
                $q->where('assessorId', $user->loginId)
                    ->orWhereHas('assessors', function ($aq) use ($user) {
                        $aq->where('loginId', $user->loginId);
                    });
            })
                ->where(function ($query) {
                    $query->where('visitByAssessor', '!=', 1)
                          ->orWhereNull('visitByAssessor');
                })
                ->count();

            $completedVisits = \App\Models\InstituteVisit::where(function ($q) use ($user) {
                $q->where('assessorId', $user->loginId)
                    ->orWhereHas('assessors', function ($aq) use ($user) {
                        $aq->where('loginId', $user->loginId);
                    });
            })
                ->where('visitByAssessor', true)
                ->count();

            return [
                'active_visits' => $activeVisits,
                'completed_visits' => $completedVisits,
            ];
        } catch (\Exception $e) {
            // Table doesn't exist or error occurred, return zeros
            \Log::warning('institute_visits table not found or error in getAssessorVisitStats: ' . $e->getMessage());
            return [
                'active_visits' => 0,
                'completed_visits' => 0,
            ];
        }
    }

    public function getUserRole(): string
    {
        $user = Auth::user();
        if (!$user) {
            return RegistrationRoleCode::INST_REG_INST_USER->value;
        }
        $roleCode = $user->getRoles()->first()?->roleCode ?? RegistrationRoleCode::INST_REG_INST_USER->value;
        return $roleCode;
    }

    /**
     * Whether the current user should see the NVQS dashboard (vs Progress/Convenor/Assessor dashboard).
     * Uses RegistrationRoleCode enum so views never see role codes.
     */
    public function showNvqfDashboard(): bool
    {
        return RegistrationRoleCode::showNvqfDashboardFor($this->getUserRole(), $this->isApproved());
    }

    public function isApproved(): bool
    {
        $user = Auth::user();

        if (!$user) {
            return false;
        }

        // Admin, Convenor, and Assessor users don't need approval - always return true
        $nonInstituteRoleCodes = [
            RegistrationRoleCode::INST_REG_ADMIN->value,
            RegistrationRoleCode::INST_REG_SUPER_ADMIN->value,
            RegistrationRoleCode::INST_REG_QAB_MGR->value,
            RegistrationRoleCode::INST_REG_CONVENOR->value,
            RegistrationRoleCode::INST_REG_ASSESSOR->value,
        ];
        if ($user->hasAnyRole($nonInstituteRoleCodes)) {
            return true;
        }

        // Only check approval status for institute users
        if (!$user->hasRole(RegistrationRoleCode::INST_REG_INST_USER->value)) {
            return false;
        }

        // For institute users: show NVQS dashboard when their institute has a visit with recommended OR printed status
        // User -> Institute (uid = loginId) -> InstituteVisit (instituteId, status = recommended | printed)
        $instituteId = Institute::where('uid', $user->loginId)->value('instituteId');
        if (!$instituteId) {
            return false;
        }

        return InstituteVisit::where('instituteId', $instituteId)
            ->whereIn('status', [
                VisitStatus::RECOMMENDED->value,
                VisitStatus::PRINTED->value,
            ])
            ->exists();
    }

    /**
     * Check if the current user's institute profile is approved.
     * 
     * This method verifies if the authenticated user's institute profile
     * has been approved. The method directly queries the InstituteUser table
     * using the user's loginId to find the corresponding record and checks
     * the 'approve' field (1 = approved, 0 = not approved).
     * 
     * The InstituteUser.uid field links directly to User.loginId, allowing
     * a direct lookup without needing to go through the Institute table.
     * 
     * @return bool Returns true if the user's institute profile is approved (approve = 1),
     *              false otherwise (user not found, InstituteUser record not found, or not approved)
     */
    public function isProfileApproved(): bool
    {
        // Get the currently authenticated user
        $user = Auth::user();
        if (!$user) {
            return false;
        }

        // Query InstituteUser table directly using uid (which matches User.loginId)
        // If no record exists, value() returns null, which will not equal 1
        $approveStatus = InstituteUser::where('uid', $user->loginId)->value('approve');
        
        // Return true only if approve status is exactly 1 (approved)
        // Returns false if: record doesn't exist (null), approve = 0, or approve is any other value
        return $approveStatus == 1;
    }

    /**
     * Get progress data for institute registration process
     * Returns array with percentages and status for each step
     * Status: 'completed', 'in_progress', 'pending'
     */
    public function getInstituteProgress(): array
    {
        $user = Auth::user();
        
        if (!$user || (!$user->hasRole(RegistrationRoleCode::INST_REG_INST_USER->value) && !$user->hasRole(RegistrationRoleCode::INST_REG_ADMIN->value))) {
            return [
                'profile_approved' => 0,
                'application_submitted' => 0,
                'visit_assigned' => 0,
                'recommended' => 0,
                'certificate' => 0,
                'total_percentage' => 0,
                'profile_approved_state' => 'pending',
                'application_submitted_state' => 'pending',
                'visit_assigned_state' => 'pending',
                'recommended_state' => 'pending',
                'certificate_state' => 'pending',
            ];
        }

        if ($this->dashboardUsesDemoJson() && $user->hasRole(RegistrationRoleCode::INST_REG_INST_USER->value)) {
            $p = data_get($this->dashboardData, 'filamentRegistrationDemo.instituteUser.instituteProgress');
            if (is_array($p)) {
                return $p;
            }
        }

        $institutes = $this->getInstituteData();
        if ($institutes->isEmpty()) {
            return [
                'profile_approved' => 0,
                'application_submitted' => 0,
                'visit_assigned' => 0,
                'recommended' => 0,
                'certificate' => 0,
                'total_percentage' => 0,
                'profile_approved_state' => 'pending',
                'application_submitted_state' => 'pending',
                'visit_assigned_state' => 'pending',
                'recommended_state' => 'pending',
                'certificate_state' => 'pending',
            ];
        }

        $firstInstitute = $institutes->first();
        $certificateStatus = $this->getCertificateStatusDetails($firstInstitute->institute_id);
        
        // Step 1: Profile Approved (20%)
        $profileApproved = $firstInstitute->is_approved == 1 ? 20 : 0;
        $profileApprovedState = $firstInstitute->is_approved == 1 ? 'completed' : 'in_progress'; // If user exists but not approved, it's in progress
        
        // Step 2: Application Submitted (20%) -> complete when all 14 registration steps are completed.
        $instituteUserId = RegistrationHelper::getInstituteUserIdByLoginId((int) $user->loginId);
        $isFullyComplete = false;
        $applicationSubmitted = $isFullyComplete ? 20 : 0;
        // In-progress if profile is approved but 14-step registration is not fully complete yet.
        $applicationSubmittedState = $isFullyComplete ? 'completed'
            : ($firstInstitute->is_approved == 1 ? 'in_progress' : 'pending');
        
        // Step 3: Visit Assigned — visit row exists for latest application (scheduled/assigned)
        $visitScheduled = ($firstInstitute->has_visit_scheduled ?? 0) == 1;
        $visitAssigned = $visitScheduled ? 20 : 0;
        $visitAssignedState = $visitScheduled ? 'completed'
            : ($firstInstitute->is_initiated_application == 1 ? 'in_progress' : 'pending');
        
        // Step 4: Recommended (20%) — stay pending until visit is underway or completed (not while visit is still pending assignment)
        $recommended = 0;
        $recommendedState = 'pending';
        $certSt = $certificateStatus['status'] ?? '';
        if (in_array($certSt, ['recommended', 'certificate_printed'], true)) {
            $recommended = 20;
            $recommendedState = 'completed';
        } elseif (in_array($certSt, ['in_progress', 'visited'], true)) {
            $recommendedState = 'in_progress';
        }
        
        // Step 5: Certificate (20%)
        $certificate = $certificateStatus['status'] === 'certificate_printed' ? 20 : 0;
        $certificateState = $certificateStatus['status'] === 'certificate_printed' ? 'completed' : 
                          ($certificateStatus['status'] === 'recommended' ? 'in_progress' : 'pending');
        
        $totalPercentage = $profileApproved + $applicationSubmitted + $visitAssigned + $recommended + $certificate;
        
        return [
            'profile_approved' => $profileApproved,
            'application_submitted' => $applicationSubmitted,
            'visit_assigned' => $visitAssigned,
            'recommended' => $recommended,
            'certificate' => $certificate,
            'total_percentage' => $totalPercentage,
            'profile_approved_state' => $profileApprovedState,
            'application_submitted_state' => $applicationSubmittedState,
            'visit_assigned_state' => $visitAssignedState,
            'recommended_state' => $recommendedState,
            'certificate_state' => $certificateState,
            // Keep backward compatibility
            'profile_approved_status' => $firstInstitute->is_approved == 1,
            'application_submitted_status' => $isFullyComplete,
            'visit_assigned_status' => $visitScheduled,
            'recommended_status' => in_array($certificateStatus['status'], ['recommended', 'certificate_printed']),
            'certificate_status' => $certificateStatus['status'] === 'certificate_printed',
        ];
    }

    /**
     * Get institutes, assessors and convenors counts by province for the Registration Dashboard bar chart/table.
     * Institutes/assessors use district->province; convenors have no province in DB so only total is returned.
     */
    public function getInstitutesAssessorsConvenorsByProvince(): array
    {
        if ($this->dashboardUsesDemoJson()) {
            $b = data_get($this->dashboardData, 'filamentRegistrationDemo.keyMetrics.institutesAssessorsConvenorsByProvince');
            if (is_array($b)) {
                return $b;
            }
        }

        $instituteBreakdown = Institute::query()
            ->join('tbl_ref_district as d', 'tbl_institute.districtId', '=', 'd.districtId')
            ->join('tbl_ref_province as p', 'd.provinceId', '=', 'p.provinceId')
            ->select('p.provinceName as province', DB::raw('count(*) as count'))
            ->groupBy('p.provinceName')
            ->orderBy('p.provinceName')
            ->get()
            ->map(fn ($row) => ['province' => $row->province, 'count' => (int) $row->count])
            ->toArray();

        $assessorsByProvince = AssessorInfo::query()
            ->join('tbl_ref_district as d', 'tbl_assessors_basic_profile.districtId', '=', 'd.districtId')
            ->join('tbl_ref_province as p', 'd.provinceId', '=', 'p.provinceId')
            ->select('p.provinceName as province', DB::raw('count(*) as count'))
            ->groupBy('p.provinceName')
            ->orderBy('p.provinceName')
            ->get()
            ->map(fn ($row) => ['province' => $row->province, 'count' => (int) $row->count])
            ->toArray();

        $convenorsTotal = (int) ConvenorInfo::count();
        $convenorsByProvince = []; // tbl_conveners_info has no province/district

        $instituteTotal = array_sum(array_column($instituteBreakdown, 'count'));
        $assessorsTotal = array_sum(array_column($assessorsByProvince, 'count'));

        return [
            'instituteProvinceWise' => [
                'total' => $instituteTotal,
                'breakdown' => $instituteBreakdown,
            ],
            'assessors' => [
                'total' => $assessorsTotal,
                'byProvince' => $assessorsByProvince,
            ],
            'convenors' => [
                'total' => $convenorsTotal,
                'byProvince' => $convenorsByProvince,
            ],
            'assessorsByProvince' => $assessorsByProvince,
            'convenorsByProvince' => $convenorsByProvince,
        ];
    }

    /**
     * Get the institute for the current user (Institute User only).
     * tbl_institute.uid = login.loginId for the user who owns the institute.
     */
    public function getInstituteForCurrentUser(): ?Institute
    {
        $user = Auth::user();
        if (!$user || !$user->hasRole(RegistrationRoleCode::INST_REG_INST_USER->value)) {
            return null;
        }
        return $user->institute;
    }

    /**
     * Key metrics for Institute User view: enrollment, qualifications (assigned to this institute),
     * competencies (placeholder – no per-institute competency table), plus facility counts.
     */
    public function getInstituteKeyMetrics(): array
    {
        $institute = $this->getInstituteForCurrentUser();
        if (!$institute) {
            return [
                'enrollment' => 0,
                'qualifications' => 0,
                'competencies' => 0,
                'staffMembers' => 0,
                'teachers' => 0,
                'classrooms' => 0,
                'labsWorkshops' => 0,
                'cctvInstalled' => 0,
                'fireSafety' => 0,
            ];
        }

        $instituteId = $institute->instituteId;
        $qualificationIds = RegAssignedQualification::where('instituteId', $instituteId)->distinct()->pluck('qualificationId');
        $qualificationsCount = $qualificationIds->count();
        // Competencies: count from tbl_competency_standard where qualificationId in institute's assigned qualifications (if column exists)
        $competenciesCount = 0;
        if ($qualificationIds->isNotEmpty()) {
            try {
                $competenciesCount = (int) DB::table('tbl_competency_standard')
                    ->whereIn('qualificationId', $qualificationIds->toArray())
                    ->count();
            } catch (\Throwable $e) {
                // Table may not have qualificationId; leave 0
            }
        }

        $staffMembers = (int) AdminStaffMember::where('instituteId', $instituteId)->count();
        $teachers = (int) RegInstituteTeacher::where('instituteId', $instituteId)->count();
        $classrooms = (int) ClassroomDetail::where('instituteId', $instituteId)->count();
        $labsWorkshops = (int) LabsWorkshopDetail::where('instituteId', $instituteId)->count();

        $facilities = RegFacilitiesCompliance::where('instituteId', $instituteId)->first();
        $cctvInstalled = $facilities && !empty($facilities->cctvSystemInstalled) ? 1 : 0;
        $fireSafety = 0;
        if ($facilities) {
            if ((isset($facilities->fireExtinguishersCount) && (int) $facilities->fireExtinguishersCount > 0)
                || !empty($facilities->fireSafetyTraining)) {
                $fireSafety = 1;
            }
        }

        $enrollment = 0; // No enrollment table per institute in this app; wire to API/table later if needed

        return [
            'enrollment' => $enrollment,
            'qualifications' => $qualificationsCount,
            'competencies' => $competenciesCount,
            'staffMembers' => $staffMembers,
            'teachers' => $teachers,
            'classrooms' => $classrooms,
            'labsWorkshops' => $labsWorkshops,
            'cctvInstalled' => $cctvInstalled,
            'fireSafety' => $fireSafety,
        ];
    }

    /**
     * Get key metrics for the dashboard carousel (QABs, Institutes, Enrollment, Assessors, Qualifications, Competencies)
     * and Registration Dashboard KPI data (core metrics, visit status, trends, etc.).
     * Used by registration-dashboard.blade.php; carousel keys only used by other dashboards.
     */
    public function getKeyMetrics(): array
    {
        if ($this->dashboardUsesDemoJson()) {
            $raw = $this->dashboardData['filamentRegistrationDemo']['keyMetrics'] ?? null;
            if (is_array($raw)) {
                return $this->hydrateKeyMetricsCollectionsFromDemo($raw);
            }
        }

        $qabs = (int) DB::table('tbl_qualification_awarding_bodies')->count();
        $institutes = (int) Institute::count();
        $enrollment = 1788465; // No enrollment table in this app; can be wired to external API or table later
        $assessors = (int) AssessorInfo::count();
        $convenors = (int) ConvenorInfo::count();
        $qualifications = (int) Qualification::count();
        $competencies = (int) DB::table('tbl_competency_standard')->count();
        // tbl_institute.instituteTypeId: 1 = Private, 2 = Government
        $instituteTypePrivate = (int) Institute::where('instituteTypeId', 1)->count();
        $instituteTypeGovernment = (int) Institute::where('instituteTypeId', 2)->count();

        $regDashboardUserRole = $this->getUserRole();
        $regDashboardIsAdmin = in_array($regDashboardUserRole, ['INST_REG_ADMIN', 'INST_REG_SUPER_ADMIN', 'INST_REG_QAB_MGR'], true);
        $isInstituteUser = ($regDashboardUserRole === RegistrationRoleCode::INST_REG_INST_USER->value);
        $instituteKeyMetrics = $isInstituteUser ? $this->getInstituteKeyMetrics() : [];
        if ($isInstituteUser) {
            $institute = $this->getInstituteForCurrentUser();
            if ($institute) {
                $instituteKeyMetrics['recentApplications'] = $this->getRecentApplicationsForInstitute($institute->instituteId, 5);
                $instituteKeyMetrics['pendingApplications'] = $this->getPendingApplicationsForInstitute($institute->instituteId, 5);
                $instituteKeyMetrics['districtWiseApplications'] = $this->getDistrictWiseApplicationsForInstitute($institute->instituteId);
            } else {
                $instituteKeyMetrics['recentApplications'] = collect();
                $instituteKeyMetrics['pendingApplications'] = collect();
                $instituteKeyMetrics['districtWiseApplications'] = [];
            }
            $instituteKeyMetrics['comingAssessments'] = $this->getComingAssessmentsDemo();
            $instituteKeyMetrics['completedAssessments'] = $this->getCompletedAssessmentsDemo();
            $instituteKeyMetrics['cbtaVsRpl'] = $this->getCbtaVsRplDemo();
        }
        $coreMetrics = $this->getCoreMetrics();
        $visitStatus = $this->getVisitStatusBreakdown();
        $appTypeDistribution = $this->getApplicationTypeDistribution();
        $registrationTrends = $this->getRegistrationTrends('monthly');
        $regionalDistribution = $this->getRegionalDistribution();
        $recentApplications = $this->getRecentApplications(5);
        $pendingApplications = $this->getPendingApplications(5);
        $districtWiseApplications = $this->getDistrictWiseApplications();

        $prevPeriodStart = $this->fromDate ? \Carbon\Carbon::parse($this->fromDate)->subMonth() : now()->subMonth()->startOfMonth();
        $prevPeriodEnd = $this->toDate ? \Carbon\Carbon::parse($this->toDate)->subMonth() : now()->subMonth()->endOfMonth();
        $prevNewRegistrations = InstituteApplication::where('applicationType', 1)->whereBetween('createdAt', [$prevPeriodStart, $prevPeriodEnd])->count();
        $prevRenewals = InstituteApplication::where('applicationType', 2)->whereBetween('createdAt', [$prevPeriodStart, $prevPeriodEnd])->count();
        $prevTotalApplications = $prevNewRegistrations + $prevRenewals;
        $prevTotalRevenue = DepositSlip::where('isFeeSubmitted', 1)->whereBetween('dateOFDeposit', [$prevPeriodStart, $prevPeriodEnd])->sum('amountPaid') ?? 0;
        $prevCompletedApps = InstituteApplication::where('status', 1)->whereBetween('createdAt', [$prevPeriodStart, $prevPeriodEnd])->count();
        $totalAppChange = $prevTotalApplications > 0 ? (($coreMetrics['total_applications'] - $prevTotalApplications) / $prevTotalApplications) * 100 : 0;
        $revenueChange = $prevTotalRevenue > 0 ? (($coreMetrics['total_revenue'] - $prevTotalRevenue) / $prevTotalRevenue) * 100 : 0;
        $completedChange = $prevCompletedApps > 0 ? (($coreMetrics['completed_applications'] - $prevCompletedApps) / $prevCompletedApps) * 100 : 0;

        $institutesAssessorsConvenorsByProvince = $this->getInstitutesAssessorsConvenorsByProvince();

        return [
            'qabs' => $qabs,
            'institutes' => $institutes,
            'enrollment' => $enrollment,
            'assessors' => $assessors,
            'convenors' => $convenors,
            'qualifications' => $qualifications,
            'competencies' => $competencies,
            'instituteTypePrivate' => $instituteTypePrivate,
            'instituteTypeGovernment' => $instituteTypeGovernment,
            'institutesAssessorsConvenorsByProvince' => $institutesAssessorsConvenorsByProvince,
            'regDashboardUserRole' => $regDashboardUserRole,
            'regDashboardIsAdmin' => $regDashboardIsAdmin,
            'isInstituteUser' => $isInstituteUser,
            'instituteKeyMetrics' => $instituteKeyMetrics,
            'coreMetrics' => $coreMetrics,
            'visitStatus' => $visitStatus,
            'appTypeDistribution' => $appTypeDistribution,
            'registrationTrends' => $registrationTrends,
            'regionalDistribution' => $regionalDistribution,
            'recentApplications' => $recentApplications,
            'pendingApplications' => $pendingApplications,
            'districtWiseApplications' => $districtWiseApplications,
            'prevPeriodStart' => $prevPeriodStart,
            'prevPeriodEnd' => $prevPeriodEnd,
            'prevNewRegistrations' => $prevNewRegistrations,
            'prevRenewals' => $prevRenewals,
            'prevTotalApplications' => $prevTotalApplications,
            'prevTotalRevenue' => $prevTotalRevenue,
            'prevCompletedApps' => $prevCompletedApps,
            'totalAppChange' => $totalAppChange,
            'revenueChange' => $revenueChange,
            'completedChange' => $completedChange,
        ];
    }

    /**
     * Get core metrics for dashboard
     * Returns key institute registration system metrics
     */
    public function getCoreMetrics(): array
    {
        $user = Auth::user();

        if ($this->dashboardUsesDemoJson() && $user && $user->hasRole(RegistrationRoleCode::INST_REG_ADMIN->value)) {
            $cm = data_get($this->dashboardData, 'filamentRegistrationDemo.keyMetrics.coreMetrics');
            if (is_array($cm)) {
                return $cm;
            }
        }
        
        if (!$user || !$user->hasRole(RegistrationRoleCode::INST_REG_ADMIN->value)) {
            return [
                'total_applications' => 0,
                'new_registrations' => 0,
                'renewals' => 0,
                'total_registrations' => 0, // Backward compatibility
                'total_users' => 0,
                'total_revenue' => 0,
                'completed_applications' => 0,
                'pending_applications' => 0,
                'approved_for_visit' => 0,
            ];
        }

        $fromDate = $this->fromDate;
        $toDate = $this->toDate;

        // Total New Registrations (applicationType = 1)
        // Note: Use table.column format to prevent Laravel from converting camelCase to snake_case
        $newRegistrationsQuery = DB::table('reg_institute_applications')
            ->where('applicationType', 1);
        if ($fromDate && $toDate) {
            $newRegistrationsQuery->whereBetween('createdAt', [
                $fromDate . ' 00:00:00',
                $toDate . ' 23:59:59'
            ]);
        }
        $newRegistrations = $newRegistrationsQuery->count();

        // Total Renewals (applicationType = 2)
        // Note: Use table.column format to prevent Laravel from converting camelCase to snake_case
        $renewalsQuery = DB::table('reg_institute_applications')
            ->where('applicationType', 2);
        if ($fromDate && $toDate) {
            $renewalsQuery->whereBetween('createdAt', [
                $fromDate . ' 00:00:00',
                $toDate . ' 23:59:59'
            ]);
        }
        $renewals = $renewalsQuery->count();

        // Total Applications (New + Renewal)
        $totalApplications = $newRegistrations + $renewals;

        // Total Users with institute user role
        $totalUsersQuery = User::whereHas('roles', function($query) {
            $query->whereHas('role', function($q) {
                $q->where('roleCode', RegistrationRoleCode::INST_REG_INST_USER->value);
            });
        });
        if ($fromDate && $toDate) {
            $totalUsersQuery->whereBetween('createdAt', [
                $fromDate . ' 00:00:00',
                $toDate . ' 23:59:59'
            ]);
        }
        $totalUsers = $totalUsersQuery->count();

        // Total Revenue (Fees Collected)
        $totalRevenueQuery = DepositSlip::where('isFeeSubmitted', 1);
        if ($fromDate && $toDate) {
            $totalRevenueQuery->whereBetween('dateOFDeposit', [
                $fromDate . ' 00:00:00',
                $toDate . ' 23:59:59'
            ]);
        }
        $totalRevenue = $totalRevenueQuery->sum('amountPaid') ?? 0;

        // Completed Applications (status = 1)
        // Use DB::table to prevent Laravel from converting camelCase to snake_case
        $completedApplicationsQuery = DB::table('reg_institute_applications')
            ->where('status', 1);
        if ($fromDate && $toDate) {
            $completedApplicationsQuery->whereBetween('createdAt', [
                $fromDate . ' 00:00:00',
                $toDate . ' 23:59:59'
            ]);
        }
        $completedApplications = $completedApplicationsQuery->count();

        // Pending Applications (status = 0)
        // Use DB::table to prevent Laravel from converting camelCase to snake_case
        $pendingApplicationsQuery = DB::table('reg_institute_applications')
            ->where('status', 0);
        if ($fromDate && $toDate) {
            $pendingApplicationsQuery->whereBetween('createdAt', [
                $fromDate . ' 00:00:00',
                $toDate . ' 23:59:59'
            ]);
        }
        $pendingApplications = $pendingApplicationsQuery->count();

        // Approved for Visit
        // Use DB::table to prevent Laravel from converting camelCase to snake_case
        $approvedForVisitQuery = DB::table('reg_institute_applications')
            ->where('isApprovedForVisit', 1);
        if ($fromDate && $toDate) {
            $approvedForVisitQuery->whereBetween('createdAt', [
                $fromDate . ' 00:00:00',
                $toDate . ' 23:59:59'
            ]);
        }
        $approvedForVisit = $approvedForVisitQuery->count();

        return [
            'total_applications' => $totalApplications,
            'new_registrations' => $newRegistrations,
            'renewals' => $renewals,
            'total_registrations' => $newRegistrations, // Backward compatibility
            'total_users' => $totalUsers,
            'total_revenue' => $totalRevenue,
            'completed_applications' => $completedApplications,
            'pending_applications' => $pendingApplications,
            'approved_for_visit' => $approvedForVisit,
        ];
    }

    /**
     * Get visit status breakdown
     * Returns counts grouped by visit status
     */
    public function getVisitStatusBreakdown(): array
    {
        $user = Auth::user();

        if ($this->dashboardUsesDemoJson() && $user && $user->hasRole(RegistrationRoleCode::INST_REG_ADMIN->value)) {
            $v = data_get($this->dashboardData, 'filamentRegistrationDemo.keyMetrics.visitStatus');
            if (is_array($v)) {
                return $v;
            }
        }
        
        if (!$user || !$user->hasRole(RegistrationRoleCode::INST_REG_ADMIN->value)) {
            return [
                'Recommended' => 0,
                'Not Recommended' => 0,
                'Pending' => 0,
                'In Progress' => 0,
                'Visited' => 0,
            ];
        }

        $fromDate = $this->fromDate;
        $toDate = $this->toDate;

        $query = InstituteVisit::query();
        
        if ($fromDate && $toDate) {
            $query->whereBetween('visitDate', [
                $fromDate,
                $toDate
            ]);
        }

        $statuses = $query->select('status', DB::raw('count(*) as count'))
            ->groupBy('status')
            ->pluck('count', 'status')
            ->toArray();

        return [
            'Recommended' => $statuses[VisitStatus::RECOMMENDED->value] ?? 0,
            'Not Recommended' => $statuses[VisitStatus::NOT_RECOMMENDED->value] ?? 0,
            'Pending' => $statuses[VisitStatus::PENDING->value] ?? 0,
            'In Progress' => $statuses[VisitStatus::IN_PROGRESS->value] ?? 0,
            'Visited' => $statuses[VisitStatus::VISITED->value] ?? 0,
        ];
    }

    /**
     * Get application type distribution
     * Returns counts grouped by application type
     */
    public function getApplicationTypeDistribution(): array
    {
        $user = Auth::user();

        if ($this->dashboardUsesDemoJson() && $user && $user->hasRole(RegistrationRoleCode::INST_REG_ADMIN->value)) {
            $a = data_get($this->dashboardData, 'filamentRegistrationDemo.keyMetrics.appTypeDistribution');
            if (is_array($a)) {
                return $a;
            }
        }
        
        if (!$user || !$user->hasRole(RegistrationRoleCode::INST_REG_ADMIN->value)) {
            return [];
        }

        $fromDate = $this->fromDate;
        $toDate = $this->toDate;

        // Use DB::table to prevent Laravel from converting camelCase to snake_case
        $query = DB::table('reg_institute_applications')
            ->join('tbl_ref_application_types', 'reg_institute_applications.applicationType', '=', 'tbl_ref_application_types.applicationTypeId')
            ->select('tbl_ref_application_types.typeName', DB::raw('count(*) as count'));

        if ($fromDate && $toDate) {
            $query->whereBetween('reg_institute_applications.createdAt', [
                $fromDate . ' 00:00:00',
                $toDate . ' 23:59:59'
            ]);
        }

        $distribution = $query->groupBy('tbl_ref_application_types.typeName')
            ->pluck('count', 'typeName')
            ->toArray();

        return $distribution;
    }

    /**
     * Get registration trends over time
     * Returns time-based registration counts
     */
    public function getRegistrationTrends(string $period = 'monthly'): array
    {
        $user = Auth::user();

        if ($this->dashboardUsesDemoJson() && $user && $user->hasRole(RegistrationRoleCode::INST_REG_ADMIN->value)) {
            if ($period === 'monthly') {
                $t = data_get($this->dashboardData, 'filamentRegistrationDemo.keyMetrics.registrationTrends');
                if (is_array($t)) {
                    return $t;
                }
            }

            return [
                'labels' => [],
                'data' => [],
            ];
        }
        
        if (!$user || !$user->hasRole(RegistrationRoleCode::INST_REG_ADMIN->value)) {
            return [
                'labels' => [],
                'data' => [],
            ];
        }

        $fromDate = $this->fromDate;
        $toDate = $this->toDate;

        $labels = [];
        $data = [];

        if ($period === 'monthly') {
            // Get months within date range
            $startDate = $fromDate ? \Carbon\Carbon::parse($fromDate) : now()->subMonths(11)->startOfMonth();
            $endDate = $toDate ? \Carbon\Carbon::parse($toDate) : now()->endOfMonth();

            $current = $startDate->copy()->startOfMonth();
            
            while ($current <= $endDate) {
                $monthStart = $current->copy()->startOfMonth();
                $monthEnd = $current->copy()->endOfMonth();
                
                // Constrain to actual filter dates if within range
                $queryStart = $monthStart->lt($startDate) ? $startDate : $monthStart;
                $queryEnd = $monthEnd->gt($endDate) ? $endDate : $monthEnd;
                
                $labels[] = $current->format('M Y');
                
                // Only query if there's a valid date range
                // Use DB::table to prevent Laravel from converting camelCase to snake_case
                if ($queryStart <= $queryEnd) {
                    $count = DB::table('reg_institute_applications')
                        ->whereBetween('createdAt', [
                            $queryStart,
                            $queryEnd
                        ])->count();
                } else {
                    $count = 0;
                }
                
                $data[] = $count;
                
                $current->addMonth();
            }
        } elseif ($period === 'weekly') {
            // Get weeks within date range
            $startDate = $fromDate ? \Carbon\Carbon::parse($fromDate) : now()->subWeeks(11)->startOfWeek();
            $endDate = $toDate ? \Carbon\Carbon::parse($toDate) : now()->endOfWeek();

            $current = $startDate->copy()->startOfWeek();
            
            while ($current <= $endDate) {
                $weekStart = $current->copy()->startOfWeek();
                $weekEnd = $current->copy()->endOfWeek();
                
                // Constrain to actual filter dates if within range
                $queryStart = $weekStart->lt($startDate) ? $startDate : $weekStart;
                $queryEnd = $weekEnd->gt($endDate) ? $endDate : $weekEnd;
                
                $labels[] = 'Week ' . $current->format('W');
                
                // Only query if there's a valid date range
                // Use DB::table to prevent Laravel from converting camelCase to snake_case
                if ($queryStart <= $queryEnd) {
                    $count = DB::table('reg_institute_applications')
                        ->whereBetween('createdAt', [
                            $queryStart,
                            $queryEnd
                        ])->count();
                } else {
                    $count = 0;
                }
                
                $data[] = $count;
                
                $current->addWeek();
            }
        } else {
            // Daily - within date range
            $startDate = $fromDate ? \Carbon\Carbon::parse($fromDate) : now()->subDays(29)->startOfDay();
            $endDate = $toDate ? \Carbon\Carbon::parse($toDate) : now()->endOfDay();

            $current = $startDate->copy();
            
            while ($current <= $endDate) {
                $dayStart = $current->copy()->startOfDay();
                $dayEnd = $current->copy()->endOfDay();
                
                // Constrain to actual filter dates if within range
                $queryStart = $dayStart->lt($startDate) ? $startDate : $dayStart;
                $queryEnd = $dayEnd->gt($endDate) ? $endDate : $dayEnd;
                
                $labels[] = $current->format('M d');
                
                // Only query if there's a valid date range
                // Use DB::table to prevent Laravel from converting camelCase to snake_case
                if ($queryStart <= $queryEnd) {
                    $count = DB::table('reg_institute_applications')
                        ->whereBetween('createdAt', [
                            $queryStart,
                            $queryEnd
                        ])->count();
                } else {
                    $count = 0;
                }
                
                $data[] = $count;
                
                $current->addDay();
            }
        }

        return [
            'labels' => $labels,
            'data' => $data,
        ];
    }

    /**
     * Get regional distribution of applications
     * Returns counts grouped by region
     */
    public function getRegionalDistribution(): array
    {
        $user = Auth::user();

        if ($this->dashboardUsesDemoJson() && $user && $user->hasRole(RegistrationRoleCode::INST_REG_ADMIN->value)) {
            $r = data_get($this->dashboardData, 'filamentRegistrationDemo.keyMetrics.regionalDistribution');
            if (is_array($r)) {
                return $r;
            }
        }
        
        if (!$user || !$user->hasRole(RegistrationRoleCode::INST_REG_ADMIN->value)) {
            return [];
        }

        $fromDate = $this->fromDate;
        $toDate = $this->toDate;
        
        // Create cache key based on date filters
        $cacheKey = 'dashboard.regional_distribution.' . md5($fromDate . $toDate);

        return Cache::remember($cacheKey, 86400, function() use ($fromDate, $toDate) {
            // Use Province for geographic distribution (WHERE things are)
            // Geographic hierarchy: Province → District → Institute
            $query = Institute::join('tbl_ref_district as d', 'tbl_institute.districtId', '=', 'd.districtId')
                ->join('tbl_ref_province as p', 'd.provinceId', '=', 'p.provinceId')
                ->join('reg_institute_applications as ia', 'tbl_institute.instituteId', '=', 'ia.instituteId')
                ->select('p.provinceName as province_name', DB::raw('count(*) as count'));

            if ($fromDate && $toDate) {
                $query->whereBetween('ia.createdAt', [
                    $fromDate . ' 00:00:00',
                    $toDate . ' 23:59:59'
                ]);
            }

            return $query->groupBy('p.provinceName')
                ->orderByDesc('count')
                ->pluck('count', 'province_name')
                ->toArray();
        });
    }

    /**
     * Get fee collection trends
     * Returns time-based fee collection sums
     */
    public function getFeeCollectionTrends(string $period = 'monthly'): array
    {
        $user = Auth::user();
        
        if (!$user || !$user->hasRole(RegistrationRoleCode::INST_REG_ADMIN->value)) {
            return [
                'labels' => [],
                'data' => [],
            ];
        }

        $fromDate = $this->fromDate;
        $toDate = $this->toDate;

        $labels = [];
        $data = [];

        if ($period === 'monthly') {
            $startDate = $fromDate ? \Carbon\Carbon::parse($fromDate) : now()->subMonths(11)->startOfMonth();
            $endDate = $toDate ? \Carbon\Carbon::parse($toDate) : now()->endOfMonth();

            $current = $startDate->copy()->startOfMonth();
            
            while ($current <= $endDate) {
                $monthStart = $current->copy()->startOfMonth();
                $monthEnd = $current->copy()->endOfMonth();
                
                $labels[] = $current->format('M Y');
                
                $sum = DepositSlip::where('isFeeSubmitted', 1)
                    ->whereBetween('dateOFDeposit', [
                        $monthStart,
                        $monthEnd
                    ])
                    ->sum('amountPaid') ?? 0;
                
                $data[] = $sum;
                
                $current->addMonth();
            }
        } elseif ($period === 'weekly') {
            $startDate = $fromDate ? \Carbon\Carbon::parse($fromDate) : now()->subWeeks(11)->startOfWeek();
            $endDate = $toDate ? \Carbon\Carbon::parse($toDate) : now()->endOfWeek();

            $current = $startDate->copy()->startOfWeek();
            
            while ($current <= $endDate) {
                $weekStart = $current->copy()->startOfWeek();
                $weekEnd = $current->copy()->endOfWeek();
                
                $labels[] = 'Week ' . $current->format('W');
                
                $sum = DepositSlip::where('isFeeSubmitted', 1)
                    ->whereBetween('dateOFDeposit', [
                        $weekStart,
                        $weekEnd
                    ])
                    ->sum('amountPaid') ?? 0;
                
                $data[] = $sum;
                
                $current->addWeek();
            }
        } else {
            $startDate = $fromDate ? \Carbon\Carbon::parse($fromDate) : now()->subDays(29)->startOfDay();
            $endDate = $toDate ? \Carbon\Carbon::parse($toDate) : now()->endOfDay();

            $current = $startDate->copy();
            
            while ($current <= $endDate) {
                $dayStart = $current->copy()->startOfDay();
                $dayEnd = $current->copy()->endOfDay();
                
                $labels[] = $current->format('M d');
                
                $sum = DepositSlip::where('isFeeSubmitted', 1)
                    ->whereBetween('dateOFDeposit', [
                        $dayStart,
                        $dayEnd
                    ])
                    ->sum('amountPaid') ?? 0;
                
                $data[] = $sum;
                
                $current->addDay();
            }
        }

        return [
            'labels' => $labels,
            'data' => $data,
        ];
    }

    /**
     * Get recent applications for dashboard table
     */
    public function getRecentApplications(int $limit = 5): \Illuminate\Support\Collection
    {
        $user = Auth::user();

        if ($this->dashboardUsesDemoJson() && $user && $user->hasRole(RegistrationRoleCode::INST_REG_ADMIN->value)) {
            $rows = data_get($this->dashboardData, 'filamentRegistrationDemo.keyMetrics.recentApplications', []);

            return collect(is_array($rows) ? array_slice($rows, 0, $limit) : [])->map(function ($row) {
                if (! is_array($row)) {
                    return $row;
                }
                if (! empty($row['created_at']) && is_string($row['created_at'])) {
                    $row['created_at'] = \Carbon\Carbon::parse($row['created_at']);
                }

                return $row;
            });
        }
        
        if (!$user || !$user->hasRole(RegistrationRoleCode::INST_REG_ADMIN->value)) {
            return collect();
        }

        $fromDate = $this->fromDate;
        $toDate = $this->toDate;

        $query = InstituteApplication::with(['institute', 'user'])
            ->latest('createdAt');

        // Apply date filter if provided
        if ($fromDate && $toDate) {
            $query->whereBetween('createdAt', [
                $fromDate . ' 00:00:00',
                $toDate . ' 23:59:59'
            ]);
        }

        return $query->limit($limit)
            ->get()
            ->map(function($app) {
                return [
                    'id' => $app->applicationId,
                    'institute_name' => $app->institute->instituteName ?? 'N/A',
                    'application_type' => $app->applicationType,
                    'status' => $app->status,
                    'created_at' => $app->createdAt,
                    'user_name' => $app->user->Name ?? 'N/A',
                ];
            });
    }

    /**
     * Get pending applications needing attention
     */
    public function getPendingApplications(int $limit = 5): \Illuminate\Support\Collection
    {
        $user = Auth::user();

        if ($this->dashboardUsesDemoJson() && $user && $user->hasRole(RegistrationRoleCode::INST_REG_ADMIN->value)) {
            $rows = data_get($this->dashboardData, 'filamentRegistrationDemo.keyMetrics.pendingApplications', []);

            return collect(is_array($rows) ? array_slice($rows, 0, $limit) : [])->map(function ($row) {
                if (! is_array($row)) {
                    return $row;
                }
                if (! empty($row['created_at']) && is_string($row['created_at'])) {
                    $row['created_at'] = \Carbon\Carbon::parse($row['created_at']);
                }

                return $row;
            });
        }
        
        if (!$user || !$user->hasRole(RegistrationRoleCode::INST_REG_ADMIN->value)) {
            return collect();
        }

        $fromDate = $this->fromDate;
        $toDate = $this->toDate;

        // Applications with status = 0 OR approved for visit but no visit assigned
        $query = InstituteApplication::with(['institute', 'user'])
            ->where(function($query) {
                $query->where('status', 0)
                    ->orWhere(function($q) {
                        $q->where('isApprovedForVisit', 1)
                            ->whereDoesntHave('visits');
                    });
            });

        // Apply date filter if provided
        if ($fromDate && $toDate) {
            $query->whereBetween('createdAt', [
                $fromDate . ' 00:00:00',
                $toDate . ' 23:59:59'
            ]);
        }

        return $query->latest('createdAt')
            ->limit($limit)
            ->get()
            ->map(function($app) {
                return [
                    'id' => $app->applicationId,
                    'institute_name' => $app->institute->instituteName ?? 'N/A',
                    'application_type' => $app->applicationType,
                    'status' => $app->status,
                    'is_approved_for_visit' => $app->isApprovedForVisit,
                    'created_at' => $app->createdAt,
                    'user_name' => $app->user->Name ?? 'N/A',
                ];
            });
    }

    /**
     * Get district-wise application distribution (New Registration and Renewal)
     * Returns counts grouped by district name
     */
    public function getDistrictWiseApplications(): array
    {
        $user = Auth::user();

        if ($this->dashboardUsesDemoJson() && $user && $user->hasRole(RegistrationRoleCode::INST_REG_ADMIN->value)) {
            $d = data_get($this->dashboardData, 'filamentRegistrationDemo.keyMetrics.districtWiseApplications');

            return is_array($d) ? $d : [];
        }
        
        if (!$user || !$user->hasRole(RegistrationRoleCode::INST_REG_ADMIN->value)) {
            return [];
        }

        $fromDate = $this->fromDate;
        $toDate = $this->toDate;

        // Query to get district-wise counts for New Registrations (applicationType = 1)
        $newRegistrationsQuery = Institute::join('reg_institute_applications as ia', 'tbl_institute.instituteId', '=', 'ia.instituteId')
            ->join('reg_deposit_slips as ds', function ($join) {
                $join->on('ia.instApplicationId', '=', 'ds.instApplicationId')
                    ->on('tbl_institute.instituteId', '=', 'ds.instituteId');
            })
            ->join('tbl_ref_district as districts', 'tbl_institute.districtId', '=', 'districts.districtId')
            ->where('ds.applicationType', 1)
            ->where('ds.isFeeSubmitted', 1);

        if ($fromDate && $toDate) {
            $newRegistrationsQuery->whereBetween('ds.dateOFDeposit', [
                $fromDate . ' 00:00:00',
                $toDate . ' 23:59:59'
            ]);
        }

        $newRegistrations = $newRegistrationsQuery
            ->select('districts.districtName', DB::raw('COUNT(DISTINCT CONCAT(tbl_institute.instituteId, "-", ia.instApplicationId)) as count'))
            ->groupBy('districts.districtName')
            ->pluck('count', 'districtName')
            ->toArray();

        // Query to get district-wise counts for Renewals (applicationType = 2)
        $renewalsQuery = Institute::join('reg_institute_applications as ia', 'tbl_institute.instituteId', '=', 'ia.instituteId')
            ->join('reg_deposit_slips as ds', function ($join) {
                $join->on('ia.instApplicationId', '=', 'ds.instApplicationId')
                    ->on('tbl_institute.instituteId', '=', 'ds.instituteId');
            })
            ->join('tbl_ref_district as districts', 'tbl_institute.districtId', '=', 'districts.districtId')
            ->where('ds.applicationType', 2)
            ->where('ds.isFeeSubmitted', 1);

        if ($fromDate && $toDate) {
            $renewalsQuery->whereBetween('ds.dateOFDeposit', [
                $fromDate . ' 00:00:00',
                $toDate . ' 23:59:59'
            ]);
        }

        $renewals = $renewalsQuery
            ->select('districts.districtName', DB::raw('COUNT(DISTINCT CONCAT(tbl_institute.instituteId, "-", ia.instApplicationId)) as count'))
            ->groupBy('districts.districtName')
            ->pluck('count', 'districtName')
            ->toArray();

        // Combine data: get all unique districts
        $allDistricts = array_unique(array_merge(array_keys($newRegistrations), array_keys($renewals)));
        
        $result = [];
        foreach ($allDistricts as $district) {
            $result[] = [
                'district_name' => $district,
                'new_registration' => $newRegistrations[$district] ?? 0,
                'renewal' => $renewals[$district] ?? 0,
                'total' => ($newRegistrations[$district] ?? 0) + ($renewals[$district] ?? 0),
            ];
        }

        // Sort by total descending
        usort($result, function($a, $b) {
            return $b['total'] - $a['total'];
        });

        return $result;
    }

    /**
     * Get recent applications for the current institute (Institute User only).
     */
    public function getRecentApplicationsForInstitute(int $instituteId, int $limit = 5): \Illuminate\Support\Collection
    {
        return InstituteApplication::with(['institute', 'user'])
            ->where('instituteId', $instituteId)
            ->latest('createdAt')
            ->limit($limit)
            ->get()
            ->map(function ($app) {
                return [
                    'id' => $app->applicationId,
                    'institute_name' => $app->institute->instituteName ?? 'N/A',
                    'application_type' => $app->applicationType,
                    'status' => $app->status,
                    'created_at' => $app->createdAt,
                    'user_name' => $app->user->Name ?? 'N/A',
                ];
            });
    }

    /**
     * Get pending applications for the current institute (Institute User only).
     */
    public function getPendingApplicationsForInstitute(int $instituteId, int $limit = 5): \Illuminate\Support\Collection
    {
        return InstituteApplication::with(['institute', 'user'])
            ->where('instituteId', $instituteId)
            ->where(function ($q) {
                $q->where('status', 0)
                    ->orWhere(function ($q2) {
                        $q2->where('isApprovedForVisit', 1)->whereDoesntHave('visits');
                    });
            })
            ->latest('createdAt')
            ->limit($limit)
            ->get()
            ->map(function ($app) {
                return [
                    'id' => $app->applicationId,
                    'institute_name' => $app->institute->instituteName ?? 'N/A',
                    'application_type' => $app->applicationType,
                    'status' => $app->status,
                    'is_approved_for_visit' => $app->isApprovedForVisit,
                    'created_at' => $app->createdAt,
                    'user_name' => $app->user->Name ?? 'N/A',
                ];
            });
    }

    /**
     * Get district-wise application counts for the current institute (single district; Institute User only).
     */
    public function getDistrictWiseApplicationsForInstitute(int $instituteId): array
    {
        $institute = Institute::with('district')->find($instituteId);
        if (!$institute || !$institute->district) {
            return [];
        }
        $districtName = $institute->district->districtName ?? 'N/A';
        $newReg = (int) InstituteApplication::where('instituteId', $instituteId)
            ->where('applicationType', 1)
            ->whereHas('depositSlips', fn ($q) => $q->where('isFeeSubmitted', 1))
            ->count();
        $renewal = (int) InstituteApplication::where('instituteId', $instituteId)
            ->where('applicationType', 2)
            ->whereHas('depositSlips', fn ($q) => $q->where('isFeeSubmitted', 1))
            ->count();
        return [
            [
                'district_name' => $districtName,
                'new_registration' => $newReg,
                'renewal' => $renewal,
                'total' => $newReg + $renewal,
            ],
        ];
    }

    /**
     * Demo data for Institute User Assessments: coming assessments (Name of Qualification, Date).
     */
    public function getComingAssessmentsDemo(): array
    {
        return [
            ['name' => 'Diploma in Information Technology', 'date' => '2025-03-15'],
            ['name' => 'Certificate in Auto Mechanics', 'date' => '2025-03-22'],
            ['name' => 'Diploma in Electrical Technology', 'date' => '2025-04-05'],
        ];
    }

    /**
     * Demo data for Institute User Assessments: completed assessments (Name of Qualification, Date).
     */
    public function getCompletedAssessmentsDemo(): array
    {
        return [
            ['name' => 'Certificate in Plumbing', 'date' => '2025-01-10'],
            ['name' => 'Diploma in Civil Technology', 'date' => '2025-02-01'],
            ['name' => 'Diploma in Information Technology', 'date' => '2025-05-01'],
        ];
    }

    /**
     * Demo data for Institute User: CBT&A vs RPL counts.
     */
    public function getCbtaVsRplDemo(): array
    {
        return ['CBT&A' => 24, 'RPL' => 8];
    }
}
