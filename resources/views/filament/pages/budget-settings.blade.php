{{-- Budget Settings list — category-scoped (Medical / House) --}}
@php
    $filterWireTarget = 'listSearch,statusFilter,tableRecordsPerPage,sortTableColumn,resetFilters,gotoPage,nextPage,previousPage,disableBudget,enableBudget';
    $hasActiveFilters = $this->hasActiveListFilters();
    $budgetsPaginator = $this->getTableRecords();
    $editPageClass = $editPageClass ?? \App\Filament\Pages\HrmsMedicalBudgetSettingsEdit::class;
@endphp

<div @class(array_merge(['fi-hrms-shell', 'hrms-ui-ref', 'hrms-budget-settings'], $this->getPageClasses()))>
    <div class="main-content app-content">
        <div class="container-fluid">
            <div class="flex items-center justify-between page-header-breadcrumb flex-wrap gap-2 mb-2">
                <div>
                    <nav>
                        <ol class="breadcrumb mb-0">
                            <li class="breadcrumb-item"><a href="{{ $dashboardUrl }}">Dashboard</a></li>
                            <li class="breadcrumb-item active" aria-current="page">{{ $breadcrumbLabel }}</li>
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
                            <h5 class="box-title mb-0 shrink-0">{{ $listTitle }}</h5>
                            <div class="flex items-center gap-3 flex-wrap flex-1 min-w-0 justify-end">
                                <div class="w-[220px] min-w-[200px] max-w-[260px] relative">
                                    <x-reusable-dropdown
                                        :options="$statusFilterOptions"
                                        valueField="id"
                                        displayField="name"
                                        wireModel="statusFilter"
                                        placeholder="{{ __('All status') }}"
                                        searchPlaceholder="{{ __('Search status...') }}"
                                        :reactive="true"
                                        colSpan=""
                                    />
                                </div>
                                <div class="relative w-full max-w-[300px] sm:w-[300px]">
                                    <input
                                        type="search"
                                        wire:model.live.debounce.300ms="listSearch"
                                        class="form-control pr-12 w-full"
                                        placeholder="{{ __('Search FY...') }}"
                                        style="padding: 0.6rem 0.75rem !important;"
                                    >
                                </div>
                                @if ($hasActiveFilters)
                                    <button
                                        type="button"
                                        wire:click="resetFilters"
                                        class="ti-btn ti-btn-sm ti-btn-secondary btn-wave"
                                        title="{{ __('Reset all filters') }}"
                                    >
                                        <i class="ri-refresh-line me-1"></i>{{ __('Reset Filters') }}
                                    </button>
                                @endif
                            </div>
                        </div>

                        <div class="box-body" id="hrms-budget-settings-list-box-body">
                            <div class="table-bordered overflow-auto relative min-h-[120px]">
                                <table class="ti-custom-table ti-striped-table ti-custom-table-hover">
                                    <thead class="bg-light dark:bg-bodybg border-b border-defaultborder dark:border-defaultborder/10">
                                        <tr>
                                            <th class="text-end text-defaulttextcolor dark:text-defaulttextcolor/80 cursor-pointer select-none hover:bg-gray-200 dark:hover:bg-gray-700" wire:click="sortTableColumn('budgetAllocatedForTheFy')">
                                                <div class="flex items-center justify-start gap-2">
                                                    <span>{{ __('Amount') }}</span>
                                                    @if ($this->getSortDirection('budgetAllocatedForTheFy') === 'asc')
                                                        <i class="ri-arrow-up-s-line text-primary"></i>
                                                    @elseif ($this->getSortDirection('budgetAllocatedForTheFy') === 'desc')
                                                        <i class="ri-arrow-down-s-line text-primary"></i>
                                                    @else
                                                        <i class="ri-arrow-up-down-line text-gray-400"></i>
                                                    @endif
                                                </div>
                                            </th>
                                            <th class="text-start text-defaulttextcolor dark:text-defaulttextcolor/80 cursor-pointer select-none hover:bg-gray-200 dark:hover:bg-gray-700" wire:click="sortTableColumn('effectiveFrom')">
                                                <div class="flex items-center gap-2">
                                                    <span>{{ __('Date from') }}</span>
                                                    @if ($this->getSortDirection('effectiveFrom') === 'asc')
                                                        <i class="ri-arrow-up-s-line text-primary"></i>
                                                    @elseif ($this->getSortDirection('effectiveFrom') === 'desc')
                                                        <i class="ri-arrow-down-s-line text-primary"></i>
                                                    @else
                                                        <i class="ri-arrow-up-down-line text-gray-400"></i>
                                                    @endif
                                                </div>
                                            </th>
                                            <th class="text-start text-defaulttextcolor dark:text-defaulttextcolor/80 cursor-pointer select-none hover:bg-gray-200 dark:hover:bg-gray-700" wire:click="sortTableColumn('fyKey')">
                                                <div class="flex items-center gap-2">
                                                    <span>{{ __('FY') }}</span>
                                                    @if ($this->getSortDirection('fyKey') === 'asc')
                                                        <i class="ri-arrow-up-s-line text-primary"></i>
                                                    @elseif ($this->getSortDirection('fyKey') === 'desc')
                                                        <i class="ri-arrow-down-s-line text-primary"></i>
                                                    @else
                                                        <i class="ri-arrow-up-down-line text-gray-400"></i>
                                                    @endif
                                                </div>
                                            </th>
                                            <th class="text-start text-defaulttextcolor dark:text-defaulttextcolor/80 cursor-pointer select-none hover:bg-gray-200 dark:hover:bg-gray-700" wire:click="sortTableColumn('isActive')">
                                                <div class="flex items-center gap-2">
                                                    <span>{{ __('Status') }}</span>
                                                    @if ($this->getSortDirection('isActive') === 'asc')
                                                        <i class="ri-arrow-up-s-line text-primary"></i>
                                                    @elseif ($this->getSortDirection('isActive') === 'desc')
                                                        <i class="ri-arrow-down-s-line text-primary"></i>
                                                    @else
                                                        <i class="ri-arrow-up-down-line text-gray-400"></i>
                                                    @endif
                                                </div>
                                            </th>
                                            @if (! empty($canEditBudget))
                                                <th class="text-start text-defaulttextcolor dark:text-defaulttextcolor/80">{{ __('Actions') }}</th>
                                            @endif
                                        </tr>
                                    </thead>
                                    <tbody
                                        wire:key="hrms-fy-budgets-table-body"
                                        wire:loading.class="opacity-50"
                                        wire:target="{{ $filterWireTarget }}"
                                    >
                                        @forelse ($budgetsPaginator as $budget)
                                            <tr
                                                wire:key="fy-budget-{{ $budget->id }}"
                                                class="hover:bg-gray-50 dark:hover:bg-gray-800/50"
                                            >
                                                <td class="tabular-nums">
                                                    {{ $this->formatBudgetAmount($budget->budgetAllocatedForTheFy, $budget->reappropriation) }}
                                                </td>
                                                <td class="text-sm">
                                                    {{ $budget->effectiveFrom?->format('d-m-Y') ?? '—' }}
                                                </td>
                                                <td class="text-sm">
                                                    {{ filled($budget->fyKey) ? 'FY '.$budget->fyKey : '—' }}
                                                </td>
                                                <td>
                                                    @if ($budget->isActive)
                                                        <span class="badge bg-success/10 text-success">{{ __('Active') }}</span>
                                                    @else
                                                        <span class="badge bg-danger/10 text-danger">{{ __('Inactive') }}</span>
                                                    @endif
                                                </td>
                                                @if (! empty($canEditBudget))
                                                    <td class="text-start" onclick="event.stopPropagation()">
                                                        @php
                                                            $editUrl = $editPageClass::getUrl(['record' => $budget->id]);
                                                            $canDisable = $this->canDisableBudget($budget);
                                                            $canEnable = $this->canEnableBudget($budget);
                                                        @endphp
                                                        <div
                                                            class="hs-dropdown ti-dropdown relative inline-flex --prevent-on-load-init"
                                                            wire:key="hrms-fy-budget-dd-{{ $budget->id }}"
                                                            data-table-actions-dropdown
                                                            data-hs-dropdown-strategy="fixed"
                                                        >
                                                            <button
                                                                type="button"
                                                                class="ti-btn ti-btn-sm ti-btn-secondary ti-dropdown-toggle hs-dropdown-toggle"
                                                                id="dropdownFyBudget{{ $budget->id }}"
                                                                aria-expanded="false"
                                                            >
                                                                {{ __('Actions') }}<i class="ri-arrow-down-s-line align-middle ms-1 inline-block"></i>
                                                            </button>
                                                            <ul
                                                                class="hs-dropdown-menu ti-dropdown-menu hidden"
                                                                aria-labelledby="dropdownFyBudget{{ $budget->id }}"
                                                            >
                                                                <li>
                                                                    <a href="{{ $editUrl }}" class="ti-dropdown-item">
                                                                        <i class="ri-pencil-line me-2"></i>{{ __('Edit') }}
                                                                    </a>
                                                                </li>
                                                                @if ($canDisable)
                                                                    <li>
                                                                        <button
                                                                            type="button"
                                                                            class="ti-dropdown-item text-danger text-start w-full"
                                                                            x-data="{ confirmId: 'disable-fy-budget-{{ $budget->id }}', budgetId: {{ $budget->id }} }"
                                                                            x-on:click.prevent.stop="
                                                                                const rid = confirmId;
                                                                                const bid = budgetId;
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
                                                                                    if (e?.detail?.accepted) { $wire.disableBudget(bid); }
                                                                                };
                                                                                window.addEventListener('confirmation-modal:result', handler);
                                                                                window.dispatchEvent(new CustomEvent('confirmation-modal:open', { detail: {
                                                                                    id: rid,
                                                                                    title: 'Inactive',
                                                                                    message: 'Are you sure you want to mark this budget as inactive? Another eligible budget for this category may become active.',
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
                                                                            x-data="{ confirmId: 'enable-fy-budget-{{ $budget->id }}', budgetId: {{ $budget->id }} }"
                                                                            x-on:click.prevent.stop="
                                                                                const rid = confirmId;
                                                                                const bid = budgetId;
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
                                                                                    if (e?.detail?.accepted) { $wire.enableBudget(bid); }
                                                                                };
                                                                                window.addEventListener('confirmation-modal:result', handler);
                                                                                window.dispatchEvent(new CustomEvent('confirmation-modal:open', { detail: {
                                                                                    id: rid,
                                                                                    title: 'Active',
                                                                                    message: 'Are you sure you want to mark this budget as active? Any other active budget for this category will be marked inactive.',
                                                                                    acceptText: 'Active',
                                                                                    cancelText: 'Cancel',
                                                                                    variant: 'primary',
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
                                                <td colspan="{{ ! empty($canEditBudget) ? 5 : 4 }}" class="text-center py-4">
                                                    <p class="text-muted mb-0">{{ __('No budget records yet.') }}</p>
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
                                :paginator="$budgetsPaginator"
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
