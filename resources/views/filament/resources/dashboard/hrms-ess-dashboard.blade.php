@php
    use App\Support\HrmsEss;

    $employee = HrmsEss::employeeForUser(auth()->user());
    $employeeId = $employee ? (int) $employee->id : null;
    $metrics = $employeeId ? HrmsEss::dashboardMetrics($employeeId) : [];
    $attendance = $employeeId ? HrmsEss::attendanceSummary($employeeId) : [];
    $balanceCards = $employeeId ? HrmsEss::leaveBalanceCards($employeeId) : [];
    $recentLeave = $employeeId ? HrmsEss::recentLeaveRows($employeeId, 4) : [];
    $leaveUrl = \App\Filament\Pages\MyHrmsLeave::getUrl();
    $recordCounts = $employeeId ? HrmsEss::employeeRecordCounts($employeeId) : ['serviceRecords' => 0, 'trainingRecords' => 0];
    $myRecordsUrl = \App\Filament\Resources\Profiles\Pages\Profile::recordsTabUrl();
@endphp

<div class="fi-hrms-shell hrms-ui-ref hrms-ess-dashboard">
    <div class="main-content app-content hrms-ref-canvas">
        <div class="container-fluid px-3 px-md-4 pb-8">
            <x-reusable-page-breadcrumb :current="__('Dashboard')" class="mb-4 pt-1" />

            @if(! $employee)
                <div class="box hrms-ref-panel border border-amber-200/90 bg-amber-50 rounded-xl p-4 text-amber-800">
                    {{ __('No active employee record is linked to this login. Re-run the employee demo seeder or contact HR.') }}
                </div>
            @else
                @php
                    $balanceTones = ['leave', 'present', 'neutral', 'late'];
                @endphp

                <x-hrms.metric-grid :title="__('Leave')" variant="ref">
                    <x-hrms.metric-card
                        :label="__('Leave records')"
                        :value="$metrics['leaveRecords'] ?? 0"
                        :subline="__('Just Approved')"
                        icon="ri-file-list-3-line"
                        tone="leave"
                        colClass="col-span-12 sm:col-span-6"
                    />
                    <x-hrms.metric-card
                        :label="__('On leave today')"
                        :value="$metrics['onLeaveToday'] ?? 0"
                        :subline="($metrics['onLeaveToday'] ?? 0) > 0 ? __('Active leave day') : __('Not on leave')"
                        icon="ri-suitcase-line"
                        tone="leave"
                        colClass="col-span-12 sm:col-span-6"
                    />
                </x-hrms.metric-grid>

                @if(count($balanceCards) > 0)
                    <x-hrms.metric-grid :title="__('Leave balances')" variant="ref">
                        @foreach($balanceCards as $index => $card)
                            <x-hrms.metric-card
                                :label="$card['label']"
                                :value="$card['remaining']"
                                :subline="__('days')"
                                :icon="$card['icon']"
                                :tone="$balanceTones[$index % count($balanceTones)]"
                                colClass="col-span-12 sm:col-span-6 xl:col-span-3"
                            />
                        @endforeach
                    </x-hrms.metric-grid>
                @endif

                <x-hrms.metric-grid :title="__('Attendance')" variant="ref">
                    <x-hrms.metric-card
                        :label="__('Today')"
                        :value="$attendance['today'] ?? '—'"
                        :subline="$attendance['todaySub'] ?? ''"
                        icon="ri-calendar-check-line"
                        tone="present"
                        colClass="col-span-12 sm:col-span-6 xl:col-span-4"
                    />
                    <x-hrms.metric-card
                        :label="__('Last 7 days')"
                        :value="($attendance['rate7'] ?? 0).'%'"
                        :subline="$attendance['rate7Sub'] ?? ''"
                        icon="ri-bar-chart-grouped-line"
                        tone="neutral"
                        colClass="col-span-12 sm:col-span-6 xl:col-span-4"
                    />
                    <x-hrms.metric-card
                        :label="__('Last 30 days')"
                        :value="($attendance['rate30'] ?? 0).'%'"
                        :subline="$attendance['rate30Sub'] ?? ''"
                        icon="ri-line-chart-line"
                        tone="neutral"
                        colClass="col-span-12 sm:col-span-6 xl:col-span-4"
                    />
                </x-hrms.metric-grid>

                <x-hrms.metric-grid :title="__('Training')" variant="ref">
                    <x-hrms.metric-card
                        :label="__('Total')"
                        :value="$metrics['trainingTotal'] ?? 0"
                        :subline="__('Active enrollments')"
                        icon="ri-book-open-line"
                        tone="neutral"
                        colClass="col-span-12 sm:col-span-6 xl:col-span-3"
                    />
                    <x-hrms.metric-card
                        :label="__('Nominated')"
                        :value="$metrics['trainingNominated'] ?? 0"
                        icon="ri-send-plane-line"
                        tone="late"
                        colClass="col-span-12 sm:col-span-6 xl:col-span-3"
                    />
                    <x-hrms.metric-card
                        :label="__('Approved')"
                        :value="$metrics['trainingApproved'] ?? 0"
                        icon="ri-checkbox-circle-line"
                        tone="present"
                        colClass="col-span-12 sm:col-span-6 xl:col-span-3"
                    />
                    <x-hrms.metric-card
                        :label="__('Completed')"
                        :value="$metrics['trainingCompleted'] ?? 0"
                        icon="ri-award-line"
                        tone="present"
                        colClass="col-span-12 sm:col-span-6 xl:col-span-3"
                    />
                </x-hrms.metric-grid>

                <div class="grid grid-cols-12 gap-6">
                    <x-hrms.list-data-panel :title="__('My service & training records')" class="col-span-12">
                        <x-slot name="filters">
                            <a href="{{ $myRecordsUrl }}" class="ti-btn ti-btn-sm ti-btn-primary btn-wave shrink-0">
                                <span class="font-semibold me-1" aria-hidden="true">+</span>{{ __('Manage records') }}
                            </a>
                        </x-slot>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 p-1">
                            <div class="rounded-lg border border-slate-200 bg-slate-50/80 px-4 py-3">
                                <p class="text-xs font-medium text-slate-500 uppercase tracking-wide mb-1">{{ __('Service records') }}</p>
                                <p class="text-2xl font-semibold text-slate-800 tabular-nums mb-0">{{ $recordCounts['serviceRecords'] ?? 0 }}</p>
                            </div>
                            <div class="rounded-lg border border-slate-200 bg-slate-50/80 px-4 py-3">
                                <p class="text-xs font-medium text-slate-500 uppercase tracking-wide mb-1">{{ __('Training records') }}</p>
                                <p class="text-2xl font-semibold text-slate-800 tabular-nums mb-0">{{ $recordCounts['trainingRecords'] ?? 0 }}</p>
                            </div>
                        </div>
                        <p class="text-sm text-textmuted mt-4 mb-0 px-1">
                            {{ __('Add or update your service history and training from your profile. HR can also maintain these when creating or editing your employee record.') }}
                        </p>
                    </x-hrms.list-data-panel>

                    <x-hrms.list-data-panel :title="__('Recent leave')" class="col-span-12">
                        <x-slot name="filters">
                            <a href="{{ $leaveUrl }}" class="ti-btn ti-btn-sm ti-btn-secondary btn-wave shrink-0">
                                <i class="ri-arrow-right-line me-1"></i>{{ __('View all leave') }}
                            </a>
                        </x-slot>
                        <table class="ti-custom-table ti-striped-table ti-custom-table-hover mb-0 w-full">
                            <thead class="bg-light dark:bg-bodybg border-b border-defaultborder dark:border-defaultborder/10">
                                <tr>
                                    <th class="text-start text-defaulttextcolor dark:text-defaulttextcolor/80">{{ __('Type') }}</th>
                                    <th class="text-start text-defaulttextcolor dark:text-defaulttextcolor/80">{{ __('Dates') }}</th>
                                    <th class="text-end text-defaulttextcolor dark:text-defaulttextcolor/80">{{ __('Days') }}</th>
                                    <th class="text-start text-defaulttextcolor dark:text-defaulttextcolor/80">{{ __('Status') }}</th>
                                    <th class="text-start text-defaulttextcolor dark:text-defaulttextcolor/80">{{ __('Recorded') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($recentLeave as $req)
                                    <tr class="hover:bg-gray-50 dark:hover:bg-gray-800/50">
                                        <td class="font-medium">{{ $req['typeName'] }}</td>
                                        <td class="text-sm">{{ $req['startDate'] }} → {{ $req['endDate'] }}</td>
                                        <td class="text-end text-sm tabular-nums">{{ $req['totalDays'] }}</td>
                                        <td>
                                            <x-hrms.status-badge :status="$req['status'] ?? 'approved'" domain="leave" />
                                        </td>
                                        <td class="text-sm text-textmuted">{{ $req['recordedAt'] ?? '—' }}</td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="5" class="text-center py-4">
                                            <p class="text-muted mb-0">{{ __('No leave records yet.') }}</p>
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </x-hrms.list-data-panel>
                </div>
            @endif
        </div>
    </div>
</div>
