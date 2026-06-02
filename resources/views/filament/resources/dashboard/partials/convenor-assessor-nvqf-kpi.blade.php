{{-- KPI + summary for Convenor/Assessor on registration NVQF shell (header + banner come from parent). --}}
@php
    $visitAssignedPage = 'App\\Filament\\Resources\\VisitAssigned\\Pages\\VisitAssigned';
    $visitsCompletedPage = 'App\\Filament\\Resources\\VisitAssigned\\Pages\\VisitsCompleted';
    $completedAssessmentsPage = 'App\\Filament\\Resources\\AssessorProfile\\Pages\\CompletedAssessments';
    $visitAssignedUrl = class_exists($visitAssignedPage) ? $visitAssignedPage::getUrl() : null;
    $visitsCompletedUrl = class_exists($visitsCompletedPage) ? $visitsCompletedPage::getUrl() : null;
    $completedAssessmentsUrl = class_exists($completedAssessmentsPage) ? $completedAssessmentsPage::getUrl() : null;
@endphp
@if($userRole === 'INST_REG_CONVENOR')
    <div class="grid grid-cols-12 gap-x-6 mb-6">
        <div class="xxl:col-span-6 xl:col-span-6 lg:col-span-6 col-span-12">
            <a href="{{ $visitAssignedUrl ?? '#' }}" class="text-decoration-none" @if($visitAssignedUrl === null) onclick="return false;" aria-disabled="true" @endif>
                <div class="box overflow-hidden main-content-card hover:shadow-xl transition-all duration-300 cursor-pointer group">
                    <div class="box-body">
                        <div class="flex items-start justify-between mb-2">
                            <div class="flex-auto">
                                <div class="flex items-center gap-1 mb-1">
                                    <span class="text-textmuted dark:text-textmuted/50 block">Active Visits</span>
                                </div>
                                <h4 class="font-medium mb-0 text-2xl">{{ number_format($visitStats['active_visits'] ?? 0) }}</h4>
                                <div class="text-xs text-textmuted dark:text-textmuted/50 mt-1">
                                    Visits pending completion
                                </div>
                            </div>
                            <div class="leading-none">
                                <span class="avatar avatar-md avatar-rounded bg-warning/10 group-hover:bg-warning/20 transition-colors">
                                    <i class="ti ti-calendar-check text-warning text-[1.5rem]"></i>
                                </span>
                            </div>
                        </div>
                        <div class="flex items-center justify-between mt-3 pt-3 border-t border-defaultborder dark:border-defaultborder/10">
                            <span class="text-textmuted dark:text-textmuted/50 text-[13px]">
                                Click to view details
                            </span>
                            <i class="ti ti-arrow-narrow-right text-warning text-lg group-hover:translate-x-1 transition-transform"></i>
                        </div>
                    </div>
                </div>
            </a>
        </div>

        <div class="xxl:col-span-6 xl:col-span-6 lg:col-span-6 col-span-12">
            <a href="{{ $visitsCompletedUrl ?? '#' }}" class="text-decoration-none" @if($visitsCompletedUrl === null) onclick="return false;" aria-disabled="true" @endif>
                <div class="box overflow-hidden main-content-card hover:shadow-xl transition-all duration-300 cursor-pointer group">
                    <div class="box-body">
                        <div class="flex items-start justify-between mb-2">
                            <div class="flex-auto">
                                <div class="flex items-center gap-1 mb-1">
                                    <span class="text-textmuted dark:text-textmuted/50 block">Completed Visits</span>
                                </div>
                                <h4 class="font-medium mb-0 text-2xl">{{ number_format($visitStats['completed_visits'] ?? 0) }}</h4>
                                <div class="text-xs text-textmuted dark:text-textmuted/50 mt-1">
                                    @php
                                        $totalVisits = ($visitStats['active_visits'] ?? 0) + ($visitStats['completed_visits'] ?? 0);
                                        $completionRate = $totalVisits > 0 ? round((($visitStats['completed_visits'] ?? 0) / $totalVisits) * 100, 1) : 0;
                                    @endphp
                                    @if($totalVisits > 0)
                                        {{ $completionRate }}% completion rate
                                    @else
                                        No visits assigned yet
                                    @endif
                                </div>
                            </div>
                            <div class="leading-none">
                                <span class="avatar avatar-md avatar-rounded bg-success/10 group-hover:bg-success/20 transition-colors">
                                    <i class="ti ti-check-circle text-success text-[1.5rem]"></i>
                                </span>
                            </div>
                        </div>
                        <div class="flex items-center justify-between mt-3 pt-3 border-t border-defaultborder dark:border-defaultborder/10">
                            <span class="text-textmuted dark:text-textmuted/50 text-[13px]">
                                Click to view details
                            </span>
                            <i class="ti ti-arrow-narrow-right text-success text-lg group-hover:translate-x-1 transition-transform"></i>
                        </div>
                    </div>
                </div>
            </a>
        </div>
    </div>

    <div class="grid grid-cols-12 gap-x-6 mb-6">
        <div class="col-span-12">
            <div class="box">
                <div class="box-header">
                    <div class="box-title">Visit Statistics Summary</div>
                </div>
                <div class="box-body">
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                        <div class="text-center p-4 bg-light dark:bg-bodybg rounded-md">
                            <div class="text-2xl font-semibold text-primary mb-1">
                                {{ number_format(($visitStats['active_visits'] ?? 0) + ($visitStats['completed_visits'] ?? 0)) }}
                            </div>
                            <div class="text-sm text-textmuted dark:text-textmuted/50">Total Visits</div>
                        </div>
                        <div class="text-center p-4 bg-light dark:bg-bodybg rounded-md">
                            <div class="text-2xl font-semibold text-warning mb-1">
                                {{ number_format($visitStats['active_visits'] ?? 0) }}
                            </div>
                            <div class="text-sm text-textmuted dark:text-textmuted/50">In Progress</div>
                        </div>
                        <div class="text-center p-4 bg-light dark:bg-bodybg rounded-md">
                            <div class="text-2xl font-semibold text-success mb-1">
                                {{ number_format($visitStats['completed_visits'] ?? 0) }}
                            </div>
                            <div class="text-sm text-textmuted dark:text-textmuted/50">Completed</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
@elseif($userRole === 'INST_REG_ASSESSOR')
    <div class="grid grid-cols-12 gap-x-6 mb-6">
        <div class="xxl:col-span-6 xl:col-span-6 lg:col-span-6 col-span-12">
            <a href="{{ $visitAssignedUrl ?? '#' }}" class="text-decoration-none" @if($visitAssignedUrl === null) onclick="return false;" aria-disabled="true" @endif>
                <div class="box overflow-hidden main-content-card hover:shadow-xl transition-all duration-300 cursor-pointer group">
                    <div class="box-body">
                        <div class="flex items-start justify-between mb-2">
                            <div class="flex-auto">
                                <div class="flex items-center gap-1 mb-1">
                                    <span class="text-textmuted dark:text-textmuted/50 block">Active Visits</span>
                                </div>
                                <h4 class="font-medium mb-0 text-2xl">{{ number_format($assessorVisitStats['active_visits'] ?? 0) }}</h4>
                                <div class="text-xs text-textmuted dark:text-textmuted/50 mt-1">
                                    Visits pending completion
                                </div>
                            </div>
                            <div class="leading-none">
                                <span class="avatar avatar-md avatar-rounded bg-info/10 group-hover:bg-info/20 transition-colors">
                                    <i class="ti ti-clipboard-list text-info text-[1.5rem]"></i>
                                </span>
                            </div>
                        </div>
                        <div class="flex items-center justify-between mt-3 pt-3 border-t border-defaultborder dark:border-defaultborder/10">
                            <span class="text-textmuted dark:text-textmuted/50 text-[13px]">
                                Click to view details
                            </span>
                            <i class="ti ti-arrow-narrow-right text-info text-lg group-hover:translate-x-1 transition-transform"></i>
                        </div>
                    </div>
                </div>
            </a>
        </div>

        <div class="xxl:col-span-6 xl:col-span-6 lg:col-span-6 col-span-12">
            <a href="{{ $completedAssessmentsUrl ?? '#' }}" class="text-decoration-none" @if($completedAssessmentsUrl === null) onclick="return false;" aria-disabled="true" @endif>
                <div class="box overflow-hidden main-content-card hover:shadow-xl transition-all duration-300 cursor-pointer group">
                    <div class="box-body">
                        <div class="flex items-start justify-between mb-2">
                            <div class="flex-auto">
                                <div class="flex items-center gap-1 mb-1">
                                    <span class="text-textmuted dark:text-textmuted/50 block">Completed Visits</span>
                                </div>
                                <h4 class="font-medium mb-0 text-2xl">{{ number_format($assessorVisitStats['completed_visits'] ?? 0) }}</h4>
                                <div class="text-xs text-textmuted dark:text-textmuted/50 mt-1">
                                    @php
                                        $totalVisits = ($assessorVisitStats['active_visits'] ?? 0) + ($assessorVisitStats['completed_visits'] ?? 0);
                                        $completionRate = $totalVisits > 0 ? round((($assessorVisitStats['completed_visits'] ?? 0) / $totalVisits) * 100, 1) : 0;
                                    @endphp
                                    @if($totalVisits > 0)
                                        {{ $completionRate }}% completion rate
                                    @else
                                        No visits assigned yet
                                    @endif
                                </div>
                            </div>
                            <div class="leading-none">
                                <span class="avatar avatar-md avatar-rounded bg-success/10 group-hover:bg-success/20 transition-colors">
                                    <i class="ti ti-check-circle text-success text-[1.5rem]"></i>
                                </span>
                            </div>
                        </div>
                        <div class="flex items-center justify-between mt-3 pt-3 border-t border-defaultborder dark:border-defaultborder/10">
                            <span class="text-textmuted dark:text-textmuted/50 text-[13px]">
                                Click to view details
                            </span>
                            <i class="ti ti-arrow-narrow-right text-success text-lg group-hover:translate-x-1 transition-transform"></i>
                        </div>
                    </div>
                </div>
            </a>
        </div>
    </div>

    <div class="grid grid-cols-12 gap-x-6 mb-6">
        <div class="col-span-12">
            <div class="box">
                <div class="box-header">
                    <div class="box-title">Visit Statistics Summary</div>
                </div>
                <div class="box-body">
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                        <div class="text-center p-4 bg-light dark:bg-bodybg rounded-md">
                            <div class="text-2xl font-semibold text-primary mb-1">
                                {{ number_format(($assessorVisitStats['active_visits'] ?? 0) + ($assessorVisitStats['completed_visits'] ?? 0)) }}
                            </div>
                            <div class="text-sm text-textmuted dark:text-textmuted/50">Total Visits</div>
                        </div>
                        <div class="text-center p-4 bg-light dark:bg-bodybg rounded-md">
                            <div class="text-2xl font-semibold text-info mb-1">
                                {{ number_format($assessorVisitStats['active_visits'] ?? 0) }}
                            </div>
                            <div class="text-sm text-textmuted dark:text-textmuted/50">In Progress</div>
                        </div>
                        <div class="text-center p-4 bg-light dark:bg-bodybg rounded-md">
                            <div class="text-2xl font-semibold text-success mb-1">
                                {{ number_format($assessorVisitStats['completed_visits'] ?? 0) }}
                            </div>
                            <div class="text-sm text-textmuted dark:text-textmuted/50">Completed</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endif
