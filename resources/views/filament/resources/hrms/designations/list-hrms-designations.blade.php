{{-- Designations list: same shell + custom table + x-table-pagination --}}
<div @class(array_merge(['fi-hrms-shell', 'hrms-ui-ref'], $this->getPageClasses()))>
    <div class="main-content app-content hrms-ref-canvas">
        <div class="container-fluid px-3 px-md-4 pb-8">
            <x-reusable-page-breadcrumb :current="$breadcrumbLabel" class="mb-4 pt-1">
                <x-slot name="actions">
                    @if(filled($createUrl ?? null))
                        <x-reusable-primary-link :href="$createUrl" :text="$createLabel" icon="ri-add-line" />
                    @endif
                </x-slot>
            </x-reusable-page-breadcrumb>

            <x-alert
                type="{{ $this->alertType ?? '' }}"
                message="{{ $this->alertMessage ?? '' }}"
                :dismissible="true"
                :autoDismiss="true"
            />

            <div class="grid grid-cols-12 gap-6">
                <div class="col-span-12">
                    <div class="box hrms-ref-panel border border-slate-200/90 shadow-sm rounded-xl bg-white overflow-visible">
                        <x-hrms.list-box-header :title="$boxTitle" layout="toolbar" class="overflow-visible">
                            <x-hrms.list-filter-toolbar>
                                <x-slot:fields>
                                    <x-hrms.list-filter-dropdown
                                        :options="$this->employeeTypeFilterOptions()"
                                        wireModel="employeeTypeFilter"
                                        placeholder="Employment type"
                                        searchPlaceholder="Search employment type..."
                                        :compact="true"
                                    />
                                    <x-hrms.list-filter-dropdown
                                        :options="[
                                            ['id' => 'all', 'name' => 'All'],
                                            ['id' => 'active', 'name' => 'Active'],
                                            ['id' => 'inactive', 'name' => 'Inactive'],
                                        ]"
                                        wireModel="statusFilter"
                                        placeholder="All"
                                        searchPlaceholder="Search status..."
                                        :compact="true"
                                    />
                                </x-slot:fields>
                                <x-slot:actions>
                                    <x-hrms.list-filter-search placeholder="Search name, level, or employment type..." :compact="true" />
                                    <x-hrms.list-filter-reset :show="filled($this->listSearch) || filled($this->sortColumn) || ($this->statusFilter ?? 'all') !== 'all' || ($this->employeeTypeFilter ?? 'all') !== 'all'" />
                                </x-slot:actions>
                            </x-hrms.list-filter-toolbar>
                        </x-hrms.list-box-header>
                        <div class="box-body hrms-ref-panel-body px-3 py-4 md:px-5 md:py-5 bg-white">
                            @php
                                $designationsPaginator = $this->getTableRecords();
                            @endphp
                            <div class="data-table-wrapper table-bordered overflow-auto relative min-h-[120px]">
                                <table class="ti-custom-table ti-striped-table ti-custom-table-hover">
                                    <thead class="bg-light dark:bg-bodybg border-b border-defaultborder dark:border-defaultborder/10">
                                        <tr>
                                            <th class="text-start text-defaulttextcolor dark:text-defaulttextcolor/80 cursor-pointer select-none hover:bg-gray-200 dark:hover:bg-gray-700" wire:click="sortTableColumn('name')">
                                                <div class="flex items-center gap-2">
                                                    <span>Name</span>
                                                    @if($this->getSortDirection('name') === 'asc')
                                                        <i class="ri-arrow-up-s-line text-primary"></i>
                                                    @elseif($this->getSortDirection('name') === 'desc')
                                                        <i class="ri-arrow-down-s-line text-primary"></i>
                                                    @else
                                                        <i class="ri-arrow-up-down-line text-gray-400"></i>
                                                    @endif
                                                </div>
                                            </th>
                                            <th class="text-start text-defaulttextcolor dark:text-defaulttextcolor/80">Employment Type</th>
                                            <th class="text-start text-defaulttextcolor dark:text-defaulttextcolor/80">Pay Scale Grade</th>
                                            <th class="text-start text-defaulttextcolor dark:text-defaulttextcolor/80">Time Scale</th>
                                            <th class="text-start text-defaulttextcolor dark:text-defaulttextcolor/80 cursor-pointer select-none hover:bg-gray-200 dark:hover:bg-gray-700" wire:click="sortTableColumn('status')">
                                                <div class="flex items-center gap-2">
                                                    <span>Status</span>
                                                    @if($this->getSortDirection('status') === 'asc')
                                                        <i class="ri-arrow-up-s-line text-primary"></i>
                                                    @elseif($this->getSortDirection('status') === 'desc')
                                                        <i class="ri-arrow-down-s-line text-primary"></i>
                                                    @else
                                                        <i class="ri-arrow-up-down-line text-gray-400"></i>
                                                    @endif
                                                </div>
                                            </th>
                                            <th class="text-start text-defaulttextcolor dark:text-defaulttextcolor/80">Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody
                                        wire:key="hrms-designations-table-body"
                                        wire:loading.class="opacity-50"
                                        wire:target="listSearch,tableRecordsPerPage,statusFilter,employeeTypeFilter,sortTableColumn,resetFilters,gotoPage,nextPage,previousPage,deleteDesignation"
                                    >
                                        @forelse($designationsPaginator as $designation)
                                            <tr class="hover:bg-gray-50 dark:hover:bg-gray-800/50">
                                                <td class="font-medium">{{ $designation->name }}</td>
                                                <td>
                                                    @if($designation->employeeTypes->isNotEmpty())
                                                        <div class="flex flex-wrap gap-1">
                                                            @foreach($designation->employeeTypes as $employeeType)
                                                                <span class="badge bg-primary/10 text-primary">{{ $employeeType->name }}</span>
                                                            @endforeach
                                                        </div>
                                                    @else
                                                        <span class="text-muted">—</span>
                                                    @endif
                                                </td>
                                                <td>{{ $designation->payScaleGrade ?: '—' }}</td>
                                                <td>
                                                    @if($designation->allowsTimeScale)
                                                        <span class="badge bg-success/10 text-success">{{ __('Yes') }}</span>
                                                    @else
                                                        <span class="badge bg-secondary/10 text-secondary">{{ __('No') }}</span>
                                                    @endif
                                                </td>
                                                <td>
                                                    @if($designation->status === 'active')
                                                        <span class="badge bg-success/10 text-success">Active</span>
                                                    @else
                                                        <span class="badge bg-secondary/10 text-secondary">Inactive</span>
                                                    @endif
                                                </td>
                                                <td>
                                                    <x-hrms.table-row-actions :dropdown-id="'dropdownDesig'.$designation->id">
                                                        <li>
                                                            <a href="{{ \App\Filament\Resources\HrmsDesignations\HrmsDesignationResource::getUrl('view', ['record' => $designation]) }}" class="ti-dropdown-item">
                                                                <i class="ri-eye-line me-2"></i>View
                                                            </a>
                                                        </li>
                                                        @if(\App\Filament\Resources\HrmsDesignations\HrmsDesignationResource::canEdit($designation))
                                                            <li>
                                                                <a href="{{ \App\Filament\Resources\HrmsDesignations\HrmsDesignationResource::getUrl('edit', ['record' => $designation]) }}" class="ti-dropdown-item">
                                                                    <i class="ri-pencil-line me-2"></i>Edit
                                                                </a>
                                                            </li>
                                                        @endif
                                                        @if(\App\Filament\Resources\HrmsDesignations\HrmsDesignationResource::canDelete($designation))
                                                            <li>
                                                                <a
                                                                    href="javascript:void(0);"
                                                                    role="button"
                                                                    class="ti-dropdown-item text-danger"
                                                                    x-data="{ id: 'delete-desig-{{ $designation->id }}', desigId: {{ $designation->id }} }"
                                                                    @click.prevent.stop="
                                                                        const rid = id;
                                                                        const did = desigId;
                                                                        const handler = (e) => {
                                                                            if (e?.detail?.id !== rid) return;
                                                                            window.removeEventListener('confirmation-modal:result', handler);
                                                                            if (e?.detail?.accepted) { $wire.deleteDesignation(did); }
                                                                        };
                                                                        window.addEventListener('confirmation-modal:result', handler);
                                                                        window.dispatchEvent(new CustomEvent('confirmation-modal:open', { detail: {
                                                                            id: rid,
                                                                            title: 'Mark designation as inactive',
                                                                            message: 'This will mark the designation as inactive. You can still see it when filtering by inactive or all.',
                                                                            acceptText: 'Mark as inactive',
                                                                            cancelText: 'Cancel',
                                                                            variant: 'danger',
                                                                        }}));
                                                                    "
                                                                >
                                                                    <i class="ri-forbid-line me-2"></i>Mark as inactive
                                                                </a>
                                                            </li>
                                                        @endif
                                                    </x-hrms.table-row-actions>
                                                </td>
                                            </tr>
                                        @empty
                                            <tr>
                                                <td colspan="6" class="text-center py-4">
                                                    <p class="text-muted mb-0">No designations found.</p>
                                                </td>
                                            </tr>
                                        @endforelse
                                    </tbody>
                                </table>

                                <div
                                    wire:loading.flex
                                    wire:target="listSearch,tableRecordsPerPage,statusFilter,employeeTypeFilter,sortTableColumn,resetFilters,gotoPage,nextPage,previousPage,deleteDesignation"
                                    class="absolute inset-0 items-center justify-center bg-white/70 dark:bg-black/65 backdrop-blur-md z-30"
                                >
                                    <div class="flex items-center gap-2 rounded-md bg-white dark:bg-bodybg px-4 py-2 shadow-lg border border-defaultborder dark:border-defaultborder/20 text-primary">
                                        <i class="ri-loader-4-line animate-spin text-[1.05rem]"></i>
                                        <span class="text-sm font-semibold">Loading table...</span>
                                    </div>
                                </div>
                            </div>

                            <x-table-pagination
                                class="hrms-ref-table-pagination"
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
