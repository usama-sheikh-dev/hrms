{{-- Sanctioned strengths list — report-style filters + occupancy summary --}}
@php
    use App\Filament\Resources\HrmsSanctionedStrengths\HrmsSanctionedStrengthResource;

    $paginator = $this->getTableRecords();
    $resource = HrmsSanctionedStrengthResource::class;
    $isContractType = (bool) ($isContractType ?? false);
    $isRegularType = (bool) ($isRegularType ?? false);
    $occupancyMap = $this->occupancyMapForRecords($paginator->getCollection());
    $occupancyColCount = $isRegularType ? 4 : 2;
    $baseColspan = ($isContractType ? 6 : 5) + $occupancyColCount - (empty($showActionsColumn) ? 1 : 0);
    $hasActiveFilters = (bool) ($hasActiveFilters ?? false);
    $summary = $listSummary ?? [
        'sanctioned' => 0,
        'filled' => 0,
        'vacant' => 0,
        'fillRate' => 0.0,
    ];
    $filterWireTarget = 'searchInput,postFilters,postFilter,bpsFilters,bpsFilter,occupancyFilter,projectFilter,tableRecordsPerPage,sortTableColumn,resetFilters,gotoPage,nextPage,previousPage,deleteSanctionedStrength,activateSanctionedStrength';

    $ssSummaryCards = [
        [
            'key' => 'sanctioned',
            'label' => __('Sanctioned'),
            'value' => number_format((int) ($summary['sanctioned'] ?? 0)),
            'icon' => 'ri-building-4-line',
            'tone' => 'slate',
            'hint' => __('Approved posts'),
        ],
        [
            'key' => 'filled',
            'label' => __('Filled'),
            'value' => number_format((int) ($summary['filled'] ?? 0)),
            'icon' => 'ri-user-follow-line',
            'tone' => 'success',
            'hint' => __('Posts occupied'),
        ],
        [
            'key' => 'vacant',
            'label' => __('Vacant'),
            'value' => number_format((int) ($summary['vacant'] ?? 0)),
            'icon' => 'ri-user-unfollow-line',
            'tone' => 'warning',
            'hint' => __('Posts available'),
        ],
        [
            'key' => 'fillRate',
            'label' => __('Fill rate'),
            'value' => number_format((float) ($summary['fillRate'] ?? 0), 1).'%',
            'icon' => 'ri-pie-chart-2-line',
            'tone' => 'primary',
            'hint' => __('Filled ÷ sanctioned'),
        ],
    ];
@endphp

<div class="hrms-ui-ref">
    <div class="main-content app-content">
        <div class="container-fluid">
            <div class="flex items-center justify-between page-header-breadcrumb flex-wrap gap-2 mb-2">
                <div>
                    <nav>
                        <ol class="breadcrumb mb-0">
                            <li class="breadcrumb-item"><a href="{{ route('filament.admin.pages.dashboard') }}">Dashboard</a></li>
                            <li class="breadcrumb-item">
                                <a href="{{ $hubUrl ?? HrmsSanctionedStrengthResource::getUrl('index') }}">{{ $breadcrumbLabel }}</a>
                            </li>
                            <li class="breadcrumb-item active" aria-current="page">
                                {{ $filteredTypeLabel ?? __('All types') }}
                            </li>
                        </ol>
                    </nav>
                </div>
                <div class="btn-list">
                    <a
                        href="{{ HrmsSanctionedStrengthResource::seatDistributionUrlForEmployeeType($this->employeeTypeFilter ?? null) }}"
                        class="ti-btn ti-btn-outline-primary btn-wave waves-effect waves-light"
                    >
                        <i class="ri-table-line me-1"></i>{{ __('View Seat distribution') }}
                    </a>
                    @if (filled($createUrl ?? null))
                        <a href="{{ $createUrl }}" class="ti-btn ti-btn-primary !border-0 btn-wave">
                            <i class="ri-add-line me-1"></i>{{ $createLabel }}
                        </a>
                    @endif
                </div>
            </div>

            <x-alert
                :type="$this->alertType ?? ''"
                :message="$this->alertMessage ?? ''"
                :dismissible="true"
                :autoDismiss="true"
            />

            <div class="grid grid-cols-12 gap-6 -mt-0">
                <div class="col-span-12">
                    <div class="box">
                        @include('filament.pages.hrms-reports.partials.sanctioned-strength-list-filters', [
                            'boxTitle' => $boxTitle,
                            'employeeTypeOptions' => [],
                            'officeTypeOptions' => [],
                            'regionalOfficeOptions' => [],
                            'subOfficeOptions' => [],
                            'postOptions' => $this->postOptions(),
                            'bpsOptions' => $this->bpsOptions(),
                            'quotaOptions' => [],
                            'occupancyOptions' => $this->occupancyOptions(),
                            'projectOptions' => $isContractType ? $this->projectFilterOptions() : [],
                            'showProjectFilter' => $isContractType,
                            'showQuotaFilter' => false,
                            'showEmployeeTypeFilter' => false,
                            'showOfficeHierarchyRow' => false,
                            'showRegionalOffice' => false,
                            'showSubOffice' => false,
                            'showReset' => $hasActiveFilters,
                            'isExporting' => (bool) ($this->isExporting ?? false),
                        ])

                        <div class="box-body" id="hrms-sanctioned-strengths-list-box-body">
                            <div
                                class="hrms-ss-summary-cards mb-5"
                                role="group"
                                aria-label="{{ __('Sanctioned strength summary') }}"
                                wire:loading.class="opacity-60"
                                wire:target="{{ $filterWireTarget }}"
                            >
                                @foreach ($ssSummaryCards as $card)
                                    <div class="hrms-ss-summary-card hrms-ss-summary-card--{{ $card['tone'] }}">
                                        <div class="hrms-ss-summary-card__icon" aria-hidden="true">
                                            <i class="{{ $card['icon'] }}"></i>
                                        </div>
                                        <div class="hrms-ss-summary-card__body">
                                            <span class="hrms-ss-summary-card__label">{{ $card['label'] }}</span>
                                            <span class="hrms-ss-summary-card__value">{{ $card['value'] }}</span>
                                            <span class="hrms-ss-summary-card__hint">{{ $card['hint'] }}</span>
                                        </div>
                                    </div>
                                @endforeach
                            </div>

                            <div class="table-bordered overflow-auto relative min-h-[120px]">
                                <table class="ti-custom-table ti-striped-table ti-custom-table-hover">
                                    <thead class="bg-light dark:bg-bodybg border-b border-defaultborder dark:border-defaultborder/10">
                                        <tr>
                                            <th class="text-start cursor-pointer select-none" wire:click="sortTableColumn('postName')">
                                                <div class="flex items-center gap-2">
                                                    <span>{{ __('Designation') }}</span>
                                                    @if ($this->getSortDirection('postName') === 'asc')
                                                        <i class="ri-arrow-up-s-line text-primary"></i>
                                                    @elseif ($this->getSortDirection('postName') === 'desc')
                                                        <i class="ri-arrow-down-s-line text-primary"></i>
                                                    @else
                                                        <i class="ri-arrow-up-down-line text-gray-400"></i>
                                                    @endif
                                                </div>
                                            </th>
                                            @if ($isContractType)
                                                <th class="text-start cursor-pointer select-none" wire:click="sortTableColumn('project')">
                                                    <div class="flex items-center gap-2">
                                                        <span>{{ __('Project') }}</span>
                                                        @if ($this->getSortDirection('project') === 'asc')
                                                            <i class="ri-arrow-up-s-line text-primary"></i>
                                                        @elseif ($this->getSortDirection('project') === 'desc')
                                                            <i class="ri-arrow-down-s-line text-primary"></i>
                                                        @else
                                                            <i class="ri-arrow-up-down-line text-gray-400"></i>
                                                        @endif
                                                    </div>
                                                </th>
                                            @endif
                                            <th class="text-start cursor-pointer select-none" wire:click="sortTableColumn('payScale')">
                                                <div class="flex items-center gap-2">
                                                    <span>{{ __('Pay Scale') }}</span>
                                                    @if ($this->getSortDirection('payScale') === 'asc')
                                                        <i class="ri-arrow-up-s-line text-primary"></i>
                                                    @elseif ($this->getSortDirection('payScale') === 'desc')
                                                        <i class="ri-arrow-down-s-line text-primary"></i>
                                                    @else
                                                        <i class="ri-arrow-up-down-line text-gray-400"></i>
                                                    @endif
                                                </div>
                                            </th>
                                            <th class="text-center cursor-pointer select-none" wire:click="sortTableColumn('sanctioned')">
                                                <div class="flex items-center gap-2 justify-center">
                                                    <span>{{ __('Sanctioned') }}</span>
                                                    @if ($this->getSortDirection('sanctioned') === 'asc')
                                                        <i class="ri-arrow-up-s-line text-primary"></i>
                                                    @elseif ($this->getSortDirection('sanctioned') === 'desc')
                                                        <i class="ri-arrow-down-s-line text-primary"></i>
                                                    @else
                                                        <i class="ri-arrow-up-down-line text-gray-400"></i>
                                                    @endif
                                                </div>
                                            </th>
                                            @if ($isRegularType)
                                                <th class="text-center cursor-pointer select-none" wire:click="sortTableColumn('regular')">
                                                    <div class="flex items-center gap-2 justify-center">
                                                        <span>{{ __('Regular') }}</span>
                                                        @if ($this->getSortDirection('regular') === 'asc')
                                                            <i class="ri-arrow-up-s-line text-primary"></i>
                                                        @elseif ($this->getSortDirection('regular') === 'desc')
                                                            <i class="ri-arrow-down-s-line text-primary"></i>
                                                        @else
                                                            <i class="ri-arrow-up-down-line text-gray-400"></i>
                                                        @endif
                                                    </div>
                                                </th>
                                                <th class="text-center cursor-pointer select-none" wire:click="sortTableColumn('deputation')">
                                                    <div class="flex items-center gap-2 justify-center">
                                                        <span>{{ __('Deputation') }}</span>
                                                        @if ($this->getSortDirection('deputation') === 'asc')
                                                            <i class="ri-arrow-up-s-line text-primary"></i>
                                                        @elseif ($this->getSortDirection('deputation') === 'desc')
                                                            <i class="ri-arrow-down-s-line text-primary"></i>
                                                        @else
                                                            <i class="ri-arrow-up-down-line text-gray-400"></i>
                                                        @endif
                                                    </div>
                                                </th>
                                            @endif
                                            <th class="text-center cursor-pointer select-none" wire:click="sortTableColumn('filled')">
                                                <div class="flex items-center gap-2 justify-center">
                                                    <span>{{ __('Filled') }}</span>
                                                    @if ($this->getSortDirection('filled') === 'asc')
                                                        <i class="ri-arrow-up-s-line text-primary"></i>
                                                    @elseif ($this->getSortDirection('filled') === 'desc')
                                                        <i class="ri-arrow-down-s-line text-primary"></i>
                                                    @else
                                                        <i class="ri-arrow-up-down-line text-gray-400"></i>
                                                    @endif
                                                </div>
                                            </th>
                                            <th class="text-center cursor-pointer select-none" wire:click="sortTableColumn('vacant')">
                                                <div class="flex items-center gap-2 justify-center">
                                                    <span>{{ __('Vacant') }}</span>
                                                    @if ($this->getSortDirection('vacant') === 'asc')
                                                        <i class="ri-arrow-up-s-line text-primary"></i>
                                                    @elseif ($this->getSortDirection('vacant') === 'desc')
                                                        <i class="ri-arrow-down-s-line text-primary"></i>
                                                    @else
                                                        <i class="ri-arrow-up-down-line text-gray-400"></i>
                                                    @endif
                                                </div>
                                            </th>
                                            <th class="text-start cursor-pointer select-none" wire:click="sortTableColumn('status')">
                                                <div class="flex items-center gap-2">
                                                    <span>{{ __('Status') }}</span>
                                                    @if ($this->getSortDirection('status') === 'asc')
                                                        <i class="ri-arrow-up-s-line text-primary"></i>
                                                    @elseif ($this->getSortDirection('status') === 'desc')
                                                        <i class="ri-arrow-down-s-line text-primary"></i>
                                                    @else
                                                        <i class="ri-arrow-up-down-line text-gray-400"></i>
                                                    @endif
                                                </div>
                                            </th>
                                            @if (! empty($showActionsColumn))
                                                <th class="text-start">{{ __('Actions') }}</th>
                                            @endif
                                        </tr>
                                    </thead>
                                    <tbody
                                        wire:key="hrms-ss-table-body"
                                        wire:loading.class="opacity-50"
                                        wire:target="{{ $filterWireTarget }}"
                                    >
                                        @forelse ($paginator as $row)
                                            @php
                                                $typeQuery = $this->isEmployeeTypeLocked()
                                                    ? HrmsSanctionedStrengthResource::typeQueryString($this->employeeTypeFilter)
                                                    : '';
                                                $viewUrl = $resource::canView($row)
                                                    ? $resource::getUrl('view', ['record' => $row]).$typeQuery
                                                    : null;
                                                $editUrl = $resource::canEdit($row)
                                                    ? $resource::getUrl('edit', ['record' => $row]).$typeQuery
                                                    : null;
                                                $canDelete = $resource::canDelete($row);
                                                $canEnable = $resource::canEnable($row);
                                                $colspan = $baseColspan;
                                                $occ = $occupancyMap[(int) $row->id] ?? [
                                                    'regular' => 0,
                                                    'deputation' => 0,
                                                    'filled' => 0,
                                                    'vacant' => max(0, (int) $row->sanctioned),
                                                ];
                                                $regularCount = (int) ($occ['regular'] ?? 0);
                                                $deputationCount = (int) ($occ['deputation'] ?? 0);
                                                $filledCount = (int) ($occ['filled'] ?? 0);
                                                $vacantCount = (int) ($occ['vacant'] ?? 0);
                                            @endphp
                                            <tr
                                                wire:key="hrms-ss-row-{{ $row->id }}"
                                                @class([
                                                    'hover:bg-gray-50 dark:hover:bg-gray-800/50',
                                                    'cursor-pointer' => filled($viewUrl),
                                                ])
                                                @if (filled($viewUrl))
                                                    role="link"
                                                    tabindex="0"
                                                    onclick="window.location.href = @js($viewUrl)"
                                                    onkeydown="if (event.key === 'Enter' || event.key === ' ') { event.preventDefault(); window.location.href = @js($viewUrl); }"
                                                @endif
                                            >
                                                <td class="text-start">
                                                    <div>{{ $row->designation?->name ?? '—' }}</div>
                                                </td>
                                                @if ($isContractType)
                                                    <td class="text-start">{{ $row->project?->name ?? '—' }}</td>
                                                @endif
                                                <td class="text-start">{{ $row->designation?->payScaleLabel() ?: '—' }}</td>
                                                <td class="text-center tabular-nums">{{ number_format((int) $row->sanctioned) }}</td>
                                                @if ($isRegularType)
                                                    <td class="text-center tabular-nums">{{ number_format($regularCount) }}</td>
                                                    <td class="text-center tabular-nums">{{ number_format($deputationCount) }}</td>
                                                @endif
                                                <td class="text-center">
                                                    <span class="badge bg-success/10 text-success">{{ number_format($filledCount) }}</span>
                                                </td>
                                                <td class="text-center">
                                                    <span @class([
                                                        'badge',
                                                        'bg-warning/10 text-warning' => $vacantCount > 0,
                                                        'bg-secondary/10 text-secondary' => $vacantCount <= 0,
                                                    ])>{{ number_format($vacantCount) }}</span>
                                                </td>
                                                <td>
                                                    @if ($row->status === 'active')
                                                        <span class="badge bg-success/10 text-success">{{ __('Active') }}</span>
                                                    @else
                                                        <span class="badge bg-danger/10 text-danger">{{ __('Inactive') }}</span>
                                                    @endif
                                                </td>
                                                @if (! empty($showActionsColumn))
                                                    <td @if (filled($viewUrl)) onclick="event.stopPropagation()" @endif>
                                                    <div
                                                        class="hs-dropdown ti-dropdown relative inline-flex --prevent-on-load-init"
                                                        wire:key="hrms-ss-dd-{{ $row->id }}"
                                                        data-table-actions-dropdown
                                                        data-hs-dropdown-strategy="fixed"
                                                    >
                                                        <button
                                                            type="button"
                                                            class="ti-btn ti-btn-sm ti-btn-secondary ti-dropdown-toggle hs-dropdown-toggle"
                                                            id="dropdownSs{{ $row->id }}"
                                                            aria-expanded="false"
                                                        >
                                                            {{ __('Actions') }}<i class="ri-arrow-down-s-line align-middle ms-1 inline-block"></i>
                                                        </button>
                                                        <ul
                                                            class="hs-dropdown-menu ti-dropdown-menu hidden"
                                                            aria-labelledby="dropdownSs{{ $row->id }}"
                                                        >
                                                            @if ($viewUrl)
                                                                <li>
                                                                    <a href="{{ $viewUrl }}" class="ti-dropdown-item">
                                                                        <i class="ri-eye-line me-2"></i>{{ __('View') }}
                                                                    </a>
                                                                </li>
                                                            @endif
                                                            @if ($editUrl)
                                                                <li>
                                                                    <a href="{{ $editUrl }}" class="ti-dropdown-item">
                                                                        <i class="ri-pencil-line me-2"></i>{{ __('Edit') }}
                                                                    </a>
                                                                </li>
                                                            @endif
                                                            @if ($canDelete)
                                                                <li>
                                                                    <button
                                                                        type="button"
                                                                        class="ti-dropdown-item text-danger text-start w-full"
                                                                        x-data="{ confirmId: 'delete-ss-{{ $row->id }}', recordId: {{ $row->id }} }"
                                                                        x-on:click.prevent.stop="
                                                                            const rid = confirmId;
                                                                            const pid = recordId;
                                                                            const dd = $el.closest('.hs-dropdown');
                                                                            if (dd && window.HSDropdown) {
                                                                                try {
                                                                                    const inst = window.HSDropdown.getInstance(dd, true);
                                                                                    if (inst && typeof inst.close === 'function') inst.close();
                                                                                } catch (_) {}
                                                                            }
                                                                            const handler = (e) => {
                                                                                if (e?.detail?.id !== rid) return;
                                                                                window.removeEventListener('confirmation-modal:result', handler);
                                                                                if (e?.detail?.accepted) { $wire.deleteSanctionedStrength(pid); }
                                                                            };
                                                                            window.addEventListener('confirmation-modal:result', handler);
                                                                            window.dispatchEvent(new CustomEvent('confirmation-modal:open', { detail: {
                                                                                id: rid,
                                                                                title: 'Inactive',
                                                                                message: 'Are you sure you want to mark this sanctioned strength as inactive?',
                                                                                acceptText: 'Inactive',
                                                                                cancelText: 'Cancel',
                                                                                variant: 'danger',
                                                                            }}));
                                                                        "
                                                                    >
                                                                        <i class="ri-forbid-line me-2"></i>Inactive
                                                                    </button>
                                                                </li>
                                                            @endif
                                                            @if ($canEnable)
                                                                <li>
                                                                    <button
                                                                        type="button"
                                                                        class="ti-dropdown-item text-success text-start w-full"
                                                                        x-data="{ confirmId: 'activate-ss-{{ $row->id }}', recordId: {{ $row->id }} }"
                                                                        x-on:click.prevent.stop="
                                                                            const rid = confirmId;
                                                                            const pid = recordId;
                                                                            const dd = $el.closest('.hs-dropdown');
                                                                            if (dd && window.HSDropdown) {
                                                                                try {
                                                                                    const inst = window.HSDropdown.getInstance(dd, true);
                                                                                    if (inst && typeof inst.close === 'function') inst.close();
                                                                                } catch (_) {}
                                                                            }
                                                                            const handler = (e) => {
                                                                                if (e?.detail?.id !== rid) return;
                                                                                window.removeEventListener('confirmation-modal:result', handler);
                                                                                if (e?.detail?.accepted) { $wire.activateSanctionedStrength(pid); }
                                                                            };
                                                                            window.addEventListener('confirmation-modal:result', handler);
                                                                            window.dispatchEvent(new CustomEvent('confirmation-modal:open', { detail: {
                                                                                id: rid,
                                                                                title: 'Active',
                                                                                message: 'Are you sure you want to mark this sanctioned strength as active?',
                                                                                acceptText: 'Active',
                                                                                cancelText: 'Cancel',
                                                                                variant: 'success',
                                                                            }}));
                                                                        "
                                                                    >
                                                                        <i class="ri-checkbox-circle-line me-2"></i>{{ __('Active') }}
                                                                    </button>
                                                                </li>
                                                            @endif
                                                        </ul>
                                                    </div>
                                                    </td>
                                                @endif
                                            </tr>
                                        @empty
                                            <tr>
                                                <td colspan="{{ $baseColspan }}" class="text-center py-4">
                                                    <p class="text-muted mb-0">{{ __('No sanctioned strengths found.') }}</p>
                                                </td>
                                            </tr>
                                        @endforelse
                                    </tbody>
                                </table>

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

    @include('filament.resources.hrms.partials.livewire-page-tail')
</div>
