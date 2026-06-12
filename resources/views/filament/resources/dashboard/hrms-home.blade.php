@php
    use App\Support\HrmsDashboardMetrics;

    $overviewKpis = HrmsDashboardMetrics::overviewSummary();
    $attendanceMonthly = HrmsDashboardMetrics::attendanceMonthlyTrends();
    $employeesByType = HrmsDashboardMetrics::employeesByAppointmentType();
    $sanctionedStrength = HrmsDashboardMetrics::sanctionedStrengthDataCheck();
@endphp

@push('styles')
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=Outfit:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    @vite('resources/assets/scss/pages/nvqf-dashboard.scss')
@endpush

@push('scripts')
    <script>
        (function () {
            var saved = localStorage.getItem('nvqf-dashboard-text-scale') || '100';
            var scale = ['90', '100', '112', '125'].includes(saved) ? saved : '100';
            var root = document.getElementById('hrms-app-shell') || document.getElementById('nvqf-dashboard-root');
            if (root) {
                root.classList.add('nvqf-text-scale-' + scale);
            }
        })();
    </script>
@endpush

<div id="nvqf-dashboard-root" class="nvqf-dashboard nvqf-ref-ui fi-hrms-shell hrms-ui-ref hrms-admin-dashboard">
    <div class="main-content app-content hrms-ref-canvas">
        <div class="container-fluid px-3 px-md-4 pb-8">
            <x-hrms.metric-grid :title="__('Overview')" variant="ref">
                <x-hrms.metric-card
                    :label="__('Employee')"
                    :value="$overviewKpis['employeesTotal']"
                    :subline="__('Active :active | Inactive :inactive', ['active' => $overviewKpis['employeesActive'], 'inactive' => $overviewKpis['employeesInactive']])"
                    icon="ri-team-line"
                    :palette="1"
                    colClass="col-span-12 sm:col-span-6 xl:col-span-3"
                />
                <x-hrms.metric-card
                    :label="__('Jobs')"
                    :value="$overviewKpis['jobsTotal']"
                    :subline="__('Published :published | Draft :draft', ['published' => $overviewKpis['jobsPublished'], 'draft' => $overviewKpis['jobsDraft']])"
                    icon="ri-briefcase-line"
                    :palette="2"
                    colClass="col-span-12 sm:col-span-6 xl:col-span-3"
                />
                <x-hrms.metric-card
                    :label="__('New Employee')"
                    :value="$overviewKpis['newEmployees30']"
                    :subline="__('Joined in the last 30 days')"
                    icon="ri-user-add-line"
                    :palette="3"
                    colClass="col-span-12 sm:col-span-6 xl:col-span-3"
                />
                <x-hrms.metric-card
                    :label="__('Programs')"
                    :value="$overviewKpis['programsTotal']"
                    :subline="__('Active :active | Inactive :inactive', ['active' => $overviewKpis['programsActive'], 'inactive' => $overviewKpis['programsInactive']])"
                    icon="ri-book-open-line"
                    :palette="4"
                    colClass="col-span-12 sm:col-span-6 xl:col-span-3"
                />
            </x-hrms.metric-grid>

            <div class="grid grid-cols-12 gap-x-6 gap-y-4 mb-6 hrms-dashboard-charts-row">
                <x-hrms.dashboard-attendance-trends :trends="$attendanceMonthly" />
                <x-hrms.dashboard-employee-types-chart :data="$employeesByType" />
            </div>

            <div class="grid grid-cols-12 gap-x-6 gap-y-4">
                <x-hrms.dashboard-sanctioned-strength-table :dataset="$sanctionedStrength" />
            </div>
        </div>
    </div>
</div>
