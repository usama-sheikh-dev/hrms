@php
    use App\Filament\Resources\Dashboard\Pages\Dashboard;
    use App\Filament\Resources\HrmsEmployees\HrmsEmployeeResource;
    use App\Models\HrmsEmployeeCharge;
    use App\Support\HrmsDeathCaseOptions;
    use App\Support\HrmsDisciplinaryPenalties;
    use App\Support\HrmsEmployeeTypeCatalog;
    use App\Support\HrmsHouseRequisitionOptions;
    use App\Support\HrmsMedicalReimbursementOptions;

    $paginator = $this->getTableRecords();
    $hasActiveFilters = (bool) ($hasActiveFilters ?? false);
    $showRegionalOffice = (bool) ($showRegionalOffice ?? false);
    $showSubOffice = (bool) ($showSubOffice ?? false);
    $canExport = (bool) ($canExport ?? false);
    $moduleTitle = $moduleTitle ?? __('Employee Records');
    $sharedColumns = $sharedColumns ?? $this->sharedColumns();
    $moduleColumns = $moduleColumns ?? $this->moduleColumns();
    $colspan = count($sharedColumns) + count($moduleColumns) + 1;
    $sortableShared = ['name' => 'fullName', 'empNumber' => 'empNumber', 'email' => 'email', 'designation' => 'designation', 'employeeType' => 'employeeType', 'wing' => 'wing', 'status' => 'status'];
    $filterWireTarget = 'searchInput,employmentTypeFilter,officeTypeFilter,orgRegionalOfficeFilter,orgSubOfficeFilter,designationFilter,payScaleFilter,orgHeadFilter,wingFilter,directorFilter,deputyDirectorFilter,assistantDirectorFilter,statusFilter,moduleDateFrom,moduleDateTo,moduleTextFilter,moduleSelectFilter,moduleSelectFilter2,moduleFlagFilter,moduleAmountMin,moduleAmountMax,tableRecordsPerPage,sortTableColumn,resetFilters,gotoPage,nextPage,previousPage';
@endphp

<div @class(array_merge(['fi-hrms-shell', 'hrms-ui-ref'], method_exists($this, 'getPageClasses') ? $this->getPageClasses() : []))>
    @include('filament.pages.hrms-reports.common-styles')

    <div class="main-content app-content">
        <div class="container-fluid">
            <div class="flex items-center justify-between page-header-breadcrumb flex-wrap gap-2 mb-2">
                <div>
                    <nav>
                        <ol class="breadcrumb mb-0">
                            <li class="breadcrumb-item">
                                <a href="{{ Dashboard::getUrl() }}">{{ __('Dashboard') }}</a>
                            </li>
                            <li class="breadcrumb-item">
                                <a href="{{ $hubUrl }}">{{ $hubLabel }}</a>
                            </li>
                            <li class="breadcrumb-item active" aria-current="page">{{ $moduleTitle }}</li>
                        </ol>
                    </nav>
                </div>
            </div>

            <div class="grid grid-cols-12 gap-6 -mt-0">
                <div class="col-span-12">
                    <div class="box">
                        @include('filament.pages.hrms-employee-records.partials.list-filters', [
                            'boxTitle' => $moduleTitle,
                            'employmentTypeOptions' => $this->showSharedProfileFilters() ? $this->employmentTypeOptions() : [],
                            'officeTypeOptions' => $this->officeTypeOptions(),
                            'regionalOfficeOptions' => $showRegionalOffice ? $this->orgRegionalOfficeOptions() : [],
                            'subOfficeOptions' => $showSubOffice ? $this->orgSubOfficeOptions() : [],
                            'designationOptions' => $this->showSharedProfileFilters() ? $this->designationOptions() : [],
                            'payScaleOptions' => ($this->showSharedProfileFilters() || $module === 'posting')
                                ? $this->payScaleOptions()
                                : [],
                            'statusOptions' => $this->showSharedProfileFilters() ? $this->statusOptions() : [],
                            'orgHeadOptions' => $this->showOrgHierarchyFilters() ? $this->orgHeadOptions() : [],
                            'wingOptions' => $this->showOrgHierarchyFilters() ? $this->wingOptions() : [],
                            'directorOptions' => $this->showOrgHierarchyFilters() ? $this->directorOptions() : [],
                            'deputyDirectorOptions' => $this->showOrgHierarchyFilters() ? $this->deputyDirectorOptions() : [],
                            'assistantDirectorOptions' => $this->showOrgHierarchyFilters() ? $this->assistantDirectorOptions() : [],
                            'showRegionalOffice' => $showRegionalOffice,
                            'showSubOffice' => $showSubOffice,
                            'showReset' => $hasActiveFilters,
                            'showExport' => $canExport,
                            'isExporting' => (bool) ($this->isExporting ?? false),
                            'regionalWireKey' => $showRegionalOffice ? 'on' : 'off',
                            'subWireKey' => ($showSubOffice ? 'on' : 'off').'-'.($this->orgRegionalOfficeFilter ?: 'none'),
                            'orgCascadeWireKey' => ($this->officeTypeFilter ?: 'all')
                                .'-'.($this->orgRegionalOfficeFilter ?: 'none')
                                .'-'.($this->orgSubOfficeFilter ?: 'none'),
                        ])

                        <div class="box-body" id="hrms-employee-records-list-box-body">
                            {{--
                              resetLoader: forced on filters-reset { immediate: true } from list-filter-reset mousedown
                              so the overlay appears even when Livewire has a queued/slow request.
                              Never set on page load — avoids the hydrate flash from commit-based Alpine.
                            --}}
                            <div
                                class="table-bordered overflow-auto relative min-h-[120px]"
                                x-data="{
                                    resetLoader: false,
                                    init() {
                                        Livewire.hook('commit', ({ component, succeed, fail }) => {
                                            if (component.id !== $wire.__instance.id) {
                                                return;
                                            }
                                            const done = () => { this.resetLoader = false; };
                                            succeed(done);
                                            fail(done);
                                        });
                                    },
                                }"
                                x-on:hrms-list-filter-reset-start.window="resetLoader = true"
                                x-on:er-force-table-loader.window="resetLoader = true"
                                x-on:filters-reset.window="if ($event.detail?.immediate) { resetLoader = true }"
                            >
                                <table class="ti-custom-table ti-striped-table ti-custom-table-hover hrms-employees-table">
                                    <thead class="bg-light dark:bg-bodybg border-b border-defaultborder dark:border-defaultborder/10">
                                        <tr>
                                            @foreach ($sharedColumns as $col)
                                                @php $sortKey = $sortableShared[$col['key']] ?? null; @endphp
                                                <th
                                                    @class([
                                                        'text-start !whitespace-nowrap',
                                                        'cursor-pointer select-none' => filled($sortKey),
                                                    ])
                                                    @if (filled($sortKey))
                                                        wire:click="sortTableColumn('{{ $sortKey }}')"
                                                    @endif
                                                >
                                                    <div class="flex items-center gap-2">
                                                        <span>{{ $col['label'] }}</span>
                                                        @if (filled($sortKey))
                                                            @if ($this->getSortDirection($sortKey) === 'asc')
                                                                <i class="ri-arrow-up-s-line text-primary"></i>
                                                            @elseif ($this->getSortDirection($sortKey) === 'desc')
                                                                <i class="ri-arrow-down-s-line text-primary"></i>
                                                            @else
                                                                <i class="ri-arrow-up-down-line text-gray-400"></i>
                                                            @endif
                                                        @endif
                                                    </div>
                                                </th>
                                            @endforeach
                                            @foreach ($moduleColumns as $col)
                                                <th class="text-start !whitespace-nowrap">{{ $col['label'] }}</th>
                                            @endforeach
                                            <th class="text-start !whitespace-nowrap">{{ __('Actions') }}</th>
                                        </tr>
                                    </thead>
                                    <tbody
                                        wire:key="hrms-employee-records-table-body-{{ $module }}"
                                        wire:loading.class="opacity-50"
                                        wire:target="{{ $filterWireTarget }}"
                                    >
                                        @forelse ($paginator as $record)
                                            @php
                                                $row = $this->rowDataForRecord($record);
                                                $shared = $row['shared'];
                                                $mod = $row['module'];
                                                $employee = $row['employee'];
                                                $recordId = $row['recordId'] ?? $record->getKey();
                                                $moduleUrl = $employee ? $this->moduleUrlForEmployee($employee) : null;
                                                $viewUrl = ($employee && HrmsEmployeeResource::canView($employee))
                                                    ? HrmsEmployeeResource::getUrl('view', ['record' => $employee])
                                                    : null;
                                                $openUrl = $moduleUrl ?: $viewUrl;
                                            @endphp
                                            <tr
                                                wire:key="er-row-{{ $module }}-{{ $employee?->id ?? 'x' }}-{{ $recordId }}"
                                                @class([
                                                    'hover:bg-gray-50 dark:hover:bg-gray-800/50',
                                                    'cursor-pointer' => filled($openUrl),
                                                ])
                                                @if (filled($openUrl))
                                                    role="link"
                                                    tabindex="0"
                                                    onclick="window.location.href = @js($openUrl)"
                                                    onkeydown="if (event.key === 'Enter' || event.key === ' ') { event.preventDefault(); window.location.href = @js($openUrl); }"
                                                @endif
                                            >
                                                @foreach ($sharedColumns as $col)
                                                    <td @class([
                                                        'text-start',
                                                        '!whitespace-normal break-words' => in_array($col['key'], ['email', 'designation', 'office', 'wing'], true),
                                                    ])>
                                                        @if ($col['key'] === 'name')
                                                            <div>{{ $shared['name'] }}</div>
                                                            @if (filled($shared['employeeCode'] ?? null))
                                                                <div class="font-mono text-xs text-slate-500 mt-0.5">{{ $shared['employeeCode'] }}</div>
                                                            @endif
                                                        @elseif ($col['key'] === 'employeeType')
                                                            @if (($shared['employeeType'] ?? '—') !== '—')
                                                                <span class="badge {{ HrmsEmployeeTypeCatalog::badgeClassForCode($shared['employeeTypeCode'] ?? null) }}">
                                                                    {{ $shared['employeeType'] }}
                                                                </span>
                                                            @else
                                                                —
                                                            @endif
                                                        @elseif ($col['key'] === 'status')
                                                            @if (($shared['statusActive'] ?? '0') === '1')
                                                                <span class="badge bg-success/10 text-success">{{ $shared['status'] }}</span>
                                                            @else
                                                                <span class="badge bg-secondary/10 text-secondary">{{ $shared['status'] }}</span>
                                                            @endif
                                                        @elseif ($col['key'] === 'empNumber')
                                                            <span class="font-mono text-sm">{{ $shared[$col['key']] ?? '—' }}</span>
                                                        @else
                                                            {{ $shared[$col['key']] ?? '—' }}
                                                        @endif
                                                    </td>
                                                @endforeach
                                                @foreach ($moduleColumns as $col)
                                                    <td @class([
                                                        'text-start',
                                                        '!whitespace-nowrap' => in_array($col['key'], ['chargeType', 'chargeStatus'], true),
                                                        '!whitespace-normal break-words max-w-[14rem]' => ! in_array($col['key'], ['chargeType', 'chargeStatus'], true),
                                                    ])>
                                                        @if (in_array($col['key'], ['postingCurrent', 'postingOps'], true))
                                                            @php $yn = (string) ($mod[$col['key']] ?? '—'); @endphp
                                                            @if ($yn === __('Yes'))
                                                                <span class="badge bg-success/10 text-success">{{ $yn }}</span>
                                                            @elseif ($yn === __('No'))
                                                                <span class="badge bg-danger/10 text-danger">{{ $yn }}</span>
                                                            @else
                                                                {{ $yn }}
                                                            @endif
                                                        @elseif ($col['key'] === 'postingType')
                                                            @if (($mod['postingType'] ?? '—') !== '—')
                                                                <span class="badge {{ HrmsEmployeeTypeCatalog::badgeClassForCode($mod['postingTypeCode'] ?? null) }}">
                                                                    {{ $mod['postingType'] }}
                                                                </span>
                                                            @else
                                                                —
                                                            @endif
                                                        @elseif ($col['key'] === 'discType')
                                                            @if (($mod['discType'] ?? '—') !== '—')
                                                                <span class="badge {{ HrmsDisciplinaryPenalties::badgeClassForType($mod['discType'] ?? null, $mod['discTypeId'] ?? null) }}">
                                                                    {{ $mod['discType'] }}
                                                                </span>
                                                            @else
                                                                —
                                                            @endif
                                                        @elseif ($col['key'] === 'medNature')
                                                            @if (($mod['medNature'] ?? '—') !== '—')
                                                                <span class="badge {{ HrmsMedicalReimbursementOptions::badgeClassForNature($mod['medNatureCode'] ?? null) }}">
                                                                    {{ $mod['medNature'] }}
                                                                </span>
                                                            @else
                                                                —
                                                            @endif
                                                        @elseif ($col['key'] === 'houseType')
                                                            @if (($mod['houseType'] ?? '—') !== '—')
                                                                <span class="badge {{ HrmsHouseRequisitionOptions::badgeClassForAccommodationType($mod['houseTypeCode'] ?? null) }}">
                                                                    {{ $mod['houseType'] }}
                                                                </span>
                                                            @else
                                                                —
                                                            @endif
                                                        @elseif ($col['key'] === 'houseHiringType')
                                                            @if (($mod['houseHiringType'] ?? '—') !== '—')
                                                                <span class="badge {{ HrmsHouseRequisitionOptions::badgeClassForHiringType($mod['houseHiringTypeCode'] ?? null) }}">
                                                                    {{ $mod['houseHiringType'] }}
                                                                </span>
                                                            @else
                                                                —
                                                            @endif
                                                        @elseif ($col['key'] === 'houseAllottedBy')
                                                            @if (($mod['houseAllottedBy'] ?? '—') !== '—')
                                                                <span class="badge {{ HrmsHouseRequisitionOptions::badgeClassForAllottedBy($mod['houseAllottedByCode'] ?? null) }}">
                                                                    {{ $mod['houseAllottedBy'] }}
                                                                </span>
                                                            @else
                                                                —
                                                            @endif
                                                        @elseif ($col['key'] === 'deathPlace')
                                                            @if (($mod['deathPlace'] ?? '—') !== '—')
                                                                <span class="badge {{ HrmsDeathCaseOptions::badgeClassForPlace($mod['deathPlace'] ?? null) }}">
                                                                    {{ $mod['deathPlace'] }}
                                                                </span>
                                                            @else
                                                                —
                                                            @endif
                                                        @elseif ($col['key'] === 'deathCause')
                                                            @if (($mod['deathCause'] ?? '—') !== '—')
                                                                <span class="badge {{ HrmsDeathCaseOptions::badgeClassForCause($mod['deathCause'] ?? null, $mod['deathCauseId'] ?? null) }}">
                                                                    {{ $mod['deathCause'] }}
                                                                </span>
                                                            @else
                                                                —
                                                            @endif
                                                        @elseif ($col['key'] === 'deathDoc')
                                                            @if (($mod['deathDoc'] ?? '—') !== '—')
                                                                <span class="badge {{ HrmsDeathCaseOptions::badgeClassForDocument($mod['deathDoc'] ?? null) }}">
                                                                    {{ $mod['deathDoc'] }}
                                                                </span>
                                                            @else
                                                                —
                                                            @endif
                                                        @elseif ($col['key'] === 'chargeType')
                                                            @if (($mod['chargeType'] ?? '—') !== '—')
                                                                <span class="badge whitespace-nowrap {{ HrmsEmployeeCharge::badgeClassForType($mod['chargeType'] ?? null, $mod['chargeTypeId'] ?? null) }}">
                                                                    {{ $mod['chargeType'] }}
                                                                </span>
                                                            @else
                                                                —
                                                            @endif
                                                        @elseif ($col['key'] === 'chargeStatus')
                                                            @if (($mod['chargeStatus'] ?? '—') !== '—')
                                                                <span class="badge whitespace-nowrap {{ HrmsEmployeeCharge::badgeClassForStatus($mod['chargeStatusCode'] ?? $mod['chargeStatus'] ?? null) }}">
                                                                    {{ $mod['chargeStatus'] }}
                                                                </span>
                                                            @else
                                                                —
                                                            @endif
                                                        @else
                                                            {{ $mod[$col['key']] ?? '—' }}
                                                        @endif
                                                    </td>
                                                @endforeach
                                                <td @if (filled($openUrl)) onclick="event.stopPropagation()" @endif>
                                                    @if ($employee)
                                                        <x-hrms.table-row-actions
                                                            :dropdown-id="'dropdownEr'.$module.$employee->id.'-'.$recordId"
                                                            wire-key="er-dd-{{ $module }}-{{ $employee->id }}-{{ $recordId }}"
                                                            :label="__('Actions')"
                                                        >
                                                            @if ($moduleUrl)
                                                                <li>
                                                                    <a href="{{ $moduleUrl }}" class="ti-dropdown-item">
                                                                        <i class="ri-folder-open-line me-2"></i>{{ __('Open :title', ['title' => $moduleTitle]) }}
                                                                    </a>
                                                                </li>
                                                            @endif
                                                            @if ($viewUrl)
                                                                <li>
                                                                    <a href="{{ $viewUrl }}" class="ti-dropdown-item">
                                                                        <i class="ri-eye-line me-2"></i>{{ __('View employee') }}
                                                                    </a>
                                                                </li>
                                                            @endif
                                                        </x-hrms.table-row-actions>
                                                    @endif
                                                </td>
                                            </tr>
                                        @empty
                                            <tr>
                                                <td colspan="{{ $colspan }}" class="text-center py-8">
                                                    <p class="text-muted mb-0">
                                                        {{ __('No :title records yet.', ['title' => $moduleTitle]) }}
                                                    </p>
                                                </td>
                                            </tr>
                                        @endforelse
                                    </tbody>
                                </table>

                                {{-- Filter/pagination loading — same as SS --}}
                                <div
                                    wire:loading.flex
                                    wire:target="{{ $filterWireTarget }}"
                                    class="absolute inset-0 items-center justify-center bg-white/70 dark:bg-black/65 backdrop-blur-md z-30"
                                >
                                    <div class="flex items-center gap-2 rounded-md bg-white dark:bg-bodybg px-4 py-2 shadow-lg border border-defaultborder dark:border-defaultborder/20 text-primary">
                                        <i class="ri-loader-4-line animate-spin text-[1.05rem]"></i>
                                        <span class="text-sm font-semibold">{{ __('Loading table...') }}</span>
                                    </div>
                                </div>

                                {{-- Reset-only overlay: separate from wire:loading so Livewire cannot block mousedown show --}}
                                <div
                                    x-show="resetLoader"
                                    x-cloak
                                    class="absolute inset-0 flex items-center justify-center bg-white/70 dark:bg-black/65 backdrop-blur-md z-40"
                                    style="display: none;"
                                >
                                    <div class="flex items-center gap-2 rounded-md bg-white dark:bg-bodybg px-4 py-2 shadow-lg border border-defaultborder dark:border-defaultborder/20 text-primary">
                                        <i class="ri-loader-4-line animate-spin text-[1.05rem]"></i>
                                        <span class="text-sm font-semibold">{{ __('Loading table...') }}</span>
                                    </div>
                                </div>
                            </div>

                            <x-table-pagination
                                :paginator="$paginator"
                                recordsPerPageModel="tableRecordsPerPage"
                            />
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <x-hrms.flatpickr-date-init />
    @include('filament.resources.hrms.partials.livewire-page-tail')
</div>
