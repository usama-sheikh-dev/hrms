{{-- HRMS dashboards: v2 (registration_sys admin replica) is default; ?v1 = legacy HRMS dashboard. --}}
<div>
    @php
        $user = auth()->user();
        $showLegacyHrmsDashboard = request()->has('v1');
    @endphp

    @if ($user && \App\Support\Hrms::isEssOnlyUser($user))
        @include('filament.resources.dashboard.hrms-ess-dashboard')
    @elseif ($user && \App\Support\Hrms::can($user))
        @if ($showLegacyHrmsDashboard)
            @include('filament.resources.dashboard.hrms-home-v1')
        @else
            @include('filament.resources.dashboard.hrms-home-v2', [
                'dashboardData' => $this->getDashboardShellData(),
                'keyMetrics' => $this->getKeyMetrics(),
                'registrationGeoData' => $this->getRegistrationGeoShellData(),
                'sanctionedStrengthDataset' => $this->getSanctionedStrengthDataset(),
                'dashboardSections' => $this->getDashboardSections(),
            ])
        @endif
    @else
        @include('filament.resources.dashboard.admin-home')
    @endif
</div>
