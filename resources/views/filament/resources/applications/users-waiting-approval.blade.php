<div>
    <!-- Start::app-content -->
    <div class="main-content app-content">
        <div class="container-fluid">
            <!-- Page Header -->
            <div class="flex items-center justify-between page-header-breadcrumb flex-wrap gap-2">
                <div>
                    <nav>
                        <ol class="breadcrumb mb-1">
                            <li class="breadcrumb-item"><a href="{{ route('filament.admin.pages.dashboard') }}">Home</a></li>
                            <li class="breadcrumb-item active" aria-current="page">Users Waiting for Approval</li>
                        </ol>
                    </nav>
                </div>
            </div>
            <!-- Page Header Close -->

            <!-- Tab Navigation -->
            <div class="grid grid-cols-12 gap-2 mb-1">
                <div class="col-span-12">
                    <div class="box">
                        <div class="box-body py-2">
                            <nav aria-label="Tabs" class="flex space-x-4 rtl:space-x-reverse --prevent-on-load-init" role="tablist">
                                
                                <a 
                                    href="{{ route('filament.admin.pages.applications') }}"
                                    class="py-2 px-1 inline-flex items-center gap-2 text-sm whitespace-nowrap text-defaulttextcolor dark:text-[#8c9097] dark:text-white/50 hover:text-primary {{ request()->is('admin/applications*') && !request()->is('admin/users-waiting-approval*') ? 'border-b-[3px] border-primary text-primary font-semibold' : '' }}"
                                >
                                    <i class="ti ti-file-text me-1"></i> Applications
                                </a>

                                <button 
                                    type="button"
                                    class="py-2 px-1 inline-flex items-center gap-2 text-sm whitespace-nowrap border-b-[3px] border-primary text-primary font-semibold text-defaulttextcolor dark:text-[#8c9097] dark:text-white/50 hover:text-primary"
                                >
                                    <i class="ti ti-user-pause me-1"></i> Users Waiting for Approval
                                </button>

                            </nav>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Alert Messages -->
            @if(!empty($alertType) && !empty($alertMessage))
                <x-alert 
                    type="{{ $alertType }}" 
                    message="{{ $alertMessage }}" 
                    :dismissible="true"
                    :autoDismiss="true"
                />
            @endif

            <!-- Data Table Component -->
            @php
                $records = $this->getUsers();
                $paginator = $records;
                $districtFilterOptions = [['id' => '', 'name' => 'All Districts']];
                foreach ($this->getDistrictsForFilter() as $districtRow) {
                    $districtFilterOptions[] = ['id' => (string) $districtRow->districtId, 'name' => $districtRow->districtName];
                }
            @endphp

            <div class="grid grid-cols-12 gap-6 -mt-2">
                <div class="col-span-12">
                    <div class="box">
                        <div class="box-header flex w-full flex-wrap items-center justify-end gap-3">
                            {{-- District + reset + search grouped on the right --}}
                            <div class="flex items-center gap-2 flex-wrap">
                                <div class="w-[200px] min-w-[200px] max-w-[200px] relative">
                                    <x-reusable-dropdown
                                        :options="$districtFilterOptions"
                                        valueField="id"
                                        displayField="name"
                                        wireModel="district"
                                        placeholder="All Districts"
                                        searchPlaceholder="Search districts..."
                                        :reactive="true"
                                        colSpan=""
                                    />
                                </div>
                            </div>
                            <div class="flex items-center gap-2 flex-wrap shrink-0">
                                <div class="relative w-[250px] min-w-[250px] max-w-[250px] shrink-0">
                                    <input
                                        type="search"
                                        wire:model.live.debounce.300ms="tableSearch"
                                        class="form-control pr-12 w-full"
                                        placeholder="Search by name, district, email"
                                        style="padding: 0.6rem 0.75rem !important;"
                                    >
                                </div>
                                @if(filled($this->district) || filled(trim((string) ($this->tableSearch ?? ''))))
                                    <button
                                        type="button"
                                        wire:click="resetFilters"
                                        class="ti-btn ti-btn-sm ti-btn-secondary btn-wave shrink-0"
                                        title="Reset filters"
                                    >
                                        <i class="ri-refresh-line me-1"></i>Reset Filters
                                    </button>
                                @endif
                            </div>
                        </div>
                        <div class="box-body space-y-2">
                            <div class="data-table-wrapper table-bordered overflow-auto relative min-h-[120px]">
                                <table class="ti-custom-table ti-striped-table ti-custom-table-hover data-table-component">
                                    <thead class="bg-light dark:bg-bodybg border-b border-defaultborder dark:border-defaultborder/10">
                                        <tr>
                                            <th scope="col" class="text-start text-defaulttextcolor dark:text-defaulttextcolor/80">Institute</th>
                                            <th scope="col" class="text-start text-defaulttextcolor dark:text-defaulttextcolor/80">Principal</th>
                                            <th scope="col" class="text-start text-defaulttextcolor dark:text-defaulttextcolor/80">Email</th>
                                            <th scope="col" class="text-start text-defaulttextcolor dark:text-defaulttextcolor/80">Type</th>
                                            <th scope="col" class="text-start text-defaulttextcolor dark:text-defaulttextcolor/80">Phone</th>
                                            <th scope="col" class="text-start text-defaulttextcolor dark:text-defaulttextcolor/80">District</th>
                                            <th scope="col" class="text-start text-defaulttextcolor dark:text-defaulttextcolor/80">Applicant Status</th>
                                            <th scope="col" class="text-start text-defaulttextcolor dark:text-defaulttextcolor/80">Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody
                                        wire:loading.class="opacity-50"
                                        wire:target="district,tableSearch,resetFilters,tableRecordsPerPage,gotoPage,nextPage,previousPage,approveUser,deleteUser"
                                    >
                                        @forelse($records as $user)
                                            <tr class="hover:bg-gray-50 dark:hover:bg-gray-800/50">
                                                <td class="text-start">
                                                    <div class="flex flex-col">
                                                        <span class="font-semibold">{{ $user->institute_name ?? 'N/A' }}</span>
                                                        <span class="text-xs text-muted">ID: {{ $user->institute_id ?? 'N/A' }}</span>
                                                    </div>
                                                </td>
                                                <td>{{ $user->principal_name ?? 'N/A' }}</td>
                                                <td>{{ $user->email ?? 'N/A' }}</td>
                                                <td>{{ $user->institute_type_label ?? '-' }}</td>
                                                <td>{{ $user->principal_phone ?? 'N/A' }}</td>
                                                <td>{{ $user->district_name ?? 'N/A' }}</td>
                                                <td>
                                                    @php
                                                        $approveStatus = $user->approve ?? 0;
                                                    @endphp
                                                    @if($approveStatus == 1)
                                                        <span class="badge bg-success/10 text-success">Approved</span>
                                                    @elseif($approveStatus == 0)
                                                        <span class="badge bg-warning/10 text-warning">Pending</span>
                                                    @elseif($approveStatus == 2)
                                                        <span class="badge bg-danger/10 text-danger">Rejected</span>
                                                    @else
                                                        <span class="badge bg-gray/10 text-gray">{{ $approveStatus }}</span>
                                                    @endif
                                                </td>
                                                <td>
                                                    <div class="hs-dropdown ti-dropdown">
                                                        <button
                                                            type="button"
                                                            class="ti-btn ti-btn-sm ti-btn-secondary ti-dropdown-toggle hs-dropdown-toggle"
                                                            id="dropdownMenuButton{{ $user->institute_id }}"
                                                            aria-expanded="false"
                                                        >
                                                            Actions<i class="ri-arrow-down-s-line align-middle ms-1 inline-block"></i>
                                                        </button>
                                                        <ul 
                                                            class="hs-dropdown-menu ti-dropdown-menu hidden"
                                                            aria-labelledby="dropdownMenuButton{{ $user->institute_id }}"
                                                        >
                                                            @if($user->approve != 1)
                                                                <li>
                                                                    <button 
                                                                        type="button" 
                                                                        class="ti-dropdown-item text-success approve-btn" 
                                                                        wire:click="approveUser({{ $user->institute_id }})"
                                                                        data-institute="{{ $user->institute_id }}"
                                                                    >
                                                                        <i class="ri-user-check-line me-2"></i>Approve Institute
                                                                    </button>
                                                                </li>
                                                            @endif
                                                            
                                                            <li>
                                                                <button
                                                                    type="button"
                                                                    class="ti-dropdown-item text-danger delete-btn"
                                                                    x-data="{ id: 'reject-inst-{{ $user->institute_id }}', instituteId: {{ (int) $user->institute_id }} }"
                                                                    @click.prevent.stop="
                                                                        const rid = id;
                                                                        const iid = instituteId;
                                                                        const handler = (e) => {
                                                                            if (e?.detail?.id !== rid) return;
                                                                            window.removeEventListener('confirmation-modal:result', handler);
                                                                            if (e?.detail?.accepted) { $wire.deleteUser(iid); }
                                                                        };
                                                                        window.addEventListener('confirmation-modal:result', handler);
                                                                        window.dispatchEvent(new CustomEvent('confirmation-modal:open', { detail: {
                                                                            id: rid,
                                                                            title: 'Reject institute',
                                                                            message: 'Are you sure you want to reject this institute? The applicant will be notified by email.',
                                                                            acceptText: 'Yes, Reject',
                                                                            cancelText: 'Cancel',
                                                                            variant: 'danger',
                                                                        }}));
                                                                    "
                                                                    data-institute="{{ $user->institute_id }}"
                                                                >
                                                                    <i class="ri-delete-bin-line me-2"></i>Reject
                                                                </button>
                                                            </li>
                                                        </ul>
                                                    </div>
                                                </td>
                                            </tr>
                                        @empty
                                            <tr>
                                                <td colspan="8" class="text-center py-8">
                                                    <p class="text-muted">No users waiting for approval.</p>
                                                </td>
                                            </tr>
                                        @endforelse
                                    </tbody>
                                </table>

                                <div
                                    wire:loading.flex
                                    wire:target="district,tableSearch,resetFilters,tableRecordsPerPage,gotoPage,nextPage,previousPage,approveUser,deleteUser"
                                    class="absolute inset-0 items-center justify-center bg-white/70 dark:bg-black/65 backdrop-blur-md z-30"
                                >
                                    <div class="flex items-center gap-2 rounded-md bg-white dark:bg-bodybg px-4 py-2 shadow-lg border border-defaultborder dark:border-defaultborder/20 text-primary">
                                        <i class="ri-loader-4-line animate-spin text-[1.05rem]"></i>
                                        <span class="text-sm font-semibold">Loading table...</span>
                                    </div>
                                </div>
                            </div>

                            {{-- Pagination --}}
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
    <!-- End::app-content -->
</div>

