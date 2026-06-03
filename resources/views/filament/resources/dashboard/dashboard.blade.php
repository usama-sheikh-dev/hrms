@push('styles')
<style>
    /* Status Cards - Fixed Height and Width */
    .status-card-wrapper {
        width: 100%;
    }
    
    .status-card {
        height: 200px;
        min-height: 200px;
        max-height: 200px;
        display: flex;
        flex-direction: column;
    }
    
    .status-card .box-header {
        flex-shrink: 0;
    }
    
    .status-card-body {
        flex: 1;
        display: flex;
        flex-direction: column;
        justify-content: center;
        align-items: center;
        padding: 1.5rem 1rem;
    }
    
    /* Responsive adjustments */
    @media (max-width: 768px) {
        .status-card {
            height: auto;
            min-height: 180px;
            max-height: none;
        }
    }
    
    @media (min-width: 769px) and (max-width: 1279px) {
        .status-card {
            height: 190px;
            min-height: 190px;
            max-height: 190px;
        }
    }
    
    @media (min-width: 1280px) {
        .status-card {
            height: 200px;
            min-height: 200px;
            max-height: 200px;
        }
    }
    
    /* In-Progress Animation */
    .progress-in-progress {
        position: relative;
        overflow: hidden;
    }
    
    .progress-in-progress::after {
        content: '';
        position: absolute;
        top: 0;
        left: -100%;
        width: 100%;
        height: 100%;
        background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.3), transparent);
        animation: shimmer 2s infinite;
    }
    
    @keyframes shimmer {
        0% {
            left: -100%;
        }
        100% {
            left: 100%;
        }
    }
    
    .progress-bar .ri-loader-4-line {
        display: inline-block;
        font-size: 0.875rem;
    }
    
    /* Form Wizard Progress Bar Styles */
    .wizard-progress-container {
        padding: 2rem 1rem;
    }
    
    .wizard-progress-steps {
        position: relative;
        width: 100%;
    }
    
    .wizard-step {
        position: relative;
        z-index: 1;
    }
    
    .wizard-step-circle {
        position: relative;
        z-index: 2;
        box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
    }
    
    .wizard-step.completed .wizard-step-circle {
        box-shadow: 0 2px 12px rgba(var(--success-rgb, 34, 197, 94), 0.3);
    }
    
    .wizard-step.in-progress .wizard-step-circle {
        box-shadow: 0 2px 12px rgba(var(--warning-rgb, 251, 191, 36), 0.3);
    }
    
    .wizard-connector {
        position: absolute;
        top: 24px;
        z-index: 0;
    }
    
    /* Responsive adjustments */
    @media (max-width: 768px) {
        .wizard-progress-container {
            padding: 1.5rem 0.5rem;
        }
        
        .wizard-step-circle {
            width: 2.5rem;
            height: 2.5rem;
            font-size: 0.875rem;
        }
        
        .wizard-step p {
            font-size: 0.625rem;
        }
        
        .wizard-connector {
            top: 20px;
        }
    }
    
    @media (max-width: 640px) {
        .wizard-step-circle {
            width: 2rem;
            height: 2rem;
            font-size: 0.75rem;
        }
        
        .wizard-step p {
            font-size: 0.5rem;
        }
    }
</style>
@endpush

<div>
    @php
        try {
            \Log::info('Dashboard Blade: Starting data fetch');
            
            $userRole = $this->getUserRole();
            \Log::info('Dashboard Blade: User role fetched', ['role' => $userRole]);
            
            // Admin dashboard data
            if ($userRole == 'INST_REG_ADMIN' || $userRole == 'INST_REG_SUPER_ADMIN' || $userRole == 'INST_REG_QAB_MGR') {
                $coreMetrics = $this->getCoreMetrics();
                $visitStatus = $this->getVisitStatusBreakdown();
                $appTypeDistribution = $this->getApplicationTypeDistribution();
                $registrationTrends = $this->getRegistrationTrends('monthly');
                $regionalDistribution = $this->getRegionalDistribution();
                $recentApplications = $this->getRecentApplications(5);
                $pendingApplications = $this->getPendingApplications(5);
                $districtWiseApplications = $this->getDistrictWiseApplications();
                
                // Calculate percentage changes (comparing to previous period)
                $prevPeriodStart = $this->fromDate ? \Carbon\Carbon::parse($this->fromDate)->subMonth() : now()->subMonth()->startOfMonth();
                $prevPeriodEnd = $this->toDate ? \Carbon\Carbon::parse($this->toDate)->subMonth() : now()->subMonth()->endOfMonth();
                
                // Previous period: New Registrations
                $prevNewRegistrations = \App\Models\InstituteApplication::where('applicationType', 1)
                    ->whereBetween('createdAt', [$prevPeriodStart, $prevPeriodEnd])
                    ->count();
                
                // Previous period: Renewals
                $prevRenewals = \App\Models\InstituteApplication::where('applicationType', 2)
                    ->whereBetween('createdAt', [$prevPeriodStart, $prevPeriodEnd])
                    ->count();
                
                // Previous period: Total Applications (New + Renewal)
                $prevTotalApplications = $prevNewRegistrations + $prevRenewals;
                
                $prevTotalUsers = \App\Models\User::whereHas('roles', function($q) {
                    $q->where('name', 'user');
                })->whereBetween('createdAt', [$prevPeriodStart, $prevPeriodEnd])->count();
                $prevTotalRevenue = \App\Models\DepositSlip::where('isFeeSubmitted', 1)
                    ->whereBetween('dateOFDeposit', [$prevPeriodStart, $prevPeriodEnd])
                    ->sum('amountPaid') ?? 0;
                $prevCompletedApps = \App\Models\InstituteApplication::where('status', 1)
                    ->whereBetween('createdAt', [$prevPeriodStart, $prevPeriodEnd])
                    ->count();
                
                // Calculate percentage change for Total Applications
                $totalAppChange = $prevTotalApplications > 0 ? (($coreMetrics['total_applications'] - $prevTotalApplications) / $prevTotalApplications) * 100 : 0;
                
                // Keep backward compatibility for regChange
                $regChange = $prevNewRegistrations > 0 ? (($coreMetrics['new_registrations'] - $prevNewRegistrations) / $prevNewRegistrations) * 100 : 0;
                $userChange = $prevTotalUsers > 0 ? (($coreMetrics['total_users'] - $prevTotalUsers) / $prevTotalUsers) * 100 : 0;
                $revenueChange = $prevTotalRevenue > 0 ? (($coreMetrics['total_revenue'] - $prevTotalRevenue) / $prevTotalRevenue) * 100 : 0;
                $completedChange = $prevCompletedApps > 0 ? (($coreMetrics['completed_applications'] - $prevCompletedApps) / $prevCompletedApps) * 100 : 0;
            }
            
            // Institute User dashboard data
            if ($userRole == 'INST_REG_INST_USER') {
                $institutes = $this->getInstituteData();
                \Log::info('Dashboard Blade: Institute data fetched', ['count' => $institutes->count()]);
                
                $certificateStatuses = $this->getCertificateStatuses();
                \Log::info('Dashboard Blade: Certificate statuses fetched');
                
                $suggestions = $this->getAssessmentSuggestions();
                \Log::info('Dashboard Blade: Assessment suggestions fetched');
                
                $isProfileApproved = $this->isProfileApproved();
                \Log::info('Dashboard Blade: isProfileApproved fetched', ['isProfileApproved' => $isProfileApproved]);

                $isApproved = $this->isApproved();
                \Log::info('Dashboard Blade: isApproved fetched', ['isApproved' => $isApproved]);
                
                $progress = $this->getInstituteProgress();
                \Log::info('Dashboard Blade: Institute progress fetched', ['progress' => $progress]);
            }
            
            // Convenor dashboard data
            if ($userRole == 'INST_REG_CONVENOR') {
                $visitStats = $this->getVisitStats();
                \Log::info('Dashboard Blade: Visit stats fetched', ['stats' => $visitStats]);
            }
            
            // Assessor dashboard data
            if ($userRole == 'INST_REG_ASSESSOR') {
                $assessorVisitStats = $this->getAssessorVisitStats();
                \Log::info('Dashboard Blade: Assessor visit stats fetched', ['stats' => $assessorVisitStats]);
            }
            
            \Log::info('Dashboard Blade: All data fetched successfully');
        } catch (\Exception $e) {
            \Log::error('Dashboard Blade: Error fetching data', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            throw $e;
        }
    @endphp

    <!-- Start::app-content -->
    <div class="main-content app-content">
        <div class="container-fluid px-4">

            @if($userRole == 'INST_REG_ADMIN' || $userRole == 'INST_REG_SUPER_ADMIN' || $userRole == 'INST_REG_QAB_MGR')
                <!-- Admin Dashboard -->
                <!-- Start::page-header -->
                <div class="flex items-center justify-between page-header-breadcrumb flex-wrap gap-2">
                    <div>
                        <ol class="breadcrumb mb-0">
                            <li class="breadcrumb-item">
                                <a href="{{ route('filament.admin.pages.dashboard') }}">Dashboard</a>
                            </li>
                            <li class="breadcrumb-item active" aria-current="page">Registration</li>
                        </ol>
                        <h1 class="page-title font-medium text-lg mb-0">Registration Dashboard</h1>
                    </div>
                    <div class="flex gap-2 flex-wrap">
                        <div class="form-group">
                            <div class="input-group">
                                <div class="input-group-text bg-white dark:bg-bodybg border"> <i class="ri-calendar-line"></i> </div>
                                <input type="text" class="form-control breadcrumb-input" id="daterange" placeholder="Search By Date Range">
                            </div>
                        </div>
                        <div class="ti-btn-list">
                            <button type="button" wire:click="applyFilter" class="ti-btn bg-white dark:bg-bodybg border border-defaultborder dark:border-defaultborder/10 btn-wave !my-0 !m-0 !me-[0.35rem]">
                                <i class="ri-filter-3-line align-middle leading-none"></i> Filter
                            </button>
                            @if(!$this->isDashboardDateFilterAtDefault())
                            <button type="button" wire:click="resetFilter" class="ti-btn ti-btn-primary dark:bg-bodybg border border-defaultborder dark:border-defaultborder/10 btn-wave !my-0 !m-0 !me-[0.35rem]">
                                <i class="ri-refresh-line align-middle leading-none"></i> Reset
                            </button>
                            @endif
                            <!-- <button class="ti-btn ti-btn-primary btn-wave !border-0 me-0 !m-0">
                                <i class="ri-share-forward-line"></i> Share
                            </button> -->
                        </div>
                    </div>
                </div>
                <!-- End::page-header -->

            <!-- Start::Row-1 - KPI Cards -->
            <div class="grid grid-cols-12 gap-x-6 mb-6">
                <div class="xxl:col-span-3 xl:col-span-6 lg:col-span-6 col-span-12">
                    <div class="box overflow-hidden main-content-card">
                        <div class="box-body">
                            <div class="flex items-start justify-between mb-2">
                                <div>
                                    <div class="flex items-center gap-1 mb-1">
                                        <span class="text-textmuted dark:text-textmuted/50 block">Total Applications</span>
                                        <x-info-tooltip 
                                            dataSource="institute_applications table"
                                            dateFilter="created_at (application creation date)"
                                            parameters="Counts all applications (New Registration + Renewal) within selected date range"
                                            placement="bottom" />
                                    </div>
                                    <h4 class="font-medium mb-0">{{ number_format($coreMetrics['total_applications']) }}</h4>
                                    <div class="text-xs text-textmuted dark:text-textmuted/50 mt-1">
                                        New: {{ number_format($coreMetrics['new_registrations']) }} | 
                                        Renewal: {{ number_format($coreMetrics['renewals']) }}
                                    </div>
                                </div>
                                <div class="leading-none">
                                    <span class="avatar avatar-md avatar-rounded bg-primary">
                                        <i class="ti ti-file-text text-[1.25rem]"></i>
                                    </span>
                                </div>
                            </div>
                            <div class="text-textmuted dark:text-textmuted/50 text-[13px]">
                                @if($totalAppChange >= 0)
                                    Increased By <span class="text-success">{{ number_format(abs($totalAppChange), 2) }}%<i class="ti ti-arrow-narrow-up text-[16px]"></i></span>
                                @else
                                    Decreased By <span class="text-danger">{{ number_format(abs($totalAppChange), 2) }}%<i class="ti ti-arrow-narrow-down text-[16px]"></i></span>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>
                {{-- Total Users Card - Commented Out
                <div class="xxl:col-span-3 xl:col-span-6 lg:col-span-6 col-span-12">
                    <div class="box overflow-hidden main-content-card">
                        <div class="box-body">
                            <div class="flex items-start justify-between mb-2">
                                <div>
                                    <span class="text-textmuted dark:text-textmuted/50 block mb-1">Total Users</span>
                                    <h4 class="font-medium mb-0">{{ number_format($coreMetrics['total_users']) }}</h4>
                                    <div class="text-xs text-textmuted dark:text-textmuted/50 mt-1">
                                        &nbsp;
                                    </div>
                                </div>
                                <div class="leading-none">
                                    <span class="avatar avatar-md avatar-rounded bg-primarytint1color">
                                        <i class="ti ti-users text-[1.25rem]"></i>
                                    </span>
                                </div>
                            </div>
                            <div class="text-textmuted dark:text-textmuted/50 text-[13px]">
                                @if($userChange >= 0)
                                    Increased By <span class="text-success">{{ number_format(abs($userChange), 2) }}%<i class="ti ti-arrow-narrow-up text-[16px]"></i></span>
                                @else
                                    Decreased By <span class="text-danger">{{ number_format(abs($userChange), 2) }}%<i class="ti ti-arrow-narrow-down text-[16px]"></i></span>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>
                --}}
                <div class="xxl:col-span-3 xl:col-span-6 lg:col-span-6 col-span-12">
                    <div class="box overflow-hidden main-content-card">
                        <div class="box-body">
                            <div class="flex items-start justify-between mb-2">
                                <div>
                                    <div class="flex items-center gap-1 mb-1">
                                        <span class="text-textmuted dark:text-textmuted/50 block">Active Visit</span>
                                        <x-info-tooltip 
                                            dataSource="institute_visits table"
                                            dateFilter="visit_date"
                                            parameters="Counts all visits grouped by status (Recommended, Not Recommended, Pending, In Progress, Visited) within selected date range"
                                            placement="bottom" />
                                    </div>
                                    <h4 class="font-medium mb-0">{{ number_format(array_sum($visitStatus)) }}</h4>
                                    <div class="text-xs text-textmuted dark:text-textmuted/50 mt-1">
                                        Recommended: {{ number_format($visitStatus['Recommended'] ?? 0) }}
                                    </div>
                                </div>
                                <div class="leading-none">
                                    <span class="avatar avatar-md avatar-rounded bg-primarytint1color">
                                        <i class="ti ti-clipboard-check text-[1.25rem]"></i>
                                    </span>
                                </div>
                            </div>
                            <div class="text-textmuted dark:text-textmuted/50 text-[13px]">
                                @php
                                    $totalVisits = array_sum($visitStatus);
                                    $recommendedPercent = $totalVisits > 0 ? (($visitStatus['Recommended'] ?? 0) / $totalVisits) * 100 : 0;
                                @endphp
                                <span class="text-success">{{ number_format($recommendedPercent, 1) }}% Recommended</span>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="xxl:col-span-3 xl:col-span-6 lg:col-span-6 col-span-12">
                    <div class="box overflow-hidden main-content-card">
                        <div class="box-body">
                            <div class="flex items-start justify-between mb-2">
                                <div>
                                    <div class="flex items-center gap-1 mb-1">
                                        <span class="text-textmuted dark:text-textmuted/50 block">Total Fees Collected</span>
                                        <x-info-tooltip 
                                            dataSource="deposit_slips table"
                                            dateFilter="date_of_deposit (fee deposit date)"
                                            parameters="Sum of amount_paid where is_fee_submitted = 1 within selected date range"
                                            placement="bottom" />
                                    </div>
                                    <h4 class="font-medium mb-0">Rs. {{ number_format($coreMetrics['total_revenue'], 2) }}</h4>
                                    <div class="text-xs text-textmuted dark:text-textmuted/50 mt-1">
                                        &nbsp;
                                    </div>
                                </div>
                                <div class="leading-none">
                                    <span class="avatar avatar-md avatar-rounded bg-primarytint2color">
                                     <span class="font-semibold text-[1.1rem]">PKR</span>
                                    </span>
                                </div>
                            </div>
                            <div class="text-textmuted dark:text-textmuted/50 text-[13px]">
                                @if($revenueChange >= 0)
                                    Increased By <span class="text-success">{{ number_format(abs($revenueChange), 2) }}%<i class="ti ti-arrow-narrow-up text-[16px]"></i></span>
                                @else
                                    Decreased By <span class="text-danger">{{ number_format(abs($revenueChange), 2) }}%<i class="ti ti-arrow-narrow-down text-[16px]"></i></span>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>
                <div class="xxl:col-span-3 xl:col-span-6 lg:col-span-6 col-span-12">
                    <div class="box overflow-hidden main-content-card">
                        <div class="box-body">
                            <div class="flex items-start justify-between mb-2">
                                <div>
                                    <div class="flex items-center gap-1 mb-1">
                                        <span class="text-textmuted dark:text-textmuted/50 block">Completed Applications</span>
                                        <x-info-tooltip 
                                            dataSource="institute_applications table"
                                            dateFilter="created_at (application creation date)"
                                            parameters="Count where status = 1 (Completed) within selected date range"
                                            placement="bottom" />
                                    </div>
                                    <h4 class="font-medium mb-0">{{ number_format($coreMetrics['completed_applications']) }}</h4>
                                    <div class="text-xs text-textmuted dark:text-textmuted/50 mt-1">
                                        &nbsp;
                                    </div>
                                </div>
                                <div class="leading-none">
                                    <span class="avatar avatar-md avatar-rounded bg-primarytint3color">
                                        <i class="ti ti-circle-check text-[1.25rem]"></i>
                                    </span>
                                </div>
                            </div>
                            <div class="text-textmuted dark:text-textmuted/50 text-[13px]">
                                @if($completedChange >= 0)
                                    Increased By <span class="text-success">{{ number_format(abs($completedChange), 2) }}%<i class="ti ti-arrow-narrow-up text-[16px]"></i></span>
                                @else
                                    Decreased By <span class="text-danger">{{ number_format(abs($completedChange), 2) }}%<i class="ti ti-arrow-narrow-down text-[16px]"></i></span>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <!-- End::Row-1 -->

            <!-- Start::Row-2 - Charts -->
            <div class="grid grid-cols-12 gap-x-6 mb-6">
                <div class="xxl:col-span-8 xl:col-span-6 col-span-12">
                    <div class="box">
                        <div class="box-header justify-between">
                            <div class="box-title flex items-center gap-2">
                                Registration Trends
                                <x-info-tooltip 
                                    dataSource="institute_applications table"
                                    dateFilter="created_at (application creation date)"
                                    parameters="Time-based aggregation (monthly/weekly/daily) within selected date range"
                                    notes="Shows registration counts over time periods" />
                            </div>
                            <div class="ti-dropdown hs-dropdown"> 
                                <!-- <a href="javascript:void(0);" class="ti-btn ti-btn-light ti-btn-sm text-textmuted dark:text-textmuted/50 ti-dropdown-toggle hs-dropdown-toggle" data-bs-toggle="dropdown" aria-expanded="true"> Sort By <i class="ri-arrow-down-s-line align-middle fs-13 d-inline-block"></i></a>  -->
                                <ul class="ti-dropdown-menu hs-dropdown-menu hidden" role="menu" data-popper-placement="bottom-end"> 
                                    <li><a class="ti-dropdown-item" href="javascript:void(0);" onclick="updateChartPeriod('monthly')">This Month</a></li>
                                    <li><a class="ti-dropdown-item" href="javascript:void(0);" onclick="updateChartPeriod('weekly')">This Week</a></li> 
                                    <li><a class="ti-dropdown-item" href="javascript:void(0);" onclick="updateChartPeriod('daily')">Daily</a></li> 
                                </ul> 
                            </div>
                        </div>
                        <div class="box-body">
                            <div id="registration-trends" 
                                 data-trends='@json($registrationTrends ?? [])'></div>
                        </div>
                    </div>
                </div>
                <div class="xl:col-span-4 col-span-12">
                    <div class="box overflow-hidden">
                        <div class="box-header justify-between pb-1">
                            <div class="box-title flex items-center gap-2">
                                Application Type Distribution
                                <x-info-tooltip 
                                    dataSource="institute_applications + application_types tables"
                                    dateFilter="created_at (application creation date)"
                                    parameters="Groups by application type. Shows all applications regardless of fee status"
                                    notes="Different from Applications By District which uses deposit date" />
                            </div>
                            <div class="ti-dropdown hs-dropdown"> 
                                <!-- <a href="javascript:void(0);" class="ti-btn ti-btn-light text-textmuted dark:text-textmuted/50 ti-dropdown-toggle hs-dropdown-toggle ti-btn-sm gap-0" data-bs-toggle="dropdown" aria-expanded="true"> Sort By <i class="ri-arrow-down-s-line align-middle ms-1 inline-block"></i></a>  -->
                                <ul class="ti-dropdown-menu hs-dropdown-menu hidden" role="menu" data-popper-placement="bottom-end"> 
                                    <li><a class="ti-dropdown-item" href="javascript:void(0);">This Week</a></li>
                                    <li><a class="ti-dropdown-item" href="javascript:void(0);">Last Week</a></li> 
                                    <li><a class="ti-dropdown-item" href="javascript:void(0);">This Month</a></li> 
                                </ul> 
                            </div>
                        </div>
                        <div class="box-body p-0">
                                    <div class="p-4 pb-0">
                                        @php
                                            $totalApps = array_sum($appTypeDistribution);
                                            $appTypePercentages = [];
                                            foreach ($appTypeDistribution as $type => $count) {
                                                $appTypePercentages[$type] = $totalApps > 0 ? ($count / $totalApps) * 100 : 0;
                                            }
                                        @endphp
                                        <div class="progress-stacked progress-sm mb-3 flex gap-1">
                                            @php $colors = ['bg-primary', 'bg-primarytint1color', 'bg-primarytint2color', 'bg-primarytint3color', 'bg-secondary']; $i = 0; @endphp
                                            @foreach($appTypePercentages as $type => $percent)
                                                <div class="progress-bar {{ $colors[$i % count($colors)] }} {{ $i == 0 ? '' : '!rounded-none' }} {{ $i == count($appTypePercentages) - 1 ? '!rounded-tr-md !rounded-br-md' : '' }}" 
                                                     style="width: {{ $percent }}%" 
                                                     role="progressbar" 
                                                     aria-valuenow="{{ $percent }}" 
                                                     aria-valuemin="0" 
                                                     aria-valuemax="100"></div>
                                                @php $i++; @endphp
                                            @endforeach
                                        </div>
                                        <div class="flex items-center justify-between mb-2">
                                            <div>Total Applications</div>
                                            <div class="h6 mb-0"><span class="text-success me-2 text-[11px]">{{ number_format($totalApps) }}</span></div>
                                        </div>
                                    </div>
                                    <div class="table-responsive top-categories">
                                        <table class="table text-nowrap">
                                            <tbody>
                                                @php $i = 0; @endphp
                                                @foreach($appTypeDistribution as $type => $count)
                                                    @php
                                                        $percent = $totalApps > 0 ? ($count / $totalApps) * 100 : 0;
                                                        $isLast = $i == count($appTypeDistribution) - 1;
                                                    @endphp
                                                    <tr class="{{ !$isLast ? 'border-b border-defaultborder dark:border-defaultborder/10' : '' }}">
                                                        <td>
                                                            <span class="font-medium">{{ $type }}</span>
                                                        </td>
                                                        <td>
                                                            <span class="font-medium">{{ number_format($count) }}</span>
                                                        </td>
                                                        <td class="text-center">
                                                            <span class="text-textmuted dark:text-textmuted/50 text-xs">{{ number_format($percent, 1) }}%</span>
                                                        </td>
                                                        <td class="!text-end">
                                                            <span class="badge bg-success">{{ number_format($percent, 1) }}% <i class="ti ti-trending-up"></i></span>
                                                        </td>
                                                    </tr>
                                                    @php $i++; @endphp
                                                @endforeach
                                                @if(empty($appTypeDistribution))
                                                    <tr>
                                                        <td colspan="4" class="text-center text-textmuted dark:text-textmuted/50">No data available</td>
                                                    </tr>
                                                @endif
                                            </tbody>
                                        </table>
                                    </div>
                        </div>
                    </div>
                </div>
            </div>
            <!-- End::Row-2 -->

            <!-- Start::Row-4 - 3 Cards -->
            <div class="grid grid-cols-12 gap-x-6 mb-6 px-4">
                <div class="xl:col-span-4 col-span-12">
                    <div class="box overflow-hidden">
                        <div class="box-header justify-between">
                            <div class="box-title flex items-center gap-2">
                                Recent Applications
                                <x-info-tooltip 
                                    dataSource="institute_applications table"
                                    dateFilter="None (shows latest 5)"
                                    parameters="Displays 5 most recent applications with relationships loaded"
                                    notes="Not filtered by date range" />
                            </div>
                            @if (\Illuminate\Support\Facades\Route::has('filament.admin.pages.applications'))
                                <a href="{{ route('filament.admin.pages.applications') }}" class="ti-btn ti-btn-light btn-wave text-textmuted dark:text-textmuted/50 ti-btn-sm">More<i class="ti ti-arrow-narrow-right ms-1"></i></a>
                            @endif
                        </div>
                        <div class="box-body p-0">
                            <div class="table-responsive" style="max-height: 300px; overflow-y: auto;">
                                <table class="ti-custom-table text-nowrap">
                                    <thead class="sticky top-0 bg-white dark:bg-bodybg z-10">
                                        <tr>
                                            <th>Institute</th>
                                            <th>Type</th>
                                            <th>Status</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @forelse($recentApplications as $app)
                                            @php
                                                $appTypeNames = [
                                                    1 => 'New Registration',
                                                    2 => 'Renewal',
                                                    3 => 'Affiliation',
                                                    4 => 'RPL Assessment'
                                                ];
                                                $statusNames = [
                                                    0 => 'Pending',
                                                    1 => 'Completed'
                                                ];
                                                $statusColors = [
                                                    0 => 'bg-primarytint1color',
                                                    1 => 'bg-success'
                                                ];
                                            @endphp
                                            <tr>
                                                <td>
                                                    <div class="flex items-center gap-2">
                                                        <div class="leading-none">
                                                            <span class="avatar avatar-sm bg-primary/10">
                                                                <i class="ti ti-building text-primary"></i>
                                                            </span>
                                                        </div>
                                                        <div class="font-medium">{{ Str::limit($app['institute_name'], 20) }}</div>
                                                    </div>
                                                </td>
                                                <td>
                                                    <span class="text-xs">{{ $appTypeNames[$app['application_type']] ?? 'N/A' }}</span>
                                                </td>
                                                <td>
                                                    <span class="badge {{ $statusColors[$app['status']] ?? 'bg-secondary' }}">{{ $statusNames[$app['status']] ?? 'Unknown' }}</span>
                                                </td>
                                            </tr>
                                        @empty
                                            <tr>
                                                <td colspan="3" class="text-center text-textmuted dark:text-textmuted/50 py-4">No recent applications</td>
                                            </tr>
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="xl:col-span-4 col-span-12">
                    <div class="box overflow-hidden">
                        <div class="box-header justify-between">
                            <div class="box-title flex items-center gap-2">
                                Pending Applications
                                <x-info-tooltip 
                                    dataSource="institute_applications table"
                                    dateFilter="None"
                                    parameters="Status = 0 (Pending) OR approved for visit but no visit assigned"
                                    notes="Shows applications needing attention, not filtered by date range" />
                            </div>
                            @if (\Illuminate\Support\Facades\Route::has('filament.admin.pages.applications'))
                                <a href="{{ route('filament.admin.pages.applications', ['tableSearch' => '', 'status' => 0]) }}" class="ti-btn ti-btn-light btn-wave px-2 py-[0.26rem] text-textmuted dark:text-textmuted/50 waves-effect waves-light">More<i class="ti ti-arrow-narrow-right ms-1"></i></a>
                            @endif
                        </div>
                        <div class="box-body p-0">
                            <div class="table-responsive" style="max-height: 300px; overflow-y: auto;">
                                <table class="ti-custom-table text-nowrap">
                                    <thead class="sticky top-0 bg-white dark:bg-bodybg z-10 border !border-defaultborder dark:!border-defaultborder/10">
                                        <tr class="border !border-defaultborder dark:!border-defaultborder/10">
                                            <th>Institute</th>
                                            <th>Type</th>
                                            <th>Status</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @forelse($pendingApplications as $app)
                                            @php
                                                $appTypeNames = [
                                                    1 => 'New Registration',
                                                    2 => 'Renewal',
                                                    3 => 'Affiliation',
                                                    4 => 'RPL Assessment'
                                                ];
                                                $statusText = $app['status'] == 0 ? 'Pending' : ($app['is_approved_for_visit'] == 1 ? 'Approved for Visit' : 'In Progress');
                                                $statusColor = $app['status'] == 0 ? 'bg-primarytint1color/10 text-primarytint1color' : 'bg-warning/10 text-warning';
                                            @endphp
                                            <tr class="border !border-defaultborder dark:!border-defaultborder/10">
                                                <td>
                                                    <div class="flex items-center gap-2">
                                                        <div class="leading-none">
                                                            <span class="avatar avatar-sm bg-primary/10">
                                                                <i class="ti ti-building text-primary"></i>
                                                            </span>
                                                        </div>
                                                        <div>
                                                            <span class="block font-medium text-xs">{{ Str::limit($app['institute_name'], 20) }}</span>
                                                            <span class="block text-[10px] text-textmuted dark:text-textmuted/50">{{ Str::limit($app['user_name'], 15) }}</span>
                                                        </div>
                                                    </div>
                                                </td>
                                                <td>
                                                    <span class="text-xs">{{ $appTypeNames[$app['application_type']] ?? 'N/A' }}</span>
                                                </td>
                                                <td>
                                                    <span class="badge {{ $statusColor }} text-xs">{{ $statusText }}</span>
                                                </td>
                                            </tr>
                                        @empty
                                            <tr>
                                                <td colspan="3" class="text-center text-textmuted dark:text-textmuted/50 py-4">No pending applications</td>
                                            </tr>
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="xl:col-span-4 col-span-12">
                    <div class="box">
                        <div class="box-header justify-between">
                            <div class="box-title flex items-center gap-2">
                                Applications By District
                                <x-info-tooltip 
                                    dataSource="institute_applications + deposit_slips + districts tables"
                                    dateFilter="deposit_slips.date_of_deposit (NOT created_at)"
                                    parameters="Only includes applications where is_fee_submitted = 1, grouped by district"
                                    notes="Uses deposit date, not application creation date. Only shows fee-submitted applications" />
                            </div>
                            @if (\Illuminate\Support\Facades\Route::has('filament.admin.pages.dashboard-details'))
                                <a href="{{ route('filament.admin.pages.dashboard-details', array_filter(['type' => 'district-wise', 'from_date' => $this->fromDate, 'to_date' => $this->toDate])) }}" class="ti-btn ti-btn-light btn-wave px-2 py-[0.26rem] text-textmuted dark:text-textmuted/50 waves-effect waves-light">View All</a>
                            @endif
                        </div>
                        <div class="box-body">
                            <ul class="list-none sales-country-list">
                                @php
                                    $districtWiseApplications = $districtWiseApplications ?? [];
                                    $totalAllDistricts = array_sum(array_column($districtWiseApplications, 'total'));
                                    $colors = ['bg-primary', 'bg-primarytint1color', 'bg-primarytint2color', 'bg-primarytint3color', 'bg-secondary', 'bg-info', 'bg-warning'];
                                @endphp
                                @forelse(array_slice($districtWiseApplications, 0, 7) as $index => $district)
                                    @php
                                        $newReg = $district['new_registration'];
                                        $renewal = $district['renewal'];
                                        $total = $district['total'];
                                        $percentage = $totalAllDistricts > 0 ? round(($total / $totalAllDistricts) * 100, 1) : 0;
                                        $colorIndex = $index % count($colors);
                                    @endphp
                                    <li>
                                        <div class="flex items-start gap-4">
                                            <div class="leading-none">
                                                <span class="avatar avatar-sm p-1 bg-light border dark:border-defaultborder/10">
                                                    <i class="ti ti-map-pin text-primary text-[1rem]"></i>
                                                </span>
                                            </div>
                                            <div class="flex-auto w-full">
                                                <div class="flex items-center justify-between mb-2">
                                                    <span class="block font-medium mb-0 leading-none">{{ $district['district_name'] }}</span>
                                                    <span class="text-[14px] font-medium block leading-none">{{ number_format($total) }}</span>
                                                </div>
                                                <div class="mb-1">
                                                    <div class="text-xs text-textmuted dark:text-textmuted/50 mb-1">
                                                        New: {{ number_format($newReg) }} | Renewal: {{ number_format($renewal) }}
                                                    </div>
                                                </div>
                                                <div class="progress progress-md p-1" role="progressbar" aria-valuenow="{{ $percentage }}" aria-valuemin="0" aria-valuemax="100">
                                                    <div class="progress-bar {{ $colors[$colorIndex] }} !rounded-s-full" style="width: {{ $percentage }}%">
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </li>
                                @empty
                                    <li>
                                        <div class="text-center text-textmuted dark:text-textmuted/50 py-4">
                                            No data available
                                        </div>
                                    </li>
                                @endforelse
                            </ul>
                        </div>
                    </div>
                </div>
                <!-- <div class="xl:col-span-4 col-span-12">
                    <div class="box">
                        <div class="box-header justify-between">
                            <div class="box-title">
                                Recent Activity
                            </div>
                            <a href="javascript:void(0);" class="ti-ti-btn ti-btn-light btn-wave   text-textmuted dark:text-textmuted/50 waves-effect waves-light px-2 py-[0.26rem]">View All</a>
                        </div>
                        <div class="box-body">
                            <ul class="list-none recent-activity-list">
                                <li>
                                    <div>
                                        <div>
                                            <div class="font-medium text-[14px]">John Doe</div>
                                            <span class="text-xs activity-time">
                                                12 Hrs
                                            </span>
                                        </div>
                                        <span class="block text-textmuted dark:text-textmuted/50">
                                            Updated the product description for <span class="text-primary font-medium">Widget X</span>.
                                    </span>
                                    </div>
                                </li>
                                <li>
                                    <div>
                                        <div>
                                            <div class="font-medium text-[14px]">Jane Smith</div>
                                            <span class="text-xs activity-time">
                                                4:32pm
                                            </span>
                                        </div>
                                        <span class="block text-textmuted dark:text-textmuted/50">
                                            added a <span class="font-medium text-dark">new user</span> with username <span class="font-medium text-primarytint1color">janesmith89.</span>
                                        </span>
                                    </div>
                                </li>
                                <li>
                                    <div>
                                        <div>
                                            <div class="font-medium text-[14px]">Michael Brown</div>
                                            <span class="text-xs activity-time">
                                                11:45am
                                            </span>
                                        </div>    
                                        <span class="block text-textmuted dark:text-textmuted/50">
                                            Changed the status of order <a href="javascript:void(0);" class="font-medium text-dark decoration-solid">#12345</a> to <span class="font-medium text-primarytint2color">Shipped.</span>
                                        </span>
                                    </div>
                                </li>
                                <li>
                                    <div>
                                        <div>
                                            <div class="font-medium text-[14px]">David Wilson</div>
                                            <span class="text-xs activity-time">
                                                9:27am
                                            </span>
                                        </div>    
                                        <span class="block text-textmuted dark:text-textmuted/50">
                                            added <span class="font-medium text-primarytint3color">John Smith</span> to academy group this day.
                                        </span>
                                    </div>
                                </li>
                                <li>
                                    <div>
                                        <div>
                                            <div class="font-medium text-[14px]">Robert Jackson</div>
                                            <span class="text-xs activity-time">
                                                8:56pm
                                            </span>
                                        </div>   
                                        <span class="block text-textmuted dark:text-textmuted/50">
                                            added a comment to the task <span class="font-medium text-secondary">Update website layout.</span>
                                        </span> 
                                    </div>
                                </li>
                            </ul>                 
                        </div>
                    </div>
                </div> -->
                <!-- <div class="xl:col-span-4 col-span-12">
                    <div class="box">
                        <div class="box-header justify-between">
                            <div class="box-title">
                                Sales Statistics
                            </div>
                            <div class="ti-dropdown hs-dropdown"> 
                                <a href="javascript:void(0);" class="ti-ti-btn ti-btn-light text-textmuted dark:text-textmuted/50 ti-dropdown-toggle gap-0 hs-dropdown-toggle px-2 py-[0.26rem]" data-bs-toggle="dropdown" aria-expanded="true"> Sort By <i class="ri-arrow-down-s-line align-middle ms-1 inline-block"></i></a> 
                                <ul class="ti-dropdown-menu hs-dropdown-menu hidden" role="menu" data-popper-placement="bottom-end"> 
                                    <li><a class="ti-dropdown-item" href="javascript:void(0);">This Week</a></li>
                                    <li><a class="ti-dropdown-item" href="javascript:void(0);">Last Week</a></li> 
                                    <li><a class="ti-dropdown-item" href="javascript:void(0);">This Month</a></li> 
                                </ul> 
                            </div>
                        </div>
                        <div class="box-body">
                            <div class="flex flex-wrap gap-2 justify-between flex-auto pb-3">
                                <div class="py-4 px-6 rounded-sm border border-defaultborder dark:border-defaultborder/10 border-dashed bg-light">
                                    <span>Total Sales</span>
                                    <p class="font-medium text-[14px] mb-0">$3.478B</p>
                                </div>
                                <div class="py-4 px-6 rounded-sm border border-defaultborder dark:border-defaultborder/10 border-dashed bg-light">
                                    <span>This Year</span>
                                    <p class="text-success font-medium text-[14px] mb-0">4,25,349</p>
                                </div>
                                <div class="py-4 px-6 rounded-sm border border-defaultborder dark:border-defaultborder/10 border-dashed bg-light">
                                    <span>Last Year</span>
                                    <p class="text-danger font-medium text-[14px] mb-0">3,41,622</p>
                                </div>
                            </div>
                            <div id="sales-statistics"></div>
                        </div>
                    </div>
                </div> -->
            </div>
            <!-- End::Row-4 -->

            <!-- Start::Row-5 - 3 Cards -->
            <div class="grid grid-cols-12 gap-x-6 mb-6 px-4">
                
                <!-- <div class="xl:col-span-4 col-span-12">
                    <div class="box overflow-hidden">
                        <div class="box-header pb-0 justify-between">
                            <div class="box-title">
                                Overall Statistics
                            </div>
                            <a href="javascript:void(0);" class="ti-ti-btn ti-btn-light btn-wave text-textmuted dark:text-textmuted/50 waves-effect waves-light gap-0 px-2 py-[0.26rem]">View All</a>
                        </div>
                        <div class="box-body">
                            <ul class="ti-list-group activity-feed">
                                <li class="ti-list-group-item !m-0">
                                    <div class="flex items-center justify-between">
                                        <div class="leading-none">
                                            <p class="mb-2 text-[13px] text-textmuted dark:text-textmuted/50">Total Expenses</p>
                                            <h6 class="font-medium mb-0">$134,032<span class="text-xs text-success ms-2 font-normal inline-block">0.45%<i class="ti ti-trending-up mx-1"></i></span></h6>
                                        </div>
                                        <div class="text-end">
                                            <div id="line-graph1"></div>
                                            <a href="javascript:void(0);" class="text-xs">
                                                <span>See more</span>
                                                <span class="table-icon"><i class="ms-1 inline-block ri-arrow-right-line"></i></span>
                                            </a>
                                        </div>
                                    </div>
                                </li>
                                <li class="ti-list-group-item !m-0">
                                    <div class="flex items-center justify-between">
                                        <div class="leading-none">
                                            <p class="mb-2 text-[13px] text-textmuted dark:text-textmuted/50">General Leads</p>
                                            <h6 class="font-medium mb-0">74,354<span class="text-xs text-danger ms-2 font-normal inline-block">3.84%<i class="ti ti-trending-down mx-1"></i></span></h6>
                                        </div>
                                        <div class="text-end">
                                            <div id="line-graph2"></div>
                                            <a href="javascript:void(0);" class="text-xs">
                                                <span>See more</span>
                                                <span class="table-icon"><i class="ms-1 inline-block ri-arrow-right-line"></i></span>
                                            </a>
                                        </div>
                                    </div>
                                </li>
                                <li class="ti-list-group-item !m-0">
                                    <div class="flex items-center justify-between">
                                        <div class="leading-none">
                                            <p class="mb-2 text-[13px] text-textmuted dark:text-textmuted/50">Churn Rate</p>
                                            <h6 class="font-medium mb-0">6.02%<span class="text-xs text-success ms-2 font-normal inline-block">0.72%<i class="ti ti-trending-up mx-1"></i></span></h6>
                                        </div>
                                        <div class="text-end">
                                            <div id="line-graph3"></div>
                                            <a href="javascript:void(0);" class="text-xs">
                                                <span>See more</span>
                                                <span class="table-icon"><i class="ms-1 inline-block ri-arrow-right-line"></i></span>
                                            </a>
                                        </div>
                                    </div>
                                </li>
                                <li class="ti-list-group-item !m-0">
                                    <div class="flex items-center justify-between">
                                        <div class="leading-none">
                                            <p class="mb-2 text-[13px] text-textmuted dark:text-textmuted/50">New Users</p>
                                            <h6 class="font-medium mb-0">7,893<span class="text-xs text-success ms-2 font-normal inline-block">11.05%<i class="ti ti-trending-up mx-1"></i></span></h6>
                                        </div>
                                        <div class="text-end">
                                            <div id="line-graph4"></div>
                                            <a href="javascript:void(0);" class="text-xs">
                                                <span>See more</span>
                                                <span class="table-icon"><i class="ms-1 inline-block ri-arrow-right-line"></i></span>
                                            </a>
                                        </div>
                                    </div>
                                </li>
                                <li class="ti-list-group-item !m-0">
                                    <div class="flex items-center justify-between">
                                        <div class="leading-none">
                                            <p class="mb-2 text-[13px] text-textmuted dark:text-textmuted/50">Returning Users</p>
                                            <h6 class="font-medium mb-0">3,258<span class="text-xs text-success ms-2 font-normal inline-block">1.69%<i class="ti ti-trending-up mx-1"></i></span></h6>
                                        </div>
                                        <div class="text-end">
                                            <div id="line-graph5"></div>
                                            <a href="javascript:void(0);" class="text-xs">
                                                <span>See more</span>
                                                <span class="table-icon"><i class="ms-1 inline-block ri-arrow-right-line"></i></span>
                                            </a>
                                        </div>
                                    </div>
                                </li>
                            </ul>
                        </div>
                    </div>
                </div> -->
               
            </div>
            <!-- End::Row-5 -->

            @elseif($userRole == 'INST_REG_INST_USER')
                <!-- Institute User Dashboard -->
                <!-- Page Header -->
                <div class="flex items-center justify-between page-header-breadcrumb flex-wrap gap-2 mb-2">
                    <div>
                        <nav>
                            <ol class="breadcrumb mb-0">
                                <li class="breadcrumb-item active" aria-current="page">Dashboard</li>
                            </ol>
                        </nav>
                    </div>
                </div>
                <!-- Page Header Close -->

                @if(!$isProfileApproved)
                <div class="col-span-12 mb-3">
                        <div class="alert alert-warning text-center rounded shadow-sm mb-0">
                            <h4 class="mb-1">Account Pending Approval</h4>
                            <p class="mb-0">Your account is under review. Please wait for admin approval.</p>
                        </div>
                </div>
                @endif

                @include('filament.resources.dashboard.partials.institute-pending-visit-recommendations-alert')

                @if(!($hasSubmittedApplication ?? false))
                <!-- Application Requirements card (hidden after application is submitted) -->
                <div class="box mb-3 border border-defaultborder dark:border-defaultborder/10 rounded-lg overflow-hidden">
                    <div class="box-header py-2">
                        <div class="box-title">Application Requirements</div>
                    </div>
                    <div class="box-body p-4">
                        <p class="text-defaulttextcolor/80 dark:text-white/80 text-sm mb-3">
                            Before submitting your institute registration, you need to complete all 14 steps. Here are some of the required items:
                        </p>
                        <ul class="list-disc list-inside space-y-1 text-sm text-defaulttextcolor dark:text-white/90 mb-4">
                            <li>Principal details and documents (CNIC, degree, experience certificates, CV, profile picture)</li>
                            <li>Ownership or lease agreement and property documents</li>
                            <li>Building layout plan and approvals</li>
                            <li>NTN & FBR registration and tax documents</li>
                            <li>Compliance affidavit and signatory details</li>
                            <li>Firm registration and legal status documents</li>
                            <li>Staff and teachers with photos, CVs, and appointment letters</li>
                        </ul>
                    </div>
                </div>
                <x-preparing-download-modal />
                @endif

                <!-- Application Submitted Success Message -->
                @if(session('application_submitted'))
                    <div class="alert alert-success alert-dismissible fade show mb-4" role="alert">
                        <div class="d-flex align-items-center">
                            <i class="ti ti-check-circle me-2 text-[1.5rem]"></i>
                            <div class="flex-grow-1">
                                <h5 class="alert-heading mb-1">Application Submitted Successfully!</h5>
                                <p class="mb-0">{{ session('application_submitted_message', 'Your application has been submitted successfully. Thank you for completing the registration process.') }}</p>
                            </div>
                            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                        </div>
                    </div>
                @endif

                <!-- Start:: row-1 -->
                <div class="grid grid-cols-12 gap-6 mt-0">
                    @if($institutes->count() > 0)
                        @php
                            $firstInstitute = $institutes->first();
                        @endphp
                        
                        <!-- Institute Registration Progress Bar -->
                        <div class="col-span-12">
                            <div class="box mb-0">
                                <div class="box-header py-2">
                                    <div class="box-title">Institute Registration Progress</div>
                                </div>
                                <div class="box-body pt-0">
                                    <!-- Form Wizard Progress Bar -->
                                    <div class="wizard-progress-container mb-0">
                                        @php
                                            // Determine step states
                                            $steps = [
                                                1 => [
                                                    'title' => 'Profile Approved',
                                                    'state' => $progress['profile_approved_state'] ?? 'pending',
                                                    'isCompleted' => $progress['profile_approved'] > 0,
                                                    'color' => 'success'
                                                ],
                                                2 => [
                                                    'title' => 'Application Submitted',
                                                    'state' => $progress['application_submitted_state'] ?? 'pending',
                                                    'isCompleted' => $progress['application_submitted'] > 0,
                                                    'color' => 'info'
                                                ],
                                                3 => [
                                                    'title' => 'Visit Assigned',
                                                    'state' => $progress['visit_assigned_state'] ?? 'pending',
                                                    'isCompleted' => $progress['visit_assigned'] > 0,
                                                    'color' => 'primary'
                                                ],
                                                4 => [
                                                    'title' => 'Recommended',
                                                    'state' => $progress['recommended_state'] ?? 'pending',
                                                    'isCompleted' => $progress['recommended'] > 0,
                                                    'color' => 'secondary'
                                                ],
                                                5 => [
                                                    'title' => 'Certificate',
                                                    'state' => $progress['certificate_state'] ?? 'pending',
                                                    'isCompleted' => $progress['certificate'] > 0,
                                                    'color' => 'success'
                                                ]
                                            ];
                                            
                                            // Helper function to get step classes
                                            function getStepClasses($step, $state, $isCompleted, $color) {
                                                $classes = 'wizard-step flex flex-col items-center relative';
                                                
                                                if ($state === 'completed') {
                                                    $classes .= ' completed';
                                                } elseif ($state === 'in_progress') {
                                                    $classes .= ' in-progress';
                                                } else {
                                                    $classes .= ' pending';
                                                }
                                                
                                                return $classes;
                                            }
                                            
                                            // Helper function to get step icon
                                            function getStepIcon($state, $isCompleted) {
                                                if ($state === 'completed') {
                                                    return '<i class="ri-check-line text-white"></i>';
                                                } elseif ($state === 'in_progress') {
                                                    return '<i class="ri-loader-4-line animate-spin text-white"></i>';
                                                } else {
                                                    return '<span class="text-defaulttextcolor dark:text-white">' . ($isCompleted ? '✓' : '') . '</span>';
                                                }
                                            }
                                            
                                            // Helper function to get step circle classes
                                            function getStepCircleClasses($state, $color) {
                                                $classes = 'wizard-step-circle w-12 h-12 rounded-full flex items-center justify-center text-lg font-semibold transition-all duration-300';
                                                
                                                if ($state === 'completed') {
                                                    $classes .= ' bg-' . $color . ' text-white';
                                                } elseif ($state === 'in_progress') {
                                                    $classes .= ' bg-warning text-white progress-in-progress';
                                                } else {
                                                    $classes .= ' bg-gray-200 dark:bg-light text-defaulttextcolor dark:text-white';
                                                }
                                                
                                                return $classes;
                                            }
                                        @endphp
                                        
                                        <div class="wizard-progress-steps flex items-start justify-between relative">
                                            @foreach($steps as $stepNum => $step)
                                                <div class="{{ getStepClasses($stepNum, $step['state'], $step['isCompleted'], $step['color']) }}" style="flex: 1; max-width: 20%; position: relative;">
                                                    <!-- Step Circle -->
                                                    <div class="{{ getStepCircleClasses($step['state'], $step['color']) }}">
                                                        {!! getStepIcon($step['state'], $step['isCompleted']) !!}
                                                    </div>
                                                    
                                                    <!-- Step Title -->
                                                    <div class="mt-2 text-center">
                                                        <p class="text-xs font-semibold mb-1 {{ $step['state'] === 'completed' ? 'text-success' : ($step['state'] === 'in_progress' ? 'text-warning' : 'text-gray-500 dark:text-white/50') }}">
                                                            {{ $step['title'] }}
                                                        </p>
                                                        <p class="text-[0.625rem] text-gray-400 dark:text-white/30">
                                                            @if($step['state'] === 'completed')
                                                                Completed
                                                            @elseif($step['state'] === 'in_progress')
                                                                In Progress
                                                            @else
                                                                Pending
                                                            @endif
                                                        </p>
                                                    </div>
                                                    
                                                    <!-- Connector Line (except for last step) -->
                                                    @if($stepNum < 5)
                                                        @php
                                                            $nextStepState = $steps[$stepNum + 1]['state'] ?? 'pending';
                                                            $connectorFilled = ($step['state'] === 'completed') || ($step['state'] === 'in_progress' && $nextStepState !== 'pending');
                                                        @endphp
                                                        <div class="wizard-connector {{ $connectorFilled ? 'bg-primary' : 'bg-gray-200 dark:bg-light' }}" style="position: absolute; top: 24px; left: calc(50% + 24px); width: calc(100% - 48px); height: 2px; z-index: 0;"></div>
                                                    @endif
                                                </div>
                                            @endforeach
                                        </div>
                                    </div>
                                </div>

                                <!-- Progress Details - 2 Columns Layout -->
                                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                    @php
                                        function getDetailProgressColor($state, $defaultColor) {
                                            if ($state === 'completed') {
                                                return $defaultColor;
                                            } elseif ($state === 'in_progress') {
                                                return 'bg-warning';
                                            } else {
                                                return 'bg-gray-200 dark:bg-light';
                                            }
                                        }
                                        
                                        function getStatusLabel($state) {
                                            if ($state === 'completed') {
                                                return 'Completed';
                                            } elseif ($state === 'in_progress') {
                                                return 'In Progress';
                                            } else {
                                                return 'Pending';
                                            }
                                        }
                                        
                                        function getProgressWidth($state, $currentProgress) {
                                            if ($state === 'completed') {
                                                return 100; // Full width when completed
                                            } elseif ($state === 'in_progress') {
                                                return max($currentProgress, 10); // At least 10% for in-progress
                                            } else {
                                                return 0; // 0% for pending
                                            }
                                        }
                                    @endphp
                                    
                                    <!-- Column 1: First 3 Items -->
                                    <div class="border border-defaultborder dark:border-defaultborder/10 p-4 rounded-md">
                                        <!-- Profile Approved -->
                                        <p class="text-[0.75rem] font-semibold mb-0 text-[#8c9097] dark:text-white/50">
                                            Profile Approved
                                            <span class="ltr:float-right rtl:float-left text-[0.625rem] font-normal">
                                                @if($progress['profile_approved_state'] === 'in_progress')
                                                    <span class="text-warning"><i class="ri-loader-4-line animate-spin"></i> In Progress</span>
                                                @else
                                                    {{ getStatusLabel($progress['profile_approved_state']) }}
                                                @endif
                                            </span>
                                        </p>
                                        <div class="progress progress-xs mb-4 progress-animate" role="progressbar"
                                            aria-valuenow="{{ getProgressWidth($progress['profile_approved_state'], $progress['profile_approved']) }}" aria-valuemin="0" aria-valuemax="100">
                                            <div class="progress-bar {{ getDetailProgressColor($progress['profile_approved_state'], 'bg-success') }}" style="width: {{ getProgressWidth($progress['profile_approved_state'], $progress['profile_approved']) }}%">
                                            </div>
                                        </div>

                                        <!-- Application Submitted -->
                                        <p class="text-[0.75rem] font-semibold mb-0 text-[#8c9097] dark:text-white/50">
                                            Application Submitted
                                            <span class="ltr:float-right rtl:float-left text-[0.625rem] font-normal">
                                                @if($progress['application_submitted_state'] === 'in_progress')
                                                    <span class="text-warning"><i class="ri-loader-4-line animate-spin"></i> In Progress</span>
                                                @else
                                                    {{ getStatusLabel($progress['application_submitted_state']) }}
                                                @endif
                                            </span>
                                        </p>
                                        <div class="progress progress-xs mb-4 progress-animate" role="progressbar"
                                            aria-valuenow="{{ getProgressWidth($progress['application_submitted_state'], $progress['application_submitted']) }}" aria-valuemin="0" aria-valuemax="100">
                                            <div class="progress-bar {{ getDetailProgressColor($progress['application_submitted_state'], 'bg-info') }}" style="width: {{ getProgressWidth($progress['application_submitted_state'], $progress['application_submitted']) }}%">
                                            </div>
                                        </div>
                                        
                                        <!-- Visit Assigned -->
                                        <p class="text-[0.75rem] font-semibold mb-0 text-[#8c9097] dark:text-white/50">
                                            Visit Assigned
                                            <span class="ltr:float-right rtl:float-left text-[0.625rem] font-normal">
                                                @if($progress['visit_assigned_state'] === 'in_progress')
                                                    <span class="text-warning"><i class="ri-loader-4-line animate-spin"></i> In Progress</span>
                                                @else
                                                    {{ getStatusLabel($progress['visit_assigned_state']) }}
                                                @endif
                                            </span>
                                        </p>
                                        <div class="progress progress-xs mb-0 progress-animate" role="progressbar"
                                            aria-valuenow="{{ getProgressWidth($progress['visit_assigned_state'], $progress['visit_assigned']) }}" aria-valuemin="0" aria-valuemax="100">
                                            <div class="progress-bar {{ getDetailProgressColor($progress['visit_assigned_state'], 'bg-primary') }}" style="width: {{ getProgressWidth($progress['visit_assigned_state'], $progress['visit_assigned']) }}%">
                                            </div>
                                        </div>
                                    </div>

                                    <!-- Column 2: Last 2 Items -->
                                    <div class="border border-defaultborder dark:border-defaultborder/10 p-4 rounded-md">
                                        <!-- Recommended -->
                                        <p class="text-[0.75rem] font-semibold mb-0 text-[#8c9097] dark:text-white/50">
                                            Recommended
                                            <span class="ltr:float-right rtl:float-left text-[0.625rem] font-normal">
                                                @if($progress['recommended_state'] === 'in_progress')
                                                    <span class="text-warning"><i class="ri-loader-4-line animate-spin"></i> In Progress</span>
                                                @else
                                                    {{ getStatusLabel($progress['recommended_state']) }}
                                                @endif
                                            </span>
                                        </p>
                                        <div class="progress progress-xs mb-4 progress-animate" role="progressbar"
                                            aria-valuenow="{{ getProgressWidth($progress['recommended_state'], $progress['recommended']) }}" aria-valuemin="0" aria-valuemax="100">
                                            <div class="progress-bar {{ getDetailProgressColor($progress['recommended_state'], 'bg-secondary') }}" style="width: {{ getProgressWidth($progress['recommended_state'], $progress['recommended']) }}%">
                                            </div>
                                        </div>
                                        
                                        <!-- Certificate -->
                                        <p class="text-[0.75rem] font-semibold mb-0 text-[#8c9097] dark:text-white/50">
                                            Certificate
                                            <span class="ltr:float-right rtl:float-left text-[0.625rem] font-normal">
                                                @if($progress['certificate_state'] === 'in_progress')
                                                    <span class="text-warning"><i class="ri-loader-4-line animate-spin"></i> In Progress</span>
                                                @else
                                                    {{ getStatusLabel($progress['certificate_state']) }}
                                                @endif
                                            </span>
                                        </p>
                                        <div class="progress progress-xs mb-0 progress-animate" role="progressbar"
                                            aria-valuenow="{{ getProgressWidth($progress['certificate_state'], $progress['certificate']) }}" aria-valuemin="0" aria-valuemax="100">
                                            <div class="progress-bar {{ getDetailProgressColor($progress['certificate_state'], 'bg-success') }}" style="width: {{ getProgressWidth($progress['certificate_state'], $progress['certificate']) }}%">
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                    @endif

                    <!-- Assessment Suggestions -->
                    @if($suggestions->count() > 0)
                        <div class="col-span-12">
                            <div class="box mb-4">
                                <div class="box-header">
                                    <div class="box-title">Assessment Comments/Suggestions</div>
                                </div>
                                <div class="box-body">
                                    <ul class="list-none">
                                        @foreach($suggestions as $s)
                                            <li class="mb-3 pb-3 border-b border-defaultborder dark:border-defaultborder/10 last:border-0">
                                                <strong>{{ $s->visit_date }}:</strong>
                                                {!! $s->suggestion !!}
                                                <br>
                                                <small class="text-textmuted dark:text-textmuted/50">
                                                    <i>{{ \Carbon\Carbon::parse($s->createdAt)->format('d-M-Y H:i') }}</i>
                                                </small>
                                            </li>
                                        @endforeach
                                    </ul>
                                </div>
                            </div>
                        </div>
                    @endif
                </div>
                <!-- End:: row-1 -->

            @elseif($userRole == 'INST_REG_CONVENOR')
                @php
                    $dashVisitAssignedPage = 'App\\Filament\\Resources\\VisitAssigned\\Pages\\VisitAssigned';
                    $dashVisitsCompletedPage = 'App\\Filament\\Resources\\VisitAssigned\\Pages\\VisitsCompleted';
                    $dashCompletedAssessmentsPage = 'App\\Filament\\Resources\\AssessorProfile\\Pages\\CompletedAssessments';
                    $dashVisitAssignedUrl = class_exists($dashVisitAssignedPage) ? $dashVisitAssignedPage::getUrl() : null;
                    $dashVisitsCompletedUrl = class_exists($dashVisitsCompletedPage) ? $dashVisitsCompletedPage::getUrl() : null;
                    $dashCompletedAssessmentsUrl = class_exists($dashCompletedAssessmentsPage) ? $dashCompletedAssessmentsPage::getUrl() : null;
                @endphp
                <!-- Convenor Dashboard -->
                <div class="flex items-center justify-between page-header-breadcrumb flex-wrap gap-2 mb-2">
                    <div>
                        <ol class="breadcrumb mb-0">
                            <li class="breadcrumb-item">
                                <a href="{{ route('filament.admin.pages.dashboard') }}">Dashboard</a>
                            </li>
                            <li class="breadcrumb-item active" aria-current="page">Convenor Dashboard</li>
                        </ol>
                        <h1 class="page-title font-medium text-lg mb-0">Convenor Dashboard</h1>
                    </div>
                </div>

                <!-- Start::Row-1 - KPI Cards -->
                <div class="grid grid-cols-12 gap-x-6 mb-6">
                    <!-- Active Visits Card -->
                    <div class="xxl:col-span-6 xl:col-span-6 lg:col-span-6 col-span-12">
                        <a href="{{ $dashVisitAssignedUrl ?? '#' }}" class="text-decoration-none" @if($dashVisitAssignedUrl === null) onclick="return false;" aria-disabled="true" @endif>
                            <div class="box overflow-hidden main-content-card hover:shadow-xl transition-all duration-300 cursor-pointer group">
                                <div class="box-body">
                                    <div class="flex items-start justify-between mb-2">
                                        <div class="flex-auto">
                                            <div class="flex items-center gap-1 mb-1">
                                                <span class="text-textmuted dark:text-textmuted/50 block">Active Visits</span>
                                            </div>
                                            <h4 class="font-medium mb-0 text-2xl">{{ number_format($visitStats['active_visits'] ?? 0) }}</h4>
                                            <div class="text-xs text-textmuted dark:text-textmuted/50 mt-1">
                                                Visits pending completion
                                            </div>
                                        </div>
                                        <div class="leading-none">
                                            <span class="avatar avatar-md avatar-rounded bg-warning/10 group-hover:bg-warning/20 transition-colors">
                                                <i class="ti ti-calendar-check text-warning text-[1.5rem]"></i>
                                            </span>
                                        </div>
                                    </div>
                                    <div class="flex items-center justify-between mt-3 pt-3 border-t border-defaultborder dark:border-defaultborder/10">
                                        <span class="text-textmuted dark:text-textmuted/50 text-[13px]">
                                            Click to view details
                                        </span>
                                        <i class="ti ti-arrow-narrow-right text-warning text-lg group-hover:translate-x-1 transition-transform"></i>
                                    </div>
                                </div>
                            </div>
                        </a>
                    </div>

                    <!-- Completed Visits Card -->
                    <div class="xxl:col-span-6 xl:col-span-6 lg:col-span-6 col-span-12">
                        <a href="{{ $dashVisitsCompletedUrl ?? '#' }}" class="text-decoration-none" @if($dashVisitsCompletedUrl === null) onclick="return false;" aria-disabled="true" @endif>
                            <div class="box overflow-hidden main-content-card hover:shadow-xl transition-all duration-300 cursor-pointer group">
                                <div class="box-body">
                                    <div class="flex items-start justify-between mb-2">
                                        <div class="flex-auto">
                                            <div class="flex items-center gap-1 mb-1">
                                                <span class="text-textmuted dark:text-textmuted/50 block">Completed Visits</span>
                                            </div>
                                            <h4 class="font-medium mb-0 text-2xl">{{ number_format($visitStats['completed_visits'] ?? 0) }}</h4>
                                            <div class="text-xs text-textmuted dark:text-textmuted/50 mt-1">
                                                @php
                                                    $totalVisits = ($visitStats['active_visits'] ?? 0) + ($visitStats['completed_visits'] ?? 0);
                                                    $completionRate = $totalVisits > 0 ? round((($visitStats['completed_visits'] ?? 0) / $totalVisits) * 100, 1) : 0;
                                                @endphp
                                                @if($totalVisits > 0)
                                                    {{ $completionRate }}% completion rate
                                                @else
                                                    No visits assigned yet
                                                @endif
                                            </div>
                                        </div>
                                        <div class="leading-none">
                                            <span class="avatar avatar-md avatar-rounded bg-success/10 group-hover:bg-success/20 transition-colors">
                                                <i class="ti ti-check-circle text-success text-[1.5rem]"></i>
                                            </span>
                                        </div>
                                    </div>
                                    <div class="flex items-center justify-between mt-3 pt-3 border-t border-defaultborder dark:border-defaultborder/10">
                                        <span class="text-textmuted dark:text-textmuted/50 text-[13px]">
                                            Click to view details
                                        </span>
                                        <i class="ti ti-arrow-narrow-right text-success text-lg group-hover:translate-x-1 transition-transform"></i>
                                    </div>
                                </div>
                            </div>
                        </a>
                    </div>
                </div>
                <!-- End::Row-1 -->

                <!-- Start::Row-2 - Summary Statistics -->
                <div class="grid grid-cols-12 gap-x-6 mb-6">
                    <div class="col-span-12">
                        <div class="box">
                            <div class="box-header">
                                <div class="box-title">Visit Statistics Summary</div>
                            </div>
                            <div class="box-body">
                                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                                    <div class="text-center p-4 bg-light dark:bg-bodybg rounded-md">
                                        <div class="text-2xl font-semibold text-primary mb-1">
                                            {{ number_format(($visitStats['active_visits'] ?? 0) + ($visitStats['completed_visits'] ?? 0)) }}
                                        </div>
                                        <div class="text-sm text-textmuted dark:text-textmuted/50">Total Visits</div>
                                    </div>
                                    <div class="text-center p-4 bg-light dark:bg-bodybg rounded-md">
                                        <div class="text-2xl font-semibold text-warning mb-1">
                                            {{ number_format($visitStats['active_visits'] ?? 0) }}
                                        </div>
                                        <div class="text-sm text-textmuted dark:text-textmuted/50">In Progress</div>
                                    </div>
                                    <div class="text-center p-4 bg-light dark:bg-bodybg rounded-md">
                                        <div class="text-2xl font-semibold text-success mb-1">
                                            {{ number_format($visitStats['completed_visits'] ?? 0) }}
                                        </div>
                                        <div class="text-sm text-textmuted dark:text-textmuted/50">Completed</div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <!-- End::Row-2 -->

            @elseif($userRole == 'INST_REG_ASSESSOR')
                @php
                    $dashVisitAssignedPage = 'App\\Filament\\Resources\\VisitAssigned\\Pages\\VisitAssigned';
                    $dashVisitsCompletedPage = 'App\\Filament\\Resources\\VisitAssigned\\Pages\\VisitsCompleted';
                    $dashCompletedAssessmentsPage = 'App\\Filament\\Resources\\AssessorProfile\\Pages\\CompletedAssessments';
                    $dashVisitAssignedUrl = class_exists($dashVisitAssignedPage) ? $dashVisitAssignedPage::getUrl() : null;
                    $dashVisitsCompletedUrl = class_exists($dashVisitsCompletedPage) ? $dashVisitsCompletedPage::getUrl() : null;
                    $dashCompletedAssessmentsUrl = class_exists($dashCompletedAssessmentsPage) ? $dashCompletedAssessmentsPage::getUrl() : null;
                @endphp
                <!-- Assessor Dashboard -->
                <div class="flex items-center justify-between page-header-breadcrumb flex-wrap gap-2 mb-2">
                    <div>
                        <ol class="breadcrumb mb-0">
                            <li class="breadcrumb-item">
                                <a href="{{ route('filament.admin.pages.dashboard') }}">Dashboard</a>
                            </li>
                            <li class="breadcrumb-item active" aria-current="page">Assessor Dashboard</li>
                        </ol>
                        <h1 class="page-title font-medium text-lg mb-0">Assessor Dashboard</h1>
                    </div>
                </div>

                <!-- Start::Row-1 - KPI Cards -->
                <div class="grid grid-cols-12 gap-x-6 mb-6">
                    <!-- Active Visits Card -->
                    <div class="xxl:col-span-6 xl:col-span-6 lg:col-span-6 col-span-12">
                        <a href="{{ $dashVisitAssignedUrl ?? '#' }}" class="text-decoration-none" @if($dashVisitAssignedUrl === null) onclick="return false;" aria-disabled="true" @endif>
                            <div class="box overflow-hidden main-content-card hover:shadow-xl transition-all duration-300 cursor-pointer group">
                                <div class="box-body">
                                    <div class="flex items-start justify-between mb-2">
                                        <div class="flex-auto">
                                            <div class="flex items-center gap-1 mb-1">
                                                <span class="text-textmuted dark:text-textmuted/50 block">Active Visits</span>
                                            </div>
                                            <h4 class="font-medium mb-0 text-2xl">{{ number_format($assessorVisitStats['active_visits'] ?? 0) }}</h4>
                                            <div class="text-xs text-textmuted dark:text-textmuted/50 mt-1">
                                                Visits pending completion
                                            </div>
                                        </div>
                                        <div class="leading-none">
                                            <span class="avatar avatar-md avatar-rounded bg-info/10 group-hover:bg-info/20 transition-colors">
                                                <i class="ti ti-clipboard-list text-info text-[1.5rem]"></i>
                                            </span>
                                        </div>
                                    </div>
                                    <div class="flex items-center justify-between mt-3 pt-3 border-t border-defaultborder dark:border-defaultborder/10">
                                        <span class="text-textmuted dark:text-textmuted/50 text-[13px]">
                                            Click to view details
                                        </span>
                                        <i class="ti ti-arrow-narrow-right text-info text-lg group-hover:translate-x-1 transition-transform"></i>
                                    </div>
                                </div>
                            </div>
                        </a>
                    </div>

                    <!-- Completed Visits Card -->
                    <div class="xxl:col-span-6 xl:col-span-6 lg:col-span-6 col-span-12">
                        <a href="{{ $dashCompletedAssessmentsUrl ?? '#' }}" class="text-decoration-none" @if($dashCompletedAssessmentsUrl === null) onclick="return false;" aria-disabled="true" @endif>
                            <div class="box overflow-hidden main-content-card hover:shadow-xl transition-all duration-300 cursor-pointer group">
                                <div class="box-body">
                                    <div class="flex items-start justify-between mb-2">
                                        <div class="flex-auto">
                                            <div class="flex items-center gap-1 mb-1">
                                                <span class="text-textmuted dark:text-textmuted/50 block">Completed Visits</span>
                                            </div>
                                            <h4 class="font-medium mb-0 text-2xl">{{ number_format($assessorVisitStats['completed_visits'] ?? 0) }}</h4>
                                            <div class="text-xs text-textmuted dark:text-textmuted/50 mt-1">
                                                @php
                                                    $totalVisits = ($assessorVisitStats['active_visits'] ?? 0) + ($assessorVisitStats['completed_visits'] ?? 0);
                                                    $completionRate = $totalVisits > 0 ? round((($assessorVisitStats['completed_visits'] ?? 0) / $totalVisits) * 100, 1) : 0;
                                                @endphp
                                                @if($totalVisits > 0)
                                                    {{ $completionRate }}% completion rate
                                                @else
                                                    No visits assigned yet
                                                @endif
                                            </div>
                                        </div>
                                        <div class="leading-none">
                                            <span class="avatar avatar-md avatar-rounded bg-success/10 group-hover:bg-success/20 transition-colors">
                                                <i class="ti ti-check-circle text-success text-[1.5rem]"></i>
                                            </span>
                                        </div>
                                    </div>
                                    <div class="flex items-center justify-between mt-3 pt-3 border-t border-defaultborder dark:border-defaultborder/10">
                                        <span class="text-textmuted dark:text-textmuted/50 text-[13px]">
                                            Click to view details
                                        </span>
                                        <i class="ti ti-arrow-narrow-right text-success text-lg group-hover:translate-x-1 transition-transform"></i>
                                    </div>
                                </div>
                            </div>
                        </a>
                    </div>
                </div>
                <!-- End::Row-1 -->

                <!-- Start::Row-2 - Summary Statistics -->
                <div class="grid grid-cols-12 gap-x-6 mb-6">
                    <div class="col-span-12">
                        <div class="box">
                            <div class="box-header">
                                <div class="box-title">Visit Statistics Summary</div>
                            </div>
                            <div class="box-body">
                                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                                    <div class="text-center p-4 bg-light dark:bg-bodybg rounded-md">
                                        <div class="text-2xl font-semibold text-primary mb-1">
                                            {{ number_format(($assessorVisitStats['active_visits'] ?? 0) + ($assessorVisitStats['completed_visits'] ?? 0)) }}
                                        </div>
                                        <div class="text-sm text-textmuted dark:text-textmuted/50">Total Visits</div>
                                    </div>
                                    <div class="text-center p-4 bg-light dark:bg-bodybg rounded-md">
                                        <div class="text-2xl font-semibold text-info mb-1">
                                            {{ number_format($assessorVisitStats['active_visits'] ?? 0) }}
                                        </div>
                                        <div class="text-sm text-textmuted dark:text-textmuted/50">In Progress</div>
                                    </div>
                                    <div class="text-center p-4 bg-light dark:bg-bodybg rounded-md">
                                        <div class="text-2xl font-semibold text-success mb-1">
                                            {{ number_format($assessorVisitStats['completed_visits'] ?? 0) }}
                                        </div>
                                        <div class="text-sm text-textmuted dark:text-textmuted/50">Completed</div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <!-- End::Row-2 -->
            @endif

        </div>
    </div>
    <!-- End::app-content -->
</div>

@if($userRole == 'INST_REG_ADMIN' || $userRole == 'INST_REG_SUPER_ADMIN' || $userRole == 'INST_REG_QAB_MGR')
    @push('scripts')
        <!-- Apex Charts JS -->
        <script src="{{asset('build/assets/libs/apexcharts/apexcharts.min.js')}}"></script>

        <!-- Pass data to JavaScript -->
        <script>
            // Initialize dashboard data
            if (!window.dashboardData) {
                window.dashboardData = {};
            }
            window.dashboardData.registrationTrends = @json($registrationTrends ?? []);
            window.dashboardData.visitStatus = @json($visitStatus ?? []);
            window.dashboardData.appTypeDistribution = @json($appTypeDistribution ?? []);
            window.dashboardData.regionalDistribution = @json($regionalDistribution ?? []);
            
            function updateChartPeriod(period) {
                // This will be handled by Livewire or AJAX call
                console.log('Updating chart period to:', period);
                // You can implement Livewire method call here
                // @this.call('setChartPeriod', 'registration-trends', period);
            }

            // Initialize Date Range Picker with Livewire integration
            (function() {
                let datePicker = null;
                let componentId = @js($this->getId());
                // Get initial dates from PHP (passed from Blade template)
                let initialFromDate = @js($this->fromDate);
                let initialToDate = @js($this->toDate);
                
                function getLivewireComponent() {
                    if (typeof window.Livewire !== 'undefined') {
                        return window.Livewire.find(componentId);
                    }
                    return null;
                }
                
                function updateLivewireDates(startDate, endDate) {
                    const component = getLivewireComponent();
                    if (component) {
                        component.set('fromDate', startDate);
                        component.set('toDate', endDate);
                        
                        // When both dates are set, trigger a refresh to update all data (like clicking Filter)
                        // This ensures cards and charts update when dates are selected
                        if (startDate && endDate) {
                            // Call applyFilter method which triggers $refresh and updates all data
                            component.call('applyFilter');
                        }
                    }
                }

                function initDatePicker() {
                    const daterangeEl = document.querySelector("#daterange");
                    if (!daterangeEl || typeof flatpickr === 'undefined') {
                        return;
                    }

                    // Destroy existing instance if any (from custom.js or previous initialization)
                    if (daterangeEl._flatpickr) {
                        daterangeEl._flatpickr.destroy();
                    }

                    // Try to get dates from Livewire component first, fallback to initial PHP values
                    const component = getLivewireComponent();
                    let fromDate = null;
                    let toDate = null;
                    
                    if (component) {
                        fromDate = component.get('fromDate');
                        toDate = component.get('toDate');
                    }
                    
                    // Fallback to initial PHP values if component not available or dates not set
                    if (!fromDate || !toDate) {
                        fromDate = initialFromDate;
                        toDate = initialToDate;
                    }
                    
                    const defaultDates = [];
                    
                    if (fromDate && toDate) {
                        defaultDates.push(fromDate, toDate);
                    }

                    datePicker = flatpickr("#daterange", {
                        mode: "range",
                        dateFormat: "Y-m-d",
                        defaultDate: defaultDates.length > 0 ? defaultDates : null,
                        onChange: function(selectedDates, dateStr, instance) {
                            // When both dates are selected, update Livewire properties
                            if (selectedDates.length === 2) {
                                const startDate = selectedDates[0].toISOString().split('T')[0];
                                const endDate = selectedDates[1].toISOString().split('T')[0];
                                updateLivewireDates(startDate, endDate);
                            }
                        },
                        onClose: function(selectedDates, dateStr, instance) {
                            // Ensure dates are set when picker closes
                            if (selectedDates.length === 2) {
                                const startDate = selectedDates[0].toISOString().split('T')[0];
                                const endDate = selectedDates[1].toISOString().split('T')[0];
                                updateLivewireDates(startDate, endDate);
                            } else if (selectedDates.length === 0) {
                                // Clear dates if picker is cleared
                                updateLivewireDates(null, null);
                            }
                        }
                    });

                    // Listen for Livewire updates to sync date picker
                    if (typeof window.Livewire !== 'undefined') {
                        window.Livewire.hook('message.processed', (message, component) => {
                            // Small delay to ensure properties are updated
                            setTimeout(() => {
                                if (!datePicker) return;
                                
                                const component = getLivewireComponent();
                                if (component) {
                                    const newFromDate = component.get('fromDate');
                                    const newToDate = component.get('toDate');
                                    
                                    if (newFromDate && newToDate) {
                                        // Only update if dates are different to avoid infinite loop
                                        const currentDates = datePicker.selectedDates;
                                        const needsUpdate = !currentDates.length || 
                                            (currentDates.length === 2 && (
                                                currentDates[0].toISOString().split('T')[0] !== newFromDate ||
                                                currentDates[1].toISOString().split('T')[0] !== newToDate
                                            ));
                                        
                                        if (needsUpdate) {
                                            datePicker.setDate([newFromDate, newToDate], false);
                                        }
                                    } else if (!newFromDate && !newToDate && datePicker.selectedDates.length > 0) {
                                        // Clear if both are null
                                        datePicker.clear();
                                    }
                                }
                            }, 100);
                        });
                    }
                }

                // Initialize when DOM is ready
                // Wait for Livewire to be ready to ensure component properties are available
                if (typeof window.Livewire !== 'undefined') {
                    window.Livewire.hook('morph.updated', () => {
                        setTimeout(initDatePicker, 100);
                    });
                    
                    // Also initialize on initial load
                    if (document.readyState === 'loading') {
                        document.addEventListener('DOMContentLoaded', () => {
                            setTimeout(initDatePicker, 200);
                        });
                    } else {
                        setTimeout(initDatePicker, 200);
                    }
                } else {
                    // Fallback if Livewire not available
                    if (document.readyState === 'loading') {
                        document.addEventListener('DOMContentLoaded', initDatePicker);
                    } else {
                        initDatePicker();
                    }
                }
                
                // Expose functions globally for event listeners outside IIFE
                window.reinitDashboardDatePicker = initDatePicker;
            })();

            // Function to update chart after filter (defined BEFORE event listeners)
            function updateChartAfterFilter() {
                // Check if this update affects our dashboard
                const chartElement = document.querySelector("#registration-trends");
                if (!chartElement) return;
                
                // First, try to read from data attribute (most reliable)
                if (chartElement.dataset.trends) {
                    try {
                        // Get raw attribute value (dataset automatically decodes, so use getAttribute)
                        const rawData = chartElement.getAttribute('data-trends');
                        const newTrendsData = JSON.parse(rawData);
                        if (!window.dashboardData) {
                            window.dashboardData = {};
                        }
                        window.dashboardData.registrationTrends = newTrendsData;
                        console.log('Chart data updated from data attribute', newTrendsData);
                    } catch (e) {
                        console.error('Error parsing trends data from attribute:', e);
                    }
                } else {
                    // Fallback: window.dashboardData should be updated by script execution
                    console.log('Using window.dashboardData', window.dashboardData?.registrationTrends);
                }
                
                // Update the chart
                if (typeof window.initRegistrationTrendsChart === 'function') {
                    console.log('Updating Registration Trends chart...');
                    window.initRegistrationTrendsChart();
                } else {
                    console.warn('initRegistrationTrendsChart function not found');
                }
            }
            
            // Listen for Livewire custom event dispatched from applyFilter
            window.addEventListener('dashboard-filter-applied', function(event) {
                // Wait for DOM to update after refresh
                setTimeout(updateChartAfterFilter, 300);
            });
            
            // Listen for Livewire custom event dispatched from resetFilter
            window.addEventListener('dashboard-filter-reset', function(event) {
                // Wait for DOM to update, then re-initialize date picker and update chart
                setTimeout(() => {
                    // Re-initialize date picker to read new default dates from Livewire component
                    if (typeof window.reinitDashboardDatePicker === 'function') {
                        window.reinitDashboardDatePicker();
                    }
                    // Update chart after date picker is re-initialized
                    updateChartAfterFilter();
                }, 300);
            });
            
            // Update charts when Livewire updates (including when dates are selected)
            if (typeof window.Livewire !== 'undefined') {
                const componentId = @js($this->getId());
                
                // Listen for Livewire property updates (when dates change)
                window.Livewire.hook('message.processed', (message, component) => {
                    // Check if this is our component and if fromDate/toDate properties were updated
                    if (component && component.id === componentId) {
                        const fromDate = component.get('fromDate');
                        const toDate = component.get('toDate');
                        
                        // If both dates are set, wait for DOM update then update chart
                        if (fromDate && toDate) {
                            setTimeout(() => {
                                updateChartAfterFilter();
                            }, 200);
                        }
                    }
                });
                
                // Also listen for morph.updated as fallback
                document.addEventListener('livewire:morph-updated', () => {
                    setTimeout(updateChartAfterFilter, 150);
                });
                
                // Use morph.updated hook which fires AFTER DOM is updated
                window.Livewire.hook('morph.updated', ({ el, component }) => {
                    // Wait for scripts to execute
                    setTimeout(() => {
                        const chartElement = document.querySelector("#registration-trends");
                        if (!chartElement) return;
                        
                        // First, try to read from data attribute (most reliable)
                        if (chartElement.dataset.trends) {
                            try {
                                const rawData = chartElement.getAttribute('data-trends');
                                const newTrendsData = JSON.parse(rawData);
                                if (!window.dashboardData) {
                                    window.dashboardData = {};
                                }
                                window.dashboardData.registrationTrends = newTrendsData;
                                console.log('Chart data updated from data attribute', newTrendsData);
                            } catch (e) {
                                console.error('Error parsing trends data from attribute:', e);
                            }
                        }
                        
                        // Update the chart
                        if (typeof window.initRegistrationTrendsChart === 'function') {
                            console.log('Updating Registration Trends chart...');
                            window.initRegistrationTrendsChart();
                        }
                    }, 200);
                });
            }
        </script>

        <!-- Sales Dashboard --> 
        @vite('resources/assets/js/sales-dashboard.js')
    @endpush
@endif
