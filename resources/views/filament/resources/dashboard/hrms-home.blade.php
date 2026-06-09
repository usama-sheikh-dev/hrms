@php
    use App\Support\Hrms;
    use App\Support\HrmsDashboardMetrics;
    use App\Support\HrmsLeaveAccess;

    $user = auth()->user();
    $metrics = HrmsDashboardMetrics::snapshot();
    $leaveKpis = HrmsLeaveAccess::canViewAllLeaveRequests($user)
        ? HrmsDashboardMetrics::leaveSummary()
        : null;
    $employeeKpis = HrmsDashboardMetrics::employeeSummary();
    $trainingKpis = HrmsDashboardMetrics::trainingSummary();
    $jobsKpis = HrmsDashboardMetrics::jobsSummary();

    $asOfLabel = now()->format('l, j M Y');
@endphp

<div class="fi-hrms-shell hrms-ui-ref hrms-admin-dashboard">
    <div class="main-content app-content hrms-ref-canvas">
        <div class="container-fluid px-3 px-md-4 pb-8">
            <header class="hrms-dashboard-header flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between mb-6">
                <h1 class="text-xl font-semibold text-slate-800 mb-0">{{ __('Dashboard') }}</h1>
                <p class="text-sm text-slate-500 mb-0 tabular-nums sm:text-end">
                    {{ __('As of :date', ['date' => $asOfLabel]) }}
                </p>
            </header>

            {{-- 1. Today Summary — pending leave moved to Leave Summary. --}}
            <x-hrms.metric-grid :title="__('Today Summary')" variant="ref">
                <x-hrms.metric-card
                    :label="__('Present today')"
                    :value="$metrics['presentToday']"
                    icon="ri-user-follow-line"
                    tone="present"
                    colClass="col-span-12 sm:col-span-6 lg:col-span-4"
                />
                <x-hrms.metric-card
                    :label="__('Absent today')"
                    :value="$metrics['absentToday']"
                    icon="ri-user-unfollow-line"
                    tone="absent"
                    colClass="col-span-12 sm:col-span-6 lg:col-span-4"
                />
                <x-hrms.metric-card
                    :label="__('Late today')"
                    :value="$metrics['lateToday']"
                    icon="ri-time-line"
                    tone="late"
                    colClass="col-span-12 sm:col-span-6 lg:col-span-4"
                />
                <x-hrms.metric-card
                    :label="__('Half day today')"
                    :value="$metrics['halfDayToday']"
                    icon="ri-time-line"
                    tone="late"
                    colClass="col-span-12 sm:col-span-6 lg:col-span-4"
                />
                <x-hrms.metric-card
                    :label="__('On leave today')"
                    :value="$metrics['onLeaveToday']"
                    icon="ri-calendar-check-line"
                    tone="leave"
                    colClass="col-span-12 sm:col-span-6 lg:col-span-4"
                />
            </x-hrms.metric-grid>

            {{-- 2. Leave Summary — pending leave is the first card. --}}
            @if(!empty($leaveKpis))
                <x-hrms.metric-grid :title="__('Leave summary')" variant="ref">
                    <x-hrms.metric-card
                        :label="__('Pending leave')"
                        :value="$metrics['pendingLeaveApprovals']"
                        :subline="__('Awaiting approval')"
                        icon="ri-hourglass-line"
                        tone="late"
                        colClass="col-span-12 sm:col-span-6 xl:col-span-3"
                    />
                    <x-hrms.metric-card
                        :label="__('Recorded (30 days)')"
                        :value="$leaveKpis['recorded30']"
                        :subline="$leaveKpis['manual30'].' '.__('entered manually')"
                        icon="ri-calendar-check-line"
                        tone="leave"
                        colClass="col-span-12 sm:col-span-6 xl:col-span-3"
                    />
                    <x-hrms.metric-card
                        :label="__('Approved (30 days)')"
                        :value="$leaveKpis['approved30']"
                        icon="ri-checkbox-circle-line"
                        tone="present"
                        colClass="col-span-12 sm:col-span-6 xl:col-span-3"
                    />
                    <x-hrms.metric-card
                        :label="__('On leave today')"
                        :value="$leaveKpis['onLeaveToday']"
                        icon="ri-suitcase-line"
                        tone="leave"
                        colClass="col-span-12 sm:col-span-6 xl:col-span-3"
                    />
                </x-hrms.metric-grid>
            @endif

            {{-- 3. Employee Summary --}}
            <x-hrms.metric-grid :title="__('Employee summary')" variant="ref">
                <x-hrms.metric-card
                    :label="__('Active employees')"
                    :value="$employeeKpis['active']"
                    icon="ri-team-line"
                    tone="present"
                    colClass="col-span-12 sm:col-span-6 xl:col-span-4"
                />
                <x-hrms.metric-card
                    :label="__('Inactive')"
                    :value="$employeeKpis['inactive']"
                    icon="ri-user-unfollow-line"
                    tone="absent"
                    colClass="col-span-12 sm:col-span-6 xl:col-span-4"
                />
                <x-hrms.metric-card
                    :label="__('Joined this month')"
                    :value="$employeeKpis['joinedThisMonth']"
                    icon="ri-user-add-line"
                    tone="present"
                    colClass="col-span-12 sm:col-span-6 xl:col-span-4"
                />
            </x-hrms.metric-grid>

            {{-- 4. Training Summary --}}
            @if($user && Hrms::can($user, 'HRMS_EMPLOYEES', 'read'))
                <x-hrms.metric-grid :title="__('Training summary')" variant="ref">
                    <x-hrms.metric-card
                        :label="__('Active programs')"
                        :value="$trainingKpis['activePrograms']"
                        icon="ri-book-open-line"
                        tone="neutral"
                        colClass="col-span-12 sm:col-span-6 xl:col-span-4"
                    />
                    <x-hrms.metric-card
                        :label="__('In progress')"
                        :value="$trainingKpis['inProgressEnrollments']"
                        :subline="$trainingKpis['assignedEnrollments'].' '.__('nominated')"
                        icon="ri-play-circle-line"
                        tone="late"
                        colClass="col-span-12 sm:col-span-6 xl:col-span-4"
                    />
                    <x-hrms.metric-card
                        :label="__('Completed')"
                        :value="$trainingKpis['completedEnrollments']"
                        icon="ri-checkbox-circle-line"
                        tone="present"
                        colClass="col-span-12 sm:col-span-6 xl:col-span-4"
                    />
                </x-hrms.metric-grid>
            @endif

            {{-- 5. Jobs Summary --}}
            @if($user && Hrms::can($user, 'HRMS_RECRUITMENT', 'read'))
                <x-hrms.metric-grid :title="__('Jobs summary')" variant="ref">
                    <x-hrms.metric-card
                        :label="__('Open job posts')"
                        :value="$jobsKpis['open']"
                        :subline="$jobsKpis['openPositions'].' '.__('positions')"
                        icon="ri-briefcase-line"
                        tone="neutral"
                        colClass="col-span-12 sm:col-span-6 xl:col-span-3"
                    />
                    <x-hrms.metric-card
                        :label="__('Draft')"
                        :value="$jobsKpis['draft']"
                        icon="ri-draft-line"
                        tone="late"
                        colClass="col-span-12 sm:col-span-6 xl:col-span-3"
                    />
                    <x-hrms.metric-card
                        :label="__('Closed')"
                        :value="$jobsKpis['closed']"
                        icon="ri-archive-line"
                        tone="absent"
                        colClass="col-span-12 sm:col-span-6 xl:col-span-3"
                    />
                    <x-hrms.metric-card
                        :label="__('Applications')"
                        :value="$jobsKpis['applicationsTotal']"
                        :subline="$jobsKpis['applicationsThisMonth'].' '.__('this month')"
                        icon="ri-file-user-line"
                        tone="leave"
                        colClass="col-span-12 sm:col-span-6 xl:col-span-3"
                    />
                </x-hrms.metric-grid>
            @endif
        </div>
    </div>
</div>
