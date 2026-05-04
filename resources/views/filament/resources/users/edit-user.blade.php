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
                            <li class="breadcrumb-item"><a href="{{ route('filament.admin.resources.users.index') }}">Users</a></li>
                            <li class="breadcrumb-item active" aria-current="page">Edit User</li>
                        </ol>
                    </nav>
                    <h1 class="page-title font-medium text-lg mb-0">Edit User</h1>
                </div>
                <div class="btn-list">
                    <form wire:submit="delete" onsubmit="return confirm('Are you sure you want to delete this user? This action cannot be undone.')" class="d-inline">
                        <button type="submit" class="ti-btn ti-btn-danger !border-0 btn-wave">
                            <i class="ri-delete-bin-line me-1"></i>Delete
                        </button>
                    </form>
                </div>
            </div>
            <!-- Page Header Close -->

            <!-- Start:: row-1 -->
            <div class="grid grid-cols-12 gap-x-6">
                <div class="col-span-12">
                    <div class="box">
                        <div class="box-header">
                            <div class="box-title">
                                User Information
                            </div>
                        </div>
                        <div class="box-body">
                            <form wire:submit="save">
                                {{ $this->form }}
                                
                                <div class="box-footer mt-4">
                                    <button type="submit" class="ti-btn ti-btn-primary !border-0 btn-wave">
                                        <i class="ri-save-line me-1"></i>Save Changes
                                    </button>
                                    <a href="{{ route('filament.admin.resources.users.index') }}" class="ti-btn bg-white dark:bg-bodybg border border-defaultborder dark:border-defaultborder/10 btn-wave">
                                        <i class="ri-close-line me-1"></i>Cancel
                                    </a>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
            <!-- End:: row-1 -->

        </div>
    </div>
    <!-- End::app-content -->
</div>


