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
                            <li class="breadcrumb-item"><a href="{{ \App\Filament\Resources\UserManagement\UserManagementResource::getUrl('index') }}">User Management</a></li>
                            <li class="breadcrumb-item active" aria-current="page">View User</li>
                        </ol>
                    </nav>
                </div>
                <div class="btn-list flex gap-2">
                    <a href="{{ \App\Filament\Resources\UserManagement\UserManagementResource::getUrl('edit', ['record' => $this->record]) }}" 
                       class="ti-btn ti-btn-primary !border-0 btn-wave">
                        <i class="ri-pencil-line me-1"></i>Edit
                    </a>
                    <a href="{{ \App\Filament\Resources\UserManagement\UserManagementResource::getUrl('index') }}" 
                       class="ti-btn bg-white dark:bg-bodybg border border-defaultborder dark:border-defaultborder/10 btn-wave">
                        <i class="ri-arrow-left-line me-1"></i>Back to List
                    </a>
                </div>
            </div>
            <!-- Page Header Close -->

            <!-- Start:: row-1 -->
            <div class="grid grid-cols-12 gap-x-6">
                <div class="col-span-12">
                    {{-- Basic Information Box --}}
                    <div class="box">
                        <div class="box-header">
                            <div class="box-title">Basic Information</div>
                        </div>
                        <div class="box-body">
                            <div class="grid grid-cols-12 gap-4">
                                <div class="col-span-12 md:col-span-6">
                                    <label class="text-sm font-semibold text-textmuted">Full Name</label>
                                    <p class="mt-1">{{ $this->record->name }}</p>
                                </div>
                                <div class="col-span-12 md:col-span-6">
                                    <label class="text-sm font-semibold text-textmuted">Username</label>
                                    <p class="mt-1">{{ $this->record->username ?? '-' }}</p>
                                </div>
                                <div class="col-span-12 md:col-span-6">
                                    <label class="text-sm font-semibold text-textmuted">Email</label>
                                    <p class="mt-1">{{ $this->record->email }}</p>
                                </div>
                                <div class="col-span-12 md:col-span-6">
                                    <label class="text-sm font-semibold text-textmuted">Role</label>
                                    <p class="mt-1">
                                        @if($this->record->hasRole('INST_REG_CONVENOR'))
                                            <span class="badge bg-info/10 text-info">Convener</span>
                                        @elseif($this->record->hasRole('INST_REG_ASSESSOR'))
                                            <span class="badge bg-warning/10 text-warning">Assessor</span>
                                        @elseif($this->record->hasRole('INST_REG_COMMITTEE'))
                                            <span class="badge bg-success/10 text-success">Committee</span>
                                        @endif
                                    </p>
                                </div>
                                <div class="col-span-12 md:col-span-6">
                                    <label class="text-sm font-semibold text-textmuted">Created At</label>
                                    <p class="mt-1">{{ $this->record->createdAt?->format('M d, Y h:i A') ?? '-' }}</p>
                                </div>
                            </div>
                        </div>
                    </div>

                    @if($this->record->hasRole('INST_REG_CONVENOR') && $this->record->convenorInfo)
                        {{-- Convener Information Box --}}
                        <div class="box mt-4">
                            <div class="box-header">
                                <div class="box-title">Convener Information</div>
                            </div>
                            <div class="box-body">
                                <div class="grid grid-cols-12 gap-4">
                                    <div class="col-span-12 md:col-span-6">
                                        <label class="text-sm font-semibold text-textmuted">Mobile</label>
                                        <p class="mt-1">{{ $this->record->convenorInfo->convenerPhone ?? '-' }}</p>
                                    </div>
                                    <div class="col-span-12 md:col-span-6">
                                        <label class="text-sm font-semibold text-textmuted">Wing/Section</label>
                                        <p class="mt-1">{{ $this->record->convenorInfo->wing?->wingName ?? '-' }}</p>
                                    </div>
                                    <div class="col-span-12 md:col-span-6">
                                        <label class="text-sm font-semibold text-textmuted">Designation</label>
                                        <p class="mt-1">{{ $this->record->convenorInfo->designation?->designationName ?? '-' }}</p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    @endif

                    @if($this->record->hasRole('INST_REG_ASSESSOR') && $this->record->assessorInfo)
                        {{-- Assessor Information Box --}}
                        <div class="box mt-4">
                            <div class="box-header">
                                <div class="box-title">Assessor Information</div>
                            </div>
                            <div class="box-body">
                                <div class="grid grid-cols-12 gap-4">
                                    <div class="col-span-12 md:col-span-6">
                                        <label class="text-sm font-semibold text-textmuted">Mobile</label>
                                        <p class="mt-1">{{ $this->record->assessorInfo->Mobile ?? '-' }}</p>
                                    </div>
                                    <div class="col-span-12 md:col-span-6">
                                        <label class="text-sm font-semibold text-textmuted">CNIC</label>
                                        <p class="mt-1">{{ $this->record->assessorInfo->CNIC ?? '-' }}</p>
                                    </div>
                                    <div class="col-span-12">
                                        <label class="text-sm font-semibold text-textmuted">Permanent Address</label>
                                        <p class="mt-1">{{ $this->record->assessorInfo->Permanent_Address ?? '-' }}</p>
                                    </div>
                                    <div class="col-span-12 md:col-span-6">
                                        <label class="text-sm font-semibold text-textmuted">Bank Name</label>
                                        <p class="mt-1">{{ $this->record->assessorInfo->assessor_bank_name ?? '-' }}</p>
                                    </div>
                                    <div class="col-span-12 md:col-span-6">
                                        <label class="text-sm font-semibold text-textmuted">Account Number</label>
                                        <p class="mt-1">{{ $this->record->assessorInfo->assessor_account_no ?? '-' }}</p>
                                    </div>
                                    <div class="col-span-12 md:col-span-6">
                                        <label class="text-sm font-semibold text-textmuted">Account Title</label>
                                        <p class="mt-1">{{ $this->record->assessorInfo->assessor_account_title ?? '-' }}</p>
                                    </div>
                                    <div class="col-span-12 md:col-span-6">
                                        <label class="text-sm font-semibold text-textmuted">Qualification</label>
                                        <p class="mt-1">{{ $this->record->assessorInfo->assessor_qualification ?? '-' }}</p>
                                    </div>
                                    <div class="col-span-12 md:col-span-6">
                                        <label class="text-sm font-semibold text-textmuted">Date of Birth</label>
                                        <p class="mt-1">{{ $this->record->assessorInfo->assessor_dob ? $this->record->assessorInfo->assessor_dob->format('M d, Y') : '-' }}</p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    @endif
                </div>
            </div>
            <!-- End:: row-1 -->

        </div>
    </div>
    <!-- End::app-content -->
</div>

