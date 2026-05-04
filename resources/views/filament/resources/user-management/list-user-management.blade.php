<div>
    {{-- Debug: component ID so JS can call logDebug and write to .cursor/debug.log --}}
    <span id="user-list-wire-id" data-wire-id="{{ $this->getId() }}" class="hidden" aria-hidden="true"></span>
    <!-- Start::app-content -->
    <div class="main-content app-content">
        <div class="container-fluid">

            <!-- Page Header -->
            <div class="flex items-center justify-between page-header-breadcrumb flex-wrap gap-2 mb-2">
                <div>
                    <nav>
                        <ol class="breadcrumb mb-0">
                            <li class="breadcrumb-item"><a href="{{ route('filament.admin.pages.dashboard') }}">Dashboard</a></li>
                            <li class="breadcrumb-item active" aria-current="page">User Management</li>
                        </ol>
                    </nav>
                    <!-- <h1 class="page-title font-medium text-lg mb-0">User Management</h1> -->
                </div>
                <div class="btn-list">
                    @if($this->canCreate())
                        <a href="{{ \App\Filament\Resources\UserManagement\UserManagementResource::getUrl('create') }}" class="ti-btn ti-btn-primary !border-0 btn-wave">
                            <i class="ri-add-line me-1"></i>Create User
                        </a>
                    @endif
                </div>
            </div>
            <!-- Page Header Close -->

            <!-- Alert Messages -->
            <x-alert 
                type="{{ $this->alertType ?? '' }}" 
                message="{{ $this->alertMessage ?? '' }}" 
                :dismissible="true"
                :autoDismiss="true"
            />

            <!-- Start::row-1 -->
            <div class="grid grid-cols-12 gap-6 -mt-0">
                <div class="col-span-12">
                    <div class="box">
                        <div class="box-header flex items-center justify-between flex-wrap gap-3">
                            <h5 class="box-title mb-0">Users List</h5>
                            <div class="flex items-center gap-2 flex-wrap justify-end">
                                <div class="relative w-full max-w-[300px] sm:w-1/2 sm:min-w-[240px] shrink-0">
                                    <input
                                        type="search"
                                        wire:model.live.debounce.300ms="listSearch"
                                        class="form-control pr-12 w-full"
                                        placeholder="Search users..."
                                        style="padding: 0.6rem 0.75rem !important;"
                                    >
                                </div>
                                @if(filled($this->listSearch) || filled($this->sortColumn))
                                    <button
                                        type="button"
                                        wire:click="resetFilters"
                                        class="ti-btn ti-btn-sm ti-btn-secondary btn-wave shrink-0"
                                        title="Reset search and sort"
                                    >
                                        <i class="ri-refresh-line me-1"></i>Reset Filters
                                    </button>
                                @endif
                            </div>
                        </div>
                        <div class="box-body">
                            <div class="data-table-wrapper table-bordered overflow-auto relative min-h-[120px]">
                                <table class="ti-custom-table ti-striped-table ti-custom-table-hover">
                                    <thead class="bg-light dark:bg-bodybg border-b border-defaultborder dark:border-defaultborder/10">
                                        <tr>
                                            <th class="text-start text-defaulttextcolor dark:text-defaulttextcolor/80 cursor-pointer select-none hover:bg-gray-200 dark:hover:bg-gray-700" wire:click="sortTableColumn('name')">
                                                <div class="flex items-center gap-2">
                                                    <span>Full Name</span>
                                                    @if($this->getSortDirection('name') === 'asc')
                                                        <i class="ri-arrow-up-s-line text-primary"></i>
                                                    @elseif($this->getSortDirection('name') === 'desc')
                                                        <i class="ri-arrow-down-s-line text-primary"></i>
                                                    @else
                                                        <i class="ri-arrow-up-down-line text-gray-400"></i>
                                                    @endif
                                                </div>
                                            </th>
                                            <th class="text-start text-defaulttextcolor dark:text-defaulttextcolor/80">Username</th>
                                            <th class="text-start text-defaulttextcolor dark:text-defaulttextcolor/80">Email</th>
                                            <th class="text-start text-defaulttextcolor dark:text-defaulttextcolor/80 cursor-pointer select-none hover:bg-gray-200 dark:hover:bg-gray-700" wire:click="sortTableColumn('roles.name')">
                                                <div class="flex items-center gap-2">
                                                    <span>Role</span>
                                                    @if($this->getSortDirection('roles.name') === 'asc')
                                                        <i class="ri-arrow-up-s-line text-primary"></i>
                                                    @elseif($this->getSortDirection('roles.name') === 'desc')
                                                        <i class="ri-arrow-down-s-line text-primary"></i>
                                                    @else
                                                        <i class="ri-arrow-up-down-line text-gray-400"></i>
                                                    @endif
                                                </div>
                                            </th>
                                            <th class="text-start text-defaulttextcolor dark:text-defaulttextcolor/80">Mobile</th>
                                            <th class="text-start text-defaulttextcolor dark:text-defaulttextcolor/80">Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody
                                        wire:key="user-management-table-body"
                                        wire:loading.class="opacity-50"
                                        wire:target="listSearch,tableRecordsPerPage,sortTableColumn,resetFilters,gotoPage,nextPage,previousPage,deleteUser"
                                    >
                                        @forelse($this->getTableRecords() as $user)
                                            <tr class="hover:bg-gray-50 dark:hover:bg-gray-800/50 cursor-pointer" 
                                                onclick="if (event.target.closest('.hs-dropdown')) return; window.location.href='{{ \App\Filament\Resources\UserManagement\UserManagementResource::getUrl('view', ['record' => $user]) }}'"
                                                style="cursor: pointer;">
                                                <td>{{ $user->name }}</td>
                                                <td>{{ $user->username ?? '-' }}</td>
                                                <td>{{ $user->email }}</td>
                                                <td>
                                                    @if($user->hasRole('INST_REG_CONVENOR'))
                                                        <span class="badge bg-info/10 text-info">Convener</span>
                                                    @elseif($user->hasRole('INST_REG_ASSESSOR'))
                                                        <span class="badge bg-warning/10 text-warning">Assessor</span>
                                                    @elseif($user->hasRole('INST_REG_COMMITTEE'))
                                                        <span class="badge bg-success/10 text-success">Committee</span>
                                                    @else
                                                        <span class="badge bg-gray-100 text-gray-700 dark:bg-gray-700 dark:text-gray-300">{{ $user->getRoles()->first()?->roleName ?? '-' }}</span>
                                                    @endif
                                                </td>
                                                <td>
                                                    @if($user->hasRole('INST_REG_CONVENOR') && $user->convenorInfo)
                                                        {{ $user->convenorInfo->convenerPhone ?? '-' }}
                                                    @elseif($user->hasRole('INST_REG_ASSESSOR') && $user->assessorInfo)
                                                        {{ $user->assessorInfo->Mobile ?? '-' }}
                                                    @else
                                                        -
                                                    @endif
                                                </td>
                                                <td>
                                                    <div class="hs-dropdown ti-dropdown">
                                                        <button 
                                                            type="button" 
                                                            class="ti-btn ti-btn-sm ti-btn-secondary ti-dropdown-toggle hs-dropdown-toggle" 
                                                            id="dropdownMenuButton{{ $user->id }}"
                                                            aria-expanded="false"
                                                        >
                                                            Actions<i class="ri-arrow-down-s-line align-middle ms-1 inline-block"></i>
                                                        </button>
                                                        <ul 
                                                            class="hs-dropdown-menu ti-dropdown-menu hidden"
                                                            aria-labelledby="dropdownMenuButton{{ $user->id }}"
                                                        >
                                                            <li>
                                                                <a href="{{ \App\Filament\Resources\UserManagement\UserManagementResource::getUrl('view', ['record' => $user]) }}" class="ti-dropdown-item">
                                                                    <i class="ri-eye-line me-2"></i>View
                                                                </a>
                                                            </li>
                                                            <li>
                                                                <a href="{{ \App\Filament\Resources\UserManagement\UserManagementResource::getUrl('edit', ['record' => $user]) }}" class="ti-dropdown-item">
                                                                    <i class="ri-pencil-line me-2"></i>Edit
                                                                </a>
                                                            </li>
                                                            <li>
                                                                <a href="javascript:void(0);"
                                                                role="button"
                                                                class="ti-dropdown-item text-danger"
                                                                x-data="{ id: 'delete-user-{{ $user->id }}', userId: {{ $user->id }} }"
                                                                @click.prevent.stop="
                                                                    const rid = id;
                                                                    const uid = userId;
                                                                    const handler = (e) => {
                                                                        if (e?.detail?.id !== rid) return;
                                                                        window.removeEventListener('confirmation-modal:result', handler);
                                                                        if (e?.detail?.accepted) { $wire.deleteUser(uid); }
                                                                    };
                                                                    window.addEventListener('confirmation-modal:result', handler);
                                                                    window.dispatchEvent(new CustomEvent('confirmation-modal:open', { detail: {
                                                                        id: rid,
                                                                        title: 'Delete User',
                                                                        message: 'Are you sure you want to delete this user? This action cannot be undone.',
                                                                        acceptText: 'Delete',
                                                                        cancelText: 'Cancel',
                                                                        variant: 'danger',
                                                                    }}));
                                                                ">
                                                                    <i class="ri-delete-bin-line me-2"></i>Delete
                                                                </a>
                                                            </li>
                                                        </ul>
                                                    </div>
                                                </td>
                                            </tr>
                                        @empty
                                            <tr>
                                                <td colspan="6" class="text-center py-4">
                                                    <p class="text-muted">No users found.</p>
                                                </td>
                                            </tr>
                                        @endforelse
                                    </tbody>
                                </table>

                                <div
                                    wire:loading.flex
                                    wire:target="listSearch,tableRecordsPerPage,sortTableColumn,resetFilters,gotoPage,nextPage,previousPage,deleteUser"
                                    class="absolute inset-0 items-center justify-center bg-white/70 dark:bg-black/65 backdrop-blur-md z-30"
                                >
                                    <div class="flex items-center gap-2 rounded-md bg-white dark:bg-bodybg px-4 py-2 shadow-lg border border-defaultborder dark:border-defaultborder/20 text-primary">
                                        <i class="ri-loader-4-line animate-spin text-[1.05rem]"></i>
                                        <span class="text-sm font-semibold">Loading table...</span>
                                    </div>
                                </div>
                            </div>

                            <!-- Pagination -->
                            <x-table-pagination :paginator="$this->getTableRecords()" recordsPerPageModel="tableRecordsPerPage" />
                        </div>
                    </div>
                </div>
            </div>
            <!-- End::row-1 -->

        </div>
    </div>
    <!-- End::app-content -->
</div>
