@php
    use App\Support\HrmsDashboardMetrics;

    $overviewKpis = HrmsDashboardMetrics::overviewSummary();
    $attendanceMonthly = HrmsDashboardMetrics::attendanceMonthlyTrends();
    $employeesByType = HrmsDashboardMetrics::employeesByAppointmentType();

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

            {{-- Overview — four KPI cards (registration Application Data style) --}}
            <x-hrms.metric-grid :title="__('Overview')" variant="ref">
                <x-hrms.metric-card
                    :label="__('Employee')"
                    :value="$overviewKpis['employeesTotal']"
                    :subline="__('active :active | inactive :inactive', ['active' => $overviewKpis['employeesActive'], 'inactive' => $overviewKpis['employeesInactive']])"
                    icon="ri-team-line"
                    :palette="1"
                    colClass="col-span-12 sm:col-span-6 xl:col-span-3"
                />
                <x-hrms.metric-card
                    :label="__('Jobs')"
                    :value="$overviewKpis['jobsTotal']"
                    :subline="__('published :published | draft :draft', ['published' => $overviewKpis['jobsPublished'], 'draft' => $overviewKpis['jobsDraft']])"
                    icon="ri-briefcase-line"
                    :palette="2"
                    colClass="col-span-12 sm:col-span-6 xl:col-span-3"
                />
                <x-hrms.metric-card
                    :label="__('New Employee (30 days)')"
                    :value="$overviewKpis['newEmployees30']"
                    :subline="__('Joined in the last 30 days')"
                    icon="ri-user-add-line"
                    :palette="3"
                    colClass="col-span-12 sm:col-span-6 xl:col-span-3"
                />
                <x-hrms.metric-card
                    :label="__('Programs')"
                    :value="$overviewKpis['programsTotal']"
                    :subline="__('active :active | inactive :inactive', ['active' => $overviewKpis['programsActive'], 'inactive' => $overviewKpis['programsInactive']])"
                    icon="ri-book-open-line"
                    :palette="4"
                    colClass="col-span-12 sm:col-span-6 xl:col-span-3"
                />
            </x-hrms.metric-grid>

            <div class="grid grid-cols-12 gap-x-6 gap-y-4 mb-6 hrms-dashboard-charts-row">
                <x-hrms.dashboard-attendance-trends :trends="$attendanceMonthly" />
                <x-hrms.dashboard-employee-types-chart :data="$employeesByType" />
            </div>
        </div>
    </div>
</div>
