@push('styles')
<style>
    /* Only essential: Ensure dropdowns appear above table */
    .box-header {
        position: relative;
        overflow: visible;
    }
    
    [id^="dropdownMenu-"] {
        z-index: 9999 !important;
    }
    
    /* Disable hover effects on disabled Actions button */
    button.ti-dropdown-toggle:disabled,
    button.ti-dropdown-toggle.pointer-events-none {
        cursor: not-allowed !important;
    }
    
    button.ti-dropdown-toggle:disabled:hover,
    button.ti-dropdown-toggle.pointer-events-none:hover {
        background-color: inherit !important;
        color: inherit !important;
        border-color: inherit !important;
    }
    
    /* Responsive table wrapper - matching data-table component */
    .data-table-wrapper {
        overflow-x: auto;
        overflow-y: visible;
        -webkit-overflow-scrolling: touch;
        scrollbar-width: thin;
        scrollbar-color: rgba(156, 163, 175, 0.5) transparent;
        width: 100%;
    }
    
    .data-table-wrapper::-webkit-scrollbar {
        height: 8px;
    }
    
    .data-table-wrapper::-webkit-scrollbar-track {
        background: transparent;
        border-radius: 4px;
    }
    
    .data-table-wrapper::-webkit-scrollbar-thumb {
        background-color: rgba(156, 163, 175, 0.5);
        border-radius: 4px;
    }
    
    .data-table-wrapper::-webkit-scrollbar-thumb:hover {
        background-color: rgba(156, 163, 175, 0.7);
    }
    
    /* Ensure table maintains minimum width and is responsive */
    .data-table-component {
        min-width: 100%;
        width: 100%;
    }
    
    /* Reduce table header spacing */
    .data-table-component thead th {
        padding: 0.5rem 0.75rem !important;
        font-size: 0.875rem !important;
    }
    
    .data-table-component thead th .flex {
        gap: 0.5rem !important;
    }
    
    /* Responsive table behavior */
    @media (max-width: 768px) {
        .data-table-wrapper {
            overflow-x: auto;
            -webkit-overflow-scrolling: touch;
        }
        
        .data-table-component {
            min-width: 800px; /* Minimum width to prevent cramping on mobile */
        }
        
        /* Make table cells more compact on mobile */
        .data-table-component th,
        .data-table-component td {
            padding: 0.5rem 0.75rem !important;
            font-size: 0.875rem;
        }
    }
    
    @media (max-width: 640px) {
        .data-table-component {
            min-width: 700px;
        }
        
        .data-table-component th,
        .data-table-component td {
            padding: 0.4rem 0.5rem !important;
            font-size: 0.8125rem;
        }
    }
    
    /* Fee status badge colors */
    .data-table-component .badge.bg-gray\/10 {
        color: #6b7280 !important; /* gray-500 */
    }
    
    .data-table-component .badge.bg-success\/10 {
        color: #10b981 !important; /* success color */
    }
    
    .data-table-component .badge.bg-warning\/10 {
        color: #f59e0b !important; /* warning color */
    }
</style>
@endpush

<div>
    <!-- Start::app-content -->
    <div class="main-content app-content">
        <div class="container-fluid">

            <!-- Page Header -->
            <div class="flex items-center justify-between page-header-breadcrumb flex-wrap gap-2 mb-2">
                <div>
                    <nav>
                        <ol class="breadcrumb mb-0">
                            <li class="breadcrumb-item"><a href="{{ route('filament.admin.pages.dashboard') }}">Dashboard</a></li>
                            <li class="breadcrumb-item active" aria-current="page">Applications</li>
                        </ol>
                    </nav>
                </div>
            </div>
            <!-- Page Header Close -->

            <!-- Alert Messages (e.g. after user is approved and redirected here) -->
            @if(!empty($alertType) && !empty($alertMessage))
                <x-alert 
                    type="{{ $alertType }}" 
                    message="{{ $alertMessage }}" 
                    :dismissible="true"
                    :autoDismiss="true"
                />
            @endif

            <!-- Tabs Navigation -->
            <div class="grid grid-cols-12 gap-2 mb-1">
    <div class="col-span-12">
        <div class="box">
            <div class="box-body py-2">
                <nav aria-label="Tabs" class="flex space-x-4 rtl:space-x-reverse --prevent-on-load-init" role="tablist">
                    
                    <button 
                        type="button"
                        class="py-2 px-1 inline-flex items-center gap-2 text-sm whitespace-nowrap border-b-[3px] border-primary text-primary font-semibold text-defaulttextcolor dark:text-[#8c9097] dark:text-white/50 hover:text-primary"
                    >
                        <i class="ti ti-file-text me-1"></i> Applications
                    </button>

                    <a 
                        href="{{ route('filament.admin.pages.users-waiting-approval') }}"
                        class="py-2 px-1 inline-flex items-center gap-2 text-sm whitespace-nowrap text-defaulttextcolor dark:text-[#8c9097] dark:text-white/50 hover:text-primary {{ request()->is('admin/users-waiting-approval*') ? 'border-b-[3px] border-primary text-primary font-semibold' : '' }}"
                    >
                        <i class="ti ti-user-pause me-1"></i> Users Waiting for Approval
                    </a>

                </nav>
            </div>
        </div>
    </div>
</div>


            <!-- Applications Content -->
            <div class="grid grid-cols-12 gap-6 -mt-2">
                <div class="col-span-12">
                    @php
                        $records = $this->getApplications();
                        $paginator = $records;
                        
                        // Fee status options
                        $feeStatusOptions = [
                            ['id' => '', 'name' => 'All Fee Status'],
                            ['id' => 'Paid', 'name' => 'Paid'],
                            ['id' => 'Not Paid', 'name' => 'Not Paid'],
                        ];
                        
                        // District options (District model uses camelCase: districtId, districtName)
                        $districts = $this->getDistricts();
                        $districtOptions = [['id' => '', 'name' => 'All Districts']];
                        foreach ($districts as $districtRow) {
                            $districtOptions[] = ['id' => $districtRow->districtId, 'name' => $districtRow->districtName];
                        }
                    @endphp

                    <div class="box -mt-2">
                        <div class="box-header flex w-full flex-wrap items-center justify-end gap-3">
                            {{-- Filters + search grouped on the right (fee → district → search → reset) --}}
                            <div class="flex items-center gap-2 flex-wrap">
                                <div class="w-[200px] min-w-[200px] max-w-[200px] relative">
                                    <x-reusable-dropdown
                                        :options="$feeStatusOptions"
                                        valueField="id"
                                        displayField="name"
                                        wireModel="feeStatus"
                                        placeholder="All Fee Status"
                                        searchPlaceholder="Search fee status..."
                                        :reactive="true"
                                    />
                                </div>

                                <div class="w-[200px] min-w-[200px] max-w-[200px] relative">
                                    <x-reusable-dropdown
                                        :options="$districtOptions"
                                        valueField="id"
                                        displayField="name"
                                        wireModel="district"
                                        placeholder="All Districts"
                                        searchPlaceholder="Search districts..."
                                        :reactive="true"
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
                                @if($this->hasActiveTableFilters())
                                    <button
                                        type="button"
                                        wire:click="resetFilters"
                                        class="ti-btn ti-btn-sm ti-btn-secondary btn-wave shrink-0"
                                        title="Reset all filters"
                                    >
                                        <i class="ri-refresh-line me-1"></i>Reset Filters
                                    </button>
                                @endif
                            </div>
                        </div>
                        <div class="box-body space-y-2">
                            {{-- Custom Table with Horizontal Scroll --}}
                            <div class="data-table-wrapper table-bordered relative min-h-[120px]">
                                <table class="ti-custom-table ti-striped-table ti-custom-table-hover data-table-component">
                                    <thead class="bg-light dark:bg-bodybg border-b border-defaultborder dark:border-defaultborder/10">
                                        <tr>
                                            <th scope="col" class="text-start text-defaulttextcolor dark:text-defaulttextcolor/80 cursor-pointer select-none hover:bg-gray-200 dark:hover:bg-gray-700" wire:click="sortTableColumn('institute_name')" wire:key="sort-header-institute-name">
                                                <div class="flex items-center gap-2">
                                                    <span>Institute</span>
                                                    @if($this->getSortDirection('institute_name') === 'asc')
                                                        <i class="ri-arrow-up-s-line text-primary"></i>
                                                    @elseif($this->getSortDirection('institute_name') === 'desc')
                                                        <i class="ri-arrow-down-s-line text-primary"></i>
                                                    @else
                                                        <i class="ri-arrow-up-down-line text-gray-400"></i>
                                                    @endif
                                                </div>
                                            </th>
                                            <th scope="col" class="text-start text-defaulttextcolor dark:text-defaulttextcolor/80 cursor-pointer select-none hover:bg-gray-200 dark:hover:bg-gray-700" wire:click="sortTableColumn('email')" wire:key="sort-header-email">
                                                <div class="flex items-center gap-2">
                                                    <span>Email</span>
                                                    @if($this->getSortDirection('email') === 'asc')
                                                        <i class="ri-arrow-up-s-line text-primary"></i>
                                                    @elseif($this->getSortDirection('email') === 'desc')
                                                        <i class="ri-arrow-down-s-line text-primary"></i>
                                                    @else
                                                        <i class="ri-arrow-up-down-line text-gray-400"></i>
                                                    @endif
                                                </div>
                                            </th>
                                            <th scope="col" class="text-start text-defaulttextcolor dark:text-defaulttextcolor/80 cursor-pointer select-none hover:bg-gray-200 dark:hover:bg-gray-700" wire:click="sortTableColumn('phone_number')" wire:key="sort-header-phone-number">
                                                <div class="flex items-center gap-2">
                                                    <span>Phone</span>
                                                    @if($this->getSortDirection('phone_number') === 'asc')
                                                        <i class="ri-arrow-up-s-line text-primary"></i>
                                                    @elseif($this->getSortDirection('phone_number') === 'desc')
                                                        <i class="ri-arrow-down-s-line text-primary"></i>
                                                    @else
                                                        <i class="ri-arrow-up-down-line text-gray-400"></i>
                                                    @endif
                                                </div>
                                            </th>
                                            <th scope="col" class="text-start text-defaulttextcolor dark:text-defaulttextcolor/80 cursor-pointer select-none hover:bg-gray-200 dark:hover:bg-gray-700" wire:click="sortTableColumn('district')" wire:key="sort-header-district">
                                                <div class="flex items-center gap-2">
                                                    <span>District</span>
                                                    @if($this->getSortDirection('district') === 'asc')
                                                        <i class="ri-arrow-up-s-line text-primary"></i>
                                                    @elseif($this->getSortDirection('district') === 'desc')
                                                        <i class="ri-arrow-down-s-line text-primary"></i>
                                                    @else
                                                        <i class="ri-arrow-up-down-line text-gray-400"></i>
                                                    @endif
                                                </div>
                                            </th>
                                            <th scope="col" class="text-start text-defaulttextcolor dark:text-defaulttextcolor/80">Applicant Status</th>
                                            <th scope="col" class="text-start text-defaulttextcolor dark:text-defaulttextcolor/80">Filled Forms of Application</th>
                                            <th scope="col" class="text-start text-defaulttextcolor dark:text-defaulttextcolor/80">Fee Status</th>
                                            <th scope="col" class="text-start text-defaulttextcolor dark:text-defaulttextcolor/80">Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody
                                        wire:key="applications-table-body"
                                        wire:loading.class="opacity-50"
                                        wire:target="feeStatus,district,tableSearch,sortTableColumn,initiateApplication,resetFilters,tableRecordsPerPage,gotoPage,nextPage,previousPage"
                                    >
                                        @forelse($records as $application)
                                            <tr wire:key="application-row-{{ $application->institute_id ?? $application->id }}">
                                                <td class="text-start">
                                                    <div class="flex flex-col">
                                                        <span class="font-semibold">{{ $application->institute_name ?? 'N/A' }}</span>
                                                        <span class="text-xs text-muted">ID: {{ $application->institute_id ?? 'N/A' }}</span>
                                                    </div>
                                                </td>
                                                <td>{{ $application->email }}</td>
                                                <td>{{ $application->principal_phone ?? 'N/A' }}</td>
                                                <td>{{ $application->district_name ?? 'N/A' }}</td>
                                                <td>
                                                    @php
                                                        $approveStatus = $application->approve ?? 0;
                                                    @endphp
                                                    @if($approveStatus == 1)
                                                        <span class="badge bg-success/10 text-success">Approved</span>
                                                    @else
                                                        <span class="badge bg-warning/10 text-warning">Pending</span>
                                                    @endif
                                                </td>
                                                <td>
                                                    @php
                                                        $stepsCompleted = $application->steps_completed ?? 0;
                                                        $stepsTotal = $application->steps_total ?? 14;
                                                        $isComplete = $application->all_steps_complete ?? false;
                                                        // Use user_id_for_steps which is the actual user ID, not the application ID
                                                        $userId = $application->user_id_for_steps ?? $application->id ?? null;
                                                    @endphp
                                                    <a 
                                                        href="{{ route('filament.admin.pages.email-management', ['userId' => $userId]) }}"
                                                        class="inline-block"
                                                        title="Click to view step details in Email Management"
                                                    >
                                                        @if($isComplete)
                                                            <span class="badge bg-success/10 text-success hover:bg-success/20 cursor-pointer transition-colors">
                                                                {{ $stepsCompleted }}/{{ $stepsTotal }} Completed
                                                            </span>
                                                        @else
                                                            <span class="badge bg-primary/10 text-primary hover:bg-primary/20 cursor-pointer transition-colors">
                                                                {{ $stepsCompleted }}/{{ $stepsTotal }} Completed
                                                            </span>
                                                        @endif
                                                    </a>
                                                </td>
                                                <td>
                                                    @php
                                                        $isFeePaid = $application->is_fee_paid ?? false;
                                                    @endphp
                                                    @if($isFeePaid)
                                                        <span class="badge bg-success/10 !text-success">Paid</span>
                                                    @else
                                                        <span class="badge bg-warning/10 !text-warning">Not Paid</span>
                                                    @endif
                                                </td>
                                                <td>
                                                    @php
                                                        // Check if any actions are available
                                                        // Note: All users on this page are already approved (approve = 1)
                                                        // So we don't need approve/reject actions here
                                                        $allStepsComplete = $application->all_steps_complete ?? false;
                                                        $isFeePaid = $application->is_fee_paid ?? false;
                                                        // View / Initiate / View Challan require: all 14 steps completed AND fee paid (Download Application hidden on this list)
                                                        $hasView = ($isFeePaid && $allStepsComplete);
                                                        $hasInitiate = ($isFeePaid && $allStepsComplete && ($application->is_initiated_application == 0 || $application->is_initiated_application == null));
                                                        $hasViewChallan = ($isFeePaid && $allStepsComplete);
                                                        $hasActions = $hasView || $hasInitiate || $hasViewChallan;
                                                    @endphp
                                                    
                                                    <div class="hs-dropdown ti-dropdown">
                                                        <button 
                                                            type="button" 
                                                            class="ti-btn ti-btn-sm {{ $hasActions ? 'ti-btn-secondary' : 'ti-btn-secondary bg-light text-textmuted' }} ti-dropdown-toggle hs-dropdown-toggle {{ !$hasActions ? 'pointer-events-none opacity-60' : '' }}" 
                                                            id="dropdownMenuButton{{ $application->institute_id }}"
                                                            aria-expanded="false"
                                                            @if(!$hasActions) disabled @endif
                                                        >
                                                            Actions<i class="ri-arrow-down-s-line align-middle ms-1 inline-block"></i>
                                                        </button>
                                                        {{-- Preline requires a menu node for every hs-dropdown; omitting it causes getAttribute on undefined in autoInit --}}
                                                        <ul 
                                                            class="hs-dropdown-menu ti-dropdown-menu hidden"
                                                            aria-labelledby="dropdownMenuButton{{ $application->institute_id }}"
                                                        >
                                                            @if($hasActions)
                                                            @if($isFeePaid)
                                                            <li>
                                                                <a
                                                                    href="{{ \App\Filament\Resources\FeeDetails\Pages\AdminFeeDetailsView::getUrl(['id' => $application->institute_id, 'from' => 'applications']) }}"
                                                                    class="ti-dropdown-item"
                                                                >
                                                                    <i class="ri-file-list-3-line me-2"></i>View Challan
                                                                </a>
                                                            </li>
                                                            @endif
                                                            {{-- View Application button - requires all 14 steps completed AND fee paid --}}
                                                            @if($hasView)
                                                            <li>
                                                                <a 
                                                                    href="{{ route('filament.admin.pages.admin-application-details', ['userId' => $application->id]) }}"
                                                                    class="ti-dropdown-item"
                                                                >
                                                                    <i class="ri-eye-line me-2"></i>View Application
                                                                </a>
                                                            </li>
                                                            @endif
                                                            
                                                            @if($hasInitiate)
                                                                <li>
                                                                    <button 
                                                                        type="button" 
                                                                        class="ti-dropdown-item initiate-btn" 
                                                                        wire:click="initiateApplication({{ $application->application_id }}, {{ $application->institute_id }})"
                                                                        wire:loading.attr="disabled"
                                                                        wire:target="initiateApplication"
                                                                        data-id="{{ $application->application_id }}"
                                                                        data-institute="{{ $application->institute_id }}"
                                                                    >
                                                                        <i class="ri-play-line me-2"></i>Initiate Application
                                                                    </button>
                                                                </li>
                                                            @endif
                                                            @endif
                                                        </ul>
                                                    </div>
                                                </td>
                                            </tr>
                                        @empty
                                            <tr>
                                                <td colspan="8" class="text-center py-8">
                                                    <p class="text-muted">No applications found.</p>
                                                </td>
                                            </tr>
                                        @endforelse
                                </tbody>
                            </table>

                            <div
                                wire:loading.flex
                                wire:target="feeStatus,district,tableSearch,sortTableColumn,initiateApplication,resetFilters,tableRecordsPerPage,gotoPage,nextPage,previousPage"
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
    <!-- End::app-content -->
</div>

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function() {
        // Initialize HS Tabs if available
        if (typeof HSStaticMethods !== 'undefined' && HSStaticMethods.tabs) {
            HSStaticMethods.tabs.autoInit();
        }

        // Handle tab switching with Livewire (only for Applications tab)
        document.querySelectorAll('[data-hs-tab]').forEach(function(tabButton) {
            tabButton.addEventListener('click', function(e) {
                const tabId = this.getAttribute('data-hs-tab');
                const tabPane = document.querySelector(tabId);
                
                // Tab switching removed - now using separate pages
            });
        });

        // Prevent dropdown from opening when button is disabled
        document.querySelectorAll('button.ti-dropdown-toggle:disabled, button.ti-dropdown-toggle.pointer-events-none').forEach(function(button) {
            button.addEventListener('click', function(e) {
                e.preventDefault();
                e.stopPropagation();
                return false;
            });
        });

    });

    function downloadApplicationUrlFromEvent(raw) {
        if (raw == null) return null;
        if (typeof raw === 'object' && !Array.isArray(raw) && raw.url) return raw.url;
        if (Array.isArray(raw) && raw[0] && raw[0].url) return raw[0].url;
        return null;
    }

    document.addEventListener('livewire:init', () => {
        Livewire.on('download-application', (payload) => {
            const url = downloadApplicationUrlFromEvent(payload);
            if (!url) return;
            var link = document.createElement('a');
            link.href = url;
            link.download = url.split('/').pop() || 'application.pdf';
            link.style.display = 'none';
            document.body.appendChild(link);
            link.click();
            document.body.removeChild(link);
        });

        Livewire.on('download-started', () => {
            setTimeout(() => {
                window.location.reload();
            }, 1000);
        });

        Livewire.hook('morph.updated', () => {
            document.querySelectorAll('button.ti-dropdown-toggle:disabled, button.ti-dropdown-toggle.pointer-events-none').forEach(function(button) {
                button.addEventListener('click', function(e) {
                    e.preventDefault();
                    e.stopPropagation();
                    return false;
                });
            });
        });

    });
</script>
@endpush

