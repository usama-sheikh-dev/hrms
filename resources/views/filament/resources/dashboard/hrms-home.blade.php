@php
    use App\Support\HrmsDashboardMetrics;
    use App\Support\HrmsLeaveAccess;

    $metrics = HrmsDashboardMetrics::snapshot();
    $leaveKpis = HrmsLeaveAccess::canViewAllLeaveRequests(auth()->user())
        ? HrmsDashboardMetrics::leaveSummary()
        : null;
    $reportsUrl = \App\Support\Hrms::can(auth()->user(), 'HRMS_REPORTS', 'read')
        ? \App\Filament\Pages\HrmsReports::getUrl()
        : null;
@endphp

<div class="fi-hrms-shell hrms-ui-ref hrms-admin-dashboard">
    <div class="main-content app-content hrms-ref-canvas">
        <div class="container-fluid px-3 px-md-4 pb-8">
            <div class="box hrms-ref-panel border border-slate-200/90 shadow-sm rounded-xl bg-white overflow-hidden mb-6">
                <div class="box-body px-4 py-4 md:px-6 md:py-5 flex flex-col gap-3 md:flex-row md:items-center md:justify-between">
                    <div class="min-w-0">
                        <h1 class="text-xl md:text-2xl font-semibold text-slate-800 mb-1">{{ __('HR Dashboard') }}</h1>
                        <p class="text-sm text-slate-600 mb-0">{{ __('Workforce overview — attendance, leave, recruitment, and headcount at a glance.') }}</p>
                    </div>
                    <time class="text-sm text-textmuted shrink-0 tabular-nums" datetime="{{ $metrics['asOf'] }}">
                        {{ now()->format('l, F j, Y') }}
                    </time>
                </div>
            </div>

            <x-hrms.metric-grid :title="__('Today\'s snapshot')" :subtitle="__('As of').' '.$metrics['asOf']" class="mb-6">
                <x-hrms.metric-card
                    :label="__('Active employees')"
                    :value="$metrics['totalActiveEmployees']"
                    icon="ri-team-line"
                    :palette="1"
                    colClass="xxl:col-span-2 xl:col-span-4 lg:col-span-4 col-span-6"
                />
                <x-hrms.metric-card
                    :label="__('Present today')"
                    :value="$metrics['presentToday']"
                    icon="ri-user-follow-line"
                    :palette="2"
                    colClass="xxl:col-span-2 xl:col-span-4 lg:col-span-4 col-span-6"
                />
                <x-hrms.metric-card
                    :label="__('Absent today')"
                    :value="$metrics['absentToday']"
                    icon="ri-user-unfollow-line"
                    :palette="4"
                    colClass="xxl:col-span-2 xl:col-span-4 lg:col-span-4 col-span-6"
                />
                <x-hrms.metric-card
                    :label="__('Late today')"
                    :value="$metrics['lateToday']"
                    icon="ri-time-line"
                    :palette="3"
                    colClass="xxl:col-span-2 xl:col-span-4 lg:col-span-4 col-span-6"
                />
                <x-hrms.metric-card
                    :label="__('Half day today')"
                    :value="$metrics['halfDayToday']"
                    icon="ri-time-line"
                    :palette="1"
                    colClass="xxl:col-span-2 xl:col-span-4 lg:col-span-4 col-span-6"
                />
                <x-hrms.metric-card
                    :label="__('On leave today')"
                    :value="$metrics['onLeaveToday']"
                    icon="ri-calendar-check-line"
                    :palette="3"
                    colClass="xxl:col-span-2 xl:col-span-4 lg:col-span-4 col-span-6"
                />
                <x-hrms.metric-card
                    :label="__('Missing check-out')"
                    :value="$metrics['missingCheckOutToday']"
                    :subline="__('Today')"
                    icon="ri-logout-box-r-line"
                    :palette="4"
                    colClass="xxl:col-span-2 xl:col-span-4 lg:col-span-4 col-span-6"
                />
                <x-hrms.metric-card
                    :label="__('Pending leave')"
                    :value="$metrics['pendingLeaveApprovals']"
                    :subline="__('Awaiting approval')"
                    icon="ri-hourglass-line"
                    :palette="3"
                    colClass="xxl:col-span-2 xl:col-span-4 lg:col-span-4 col-span-6"
                />
            </x-hrms.metric-grid>

            @if(!empty($leaveKpis))
                <x-hrms.metric-grid
                    :title="__('Leave summary')"
                    :subtitle="now()->format('l, M j, Y')"
                    class="mb-6"
                >
                    <x-hrms.metric-card
                        :label="__('Recorded (30 days)')"
                        :value="$leaveKpis['recorded30']"
                        :subline="$leaveKpis['manual30'].' '.__('entered manually')"
                        icon="ri-calendar-check-line"
                        :palette="1"
                        colClass="col-span-12 sm:col-span-6 xl:col-span-3"
                    />
                    <x-hrms.metric-card
                        :label="__('Approved (30 days)')"
                        :value="$leaveKpis['approved30']"
                        icon="ri-checkbox-circle-line"
                        :palette="2"
                        colClass="col-span-12 sm:col-span-6 xl:col-span-3"
                    />
                    <x-hrms.metric-card
                        :label="__('On leave today')"
                        :value="$leaveKpis['onLeaveToday']"
                        icon="ri-suitcase-line"
                        :palette="3"
                        colClass="col-span-12 sm:col-span-6 xl:col-span-3"
                    />
                    <x-hrms.metric-card
                        :label="__('Employees')"
                        :value="$leaveKpis['headcount']"
                        icon="ri-team-line"
                        :palette="4"
                        colClass="col-span-12 sm:col-span-6 xl:col-span-3"
                    />
                </x-hrms.metric-grid>
            @endif

            <x-hrms.metric-grid :title="__('This month')" class="mb-6">
                <x-hrms.metric-card
                    :label="__('Open job posts')"
                    :value="$metrics['openJobPositions']"
                    icon="ri-briefcase-line"
                    :palette="1"
                    colClass="col-span-12 sm:col-span-6 md:col-span-4"
                />
            </x-hrms.metric-grid>

            <div class="grid grid-cols-12 gap-6">
                <div class="col-span-12 lg:col-span-8">
                    <div class="box hrms-ref-panel border border-slate-200/90 rounded-xl bg-white overflow-hidden h-full">
                        <div class="box-header border-b border-slate-100 px-4 py-3 md:px-5">
                            <h5 class="box-title mb-0 font-semibold">{{ __('Quick links') }}</h5>
                        </div>
                        <div class="box-body px-4 py-4 md:px-5">
                            <ul class="list-unstyled mb-0 grid grid-cols-1 sm:grid-cols-2 gap-3">
                                <li>
                                    <a href="{{ \App\Filament\Resources\HrmsEmployees\HrmsEmployeeResource::getUrl('index') }}" class="flex items-center justify-between gap-3 rounded-lg border border-slate-200 px-4 py-3 text-slate-800 hover:bg-slate-50 transition-colors">
                                        <span class="font-medium">{{ __('Employees') }}</span>
                                        <span class="text-slate-400 text-sm" aria-hidden="true">→</span>
                                    </a>
                                </li>
                                @if(\App\Support\Hrms::can(auth()->user(), 'HRMS_ATTENDANCE', 'read'))
                                <li>
                                    <a href="{{ \App\Filament\Resources\HrmsAttendances\HrmsAttendanceResource::getUrl('index') }}" class="flex items-center justify-between gap-3 rounded-lg border border-slate-200 px-4 py-3 text-slate-800 hover:bg-slate-50 transition-colors">
                                        <span class="font-medium">{{ __('Attendance') }}</span>
                                        <span class="text-slate-400 text-sm" aria-hidden="true">→</span>
                                    </a>
                                </li>
                                @endif
                                @if(\App\Support\Hrms::can(auth()->user(), 'HRMS_LEAVE', 'read'))
                                <li>
                                    <a href="{{ \App\Filament\Resources\HrmsLeaveRequests\HrmsLeaveRequestResource::getUrl('index') }}" class="flex items-center justify-between gap-3 rounded-lg border border-slate-200 px-4 py-3 text-slate-800 hover:bg-slate-50 transition-colors">
                                        <span class="font-medium">{{ __('Leave') }}</span>
                                        <span class="text-slate-400 text-sm" aria-hidden="true">→</span>
                                    </a>
                                </li>
                                @endif
                                @if(\App\Support\Hrms::can(auth()->user(), 'HRMS_RECRUITMENT', 'read'))
                                <li>
                                    <a href="{{ \App\Filament\Resources\HrmsJobs\HrmsJobResource::getUrl('index') }}" class="flex items-center justify-between gap-3 rounded-lg border border-slate-200 px-4 py-3 text-slate-800 hover:bg-slate-50 transition-colors">
                                        <span class="font-medium">{{ __('Job postings') }}</span>
                                        <span class="text-slate-400 text-sm" aria-hidden="true">→</span>
                                    </a>
                                </li>
                                @endif
                                @if($reportsUrl)
                                <li>
                                    <a href="{{ $reportsUrl }}" class="flex items-center justify-between gap-3 rounded-lg border border-primary/30 bg-primary/5 px-4 py-3 text-slate-800 hover:bg-primary/10 transition-colors">
                                        <span class="font-medium">{{ __('Reports & Analytics') }}</span>
                                        <span class="text-primary text-sm" aria-hidden="true">→</span>
                                    </a>
                                </li>
                                @endif
                                <li>
                                    <a href="{{ \App\Filament\Resources\HrmsOrgUnits\HrmsOrgWingResource::getUrl('index') }}" class="flex items-center justify-between gap-3 rounded-lg border border-slate-200 px-4 py-3 text-slate-800 hover:bg-slate-50 transition-colors">
                                        <span class="font-medium">{{ __('Wings') }}</span>
                                        <span class="text-slate-400 text-sm" aria-hidden="true">→</span>
                                    </a>
                                </li>
                                <li>
                                    <a href="{{ \App\Filament\Resources\HrmsDesignations\HrmsDesignationResource::getUrl('index') }}" class="flex items-center justify-between gap-3 rounded-lg border border-slate-200 px-4 py-3 text-slate-800 hover:bg-slate-50 transition-colors">
                                        <span class="font-medium">{{ __('Designations') }}</span>
                                        <span class="text-slate-400 text-sm" aria-hidden="true">→</span>
                                    </a>
                                </li>
                            </ul>
                        </div>
                    </div>
                </div>
                <div class="col-span-12 lg:col-span-4">
                    <div class="box hrms-ref-panel border border-slate-200/90 rounded-xl bg-white overflow-hidden h-full">
                        <div class="box-header border-b border-slate-100 px-4 py-3 md:px-5">
                            <h5 class="box-title mb-0 font-semibold">{{ __('Sprint 4 — Reports') }}</h5>
                        </div>
                        <div class="box-body px-4 py-4 md:px-5 text-sm text-slate-600 space-y-2">
                            <p class="mb-0">{{ __('Attendance and employee analytics APIs are available under') }} <code class="text-xs">/hrms-api/reports</code>.</p>
                            <p class="mb-0">{{ __('All report endpoints are read-only and query stored data only.') }}</p>
                            @if($reportsUrl)
                                <a href="{{ $reportsUrl }}" class="ti-btn ti-btn-primary btn-wave btn-sm mt-2">{{ __('Open reports') }}</a>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
