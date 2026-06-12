@php
    $user = auth()->user();
    $employee = $user
        ? \App\Models\HrmsEmployee::query()
            ->where('userId', (int) $user->getAuthIdentifier())
            ->where('isActive', true)
            ->with('designation')
            ->first()
        : null;
    $designationName = (string) ($employee?->designation?->name ?? __('Employee'));
    $displayName = $employee
        ? trim($employee->firstName.' '.$employee->lastName)
        : (string) ($user?->name ?? '');
    $canMyLeave = $user
        && \App\Support\Hrms::can($user, 'HRMS_LEAVE', 'read')
        && \App\Support\HrmsLeaveAccess::authEmployeeId($user) !== null;
    $myLeaveUrl = $canMyLeave ? \App\Filament\Pages\MyHrmsLeave::getUrl() : null;
    $myRecordsUrl = $employee
        ? \App\Filament\Resources\Profiles\Pages\Profile::recordsTabUrl()
        : null;
@endphp

<div class="fi-hrms-shell hrms-ui-ref hrms-employee-ess-home">
    <div class="main-content app-content hrms-ref-canvas">
        <div class="container-fluid px-3 px-md-4 pb-8">
            <div class="box border border-slate-200/90 shadow-sm rounded-xl bg-white overflow-hidden max-w-3xl">
                <div class="box-header border-b border-slate-100 bg-gradient-to-b from-[#f8fbff] to-white px-4 py-4 md:px-6">
                    <span class="inline-block rounded-full bg-primary/10 px-2.5 py-0.5 text-xs font-semibold text-primary mb-2">
                        {{ __('Employee self-service') }}
                    </span>
                    <h1 class="box-title mb-1 text-slate-800 font-semibold text-lg">{{ __('Dashboard') }}</h1>
                    <p class="text-sm text-slate-600 mb-0">
                        {{ __('Welcome') }},
                        <strong>{{ $displayName !== '' ? $displayName : $user?->username }}</strong>
                        — {{ $designationName }}.
                    </p>
                </div>
                <div class="box-body px-4 py-5 md:px-6 md:py-6">
                    <ul class="list-unstyled mb-0">
                        @if($canMyLeave)
                            <li class="mb-3">
                                <a href="{{ $myLeaveUrl }}" class="flex items-center justify-between gap-3 rounded-lg border border-slate-200 px-4 py-3 text-slate-800 hover:bg-slate-50 transition-colors">
                                    <span class="font-medium">{{ __('My leave') }}</span>
                                    <span class="text-slate-400 text-sm" aria-hidden="true">→</span>
                                </a>
                            </li>
                        @endif
                        <li class="mb-3">
                            <a href="{{ \App\Filament\Resources\Profiles\Pages\Profile::getUrl() }}" class="flex items-center justify-between gap-3 rounded-lg border border-slate-200 px-4 py-3 text-slate-800 hover:bg-slate-50 transition-colors">
                                <span class="font-medium">{{ __('My profile') }}</span>
                                <span class="text-slate-400 text-sm" aria-hidden="true">→</span>
                            </a>
                        </li>
                        @if($myRecordsUrl)
                            <li class="mb-3">
                                <a href="{{ $myRecordsUrl }}" class="flex items-center justify-between gap-3 rounded-lg border border-slate-200 px-4 py-3 text-slate-800 hover:bg-slate-50 transition-colors">
                                    <span class="font-medium">{{ __('My service & training records') }}</span>
                                    <span class="text-slate-400 text-sm" aria-hidden="true">→</span>
                                </a>
                            </li>
                        @endif
                        <li>
                            <a href="{{ \App\Filament\Resources\ChangePassword\Pages\ChangePassword::getUrl() }}" class="flex items-center justify-between gap-3 rounded-lg border border-slate-200 px-4 py-3 text-slate-800 hover:bg-slate-50 transition-colors">
                                <span class="font-medium">{{ __('Change password') }}</span>
                                <span class="text-slate-400 text-sm" aria-hidden="true">→</span>
                            </a>
                        </li>
                    </ul>
                    @if(! $employee)
                        <p class="mt-4 mb-0 text-sm text-amber-700 rounded-lg border border-amber-200 bg-amber-50 px-3 py-2">
                            {{ __('No active employee record is linked to this login. Contact HR or re-run the demo employee seeder.') }}
                        </p>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>
