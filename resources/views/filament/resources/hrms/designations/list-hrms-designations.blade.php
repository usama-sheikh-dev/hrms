{{-- Designations list — same UI as deputy-directors / org-units --}}
@php
    use App\Filament\Resources\HrmsDesignations\HrmsDesignationResource;
    use App\Support\HrmsEmployeeTypeCatalog;

    $designationsPaginator = $this->getTableRecords();
    $resource = HrmsDesignationResource::class;
    $hasActiveFilters = filled($this->listSearch)
        || filled($this->sortColumn)
        || ($this->statusFilter ?? 'all') !== 'all'
        || ($this->projectFilter ?? 'all') !== 'all'
        || ((! $this->isEmployeeTypeLocked()) && ($this->employeeTypeFilter ?? 'all') !== 'all');

    $statusOptions = [
        ['id' => 'all', 'name' => 'All Status'],
        ['id' => 'active', 'name' => 'Active'],
        ['id' => 'inactive', 'name' => 'Inactive'],
    ];
    $employeeTypeOptions = $this->employeeTypeFilterOptions();
    $projectFilterOptions = $this->isContractEmployeeTypeLocked() ? $this->projectFilterOptions() : [];
    $showProjectColumn = $this->isContractEmployeeTypeLocked();
    $showTimeScaleColumn = ! $this->isEmployeeTypeLocked()
        || HrmsEmployeeTypeCatalog::employeeTypeIdSupportsDesignationTimeScale($this->lockedEmployeeTypeId());
    $emptyColspan = ($showTimeScaleColumn ? 5 : 4) + ($showProjectColumn ? 1 : 0);
@endphp

<div>
    <div class="main-content app-content">
        <div class="container-fluid">
            <div class="flex items-center justify-between page-header-breadcrumb flex-wrap gap-2 mb-2">
                <div>
                    <nav>
                        <ol class="breadcrumb mb-0">
                            <li class="breadcrumb-item"><a href="{{ route('filament.admin.pages.dashboard') }}">Dashboard</a></li>
                            <li class="breadcrumb-item">
                                <a href="{{ $hubUrl ?? HrmsDesignationResource::getUrl('index') }}">{{ $breadcrumbLabel }}</a>
                            </li>
                            <li class="breadcrumb-item active" aria-current="page">
                                {{ $filteredTypeLabel ?? __('All designations') }}
                            </li>
                        </ol>
                    </nav>
                </div>
                @if (filled($createUrl ?? null))
                    <div class="btn-list">
                        <a href="{{ $createUrl }}" class="ti-btn ti-btn-primary !border-0 btn-wave">
                            <i class="ri-add-line me-1"></i>{{ $createLabel }}
                        </a>
                    </div>
                @endif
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
                        <div class="box-header flex items-center justify-between flex-wrap gap-3">
                            <h5 class="box-title mb-0 shrink-0">{{ $boxTitle }}</h5>
                            <div class="flex items-center gap-3 flex-wrap flex-1 min-w-0 justify-end">
                                @if (! $this->isEmployeeTypeLocked())
                                    <div class="w-[220px] min-w-[200px] max-w-[260px] relative">
                                        <x-reusable-dropdown
                                            :options="$employeeTypeOptions"
                                            valueField="id"
                                            displayField="name"
                                            wireModel="employeeTypeFilter"
                                            :initialValue="$this->employeeTypeFilter"
                                            placeholder="All employment types"
                                            searchPlaceholder="Search employment type..."
                                            :reactive="true"
                                            colSpan=""
                                        />
                                    </div>
                                @endif
                                @if ($this->isContractEmployeeTypeLocked())
                                    <div class="w-[260px] min-w-[220px] max-w-[300px] relative">
                                        <x-reusable-dropdown
                                            :options="$projectFilterOptions"
                                            valueField="id"
                                            displayField="name"
                                            wireModel="projectFilter"
                                            :initialValue="$this->projectFilter"
                                            placeholder="All projects"
                                            searchPlaceholder="Search project..."
                                            :reactive="true"
                                            colSpan=""
                                        />
                                    </div>
                                @endif
                                <div class="w-[220px] min-w-[200px] max-w-[260px] relative">
                                    <x-reusable-dropdown
                                        :options="$statusOptions"
                                        valueField="id"
                                        displayField="name"
                                        wireModel="statusFilter"
                                        :initialValue="$this->statusFilter"
                                        placeholder="All Status"
                                        searchPlaceholder="Search status..."
                                        :reactive="true"
                                        colSpan=""
                                    />
                                </div>
                                <div class="relative w-full max-w-[300px] sm:w-[300px]">
                                    <input
                                        type="search"
                                        wire:model.live.debounce.300ms="listSearch"
                                        class="form-control pr-12 w-full"
                                        placeholder="Search name or pay scale..."
                                        style="padding: 0.6rem 0.75rem !important;"
                                    >
                                </div>
                                @if ($hasActiveFilters)
                                    <button
                                        type="button"
                                        wire:click="resetFilters"
                                        class="ti-btn ti-btn-sm ti-btn-secondary btn-wave"
                                        title="Reset all filters"
                                    >
                                        <i class="ri-refresh-line me-1"></i>Reset Filters
                                    </button>
                                @endif
                            </div>
                        </div>

                        <div class="box-body" id="hrms-designations-list-box-body">
                            <div class="table-bordered overflow-auto relative min-h-[120px]">
                                <table class="ti-custom-table ti-striped-table ti-custom-table-hover">
                                    <thead class="bg-light dark:bg-bodybg border-b border-defaultborder dark:border-defaultborder/10">
                                        <tr>
                                            <th class="text-start text-defaulttextcolor dark:text-defaulttextcolor/80 cursor-pointer select-none hover:bg-gray-200 dark:hover:bg-gray-700" wire:click="sortTableColumn('name')">
                                                <div class="flex items-center gap-2">
                                                    <span>{{ __('Name') }}</span>
                                                    @if ($this->getSortDirection('name') === 'asc')
                                                        <i class="ri-arrow-up-s-line text-primary"></i>
                                                    @elseif ($this->getSortDirection('name') === 'desc')
                                                        <i class="ri-arrow-down-s-line text-primary"></i>
                                                    @else
                                                        <i class="ri-arrow-up-down-line text-gray-400"></i>
                                                    @endif
                                                </div>
                                            </th>
                                            @if ($showProjectColumn)
                                                <th class="text-start text-defaulttextcolor dark:text-defaulttextcolor/80">{{ __('Project') }}</th>
                                            @endif
                                            <th class="text-start text-defaulttextcolor dark:text-defaulttextcolor/80">{{ __('Pay Scale Grade') }}</th>
                                            @if ($showTimeScaleColumn)
                                                <th class="text-start text-defaulttextcolor dark:text-defaulttextcolor/80">{{ __('Time Scale') }}</th>
                                            @endif
                                            <th class="text-start text-defaulttextcolor dark:text-defaulttextcolor/80 cursor-pointer select-none hover:bg-gray-200 dark:hover:bg-gray-700" wire:click="sortTableColumn('status')">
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
                                            <th class="text-start text-defaulttextcolor dark:text-defaulttextcolor/80">{{ __('Actions') }}</th>
                                        </tr>
                                    </thead>
                                    <tbody
                                        wire:key="hrms-designations-table-body"
                                        wire:loading.class="opacity-50"
                                        wire:target="listSearch,tableRecordsPerPage,statusFilter,projectFilter,employeeTypeFilter,sortTableColumn,resetFilters,gotoPage,nextPage,previousPage,deleteDesignation,activateDesignation"
                                    >
                                        @forelse ($designationsPaginator as $designation)
                                            @php
                                                $typeQuery = $this->isEmployeeTypeLocked()
                                                    ? \App\Filament\Resources\HrmsDesignations\HrmsDesignationResource::typeQueryString($this->employeeTypeFilter)
                                                    : '';
                                                $viewUrl = $resource::getUrl('view', ['record' => $designation]).$typeQuery;
                                                $editUrl = $resource::canEdit($designation)
                                                    ? $resource::getUrl('edit', ['record' => $designation]).$typeQuery
                                                    : null;
                                                $canDelete = $resource::canDelete($designation);
                                                $canEnable = $resource::canEnable($designation);
                                            @endphp
                                            <tr
                                                wire:key="hrms-designation-row-{{ $designation->id }}"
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
                                                    <div>{{ $designation->name }}</div>
                                                </td>
                                                @if ($showProjectColumn)
                                                    <td class="text-start">
                                                        <div>{{ $designation->project?->name ?: '—' }}</div>
                                                    </td>
                                                @endif
                                                <td>{{ $designation->payScaleLabel() ?: '—' }}</td>
                                                @if ($showTimeScaleColumn)
                                                    <td>
                                                        @if ($designation->allowsTimeScale)
                                                            <span class="badge bg-success/10 text-success">{{ __('Yes') }}</span>
                                                        @else
                                                            <span class="badge bg-secondary/10 text-secondary">{{ __('No') }}</span>
                                                        @endif
                                                    </td>
                                                @endif
                                                <td>
                                                    @if ($designation->status === 'active')
                                                        <span class="badge bg-success/10 text-success">{{ __('Active') }}</span>
                                                    @else
                                                        <span class="badge bg-danger/10 text-danger">{{ __('Inactive') }}</span>
                                                    @endif
                                                </td>
                                                <td @if (filled($viewUrl)) onclick="event.stopPropagation()" @endif>
                                                    <div
                                                        class="hs-dropdown ti-dropdown relative inline-flex --prevent-on-load-init"
                                                        wire:key="hrms-designation-dd-{{ $designation->id }}"
                                                        data-table-actions-dropdown
                                                        data-hs-dropdown-strategy="fixed"
                                                    >
                                                        <button
                                                            type="button"
                                                            class="ti-btn ti-btn-sm ti-btn-secondary ti-dropdown-toggle hs-dropdown-toggle"
                                                            id="dropdownDesig{{ $designation->id }}"
                                                            aria-expanded="false"
                                                        >
                                                            {{ __('Actions') }}<i class="ri-arrow-down-s-line align-middle ms-1 inline-block"></i>
                                                        </button>
                                                        <ul
                                                            class="hs-dropdown-menu ti-dropdown-menu hidden"
                                                            aria-labelledby="dropdownDesig{{ $designation->id }}"
                                                        >
                                                            <li>
                                                                <a href="{{ $viewUrl }}" class="ti-dropdown-item">
                                                                    <i class="ri-eye-line me-2"></i>{{ __('View') }}
                                                                </a>
                                                            </li>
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
                                                                        x-data="{ confirmId: 'delete-desig-{{ $designation->id }}', desigId: {{ $designation->id }} }"
                                                                        x-on:click.prevent.stop="
                                                                            const rid = confirmId;
                                                                            const did = desigId;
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
                                                                                if (e?.detail?.accepted) { $wire.deleteDesignation(did); }
                                                                            };
                                                                            window.addEventListener('confirmation-modal:result', handler);
                                                                            window.dispatchEvent(new CustomEvent('confirmation-modal:open', { detail: {
                                                                                id: rid,
                                                                                title: 'Inactive',
                                                                                message: 'Are you sure you want to mark this designation as inactive? You can still see it when filtering by inactive or all.',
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
                                                                        x-data="{ confirmId: 'activate-desig-{{ $designation->id }}', desigId: {{ $designation->id }} }"
                                                                        x-on:click.prevent.stop="
                                                                            const rid = confirmId;
                                                                            const did = desigId;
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
                                                                                if (e?.detail?.accepted) { $wire.activateDesignation(did); }
                                                                            };
                                                                            window.addEventListener('confirmation-modal:result', handler);
                                                                            window.dispatchEvent(new CustomEvent('confirmation-modal:open', { detail: {
                                                                                id: rid,
                                                                                title: 'Active',
                                                                                message: 'Are you sure you want to mark this designation as active?',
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
                                            </tr>
                                        @empty
                                            <tr>
                                                <td colspan="{{ $emptyColspan }}" class="text-center py-4">
                                                    <p class="text-muted mb-0">{{ __('No designations found.') }}</p>
                                                </td>
                                            </tr>
                                        @endforelse
                                    </tbody>
                                </table>

                                <div
                                    wire:loading.flex
                                    wire:target="listSearch,tableRecordsPerPage,statusFilter,projectFilter,employeeTypeFilter,sortTableColumn,resetFilters,gotoPage,nextPage,previousPage,deleteDesignation,activateDesignation"
                                    class="absolute inset-0 items-center justify-center bg-white/70 dark:bg-black/65 backdrop-blur-md z-30"
                                >
                                    <div class="flex items-center gap-2 rounded-md bg-white dark:bg-bodybg px-4 py-2 shadow-lg border border-defaultborder dark:border-defaultborder/20 text-primary">
                                        <i class="ri-loader-4-line animate-spin text-[1.05rem]"></i>
                                        <span class="text-sm font-semibold">{{ __('Loading table...') }}</span>
                                    </div>
                                </div>
                            </div>

                            <x-table-pagination
                                :paginator="$designationsPaginator"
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
