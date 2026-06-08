@php
    use App\Support\HrmsEss;

    $employee = HrmsEss::employeeForUser(auth()->user());
    $employeeId = $employee ? (int) $employee->id : null;
    $metrics = $employeeId ? HrmsEss::dashboardMetrics($employeeId) : [];
    $attendance = $employeeId ? HrmsEss::attendanceSummary($employeeId) : [];
    $balanceCards = $employeeId ? HrmsEss::leaveBalanceCards($employeeId) : [];
    $balanceYear = (int) now()->year;
    $recentLeave = $employeeId ? HrmsEss::recentLeaveRows($employeeId, 4) : [];
    $displayName = $employee ? trim($employee->firstName.' '.$employee->lastName) : (auth()->user()?->name ?? '');
    $designation = (string) ($employee?->designation?->name ?? __('Employee'));
    $leaveUrl = \App\Filament\Pages\MyHrmsLeave::getUrl();
    $attendanceUrl = \App\Filament\Pages\MyHrmsAttendance::getUrl();
    $trainingUrl = \App\Support\HrmsRouting::pageUrl(\App\Support\HrmsRouting::PAGE_MY_TRAININGS);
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
                <div class="box hrms-ess-welcome border border-slate-200/90 shadow-sm rounded-xl bg-white overflow-hidden mb-6">
                    <div class="box-body px-4 py-4 md:px-6 md:py-5 flex flex-col gap-4 md:flex-row md:items-center md:justify-between">
                        <div class="min-w-0">
                            <span class="inline-block rounded-full bg-primary/10 px-2.5 py-0.5 text-xs font-semibold text-primary mb-2">
                                {{ __('Employee self-service') }}
                            </span>
                            <h1 class="text-xl md:text-2xl font-semibold text-slate-800 mb-1">{{ __('Dashboard') }}</h1>
                            <p class="text-sm text-slate-600 mb-0">
                                {{ __('Welcome') }}, <strong>{{ $displayName }}</strong>
                                — {{ __('Employee') }} · {{ $designation }}
                            </p>
                            <p class="text-xs text-textmuted mt-2 mb-0">
                                {{ $employee->employeeCode }}
                                · <a href="{{ \App\Filament\Resources\Profiles\Pages\Profile::getUrl() }}" class="text-primary hover:underline">{{ __('My profile') }}</a>
                            </p>
                        </div>
                        <time class="text-sm text-textmuted shrink-0 tabular-nums" datetime="{{ now()->toDateString() }}">
                            {{ now()->format('l, F j, Y') }}
                        </time>
                    </div>
                </div>

                <div class="grid grid-cols-12 gap-4 mb-6">
                    <a href="{{ $leaveUrl }}" class="col-span-12 sm:col-span-4 hrms-ess-quick-link group">
                        <span class="hrms-ess-quick-link__icon bg-primary/10 text-primary"><i class="ri-calendar-check-line"></i></span>
                        <span class="hrms-ess-quick-link__body">
                            <span class="hrms-ess-quick-link__title">{{ __('Leave') }}</span>
                            <span class="hrms-ess-quick-link__hint">{{ __('Balances & records') }}</span>
                        </span>
                        <i class="ri-arrow-right-s-line hrms-ess-quick-link__arrow text-textmuted group-hover:text-primary"></i>
                    </a>
                    <a href="{{ $attendanceUrl }}" class="col-span-12 sm:col-span-4 hrms-ess-quick-link group">
                        <span class="hrms-ess-quick-link__icon bg-success/10 text-success"><i class="ri-time-line"></i></span>
                        <span class="hrms-ess-quick-link__body">
                            <span class="hrms-ess-quick-link__title">{{ __('Attendance') }}</span>
                            <span class="hrms-ess-quick-link__hint">{{ __('Check-in history') }}</span>
                        </span>
                        <i class="ri-arrow-right-s-line hrms-ess-quick-link__arrow text-textmuted group-hover:text-primary"></i>
                    </a>
                    <a href="{{ $trainingUrl }}" class="col-span-12 sm:col-span-4 hrms-ess-quick-link group">
                        <span class="hrms-ess-quick-link__icon bg-info/10 text-info"><i class="ri-graduation-cap-line"></i></span>
                        <span class="hrms-ess-quick-link__body">
                            <span class="hrms-ess-quick-link__title">{{ __('Training') }}</span>
                            <span class="hrms-ess-quick-link__hint">{{ __('Courses & nominations') }}</span>
                        </span>
                        <i class="ri-arrow-right-s-line hrms-ess-quick-link__arrow text-textmuted group-hover:text-primary"></i>
                    </a>
                </div>

                <div class="grid grid-cols-12 gap-6">
                    <x-hrms.metric-grid
                        :title="__('Leave')"
                        :subtitle="__('Recorded by HR')"
                        :show-icon="true"
                        class="col-span-12 mb-0"
                    >
                        <x-hrms.metric-card
                            :label="__('Leave records')"
                            :value="$metrics['leaveRecords'] ?? 0"
                            :subline="__('Approved on file')"
                            icon="ri-file-list-3-line"
                            :palette="1"
                        />
                        <x-hrms.metric-card
                            :label="__('On leave today')"
                            :value="$metrics['onLeaveToday'] ?? 0"
                            :subline="($metrics['onLeaveToday'] ?? 0) > 0 ? __('Active leave day') : __('Not on leave')"
                            icon="ri-suitcase-line"
                            :palette="2"
                        />
                    </x-hrms.metric-grid>

                    @if(count($balanceCards) > 0)
                        <x-hrms.metric-grid
                            :title="__('Leave balances')"
                            :subtitle="__('Year :year', ['year' => $balanceYear])"
                            :show-icon="false"
                            class="col-span-12 mb-0"
                        >
                            @foreach($balanceCards as $index => $card)
                                <x-hrms.metric-card
                                    :label="$card['label']"
                                    :value="$card['remaining']"
                                    :subline="__('days left')"
                                    :icon="$card['icon']"
                                    :palette="($index % 4) + 1"
                                />
                            @endforeach
                        </x-hrms.metric-grid>
                    @endif

                    <x-hrms.metric-grid
                        :title="__('Attendance')"
                        :subtitle="__('Last 30 days log')"
                        :show-icon="true"
                        class="col-span-12 mb-0"
                    >
                        <x-hrms.metric-card
                            :label="__('Today')"
                            :value="$attendance['today'] ?? '—'"
                            :subline="$attendance['todaySub'] ?? ''"
                            icon="ri-calendar-check-line"
                            :palette="1"
                            col-class="col-span-12 sm:col-span-6 xl:col-span-4"
                        />
                        <x-hrms.metric-card
                            :label="__('Last 7 days')"
                            :value="($attendance['rate7'] ?? 0).'%'"
                            :subline="$attendance['rate7Sub'] ?? ''"
                            icon="ri-bar-chart-grouped-line"
                            :palette="2"
                            col-class="col-span-12 sm:col-span-6 xl:col-span-4"
                        />
                        <x-hrms.metric-card
                            :label="__('Last 30 days')"
                            :value="($attendance['rate30'] ?? 0).'%'"
                            :subline="$attendance['rate30Sub'] ?? ''"
                            icon="ri-line-chart-line"
                            :palette="3"
                            col-class="col-span-12 sm:col-span-6 xl:col-span-4"
                        />
                    </x-hrms.metric-grid>

                    <x-hrms.metric-grid
                        :title="__('Training')"
                        :subtitle="__('Enrollments & nominations')"
                        :show-icon="true"
                        class="col-span-12 mb-0"
                    >
                        <x-hrms.metric-card
                            :label="__('Total')"
                            :value="$metrics['trainingTotal'] ?? 0"
                            :subline="__('Active enrollments')"
                            icon="ri-book-open-line"
                            :palette="1"
                        />
                        <x-hrms.metric-card
                            :label="__('Nominated')"
                            :value="$metrics['trainingNominated'] ?? 0"
                            icon="ri-send-plane-line"
                            :palette="4"
                        />
                        <x-hrms.metric-card
                            :label="__('Approved')"
                            :value="$metrics['trainingApproved'] ?? 0"
                            icon="ri-checkbox-circle-line"
                            :palette="2"
                        />
                        <x-hrms.metric-card
                            :label="__('Completed')"
                            :value="$metrics['trainingCompleted'] ?? 0"
                            icon="ri-award-line"
                            :palette="3"
                        />
                    </x-hrms.metric-grid>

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
