@php
    use App\Support\HrmsEss;

    $employee = HrmsEss::employeeForUser(auth()->user());
    $employeeId = $employee ? (int) $employee->id : null;
    $filterBounds = method_exists($this, 'getAppliedMasterFilterBounds') ? $this->getAppliedMasterFilterBounds() : null;
    $filterFrom = is_array($filterBounds) ? ($filterBounds[0] ?? null) : null;
    $filterTo = is_array($filterBounds) ? ($filterBounds[1] ?? null) : null;
    $essPayload = $employeeId
        ? HrmsEss::dashboardFilterPayload($employeeId, $filterFrom, $filterTo)
        : null;
    $attendanceMix = $essPayload['mix'] ?? [];
    $attendanceTrend = $essPayload['trend'] ?? [];
    $leaveBalances = $essPayload['leave'] ?? [];
    $recentLeave = $essPayload['recentLeave'] ?? [];
    $mixEmpty = $essPayload['mixEmpty'] ?? __('No attendance records in the last 30 days.');
    $trendEmpty = $essPayload['trendEmpty'] ?? __('No attendance trend data available.');
    $leaveUrl = \App\Filament\Resources\HrmsLeaveRequests\HrmsLeaveRequestResource::getUrl('index');
    $attendanceUrl = \App\Filament\Pages\MyHrmsAttendance::getUrl();
    $leaveRowPaletteOrder = [1, 2, 4, 3, 5, 6];
@endphp

@vite('resources/assets/scss/pages/nvqf-dashboard.scss')

<div class="fi-hrms-shell hrms-ui-ref hrms-ess-dashboard">
    <div class="main-content app-content hrms-ref-canvas">
        <div class="container-fluid px-3 px-md-4 pb-8 nvqf-dashboard nvqf-ref-ui" id="nvqf-dashboard-root">
            <div id="hrms-dashboard-wire-anchor" class="hidden" data-wire-id="{{ $this->getId() }}" aria-hidden="true"></div>
            <x-reusable-page-breadcrumb :current="__('Dashboard')" />

            @if(! $employee)
                <div class="box hrms-ref-panel border border-amber-200/90 bg-amber-50 rounded-xl p-4 text-amber-800">
                    {{ __('No active employee record is linked to this login. Re-run the employee demo seeder or contact HR.') }}
                </div>
            @else
                {{-- Attendance section --}}
                <div class="dashboard-section nvqf-ref-section" style="padding-top: 0; padding-bottom: 0; margin-bottom: 0.75rem;">
                    <div class="dashboard-section-header" style="margin-bottom: 0.75rem;">
                        <h3 class="dashboard-section-title font-semibold text-lg text-defaulttextcolor dark:text-defaulttextcolor/90 flex items-center gap-2 mb-0">
                            {{ __('Attendance') }}
                        </h3>
                    </div>
                    <div class="dashboard-section-content">
                        <div class="grid grid-cols-12 gap-x-6 gap-y-4 hrms-dashboard-charts-row items-stretch">
                            <x-hrms.ess-attendance-mix-chart
                                :mix="$attendanceMix"
                                :empty-message="$mixEmpty"
                                :action-url="$attendanceUrl"
                                :action-label="__('View All')"
                            />
                            <x-hrms.ess-attendance-trend-chart
                                :trend="$attendanceTrend"
                                :empty-message="$trendEmpty"
                                :action-url="$attendanceUrl"
                                :action-label="__('View All')"
                            />
                        </div>
                    </div>
                </div>

                {{-- Leave section --}}
                <div class="dashboard-section nvqf-ref-section" style="padding-top: 0; padding-bottom: 0; margin-bottom: 0.75rem;">
                    <div class="dashboard-section-header" style="margin-bottom: 0.75rem;">
                        <h3 class="dashboard-section-title font-semibold text-lg text-defaulttextcolor dark:text-defaulttextcolor/90 flex items-center gap-2 mb-0">
                            {{ __('Leave') }}
                        </h3>
                    </div>
                    <div class="dashboard-section-content space-y-4">
                        <div class="grid grid-cols-12 gap-x-6 gap-y-4 hrms-dashboard-charts-row items-stretch">
                            <x-hrms.ess-leave-balance-chart
                                :balances="$leaveBalances"
                                :action-url="$leaveUrl"
                                :action-label="__('View All')"
                            />
                        </div>

                        {{-- Same chrome as registry_sys Coming Assessments --}}
                        <div class="grid grid-cols-12 gap-x-6 mb-0 items-stretch nvqf-dashboard-apps-row">
                            <div class="col-span-12 flex flex-col min-h-0">
                                <div class="box overflow-hidden h-full flex flex-col min-h-0 mb-0">
                                    <div class="box-header justify-between shrink-0">
                                        <div class="box-title flex items-center gap-2">
                                            <i class="ti ti-calendar-event text-primary"></i>
                                            {{ __('Recent leave') }}
                                        </div>
                                        <a href="{{ $leaveUrl }}" class="ti-btn ti-btn-light btn-wave text-textmuted dark:text-textmuted/50 ti-btn-sm">
                                            {{ __('View All') }}<i class="ti ti-arrow-narrow-right ms-1"></i>
                                        </a>
                                    </div>
                                    <div class="box-body p-0 flex-1 flex flex-col min-h-0 overflow-auto" style="max-height: 390px;">
                                        <div class="table-responsive nvqf-dashboard-apps-scroll flex-1 min-h-0 overflow-y-auto overflow-x-auto">
                                            <table class="ti-custom-table w-full nvqf-ess-recent-leave-table">
                                                <thead class="sticky top-0 bg-white dark:bg-bodybg z-10">
                                                    <tr>
                                                        <th>{{ __('Type') }}</th>
                                                        <th class="whitespace-nowrap">{{ __('Dates') }}</th>
                                                        <th class="whitespace-nowrap text-end">{{ __('Days') }}</th>
                                                        <th class="whitespace-nowrap">{{ __('Status') }}</th>
                                                        <th class="whitespace-nowrap">{{ __('Recorded') }}</th>
                                                    </tr>
                                                </thead>
                                                <tbody id="hrms-ess-recent-leave-tbody">
                                                    @forelse($recentLeave as $req)
                                                        @php
                                                            $rowPaletteIdx = $leaveRowPaletteOrder[$loop->index % count($leaveRowPaletteOrder)];
                                                            $status = (string) ($req['status'] ?? 'approved');
                                                            $statusPalette = match ($status) {
                                                                'approved' => 3,
                                                                'pending' => 4,
                                                                'rejected' => 2,
                                                                'cancelled' => 5,
                                                                default => 1,
                                                            };
                                                        @endphp
                                                        <tr>
                                                            <td class="min-w-0 align-top">
                                                                <div class="flex items-start gap-2 min-w-0">
                                                                    <span class="nvqf-dashboard-row-icon-wrap shrink-0" data-palette-index="{{ $rowPaletteIdx }}" aria-hidden="true">
                                                                        <i class="ti ti-calendar-stats text-[1rem]"></i>
                                                                    </span>
                                                                    <span class="font-medium whitespace-normal break-words">{{ $req['typeName'] }}</span>
                                                                </div>
                                                            </td>
                                                            <td class="align-top whitespace-nowrap">
                                                                <span class="text-xs">{{ $req['dateRange'] ?? (($req['startDate'] ?? '—').' → '.($req['endDate'] ?? '—')) }}</span>
                                                            </td>
                                                            <td class="align-top whitespace-nowrap text-end">
                                                                <span class="text-xs">{{ $req['totalDays'] }}</span>
                                                            </td>
                                                            <td class="align-top whitespace-nowrap">
                                                                <span class="badge nvqf-status-badge text-xs" data-palette-index="{{ $statusPalette }}">
                                                                    {{ ucfirst(str_replace('_', ' ', $status)) }}
                                                                </span>
                                                            </td>
                                                            <td class="align-top whitespace-nowrap">
                                                                <span class="text-xs">{{ filled($req['recordedAt'] ?? null) ? $req['recordedAt'] : '—' }}</span>
                                                            </td>
                                                        </tr>
                                                    @empty
                                                        <tr>
                                                            <td colspan="5" class="text-center text-textmuted dark:text-textmuted/50 py-8">
                                                                {{ __('No records found') }}
                                                            </td>
                                                        </tr>
                                                    @endforelse
                                                </tbody>
                                            </table>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            @endif
        </div>
    </div>
</div>

@vite('resources/assets/js/hrms-dashboard-filter.js')
