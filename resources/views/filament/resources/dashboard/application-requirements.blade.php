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
                            <li class="breadcrumb-item active" aria-current="page">Application Requirements</li>
                        </ol>
                    </nav>
                </div>
            </div>
            <!-- Page Header Close -->

            <div class="grid grid-cols-12 gap-x-6 -mt-2">
                <div class="col-span-12">
                    <div class="box">
                        <div class="box-header">
                            <div class="box-title font-semibold">Application Requirements</div>
                        </div>
                        <div class="box-body pt-0">
                            <p class="text-defaulttextcolor/80 dark:text-white/80 text-sm mb-6">
                                Below are all 14 steps of the institute registration application and the required documents information for each step. Complete each step in order before submitting your application.
                            </p>

                        

                            <div class="mt-6 pt-4 border-t border-defaultborder dark:border-defaultborder/10 flex flex-wrap gap-2">
                                <a href="{{ \App\Filament\Resources\InstituteRegistration\Pages\InstituteRegistration::getUrl() }}" class="ti-btn ti-btn-primary btn-wave">
                                    <i class="ti ti-file-plus me-1"></i> Go to Application Form
                                </a>
                                <button type="button" data-preparing="pdf" wire:click="downloadApplicationRequirementsPdf" class="ti-btn ti-btn-outline-primary btn-wave">
                                    <i class="ti ti-file-download me-1"></i> Download PDF
                                </button>
                            </div>
                            <x-preparing-download-modal />
                        </div>
                    </div>
                </div>
            </div>

        </div>
    </div>
    <!-- End::app-content -->
</div>
