{{-- HRMS dashboard only (institute registration dashboards removed). --}}
<div>
    @php
        $user = auth()->user();
    @endphp

    @if ($user && \App\Support\Hrms::isEssOnlyUser($user))
        @include('filament.resources.dashboard.hrms-ess-dashboard')
    @elseif ($user && \App\Support\Hrms::can($user))
        @include('filament.resources.dashboard.hrms-home')
    @else
        @include('filament.resources.dashboard.admin-home')
    @endif
</div>
