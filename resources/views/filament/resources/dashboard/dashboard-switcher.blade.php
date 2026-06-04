{{-- Single root element wrapper for Livewire compliance --}}
<div>
    @php
        $user = auth()->user();
        $instituteRoles = \App\Filament\Resources\Dashboard\Pages\Dashboard::instituteRegistrationDashboardRoleCodes();
        $isInstituteRegistrationUser = $user && $user->hasAnyRole($instituteRoles);
    @endphp

    @if ($isInstituteRegistrationUser)
        @php
            $userRole = $this->getUserRole();
            $myCertStatus = $this->getMyCertificateStatusForNvqf();
            $instituteIsRecommended = $myCertStatus && in_array($myCertStatus['status'] ?? '', ['recommended', 'certificate_printed'], true);
            $showOldDashboardForInstituteUser = ($userRole === \App\Enums\RegistrationRoleCode::INST_REG_INST_USER->value && ! $instituteIsRecommended);
        @endphp
        @if ($showOldDashboardForInstituteUser)
            @include('filament.resources.dashboard.dashboard')
        @else
            @include('filament.resources.dashboard.registration-dashboard')
        @endif
    @elseif ($user && \App\Support\Hrms::isEssOnlyUser($user))
        @include('filament.resources.dashboard.hrms-ess-dashboard')
    @elseif ($user && \App\Support\Hrms::can($user))
        @include('filament.resources.dashboard.hrms-home')
    @else
        @include('filament.resources.dashboard.admin-home')
    @endif
</div>
