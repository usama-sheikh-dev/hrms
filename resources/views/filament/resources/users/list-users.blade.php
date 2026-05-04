<div>
    <!-- Start::app-content -->
    <div class="main-content app-content">
        <div class="container-fluid">

            <!-- Page Header -->
            <div class="flex items-center justify-between page-header-breadcrumb flex-wrap gap-2">
                <div>
                    <nav>
                        <ol class="breadcrumb mb-1">
                            <li class="breadcrumb-item"><a href="{{ route('filament.admin.pages.dashboard') }}">Dashboard</a></li>
                            <li class="breadcrumb-item active" aria-current="page">Users</li>
                        </ol>
                    </nav>
                    <!-- <h1 class="page-title font-medium text-lg mb-0">User Management</h1> -->
                </div>
                <div class="btn-list">
                    <a href="{{ route('filament.admin.resources.users.create') }}" class="ti-btn ti-btn-primary !border-0 btn-wave">
                        <i class="ri-user-add-line me-1"></i>Add User
                    </a>
                </div>
            </div>
            <!-- Page Header Close -->

            <!-- Filters Section -->
            <div class="grid grid-cols-12 gap-6 mb-4">
                <div class="col-span-12">
                    <div class="box">
                        <div class="box-body">
                            <div class="sm:grid grid-cols-12 gap-6 space-y-2 sm:space-y-0">
                                @php
                                    // Role options
                                    $roleOptions = [
                                        ['id' => '', 'name' => 'All Roles'],
                                        ['id' => 'user', 'name' => 'User'],
                                        ['id' => 'admin', 'name' => 'Admin'],
                                        ['id' => 'convenor', 'name' => 'Convenor'],
                                        ['id' => 'assessor', 'name' => 'Assessor'],
                                    ];
                                    
                                    // Status options
                                    $statusOptions = [
                                        ['id' => '', 'name' => 'All Status'],
                                        ['id' => '0', 'name' => 'Pending'],
                                        ['id' => '1', 'name' => 'Approved'],
                                    ];
                                    
                                    // Verification options
                                    $verificationOptions = [
                                        ['id' => '', 'name' => 'All Verification'],
                                        ['id' => '1', 'name' => 'Verified'],
                                        ['id' => '0', 'name' => 'Not Verified'],
                                    ];
                                    
                                    // Get current filter values
                                    $currentRole = $this->tableFilters['roles.name'] ?? '';
                                    $currentStatus = $this->tableFilters['approve'] ?? '';
                                    $currentVerification = $this->tableFilters['otp_verified'] ?? '';
                                @endphp
                                
                                <div class="col-span-12 lg:!col-span-3 sm:col-span-6">
                                    <x-reusable-dropdown
                                        :options="$roleOptions"
                                        valueField="id"
                                        displayField="name"
                                        wireModel="tableFilters.roles.name"
                                        placeholder="All Roles"
                                        searchPlaceholder="Search roles..."
                                    />
                                </div>
                                
                                <div class="col-span-12 lg:!col-span-3 sm:col-span-6">
                                    <x-reusable-dropdown
                                        :options="$statusOptions"
                                        valueField="id"
                                        displayField="name"
                                        wireModel="tableFilters.approve"
                                        placeholder="All Status"
                                        searchPlaceholder="Search status..."
                                    />
                                </div>
                                
                                <div class="col-span-12 lg:!col-span-3 sm:col-span-6">
                                    <x-reusable-dropdown
                                        :options="$verificationOptions"
                                        valueField="id"
                                        displayField="name"
                                        wireModel="tableFilters.otp_verified"
                                        placeholder="All Verification"
                                        searchPlaceholder="Search verification..."
                                    />
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Data Table Component -->
            @php
                $records = $this->getTableRecords();
                $paginator = $records;
            @endphp

            <x-data-table 
                title="Users List"
                searchPlaceholder="Search by username or email..."
                searchModel="tableSearch"
                recordsPerPageModel="tableRecordsPerPage"
            >
                <x-slot name="tableHeaders">
                    <tr>
                        <th scope="col">Username</th>
                        <th scope="col">Email</th>
                        <th scope="col">Role</th>
                        <th scope="col">Status</th>
                        <th scope="col">Email Verified</th>
                        <th scope="col">Created At</th>
                        <th scope="col">Actions</th>
                    </tr>
                </x-slot>

                <x-slot name="tableBody">
                    @forelse($records as $user)
                        <tr>
                            <td>
                                <span class="font-semibold">{{ $user->name }}</span>
                            </td>
                            <td>{{ $user->email }}</td>
                            <td>
                                @php
                                    $role = $user->roles->first()?->name ?? 'user';
                                @endphp
                                @if($role === 'user')
                                    <span class="badge bg-gray-500/10 text-gray-500">User</span>
                                @elseif($role === 'admin')
                                    <span class="badge bg-success/10 text-success">Admin</span>
                                @elseif($role === 'convenor')
                                    <span class="badge bg-info/10 text-info">Convenor</span>
                                @elseif($role === 'assessor')
                                    <span class="badge bg-warning/10 text-warning">Assessor</span>
                                @endif
                            </td>
                            <td>
                                @if($user->approve == 1)
                                    <span class="badge bg-success/10 text-success">Approved</span>
                                @else
                                    <span class="badge bg-warning/10 text-warning">Pending</span>
                                @endif
                            </td>
                            <td>
                                @if($user->otp_verified)
                                    <span class="badge bg-success/10 text-success">Verified</span>
                                @else
                                    <span class="badge bg-danger/10 text-danger">Not Verified</span>
                                @endif
                            </td>
                            <td>{{ $user->created_at->format('M d, Y') }}</td>
                            <td>
                                <a href="{{ route('filament.admin.resources.users.edit', $user) }}" class="ti-btn ti-btn-sm ti-btn-primary">
                                    <i class="ri-edit-line me-1"></i>Edit
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center py-8">
                                <p class="text-muted">No users found.</p>
                            </td>
                        </tr>
                    @endforelse
                </x-slot>

                <x-slot name="pagination">
                    <x-table-pagination 
                        :paginator="$paginator"
                        recordsPerPageModel="tableRecordsPerPage"
                    />
                </x-slot>
            </x-data-table>

        </div>
    </div>
    <!-- End::app-content -->
</div>

