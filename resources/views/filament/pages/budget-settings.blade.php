{{-- Admin Settings: create form + budget listing (reusable field / list components) --}}
<div @class(array_merge(['fi-hrms-shell', 'hrms-ui-ref'], $this->getPageClasses()))>
    <div class="main-content app-content hrms-ref-canvas">
        <div class="container-fluid px-3 px-md-4 pb-8">
            <x-reusable-page-breadcrumb
                :current="$breadcrumbLabel"
                :dashboard-href="$dashboardUrl"
                class="mb-4 pt-1"
            />

            <x-alert
                :type="$this->alertType ?? ''"
                :message="$this->alertMessage ?? ''"
                :dismissible="true"
                :autoDismiss="true"
            />

            <div class="mb-4">
                <h2 class="text-lg font-semibold text-slate-900 mb-0">{{ $boxTitle }}</h2>
            </div>

            <div class="grid grid-cols-12 gap-6">
                {{-- Create form --}}
                <div class="col-span-12">
                    <div class="box hrms-ref-panel border border-slate-200/90 shadow-sm rounded-xl bg-white overflow-visible">
                        <div class="box-header border-b border-slate-100 px-4 py-3 md:px-5">
                            <h5 class="box-title mb-0">{{ __('Set budget') }}</h5>
                        </div>
                        <div class="box-body px-4 py-4 md:px-5" @class(['view-only-mode' => ! $canUpdate])>
                            <form wire:submit.prevent="saveBudget">
                                <div class="grid grid-cols-12 gap-4">
                                    <x-reusable-dropdown
                                        :options="$categoryOptions"
                                        valueField="id"
                                        displayField="name"
                                        wireModel="form.category"
                                        :initialValue="$this->form['category'] ?? null"
                                        label="{{ __('Type') }}"
                                        :required="true"
                                        errorKey="form.category"
                                        placeholder="{{ __('Select type') }}"
                                        searchPlaceholder="{{ __('Search type...') }}"
                                        colSpan="xl:col-span-4 lg:col-span-4 md:col-span-6 col-span-12"
                                        :disabled="! $canUpdate"
                                    />

                                    <x-reusable-text-field
                                        wireModel="form.amount"
                                        label="{{ __('Amount') }}"
                                        :required="true"
                                        errorKey="form.amount"
                                        type="number"
                                        step="0.01"
                                        min="0"
                                        placeholder="0.00"
                                        colSpan="xl:col-span-4 lg:col-span-4 md:col-span-6 col-span-12"
                                        :readonly="! $canUpdate"
                                    />

                                    <x-reusable-date-picker
                                        wireModel="form.dateFrom"
                                        label="{{ __('Date from') }}"
                                        :required="true"
                                        errorKey="form.dateFrom"
                                        :maxDate="null"
                                        colSpan="xl:col-span-4 lg:col-span-4 md:col-span-6 col-span-12"
                                    />
                                </div>

                                @if($canUpdate)
                                    <x-reusable-form-actions>
                                        <x-reusable-livewire-save-button
                                            wireTarget="saveBudget"
                                            text="{{ __('Save budget') }}"
                                            loadingText="{{ __('Saving…') }}"
                                        />
                                    </x-reusable-form-actions>
                                @endif
                            </form>
                        </div>
                    </div>
                </div>

                {{-- Listing table --}}
                <div class="col-span-12">
                    <div class="box hrms-ref-panel border border-slate-200/90 shadow-sm rounded-xl bg-white overflow-visible">
                        <x-hrms.list-box-header :title="$listTitle" layout="toolbar" class="overflow-visible">
                            <x-hrms.list-filter-toolbar>
                                <x-slot:fields>
                                    <x-hrms.list-filter-dropdown
                                        :options="$categoryFilterOptions"
                                        wireModel="categoryFilter"
                                        placeholder="{{ __('All types') }}"
                                        searchPlaceholder="{{ __('Search type...') }}"
                                        :compact="true"
                                    />
                                    <x-hrms.list-filter-dropdown
                                        :options="$statusFilterOptions"
                                        wireModel="statusFilter"
                                        placeholder="{{ __('All status') }}"
                                        searchPlaceholder="{{ __('Search status...') }}"
                                        :compact="true"
                                    />
                                </x-slot:fields>
                                <x-slot:actions>
                                    <x-hrms.list-filter-reset :show="$this->hasActiveListFilters()" />
                                </x-slot:actions>
                            </x-hrms.list-filter-toolbar>
                        </x-hrms.list-box-header>

                        <div class="box-body hrms-ref-panel-body px-3 py-4 md:px-5 md:py-5 bg-white">
                            @php
                                $budgetsPaginator = $this->getTableRecords();
                                $filterWireTarget = 'categoryFilter,statusFilter,tableRecordsPerPage,sortTableColumn,resetFilters,gotoPage,nextPage,previousPage,saveBudget';
                            @endphp

                            <div class="table-bordered overflow-auto relative min-h-[120px]">
                                <table class="ti-custom-table ti-striped-table ti-custom-table-hover mb-0 w-full">
                                    <thead class="bg-light dark:bg-bodybg border-b border-defaultborder dark:border-defaultborder/10">
                                        <tr>
                                            <th class="text-start text-defaulttextcolor dark:text-defaulttextcolor/80 cursor-pointer select-none hover:bg-gray-200 dark:hover:bg-gray-700" wire:click="sortTableColumn('category')">
                                                <div class="flex items-center gap-2">
                                                    <span>{{ __('Type') }}</span>
                                                    @if($this->getSortDirection('category') === 'asc')
                                                        <i class="ri-arrow-up-s-line text-primary"></i>
                                                    @elseif($this->getSortDirection('category') === 'desc')
                                                        <i class="ri-arrow-down-s-line text-primary"></i>
                                                    @else
                                                        <i class="ri-arrow-up-down-line text-gray-400"></i>
                                                    @endif
                                                </div>
                                            </th>
                                            <th class="text-end text-defaulttextcolor dark:text-defaulttextcolor/80 cursor-pointer select-none hover:bg-gray-200 dark:hover:bg-gray-700" wire:click="sortTableColumn('budgetAllocatedForTheFy')">
                                                <div class="flex items-center justify-end gap-2">
                                                    <span>{{ __('Amount') }}</span>
                                                    @if($this->getSortDirection('budgetAllocatedForTheFy') === 'asc')
                                                        <i class="ri-arrow-up-s-line text-primary"></i>
                                                    @elseif($this->getSortDirection('budgetAllocatedForTheFy') === 'desc')
                                                        <i class="ri-arrow-down-s-line text-primary"></i>
                                                    @else
                                                        <i class="ri-arrow-up-down-line text-gray-400"></i>
                                                    @endif
                                                </div>
                                            </th>
                                            <th class="text-start text-defaulttextcolor dark:text-defaulttextcolor/80 cursor-pointer select-none hover:bg-gray-200 dark:hover:bg-gray-700" wire:click="sortTableColumn('effectiveFrom')">
                                                <div class="flex items-center gap-2">
                                                    <span>{{ __('Date from') }}</span>
                                                    @if($this->getSortDirection('effectiveFrom') === 'asc')
                                                        <i class="ri-arrow-up-s-line text-primary"></i>
                                                    @elseif($this->getSortDirection('effectiveFrom') === 'desc')
                                                        <i class="ri-arrow-down-s-line text-primary"></i>
                                                    @else
                                                        <i class="ri-arrow-up-down-line text-gray-400"></i>
                                                    @endif
                                                </div>
                                            </th>
                                            <th class="text-start text-defaulttextcolor dark:text-defaulttextcolor/80 cursor-pointer select-none hover:bg-gray-200 dark:hover:bg-gray-700" wire:click="sortTableColumn('fyKey')">
                                                <div class="flex items-center gap-2">
                                                    <span>{{ __('FY') }}</span>
                                                    @if($this->getSortDirection('fyKey') === 'asc')
                                                        <i class="ri-arrow-up-s-line text-primary"></i>
                                                    @elseif($this->getSortDirection('fyKey') === 'desc')
                                                        <i class="ri-arrow-down-s-line text-primary"></i>
                                                    @else
                                                        <i class="ri-arrow-up-down-line text-gray-400"></i>
                                                    @endif
                                                </div>
                                            </th>
                                            <th class="text-start text-defaulttextcolor dark:text-defaulttextcolor/80 cursor-pointer select-none hover:bg-gray-200 dark:hover:bg-gray-700" wire:click="sortTableColumn('isActive')">
                                                <div class="flex items-center gap-2">
                                                    <span>{{ __('Status') }}</span>
                                                    @if($this->getSortDirection('isActive') === 'asc')
                                                        <i class="ri-arrow-up-s-line text-primary"></i>
                                                    @elseif($this->getSortDirection('isActive') === 'desc')
                                                        <i class="ri-arrow-down-s-line text-primary"></i>
                                                    @else
                                                        <i class="ri-arrow-up-down-line text-gray-400"></i>
                                                    @endif
                                                </div>
                                            </th>
                                            <th class="text-start text-defaulttextcolor dark:text-defaulttextcolor/80 cursor-pointer select-none hover:bg-gray-200 dark:hover:bg-gray-700" wire:click="sortTableColumn('createdAt')">
                                                <div class="flex items-center gap-2">
                                                    <span>{{ __('Created') }}</span>
                                                    @if($this->getSortDirection('createdAt') === 'asc')
                                                        <i class="ri-arrow-up-s-line text-primary"></i>
                                                    @elseif($this->getSortDirection('createdAt') === 'desc')
                                                        <i class="ri-arrow-down-s-line text-primary"></i>
                                                    @else
                                                        <i class="ri-arrow-up-down-line text-gray-400"></i>
                                                    @endif
                                                </div>
                                            </th>
                                        </tr>
                                    </thead>
                                    <tbody
                                        wire:key="hrms-fy-budgets-table-body"
                                        wire:loading.class="opacity-50"
                                        wire:target="{{ $filterWireTarget }}"
                                    >
                                        @forelse($budgetsPaginator as $budget)
                                            <tr class="hover:bg-gray-50 dark:hover:bg-gray-800/50" wire:key="fy-budget-{{ $budget->id }}">
                                                <td class="font-medium">
                                                    <div class="flex items-center gap-2">
                                                        @if($budget->category === 'house')
                                                            <i class="ri-home-4-line text-primary"></i>
                                                        @else
                                                            <i class="ri-heart-pulse-line text-danger"></i>
                                                        @endif
                                                        <span>{{ $this->categoryLabel((string) $budget->category) }}</span>
                                                    </div>
                                                </td>
                                                <td class="text-end tabular-nums">
                                                    {{ $this->formatBudgetAmount($budget->budgetAllocatedForTheFy, $budget->reappropriation) }}
                                                </td>
                                                <td class="text-sm">
                                                    {{ $budget->effectiveFrom?->format('d-m-Y') ?? '—' }}
                                                </td>
                                                <td class="text-sm">
                                                    {{ filled($budget->fyKey) ? 'FY '.$budget->fyKey : '—' }}
                                                </td>
                                                <td>
                                                    @if($budget->isActive)
                                                        <span class="badge bg-success/10 text-success">{{ __('Active') }}</span>
                                                    @else
                                                        <span class="badge bg-secondary/10 text-secondary">{{ __('Inactive') }}</span>
                                                    @endif
                                                </td>
                                                <td class="text-sm text-textmuted">
                                                    {{ $budget->createdAt?->format('d-m-Y H:i') ?? '—' }}
                                                </td>
                                            </tr>
                                        @empty
                                            <tr>
                                                <td colspan="6" class="text-center py-4">
                                                    <p class="text-muted mb-0">{{ __('No budget records yet. Use the form above to create one.') }}</p>
                                                </td>
                                            </tr>
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>

                            <x-table-pagination
                                class="hrms-ref-table-pagination"
                                :paginator="$budgetsPaginator"
                                recordsPerPageModel="tableRecordsPerPage"
                            />
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
