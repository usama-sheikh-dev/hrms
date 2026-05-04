{{-- Single root element wrapper for Livewire compliance --}}
{{-- /admin/dashboard and /admin/dashboard?v2 both use the same view selection (legacy ?v2 no longer switches to NVQS-only layout). --}}
{{-- registration/dashboard redirects to /admin/dashboard so both URLs show the same registration dashboard. --}}
<div>
    @php
        $userRole = $this->getUserRole();
        // Institute user: show legacy progress dashboard only when institute is NOT recommended/certificate_printed
        $myCertStatus = $this->getMyCertificateStatusForNvqf();
        $instituteIsRecommended = $myCertStatus && in_array($myCertStatus['status'] ?? '', ['recommended', 'certificate_printed'], true);
        $showOldDashboardForInstituteUser = ($userRole === 'INST_REG_INST_USER' && !$instituteIsRecommended);
    @endphp
    
    @if($showOldDashboardForInstituteUser)
        @include('filament.resources.dashboard.dashboard')
    @else
        @include('filament.resources.dashboard.registration-dashboard')
    @endif
</div>

